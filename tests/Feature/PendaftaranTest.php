<?php

namespace Tests\Feature;

use App\Http\Controllers\AntreanController;
use App\Models\Pasien;
use App\Models\User;
use Database\Seeders\PoliSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PendaftaranTest extends TestCase
{
    use RefreshDatabase;

    private array $data = ['nama' => 'Siti Contoh', 'nik' => '3216000000000001', 'tgl_lahir' => '1990-04-12', 'jenis_kelamin' => 'P', 'alamat' => 'Jl. Melati 5'];

    private function akun(string $peran): User
    {
        return User::firstOrCreate(['username' => $peran], ['nama' => ucfirst($peran), 'password_hash' => 'rahasia123', 'peran' => $peran]);
    }

    public function test_pasien_baru_dapat_nomor_rm(): void
    {
        $this->actingAs($this->akun('admin'))->post('/pasien', $this->data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pasien', ['nama' => 'Siti Contoh', 'no_rm' => 'RM-000001']);
    }

    public function test_nik_ganda_ditolak(): void
    {
        $this->actingAs($this->akun('admin'))->post('/pasien', $this->data);
        $this->post('/pasien', $this->data)->assertSessionHasErrors('nik');
        $this->assertSame(1, Pasien::count());
    }

    public function test_antrean_bernomor_urut_dan_tidak_ganda(): void
    {
        $this->akun('dokter');
        $this->seed(PoliSeeder::class);
        $this->actingAs($this->akun('admin'));
        $this->post('/pasien', $this->data);
        $this->post('/pasien', ['nama' => 'Budi Contoh', 'nik' => '3216000000000002'] + $this->data);

        $jadwal = AntreanController::jadwalHariIni()->first()->id_jadwal;
        [$siti, $budi] = Pasien::orderBy('id_pasien')->pluck('id_pasien')->all();

        $this->post('/antrean', ['id_pasien' => $siti, 'id_jadwal' => $jadwal])->assertSessionHasNoErrors();
        $this->post('/antrean', ['id_pasien' => $budi, 'id_jadwal' => $jadwal])->assertSessionHasNoErrors();
        $this->post('/antrean', ['id_pasien' => $siti, 'id_jadwal' => $jadwal])->assertSessionHasErrors('id_jadwal');

        $this->assertDatabaseHas('kunjungan', ['id_pasien' => $budi, 'nomor_antrean' => 2]);
        $this->assertDatabaseCount('kunjungan', 2);
        $this->get('/antrean')->assertOk()->assertSee('Budi Contoh');
    }

    public function test_kasir_tidak_boleh_membuka_data_pasien(): void
    {
        $this->actingAs($this->akun('kasir'))->get('/pasien')->assertForbidden();
    }

    public function test_halaman_admin_tampil(): void
    {
        $this->actingAs($this->akun('admin'));
        $this->get('/dashboard')->assertOk();
        $this->get('/pasien')->assertOk();
        $this->get('/pasien/baru')->assertOk();
    }
}
