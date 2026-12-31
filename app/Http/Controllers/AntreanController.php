<?php

namespace App\Http\Controllers;

use App\Models\Kunjungan;
use App\Models\Poli;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AntreanController extends Controller
{
    private const ZONA = 'Asia/Jakarta';

    /** Usulan P5: perawat memanggil pasien, dokter menyelesaikan. [status lama, status baru] */
    private const ALUR = ['perawat' => ['menunggu', 'diperiksa'], 'dokter' => ['diperiksa', 'selesai']];

    public static function tanggal(): string
    {
        return today(self::ZONA)->toDateString();
    }

    public static function jadwalHariIni()
    {
        $hari = ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'][now(self::ZONA)->dayOfWeek];

        return DB::table('jadwal_dokter as j')
            ->join('poli', 'poli.id_poli', '=', 'j.id_poli')
            ->join('pengguna as d', 'd.id_pengguna', '=', 'j.id_dokter')
            ->where('j.hari', $hari)->where('j.aktif', true)
            ->orderBy('j.jam_mulai')
            ->get(['j.id_jadwal', 'j.id_poli', 'j.jam_mulai', 'j.jam_selesai', 'poli.nama_poli', 'd.nama as dokter']);
    }

    public function index(Request $request)
    {
        $antrean = DB::table('kunjungan as k')
            ->join('pasien as p', 'p.id_pasien', '=', 'k.id_pasien')
            ->join('jadwal_dokter as j', 'j.id_jadwal', '=', 'k.id_jadwal')
            ->join('poli', 'poli.id_poli', '=', 'j.id_poli')
            ->where('k.tgl_kunjungan', self::tanggal())
            ->orderBy('poli.nama_poli')->orderBy('k.nomor_antrean')
            ->get(['k.id_kunjungan', 'k.nomor_antrean', 'k.status_antrean', 'p.nama', 'p.no_rm', 'poli.nama_poli']);

        return view('antrean.index', [
            'antrean' => $antrean,
            'alur' => self::ALUR[$request->user()->peran] ?? null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_pasien' => ['required', 'exists:pasien,id_pasien'],
            'id_jadwal' => ['required', 'integer'],
        ]);

        $jadwal = self::jadwalHariIni()->firstWhere('id_jadwal', (int) $data['id_jadwal']);

        if (! $jadwal) {
            return back()->withErrors(['id_jadwal' => 'Jadwal tidak tersedia hari ini.']);
        }

        $nomor = DB::transaction(function () use ($data, $jadwal, $request) {
            // Kunci baris poli supaya dua petugas tidak mendapat nomor yang sama.
            Poli::whereKey($jadwal->id_poli)->lockForUpdate()->first();

            $hariIni = Kunjungan::query()
                ->join('jadwal_dokter', 'jadwal_dokter.id_jadwal', '=', 'kunjungan.id_jadwal')
                ->where('jadwal_dokter.id_poli', $jadwal->id_poli)
                ->where('tgl_kunjungan', self::tanggal());

            if ((clone $hariIni)->where('id_pasien', $data['id_pasien'])->where('status_antrean', '!=', 'selesai')->exists()) {
                return null;
            }

            $nomor = (int) $hariIni->max('nomor_antrean') + 1;

            $kunjungan = Kunjungan::create([
                'id_pasien' => $data['id_pasien'], 'id_jadwal' => $jadwal->id_jadwal,
                'tgl_kunjungan' => self::tanggal(), 'nomor_antrean' => $nomor,
            ]);

            DB::table('log_aktivitas')->insert([
                'id_pengguna' => $request->user()->id_pengguna, 'aksi' => 'daftar_antrean',
                'nama_tabel' => 'kunjungan', 'id_data' => $kunjungan->id_kunjungan, 'waktu' => now(),
            ]);

            return $nomor;
        });

        if ($nomor === null) {
            return back()->withErrors(['id_jadwal' => 'Pasien ini masih punya antrean aktif di poli tersebut.']);
        }

        return redirect()->route('antrean.index')->with('sukses', "Antrean nomor {$nomor} di {$jadwal->nama_poli} berhasil dibuat.");
    }

    public function update(Request $request, int $id)
    {
        [$dari, $ke] = self::ALUR[$request->user()->peran];

        $berubah = Kunjungan::whereKey($id)->where('status_antrean', $dari)->update(['status_antrean' => $ke]);

        return $berubah
            ? back()->with('sukses', "Status antrean menjadi {$ke}.")
            : back()->withErrors(['status' => 'Status antrean sudah berubah. Muat ulang halaman.']);
    }
}
