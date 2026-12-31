<?php

namespace App\Http\Controllers;

use App\Models\Pasien;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PasienController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari'));

        $pasien = Pasien::query()
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('nama', 'like', "%{$cari}%")
                ->orWhere('nik', $cari)
                ->orWhere('no_rm', $cari)))
            ->orderByDesc('id_pasien')->limit(20)->get();

        return view('pasien.index', [
            'pasien' => $pasien,
            'cari' => $cari,
            'jadwal' => AntreanController::jadwalHariIni(),
        ]);
    }

    public function create()
    {
        return view('pasien.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'nik' => ['nullable', 'digits:16', 'unique:pasien,nik'],
            'tgl_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'alamat' => ['required', 'string', 'max:200'],
            'no_telepon' => ['nullable', 'string', 'max:15'],
        ], [
            'nik.unique' => 'NIK sudah terdaftar atas nama pasien lain.',
            'nik.digits' => 'NIK harus 16 angka.',
        ]);

        $pasien = DB::transaction(function () use ($data, $request) {
            $pasien = Pasien::create($data + ['no_rm' => Str::random(12)]);
            $pasien->update(['no_rm' => 'RM-'.str_pad((string) $pasien->id_pasien, 6, '0', STR_PAD_LEFT)]);
            DB::table('log_aktivitas')->insert([
                'id_pengguna' => $request->user()->id_pengguna, 'aksi' => 'daftar_pasien',
                'nama_tabel' => 'pasien', 'id_data' => $pasien->id_pasien, 'waktu' => now(),
            ]);

            return $pasien;
        });

        return redirect()->route('pasien.index', ['cari' => $pasien->no_rm])
            ->with('sukses', "Pasien {$pasien->nama} tersimpan dengan nomor {$pasien->no_rm}.");
    }
}
