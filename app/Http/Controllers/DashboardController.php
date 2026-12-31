<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /** Menu tiap peran, mengikuti matriks hak akses P5. */
    private const MENU = [
        'admin' => ['Data Pasien', 'Antrean', 'Jadwal Dokter', 'Kelola Akun', 'Data Master'],
        'perawat' => ['Antrean', 'Tanda Vital', 'Anamnesis'],
        'dokter' => ['Riwayat Kunjungan', 'Diagnosis', 'Tindakan', 'Resep'],
        'apoteker' => ['Resep Masuk', 'Penyerahan Obat', 'Stok Obat'],
        'kasir' => ['Tagihan', 'Pembayaran', 'Bukti Bayar'],
        'pimpinan' => ['Ringkasan', 'Laporan'],
    ];

    public function index()
    {
        $peran = auth()->user()->peran;

        return view('dashboard', [
            'menu' => self::MENU[$peran],
            'akun' => $peran === 'admin' ? User::orderBy('id_pengguna')->get() : null,
            'log' => $peran === 'pimpinan'
                ? DB::table('log_aktivitas')
                    ->join('pengguna', 'pengguna.id_pengguna', '=', 'log_aktivitas.id_pengguna')
                    ->orderByDesc('id_log')->limit(10)
                    ->get(['pengguna.nama', 'aksi', 'waktu'])
                : null,
        ]);
    }
}
