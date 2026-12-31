<?php

namespace App\Http\Controllers;

use App\Models\JadwalDokter;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** FR-24: tambah, ubah, dan nonaktifkan akun. Akun tidak pernah dihapus. */
class AkunController extends Controller
{
    private const PERAN = ['admin', 'perawat', 'dokter', 'apoteker', 'kasir', 'pimpinan'];

    public function index(Request $request)
    {
        return view('akun.index', [
            'akun' => User::orderBy('id_pengguna')->get(),
            'ubah' => $request->query('ubah') ? User::findOrFail($request->query('ubah')) : null,
            'daftarPeran' => self::PERAN,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->aturan() + [
            'username' => ['required', 'string', 'alpha_dash', 'max:50', 'unique:pengguna,username'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $akun = User::create([
            'nama' => $data['nama'], 'username' => $data['username'],
            'password_hash' => $data['password'], 'peran' => $data['peran'], 'aktif' => true,
        ]);
        $this->catat($request, 'tambah_akun', $akun->id_pengguna);

        return redirect()->route('akun.index')->with('sukses', "Akun {$akun->username} berhasil dibuat.");
    }

    public function update(Request $request, int $id)
    {
        $akun = User::findOrFail($id);
        $data = $request->validate($this->aturan() + [
            'password' => ['nullable', 'string', 'min:8'],
            'aktif' => ['required', 'boolean'],
        ]);
        $aktif = (bool) $data['aktif'];

        if ($akun->is($request->user()) && (! $aktif || $data['peran'] !== $akun->peran)) {
            return back()->withErrors(['peran' => 'Tidak bisa menonaktifkan atau mengubah peran akun sendiri.']);
        }

        $punyaJadwal = JadwalDokter::where('id_dokter', $id)->where('aktif', true)->exists();
        if ($punyaJadwal && (! $aktif || $data['peran'] !== 'dokter')) {
            return back()->withErrors(['peran' => 'Nonaktifkan dulu jadwal praktik dokter ini.']);
        }

        $akun->fill(['nama' => $data['nama'], 'peran' => $data['peran'], 'aktif' => $aktif]);
        if (! empty($data['password'])) {
            $akun->password_hash = $data['password'];
        }
        $akun->save();
        $this->catat($request, 'ubah_akun', $id);

        return redirect()->route('akun.index')->with('sukses', "Akun {$akun->username} diperbarui.");
    }

    private function aturan(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'peran' => ['required', Rule::in(self::PERAN)],
        ];
    }

    private function catat(Request $request, string $aksi, int $id): void
    {
        DB::table('log_aktivitas')->insert([
            'id_pengguna' => $request->user()->id_pengguna, 'aksi' => $aksi,
            'nama_tabel' => 'pengguna', 'id_data' => $id, 'waktu' => now(),
        ]);
    }
}
