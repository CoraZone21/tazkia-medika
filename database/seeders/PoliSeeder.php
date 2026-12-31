<?php

namespace Database\Seeders;

use App\Models\JadwalDokter;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Database\Seeder;

class PoliSeeder extends Seeder
{
    public function run(): void
    {
        $dokter = User::where('peran', 'dokter')->firstOrFail();
        $jam = ['Poli Umum' => ['08:00', '12:00'], 'Poli Gigi' => ['13:00', '17:00']];

        foreach ($jam as $nama => [$mulai, $selesai]) {
            $poli = Poli::firstOrCreate(['nama_poli' => $nama]);

            foreach (['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'] as $hari) {
                JadwalDokter::firstOrCreate(
                    ['id_dokter' => $dokter->id_pengguna, 'hari' => $hari, 'jam_mulai' => $mulai],
                    ['id_poli' => $poli->id_poli, 'jam_selesai' => $selesai]
                );
            }
        }
    }
}
