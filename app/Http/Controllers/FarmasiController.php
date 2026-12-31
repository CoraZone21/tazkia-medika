<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FarmasiController extends Controller
{
    /** Batas "mendekati kedaluwarsa" dalam hari (asumsi). */
    private const HARI_PERINGATAN = 30;

    /** FR-11: resep dari dokter muncul otomatis. */
    public function resep()
    {
        $resep = DB::table('resep as rs')
            ->join('rekam_medis as r', 'r.id_rekam', '=', 'rs.id_rekam')
            ->join('kunjungan as k', 'k.id_kunjungan', '=', 'r.id_kunjungan')
            ->join('pasien as p', 'p.id_pasien', '=', 'k.id_pasien')
            ->orderByRaw("rs.status = 'menunggu' desc")->orderByDesc('rs.id_resep')->limit(30)
            ->get(['rs.id_resep', 'rs.status', 'rs.tgl_resep', 'p.nama', 'p.no_rm']);

        $detail = DB::table('detail_resep as d')
            ->join('obat as o', 'o.id_obat', '=', 'd.id_obat')
            ->whereIn('d.id_resep', $resep->pluck('id_resep'))
            ->get(['d.id_resep', 'o.nama_obat', 'o.satuan', 'd.dosis', 'd.jumlah'])->groupBy('id_resep');

        return view('farmasi.resep', ['resep' => $resep, 'detail' => $detail]);
    }

    /** FR-12: stok berkurang saat obat diserahkan, dari batch terdekat kedaluwarsa (FEFO). */
    public function serah(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $resep = DB::table('resep')->where('id_resep', $id)->lockForUpdate()->first();

            if (! $resep || $resep->status !== 'menunggu') {
                throw ValidationException::withMessages(['resep' => 'Resep sudah diproses atau tidak ditemukan.']);
            }

            foreach (DB::table('detail_resep')->where('id_resep', $id)->orderBy('id_obat')->get() as $d) {
                $kurang = $d->jumlah;
                $batch = DB::table('stok_masuk')
                    ->where('id_obat', $d->id_obat)->where('jumlah_sisa', '>', 0)
                    ->where('tgl_kedaluwarsa', '>', AntreanController::tanggal())
                    ->orderBy('tgl_kedaluwarsa')->lockForUpdate()->get();

                foreach ($batch as $b) {
                    $ambil = min($kurang, $b->jumlah_sisa);
                    DB::table('stok_masuk')->where('id_stok', $b->id_stok)->decrement('jumlah_sisa', $ambil);
                    $kurang -= $ambil;

                    if ($kurang === 0) {
                        break;
                    }
                }

                if ($kurang > 0) {
                    // Exception membatalkan seluruh transaksi (NFR-11).
                    $nama = DB::table('obat')->where('id_obat', $d->id_obat)->value('nama_obat');
                    throw ValidationException::withMessages(['resep' => "Stok {$nama} tidak cukup, kurang {$kurang}."]);
                }
            }

            DB::table('resep')->where('id_resep', $id)->update([
                'status' => 'diserahkan', 'id_apoteker' => $request->user()->id_pengguna, 'waktu_diserahkan' => now(),
            ]);
            $this->catat($request, 'serah_obat', 'resep', $id);
        });

        return redirect()->route('resep.index')->with('sukses', 'Obat diserahkan dan stok diperbarui.');
    }

    /** FR-14: daftar stok beserta peringatan. */
    public function stok()
    {
        $hariIni = AntreanController::tanggal();
        $batas = date('Y-m-d', strtotime($hariIni.' +'.self::HARI_PERINGATAN.' days'));

        $tersedia = DB::table('stok_masuk')->where('tgl_kedaluwarsa', '>', $hariIni)
            ->groupBy('id_obat')->selectRaw('id_obat, SUM(jumlah_sisa) as total')->pluck('total', 'id_obat');

        return view('farmasi.stok', [
            'obat' => DB::table('obat')->where('aktif', true)->orderBy('nama_obat')->get(),
            'tersedia' => $tersedia,
            'hampir' => DB::table('stok_masuk as s')->join('obat as o', 'o.id_obat', '=', 's.id_obat')
                ->where('s.jumlah_sisa', '>', 0)->where('s.tgl_kedaluwarsa', '<=', $batas)
                ->orderBy('s.tgl_kedaluwarsa')->get(['o.nama_obat', 's.jumlah_sisa', 's.tgl_kedaluwarsa']),
            'hariIni' => $hariIni,
        ]);
    }

    /** FR-13: catat stok masuk. */
    public function masuk(Request $request)
    {
        $data = $request->validate([
            'id_obat' => ['required', 'exists:obat,id_obat'],
            'jumlah' => ['required', 'integer', 'between:1,100000'],
            'tgl_kedaluwarsa' => ['required', 'date', 'after:'.AntreanController::tanggal()],
        ]);

        DB::transaction(function () use ($data, $request) {
            $id = DB::table('stok_masuk')->insertGetId($data + [
                'id_apoteker' => $request->user()->id_pengguna,
                'tgl_masuk' => AntreanController::tanggal(),
                'jumlah_sisa' => $data['jumlah'],
            ], 'id_stok');
            $this->catat($request, 'stok_masuk', 'stok_masuk', $id);
        });

        return redirect()->route('stok.index')->with('sukses', 'Stok masuk tercatat.');
    }

    private function catat(Request $request, string $aksi, string $tabel, int $id): void
    {
        DB::table('log_aktivitas')->insert([
            'id_pengguna' => $request->user()->id_pengguna, 'aksi' => $aksi,
            'nama_tabel' => $tabel, 'id_data' => $id, 'waktu' => now(),
        ]);
    }
}
