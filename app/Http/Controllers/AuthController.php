<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function form()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($data + ['aktif' => true])) {
            return back()->withErrors(['username' => 'Username atau kata sandi salah.'])->onlyInput('username');
        }

        $request->session()->regenerate();
        $this->catat('login');

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        $this->catat('logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function catat(string $aksi): void
    {
        DB::table('log_aktivitas')->insert(['id_pengguna' => Auth::id(), 'aksi' => $aksi, 'waktu' => now()]);
    }
}
