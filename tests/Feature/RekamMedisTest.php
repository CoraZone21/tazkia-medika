<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\MasterMedisSeeder;
use Database\Seeders\PoliSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RekamMedisTest extends TestCase
{
    use RefreshDatabase;

    private int $kunjungan;

    private array $vital = ['sistolik' => 120, 'diastolik' => 80, 'suhu' => 36.8, 'nadi_per_menit' => 80, 'laju_napas' => 18, 'anamnesis' => 'Demam dua hari'];

    private function akun(string $peran): User
    {
        return User::firstOrCreate(['username' => $peran], ['nama' => ucfirst($peran), 'password_hash' => 'rahasia123', 'peran' => $peran]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->akun('dokter');
        $this->seed([PoliSeeder::class, MasterMedisSeeder::class]);

        $pasien = DB::table('pasien')->insertGetId(['no_rm' => 'RM-000001', 'nama' => 'Siti Contoh', 'tgl_lahir' => '1990-04-12', 'jenis_kelamin' => 'P', 'alamat' => 'Jl. Melati 5']);
        $this->kunjungan = DB::table('kunjungan')->insertGetId(['id_pasien' => $pasien, 'id_jadwal' => DB::table('jadwal_dokter')->value('id_jadwal'), 'tgl_kunjungan' => '2027-01-01', 'nomor_antrean' => 1]);
    }

    private function resep(): array
    {
        $obat = DB::table('obat')->value('id_obat');

        return ['diagnosis' => 'ISPA', 'tindakan' => [DB::table('tindakan')->value('id_tindakan') => 1], 'resep' => [['id_obat' => $obat, 'dosis' => '3x1', 'jumlah' => 10], ['id_obat' => '', 'dosis' => '', 'jumlah' => '']]];
    }

    public function test_alur_perawat_lalu_dokter(): void
    {
        $this->actingAs($this->akun('perawat'))->post("/rekam/{$this->kunjungan}/vital", $this->vital)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('kunjungan', ['status_antrean' => 'diperiksa']);

        $this->actingAs($this->akun('dokter'))->get("/rekam/{$this->kunjungan}")->assertOk()->assertSee('Demam dua hari');
        $this->post("/rekam/{$this->kunjungan}/periksa", $this->resep())->assertSessionHasNoErrors();

        $this->assertDatabaseHas('kunjungan', ['status_antrean' => 'selesai']);
        $this->assertDatabaseHas('rekam_medis', ['diagnosis' => 'ISPA', 'sistolik' => 120]);
        $this->assertDatabaseCount('tindakan_medis', 1);
        $this->assertDatabaseCount('detail_resep', 1);
        $this->get("/rekam/{$this->kunjungan}")->assertOk()->assertSee('ISPA');
    }

    public function test_dokter_tidak_bisa_memeriksa_sebelum_perawat(): void
    {
        $this->actingAs($this->akun('dokter'))->post("/rekam/{$this->kunjungan}/periksa", $this->resep())->assertSessionHasErrors('status');
        $this->assertDatabaseCount('rekam_medis', 0);
    }

    public function test_admin_tidak_boleh_membuka_rekam_medis(): void
    {
        $this->actingAs($this->akun('admin'))->get("/rekam/{$this->kunjungan}")->assertForbidden();
    }
}
