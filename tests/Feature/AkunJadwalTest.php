<?php

namespace Tests\Feature;

use App\Models\JadwalDokter;
use App\Models\User;
use Database\Seeders\PoliSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkunJadwalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $dokter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->akun('admin');
        $this->dokter = $this->akun('dokter');
        $this->seed(PoliSeeder::class);
    }

    private function akun(string $nama): User
    {
        return User::create(['nama' => ucfirst($nama), 'username' => $nama, 'password_hash' => 'rahasia123', 'peran' => $nama]);
    }

    public function test_admin_membuat_dan_menonaktifkan_akun(): void
    {
        $this->actingAs($this->admin)->post('/akun', ['nama' => 'Kasir Dua', 'username' => 'kasir2', 'peran' => 'kasir', 'password' => 'rahasia123'])
            ->assertRedirect('/akun');
        $baru = User::where('username', 'kasir2')->firstOrFail();
        $this->assertNotSame('rahasia123', $baru->password_hash);

        $this->put("/akun/{$baru->id_pengguna}", ['nama' => 'Kasir Dua', 'peran' => 'kasir', 'aktif' => 0])->assertRedirect('/akun');
        $this->actingAs($baru->fresh())->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_akun_sendiri_dan_dokter_berjadwal_dilindungi(): void
    {
        $this->actingAs($this->admin)->put("/akun/{$this->admin->id_pengguna}", ['nama' => 'Admin', 'peran' => 'admin', 'aktif' => 0])
            ->assertSessionHasErrors('peran');
        $this->put("/akun/{$this->dokter->id_pengguna}", ['nama' => 'Dokter', 'peran' => 'dokter', 'aktif' => 0])
            ->assertSessionHasErrors('peran');
        $this->assertTrue($this->dokter->fresh()->aktif);
    }

    public function test_jadwal_bentrok_ditolak(): void
    {
        $dua = User::create(['nama' => 'Dokter Dua', 'username' => 'dokter2', 'password_hash' => 'rahasia123', 'peran' => 'dokter']);
        $data = ['id_dokter' => $dua->id_pengguna, 'id_poli' => 1, 'hari' => 'senin', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00'];

        $this->actingAs($this->admin)->post('/jadwal', $data)->assertRedirect('/jadwal');
        $this->post('/jadwal', ['jam_mulai' => '09:00', 'jam_selesai' => '11:00'] + $data)->assertSessionHasErrors('jam_mulai');
        $this->post('/jadwal', ['jam_mulai' => '10:00', 'jam_selesai' => '12:00'] + $data)->assertRedirect('/jadwal');
    }

    public function test_ubah_jam_dan_nonaktifkan_jadwal(): void
    {
        $j = JadwalDokter::where('hari', 'senin')->orderBy('jam_mulai')->first();
        $this->actingAs($this->admin)->put("/jadwal/{$j->id_jadwal}", ['jam_mulai' => '07:00', 'jam_selesai' => '11:00'])->assertRedirect('/jadwal');
        $this->post("/jadwal/{$j->id_jadwal}/status")->assertRedirect('/jadwal');
        $this->assertFalse((bool) $j->fresh()->aktif);
        $this->get('/jadwal')->assertOk()->assertSee('07:00');
        $this->get('/akun?ubah='.$this->dokter->id_pengguna)->assertOk();
    }

    public function test_selain_admin_ditolak(): void
    {
        $this->actingAs($this->dokter)->get('/akun')->assertForbidden();
        $this->get('/jadwal')->assertForbidden();
    }
}
