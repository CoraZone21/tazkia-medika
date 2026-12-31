<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterMedisSeeder extends Seeder
{
    public function run(): void
    {
        // Data contoh (fiktif) untuk pengembangan.
        foreach (['Konsultasi' => 50000, 'Perawatan luka' => 75000, 'Tambal gigi' => 150000, 'Cabut gigi' => 200000] as $nama => $tarif) {
            DB::table('tindakan')->updateOrInsert(['nama_tindakan' => $nama], ['tarif' => $tarif]);
        }

        foreach ([['Paracetamol 500 mg', 'tablet', 500], ['Amoxicillin 500 mg', 'kapsul', 1200], ['CTM 4 mg', 'tablet', 300], ['Antasida', 'tablet', 400], ['Vitamin C', 'tablet', 700]] as [$nama, $satuan, $harga]) {
            DB::table('obat')->updateOrInsert(['nama_obat' => $nama], ['satuan' => $satuan, 'harga' => $harga, 'stok_minimum' => 20]);
        }
    }
}
