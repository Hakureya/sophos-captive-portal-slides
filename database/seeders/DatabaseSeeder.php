<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (!$email || !$password || strlen($password) < 8) {
            $this->command?->error('Isi ADMIN_EMAIL dan ADMIN_PASSWORD (min. 8 karakter) di .env sebelum menjalankan seeder. Tidak ada password bawaan demi keamanan.');
            return;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = $user->name ?: 'Admin';
        $user->password = Hash::make($password);
        $user->role = 'admin';
        $user->must_change_password = true; // wajib ganti saat login pertama
        $user->save();

        $this->command?->info("Admin {$email} siap. Anda akan diminta mengganti password saat login pertama.");
    }
}
