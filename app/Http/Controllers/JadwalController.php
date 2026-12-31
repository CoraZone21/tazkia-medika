<?php

namespace App\Http\Controllers;

use App\Models\JadwalDokter;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * FR-04: jadwal praktik dokter. Jadwal tidak dihapus, dan dokter, poli, serta
 * harinya tidak diubah, supaya riwayat kunjungan tetap benar.
 */
class JadwalController extends Controller
{
    private const HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

    public function index(Request $request)
    {
        $jadwal = DB::table('jadwal_dokter as j')
            ->join('poli', 'poli.id_poli', '=', 'j.id_poli')
            ->join('pengguna as d', 'd.id_pengguna', '=', 'j.id_dokter')
            ->get(['j.*', 'poli.nama_poli', 'd.nama as dokter'])
            ->sortBy(fn ($j) => [array_search($j->hari, self::HARI), $j->jam_mulai]);

        return view('jadwal.index', [
            'jadwal' => $jadwal,
            'ubah' => $request->query('ubah') ? JadwalDokter::findOrFail($request->query('ubah')) : null,
            'dokter' => User::where('peran', 'dokter')->where('aktif', true)->orderBy('nama')->get(),
            'poli' => Poli::orderBy('nama_poli')->get(),
            'hari' => self::HARI,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_dokter' => ['required', Rule::exists('pengguna', 'id_pengguna')->where('peran', 'dokter')->where('aktif', true)],
            'id_poli' => ['required', 'exists:poli,id_poli'],
            'hari' => ['required', Rule::in(self::HARI)],
        ] + $this->aturanJam(), $this->pesan());

        if ($salah = $this->bentrok((int) $data['id_dokter'], $data['hari'], $data['jam_mulai'], $data['jam_selesai'])) {
            return back()->withInput()->withErrors(['jam_mulai' => $salah]);
        }

        $jadwal = JadwalDokter::create($data + ['aktif' => true]);
        $this->catat($request, 'tambah_jadwal', $jadwal->id_jadwal);

        return redirect()->route('jadwal.index')->with('sukses', 'Jadwal praktik ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $jadwal = JadwalDokter::findOrFail($id);
        $data = $request->validate($this->aturanJam(), $this->pesan());

        if ($salah = $this->bentrok($jadwal->id_dokter, $jadwal->hari, $data['jam_mulai'], $data['jam_selesai'], $id)) {
            return back()->withInput()->withErrors(['jam_mulai' => $salah]);
        }

        $jadwal->update($data);
        $this->catat($request, 'ubah_jadwal', $id);

        return redirect()->route('jadwal.index')->with('sukses', 'Jam praktik diperbarui.');
    }

    public function status(Request $request, int $id)
    {
        $jadwal = JadwalDokter::findOrFail($id);

        if (! $jadwal->aktif) {
            if (! User::whereKey($jadwal->id_dokter)->where('peran', 'dokter')->where('aktif', true)->exists()) {
                return back()->withErrors(['status' => 'Akun dokter ini tidak aktif.']);
            }
            if ($salah = $this->bentrok($jadwal->id_dokter, $jadwal->hari, $jadwal->jam_mulai, $jadwal->jam_selesai, $id)) {
                return back()->withErrors(['status' => $salah]);
            }
        }

        $jadwal->update(['aktif' => ! $jadwal->aktif]);
        $this->catat($request, 'ubah_status_jadwal', $id);

        return redirect()->route('jadwal.index')->with('sukses', 'Status jadwal diperbarui.');
    }

    private function aturanJam(): array
    {
        return [
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
        ];
    }

    private function pesan(): array
    {
        return ['jam_selesai.after' => 'Jam selesai harus sesudah jam mulai.'];
    }

    /** Satu dokter tidak boleh punya dua jadwal aktif yang waktunya bertabrakan. */
    private function bentrok(int $dokter, string $hari, string $mulai, string $selesai, ?int $kecuali = null): ?string
    {
        [$mulai, $selesai] = [substr($mulai, 0, 5), substr($selesai, 0, 5)];

        $lain = JadwalDokter::where('id_dokter', $dokter)->where('hari', $hari)->get()
            ->where('id_jadwal', '!=', $kecuali);

        foreach ($lain as $j) {
            $sama = substr($j->jam_mulai, 0, 5) === $mulai;
            if ($sama && ! $j->aktif) {
                return 'Jadwal dengan jam mulai itu sudah ada tetapi nonaktif. Aktifkan saja.';
            }
            if ($j->aktif && substr($j->jam_mulai, 0, 5) < $selesai && substr($j->jam_selesai, 0, 5) > $mulai) {
                return 'Waktunya bentrok dengan jadwal lain milik dokter ini.';
            }
        }

        return null;
    }

    private function catat(Request $request, string $aksi, int $id): void
    {
        DB::table('log_aktivitas')->insert([
            'id_pengguna' => $request->user()->id_pengguna, 'aksi' => $aksi,
            'nama_tabel' => 'jadwal_dokter', 'id_data' => $id, 'waktu' => now(),
        ]);
    }
}
