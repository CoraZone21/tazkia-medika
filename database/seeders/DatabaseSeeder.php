<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sandi = env('SEED_PASSWORD') ?: throw new \RuntimeException('Isi SEED_PASSWORD di .env');

        foreach (['admin', 'perawat', 'dokter', 'apoteker', 'kasir', 'pimpinan'] as $peran) {
            User::updateOrCreate(
                ['username' => $peran],
                ['nama' => ucfirst($peran).' Contoh', 'password_hash' => $sandi, 'peran' => $peran, 'aktif' => true]
            );
        }

        $this->call([PoliSeeder::class, MasterMedisSeeder::class]);
    }
}
