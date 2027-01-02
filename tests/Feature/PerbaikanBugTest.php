<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerbaikanBugTest extends TestCase
{
    use RefreshDatabase;

    private function masuk(string $peran): void
    {
        $this->actingAs(User::create(['nama' => 'Uji', 'username' => $peran, 'password_hash' => 'rahasia123', 'peran' => $peran]));
    }

    public function test_bug01_nominal_bertitik_ditolak_dengan_pesan_indonesia(): void
    {
        $this->masuk('kasir');
        $this->post('/kasir/tagihan/1', ['metode' => 'tunai', 'jumlah_bayar' => '55.000'])
            ->assertSessionHasErrors(['jumlah_bayar' => 'Jumlah dibayar diisi angka saja tanpa titik, contoh 55000.']);
    }

    public function test_bug01_kata_sandi_pendek_ditolak_dengan_pesan_indonesia(): void
    {
        $this->masuk('admin');
        $this->post('/akun', ['nama' => 'Uji', 'username' => 'uji7', 'peran' => 'kasir', 'password' => 'abc1234'])
            ->assertSessionHasErrors(['password' => 'Kata sandi minimal 8 karakter.']);
    }

    public function test_bug04_waktu_log_memakai_wib(): void
    {
        $this->travelTo('2027-01-01 14:07:00 UTC');
        $this->masuk('admin');
        $this->post('/logout');

        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'logout', 'waktu' => '2027-01-01 21:07:00']);
    }
}
