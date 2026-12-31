<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $peran = 'admin'): User
    {
        return User::create(['nama' => 'Uji', 'username' => 'uji', 'password_hash' => 'rahasia123', 'peran' => $peran]);
    }

    public function test_login_benar(): void
    {
        $this->akun();
        $this->post('/login', ['username' => 'uji', 'password' => 'rahasia123'])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_login_salah(): void
    {
        $this->akun();
        $this->post('/login', ['username' => 'uji', 'password' => 'salah'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_laporan_ditolak_untuk_kasir(): void
    {
        $this->actingAs($this->akun('kasir'))->get('/laporan')->assertForbidden();
    }
}
