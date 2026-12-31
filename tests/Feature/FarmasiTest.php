<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\MasterMedisSeeder;
use Database\Seeders\PoliSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FarmasiTest extends TestCase
{
    use RefreshDatabase;

    private int $resep;

    private int $obat;

    private function akun(string $peran): User
    {
        return User::firstOrCreate(['username' => $peran], ['nama' => ucfirst($peran), 'password_hash' => 'rahasia123', 'peran' => $peran]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->akun('dokter');
        $this->seed([PoliSeeder::class, MasterMedisSeeder::class]);
        $this->obat = DB::table('obat')->value('id_obat');

        $pasien = DB::table('pasien')->insertGetId(['no_rm' => 'RM-000001', 'nama' => 'Siti Contoh', 'tgl_lahir' => '1990-04-12', 'jenis_kelamin' => 'P', 'alamat' => 'Jl. Melati 5']);
        $kunjungan = DB::table('kunjungan')->insertGetId(['id_pasien' => $pasien, 'id_jadwal' => DB::table('jadwal_dokter')->value('id_jadwal'), 'tgl_kunjungan' => '2027-01-01', 'nomor_antrean' => 1]);
        $rekam = DB::table('rekam_medis')->insertGetId(['id_kunjungan' => $kunjungan, 'diagnosis' => 'ISPA']);
        $this->resep = DB::table('resep')->insertGetId(['id_rekam' => $rekam, 'tgl_resep' => now()]);
        DB::table('detail_resep')->insert(['id_resep' => $this->resep, 'id_obat' => $this->obat, 'dosis' => '3x1', 'jumlah' => 10, 'harga_satuan' => 500]);

        $this->actingAs($this->akun('apoteker'));
    }

    private function stok(int $jumlah, int $hari): int
    {
        return DB::table('stok_masuk')->insertGetId(['id_obat' => $this->obat, 'id_apoteker' => $this->akun('apoteker')->id_pengguna, 'tgl_masuk' => now()->toDateString(), 'tgl_kedaluwarsa' => now()->addDays($hari)->toDateString(), 'jumlah' => $jumlah, 'jumlah_sisa' => $jumlah]);
    }

    private function sisa(int $id): int
    {
        return (int) DB::table('stok_masuk')->where('id_stok', $id)->value('jumlah_sisa');
    }

    public function test_stok_dipotong_dari_kedaluwarsa_terdekat(): void
    {
        $lama = $this->stok(20, 300);
        $dekat = $this->stok(6, 60);
        $basi = $this->stok(50, -5);

        $this->post("/resep/{$this->resep}/serah")->assertSessionHasNoErrors();

        $this->assertSame(0, $this->sisa($dekat));
        $this->assertSame(16, $this->sisa($lama));
        $this->assertSame(50, $this->sisa($basi));
        $this->assertDatabaseHas('resep', ['status' => 'diserahkan']);
    }

    public function test_stok_kurang_dibatalkan_seluruhnya(): void
    {
        $batch = $this->stok(4, 60);

        $this->post("/resep/{$this->resep}/serah")->assertSessionHasErrors('resep');

        $this->assertSame(4, $this->sisa($batch));
        $this->assertDatabaseHas('resep', ['status' => 'menunggu']);
    }

    public function test_apoteker_mencatat_stok_dan_melihat_halaman(): void
    {
        $this->post('/stok', ['id_obat' => $this->obat, 'jumlah' => 100, 'tgl_kedaluwarsa' => now()->addYear()->toDateString()])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('stok_masuk', ['jumlah_sisa' => 100]);
        $this->get('/stok')->assertOk()->assertSee('Stok Masuk');
        $this->get('/resep')->assertOk()->assertSee('Siti Contoh');
        $this->get('/dashboard')->assertOk();
    }

    public function test_kasir_tidak_boleh_membuka_resep(): void
    {
        $this->actingAs($this->akun('kasir'))->get('/resep')->assertForbidden();
    }
}
