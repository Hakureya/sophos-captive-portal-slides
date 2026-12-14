<?php
namespace App\Support;

/** Menyusun laporan statistik menjadi berkas Excel dengan 3 sheet bertabel: Ringkasan, Harian, Per Jam. */
class StatsReport
{
    /**
     * @param array $meta   ['from'=>'Y-m-d','to'=>'Y-m-d','days'=>int,'generated'=>string,'views'=>int,'unique'=>int]
     * @param array $slides tiap item: ['title','status','views','unique','total']
     * @param array $daily  tiap item: ['date','title','views','unique']
     * @param array $hourly [0..23 => views]
     */
    public static function build(string $path, array $meta, array $slides, array $daily, array $hourly): void
    {
        $x = new XlsxWriter();
        $period = $meta['from'] . ' s/d ' . $meta['to'] . ' (' . $meta['days'] . ' hari)';

        /* ---- Ringkasan ---- */
        $s = $x->sheet('Ringkasan', [38, 16, 18, 24, 24], 6);
        $x->set($s, 1, 1, 'Statistik Tayangan Slide WiFi', XlsxWriter::S_TITLE);
        $x->set($s, 2, 1, 'Periode: ' . $period . '  ·  dibuat ' . $meta['generated'], XlsxWriter::S_SUB);
        $x->set($s, 3, 1, 'Total tayangan', XlsxWriter::S_BOLD);
        $x->set($s, 3, 2, (int) $meta['views'], XlsxWriter::S_BOLDINT);
        $x->set($s, 4, 1, 'Perangkat unik (tanpa duplikat)', XlsxWriter::S_BOLD);
        $x->set($s, 4, 2, (int) $meta['unique'], XlsxWriter::S_BOLDINT);

        $head = ['Slide', 'Status', 'Tayangan (periode)', 'Perangkat unik (periode)', 'Total tayangan (semua waktu)'];
        foreach ($head as $i => $h) $x->set($s, 6, $i + 1, $h, XlsxWriter::S_BOLD);
        $r = 6;
        foreach ($slides as $row) {
            $r++;
            $x->set($s, $r, 1, $row['title']);
            $x->set($s, $r, 2, $row['status']);
            $x->set($s, $r, 3, (int) $row['views'], XlsxWriter::S_INT);
            $x->set($s, $r, 4, (int) $row['unique'], XlsxWriter::S_INT);
            $x->set($s, $r, 5, (int) $row['total'], XlsxWriter::S_INT);
        }
        if ($slides) {
            $x->table($s, 'tblRingkasan', 6, 1, $r, $head);
            $t = $r + 2;
            $x->set($s, $t, 1, 'Total', XlsxWriter::S_BOLD);
            $x->set($s, $t, 3, ['f' => "SUBTOTAL(109,C7:C$r)", 'v' => array_sum(array_column($slides, 'views'))], XlsxWriter::S_BOLDINT);
            $x->set($s, $t, 5, ['f' => "SUBTOTAL(109,E7:E$r)", 'v' => array_sum(array_column($slides, 'total'))], XlsxWriter::S_BOLDINT);
            $x->set($s, $t + 1, 1, 'Perangkat unik tidak dijumlahkan: satu perangkat bisa melihat beberapa slide. Pakai angka di bagian atas.', XlsxWriter::S_NOTE);
        } else {
            $x->set($s, 7, 1, 'Belum ada data pada periode ini.', XlsxWriter::S_NOTE);
        }

        /* ---- Harian ---- */
        $s = $x->sheet('Harian', [16, 38, 16, 22], 4);
        $x->set($s, 1, 1, 'Tayangan per hari per slide', XlsxWriter::S_TITLE);
        $x->set($s, 2, 1, 'Periode: ' . $period, XlsxWriter::S_SUB);
        $head = ['Tanggal', 'Slide', 'Tayangan', 'Perangkat unik'];
        foreach ($head as $i => $h) $x->set($s, 4, $i + 1, $h, XlsxWriter::S_BOLD);
        $r = 4;
        foreach ($daily as $row) {
            $r++;
            $x->set($s, $r, 1, ['date' => $row['date']]);
            $x->set($s, $r, 2, $row['title']);
            $x->set($s, $r, 3, (int) $row['views'], XlsxWriter::S_INT);
            $x->set($s, $r, 4, (int) $row['unique'], XlsxWriter::S_INT);
        }
        if ($daily) {
            $x->table($s, 'tblHarian', 4, 1, $r, $head);
            $x->set($s, $r + 2, 1, 'Total', XlsxWriter::S_BOLD);
            $x->set($s, $r + 2, 3, ['f' => "SUBTOTAL(109,C5:C$r)", 'v' => array_sum(array_column($daily, 'views'))], XlsxWriter::S_BOLDINT);
            $x->set($s, $r + 3, 1, 'Perangkat unik per hari tidak dijumlahkan (akan terhitung ganda).', XlsxWriter::S_NOTE);
        } else {
            $x->set($s, 5, 1, 'Belum ada data pada periode ini.', XlsxWriter::S_NOTE);
        }

        /* ---- Per Jam ---- */
        $s = $x->sheet('Per Jam', [14, 18], 4);
        $x->set($s, 1, 1, 'Jam tersibuk', XlsxWriter::S_TITLE);
        $x->set($s, 2, 1, 'Akumulasi tayangan per jam pada periode ' . $period, XlsxWriter::S_SUB);
        $head = ['Jam', 'Tayangan'];
        foreach ($head as $i => $h) $x->set($s, 4, $i + 1, $h, XlsxWriter::S_BOLD);
        for ($h = 0; $h < 24; $h++) {
            $x->set($s, 5 + $h, 1, sprintf('%02d:00', $h));
            $x->set($s, 5 + $h, 2, (int) ($hourly[$h] ?? 0), XlsxWriter::S_INT);
        }
        $x->table($s, 'tblPerJam', 4, 1, 28, $head);

        $x->save($path);
    }
}
