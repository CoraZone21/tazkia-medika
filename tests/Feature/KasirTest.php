<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\MasterMedisSeeder;
use Database\Seeders\PoliSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KasirTest extends TestCase
{
    use RefreshDatabase;

    private int $kunjungan;

    private int $resep;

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
        $this->kunjungan = DB::table('kunjungan')->insertGetId(['id_pasien' => $pasien, 'id_jadwal' => DB::table('jadwal_dokter')->value('id_jadwal'), 'tgl_kunjungan' => '2027-01-01', 'nomor_antrean' => 1, 'status_antrean' => 'selesai']);
        $rekam = DB::table('rekam_medis')->insertGetId(['id_kunjungan' => $this->kunjungan, 'diagnosis' => 'Karies']);
        DB::table('tindakan_medis')->insert(['id_rekam' => $rekam, 'id_tindakan' => DB::table('tindakan')->value('id_tindakan'), 'jumlah' => 1, 'biaya_satuan' => 150000]);
        $this->resep = DB::table('resep')->insertGetId(['id_rekam' => $rekam, 'tgl_resep' => now(), 'status' => 'diserahkan']);
        DB::table('detail_resep')->insert(['id_resep' => $this->resep, 'id_obat' => DB::table('obat')->value('id_obat'), 'dosis' => '3x1', 'jumlah' => 10, 'harga_satuan' => 500]);

        $this->actingAs($this->akun('kasir'));
    }

    private function buat(): int
    {
        $this->post("/kasir/kunjungan/{$this->kunjungan}")->assertSessionHasNoErrors();

        return (int) DB::table('tagihan')->value('id_tagihan');
    }

    public function test_total_dihitung_otomatis_dan_bisa_dilunasi(): void
    {
        $id = $this->buat();
        $this->assertDatabaseHas('tagihan', ['total_tagihan' => 155000, 'status' => 'belum_bayar']);

        $this->post("/kasir/tagihan/{$id}", ['metode' => 'tunai', 'jumlah_bayar' => 200000])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tagihan', ['status' => 'lunas']);
        $this->get("/kasir/tagihan/{$id}")->assertOk()->assertSee('Rp45.000');
        $this->get('/kasir')->assertOk()->assertSee('Lunas');
    }

    public function test_uang_kurang_ditolak(): void
    {
        $id = $this->buat();
        $this->post("/kasir/tagihan/{$id}", ['metode' => 'tunai', 'jumlah_bayar' => 100000])->assertSessionHasErrors('bayar');
        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_tagihan_ditolak_bila_obat_belum_diserahkan(): void
    {
        DB::table('resep')->where('id_resep', $this->resep)->update(['status' => 'menunggu']);
        $this->post("/kasir/kunjungan/{$this->kunjungan}")->assertSessionHasErrors('tagihan');
        $this->assertDatabaseCount('tagihan', 0);
    }

    public function test_apoteker_tidak_boleh_membuka_kasir(): void
    {
        $this->actingAs($this->akun('apoteker'))->get('/kasir')->assertForbidden();
    }
}
