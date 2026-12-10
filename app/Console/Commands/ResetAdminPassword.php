<?php
namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ResetAdminPassword extends Command
{
    protected $signature = 'admin:reset {email : Email akun} {--password= : Password baru (kosong = dibuat acak)}';
    protected $description = 'Reset password akun dashboard (dan matikan 2FA) bila admin terkunci.';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (!$user) { $this->error('Akun tidak ditemukan.'); return self::FAILURE; }

        $pw = $this->option('password') ?: Str::password(14, symbols: false);
        $user->password = Hash::make($pw);
        $user->must_change_password = true;
        $user->two_factor_enabled = false;
        $user->two_factor_secret = null;
        $user->two_factor_recovery = null;
        $user->save();

        $this->info("Password {$user->email} direset. Password sementara: {$pw}");
        $this->line('Akun diminta mengganti password saat login berikutnya.');
        return self::SUCCESS;
    }
}
