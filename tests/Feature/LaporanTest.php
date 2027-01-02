<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\MasterMedisSeeder;
use Database\Seeders\PoliSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $peran): User
    {
        return User::firstOrCreate(['username' => $peran], ['nama' => ucfirst($peran), 'password_hash' => 'rahasia123', 'peran' => $peran]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->akun('dokter');
        $this->seed([PoliSeeder::class, MasterMedisSeeder::class]);
        $hariIni = today('Asia/Jakarta')->toDateString();

        $pasien = DB::table('pasien')->insertGetId(['no_rm' => 'RM-000001', 'nama' => 'Siti Contoh', 'tgl_lahir' => '1990-04-12', 'jenis_kelamin' => 'P', 'alamat' => 'Jl. Melati 5']);
        $kunjungan = DB::table('kunjungan')->insertGetId(['id_pasien' => $pasien, 'id_jadwal' => DB::table('jadwal_dokter')->value('id_jadwal'), 'tgl_kunjungan' => $hariIni, 'nomor_antrean' => 1, 'status_antrean' => 'selesai']);
        DB::table('rekam_medis')->insert(['id_kunjungan' => $kunjungan, 'diagnosis' => 'Karies gigi']);
        $tagihan = DB::table('tagihan')->insertGetId(['id_kunjungan' => $kunjungan, 'total_tagihan' => 155000, 'status' => 'lunas', 'dibuat_pada' => now()]);
        DB::table('pembayaran')->insert(['id_tagihan' => $tagihan, 'id_kasir' => $this->akun('kasir')->id_pengguna, 'metode' => 'tunai', 'jumlah_bayar' => 155000, 'tgl_bayar' => now()]);

        $this->actingAs($this->akun('pimpinan'));
    }

    public function test_ringkasan_sesuai_data_tanpa_nama_pasien(): void
    {
        $this->get('/laporan')->assertOk()->assertSee('Rp155.000')->assertSee('Karies gigi')->assertDontSee('Siti Contoh');
        $this->get('/dashboard')->assertOk();
    }

    public function test_filter_tanggal(): void
    {
        $this->get('/laporan?dari=2020-01-01&sampai=2020-01-31')->assertOk()->assertSee('Rp0')->assertDontSee('Karies gigi');
        $this->get('/laporan?dari=2020-02-01&sampai=2020-01-01')->assertSessionHasErrors('sampai');
    }

    public function test_unduh_csv(): void
    {
        $isi = $this->get('/laporan/csv')->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xFF\xFE", $isi);
        $teks = mb_convert_encoding(substr($isi, 2), 'UTF-8', 'UTF-16LE');
        $this->assertStringContainsString("Pendapatan\t155000\n", $teks);
    }

    public function test_dokter_tidak_boleh_membuka_laporan(): void
    {
        $this->actingAs($this->akun('dokter'))->get('/laporan')->assertForbidden();
    }
}
