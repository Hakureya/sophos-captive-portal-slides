<?php
namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Optimasi gambar unggahan memakai ekstensi GD bawaan PHP:
 * resize (maks 1920 px), hapus metadata EXIF, konversi ke WebP (atau JPEG), dan buat thumbnail.
 * Bila GD tidak tersedia, file asli disimpan apa adanya.
 */
class ImageProcessor
{
    const MAX = 1920;
    const THUMB = 480;

    /** Hanya untuk pengujian: paksa jalur JPEG. */
    public static bool $forceNoWebp = false;

    /** @return array{image:string,thumb:?string} path relatif pada disk "public" */
    public static function store(UploadedFile $file): array
    {
        $id = Str::uuid()->toString();
        $path = $file->getRealPath();
        $src = extension_loaded('gd') ? @imagecreatefromstring((string) file_get_contents($path)) : false;

        if (!$src) {
            return ['image' => $file->storeAs('slides', $id . '.' . $file->extension(), 'public'), 'thumb' => null];
        }

        $src = self::orient($src, $path);
        $main = self::resize($src, self::MAX);

        // Coba WebP; bila GD tidak benar-benar mendukungnya (hasil kosong), pakai JPEG
        $webp = function_exists('imagewebp') && !self::$forceNoWebp;
        $bin = $webp ? self::encode($main, true) : '';
        if ($bin === '') { $webp = false; $bin = self::encode($main, false); }
        if ($bin === '') { // semua gagal: simpan file asli agar slide tetap tampil
            return ['image' => $file->storeAs('slides', $id . '.' . $file->extension(), 'public'), 'thumb' => null];
        }

        $ext = $webp ? 'webp' : 'jpg';
        $image = "slides/$id.$ext";
        $thumb = "slides/thumbs/$id.$ext";
        $thumbBin = self::encode(self::resize($src, self::THUMB), $webp);

        $disk = Storage::disk('public');
        $disk->put($image, $bin);
        if ($thumbBin !== '') { $disk->put($thumb, $thumbBin); } else { $thumb = null; }

        return ['image' => $image, 'thumb' => $thumb];
    }

    public static function delete(?string $image, ?string $thumb = null): void
    {
        $files = array_filter([$image, $thumb]);
        if ($files) Storage::disk('public')->delete($files);
    }

    private static function resize($src, int $max)
    {
        $w = imagesx($src); $h = imagesy($src);
        $r = min(1, $max / max($w, $h));
        $nw = max(1, (int) round($w * $r)); $nh = max(1, (int) round($h * $r));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return $dst;
    }

    private static function encode($img, bool $webp): string
    {
        ob_start();
        if ($webp) {
            if (!@imagewebp($img, null, 85)) { ob_end_clean(); return ''; }
        } else { // JPEG tidak mendukung transparansi: ratakan di atas putih
            $flat = imagecreatetruecolor(imagesx($img), imagesy($img));
            imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
            imagecopy($flat, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));
            imagejpeg($flat, null, 85);
        }
        return (string) ob_get_clean();
    }

    private static function orient($img, string $path)
    {
        if (!function_exists('exif_read_data')) return $img;
        $exif = @exif_read_data($path);
        $deg = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
        if (!$deg) return $img;
        $rot = imagerotate($img, $deg, 0);
        return $rot ?: $img;
    }
}
