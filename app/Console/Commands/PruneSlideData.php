<?php
namespace App\Console\Commands;

use App\Support\Retention;
use Illuminate\Console\Command;

class PruneSlideData extends Command
{
    protected $signature = 'slides:prune {--days=90 : Simpan data perangkat unik selama N hari}';
    protected $description = 'Hapus data perangkat unik yang lebih lama dari N hari (jumlah tayangan tidak dihapus).';

    public function handle(): int
    {
        $n = Retention::pruneDevices(max(1, (int) $this->option('days')));
        $this->info("Dihapus: {$n} baris data perangkat unik.");
        return self::SUCCESS;
    }
}
