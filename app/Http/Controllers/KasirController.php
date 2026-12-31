<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KasirController extends Controller
{
    public function index()
    {
        $kunjungan = DB::table('kunjungan as k')
            ->join('pasien as p', 'p.id_pasien', '=', 'k.id_pasien')
            ->leftJoin('tagihan as t', 't.id_kunjungan', '=', 'k.id_kunjungan')
            ->where('k.status_antrean', 'selesai')
            ->orderByRaw("coalesce(t.status, 'belum_bayar') = 'belum_bayar' desc")
            ->orderByDesc('k.id_kunjungan')->limit(30)
            ->get(['k.id_kunjungan', 'k.tgl_kunjungan', 'p.nama', 'p.no_rm', 't.id_tagihan', 't.total_tagihan', 't.status']);

        return view('kasir.index', ['kunjungan' => $kunjungan]);
    }

    /** FR-15: total dihitung sistem dari tindakan dan obat. */
    public function buat(Request $request, int $id)
    {
        $idTagihan = DB::transaction(function () use ($request, $id) {
            $kunjungan = DB::table('kunjungan')->where('id_kunjungan', $id)->lockForUpdate()->first();

            if (! $kunjungan || $kunjungan->status_antrean !== 'selesai') {
                throw ValidationException::withMessages(['tagihan' => 'Pemeriksaan belum selesai.']);
            }

            if ($ada = DB::table('tagihan')->where('id_kunjungan', $id)->value('id_tagihan')) {
                return $ada;
            }

            $menunggu = DB::table('resep as rs')
                ->join('rekam_medis as r', 'r.id_rekam', '=', 'rs.id_rekam')
                ->where('r.id_kunjungan', $id)->where('rs.status', 'menunggu')->exists();

            if ($menunggu) {
                throw ValidationException::withMessages(['tagihan' => 'Obat belum diserahkan apotek.']);
            }

            $total = $this->rincian($id)->sum(fn ($r) => $r->jumlah * $r->harga);

            $idBaru = DB::table('tagihan')->insertGetId(
                ['id_kunjungan' => $id, 'total_tagihan' => $total, 'dibuat_pada' => now()],
                'id_tagihan'
            );
            $this->catat($request, 'buat_tagihan', 'tagihan', $idBaru);

            return $idBaru;
        });

        return redirect()->route('kasir.show', $idTagihan);
    }

    /** Rincian tagihan sekaligus bukti bayar (FR-17). */
    public function show(int $id)
    {
        $tagihan = DB::table('tagihan as t')
            ->join('kunjungan as k', 'k.id_kunjungan', '=', 't.id_kunjungan')
            ->join('pasien as p', 'p.id_pasien', '=', 'k.id_pasien')
            ->where('t.id_tagihan', $id)
            ->first(['t.*', 'k.tgl_kunjungan', 'p.nama', 'p.no_rm']);

        abort_if(! $tagihan, 404);

        return view('kasir.show', [
            'tagihan' => $tagihan,
            'rincian' => $this->rincian($tagihan->id_kunjungan),
            'bayar' => DB::table('pembayaran')->where('id_tagihan', $id)->first(),
        ]);
    }

    /** FR-16: catat pembayaran dan tandai lunas. */
    public function bayar(Request $request, int $id)
    {
        $data = $request->validate([
            'metode' => ['required', 'in:tunai,transfer,qris'],
            'jumlah_bayar' => ['required', 'integer', 'between:0,999999999'],
        ]);

        DB::transaction(function () use ($data, $request, $id) {
            $tagihan = DB::table('tagihan')->where('id_tagihan', $id)->lockForUpdate()->first();

            if (! $tagihan || $tagihan->status !== 'belum_bayar') {
                throw ValidationException::withMessages(['bayar' => 'Tagihan sudah dibayar atau tidak ditemukan.']);
            }

            $total = (int) round($tagihan->total_tagihan);

            if ($data['jumlah_bayar'] < $total) {
                throw ValidationException::withMessages(['bayar' => 'Uang yang dibayar kurang.']);
            }

            if ($data['metode'] !== 'tunai' && (int) $data['jumlah_bayar'] !== $total) {
                throw ValidationException::withMessages(['bayar' => 'Non-tunai harus sama persis dengan total.']);
            }

            DB::table('pembayaran')->insert($data + [
                'id_tagihan' => $id, 'id_kasir' => $request->user()->id_pengguna, 'tgl_bayar' => now(),
            ]);
            DB::table('tagihan')->where('id_tagihan', $id)->update(['status' => 'lunas']);
            $this->catat($request, 'pembayaran', 'tagihan', $id);
        });

        return redirect()->route('kasir.show', $id)->with('sukses', 'Pembayaran tersimpan. Tagihan lunas.');
    }

    private function rincian(int $idKunjungan)
    {
        $tindakan = DB::table('rekam_medis as r')
            ->join('tindakan_medis as tm', 'tm.id_rekam', '=', 'r.id_rekam')
            ->join('tindakan as t', 't.id_tindakan', '=', 'tm.id_tindakan')
            ->where('r.id_kunjungan', $idKunjungan)
            ->get(['t.nama_tindakan as nama', 'tm.jumlah', 'tm.biaya_satuan as harga']);

        $obat = DB::table('rekam_medis as r')
            ->join('resep as rs', 'rs.id_rekam', '=', 'r.id_rekam')
            ->join('detail_resep as d', 'd.id_resep', '=', 'rs.id_resep')
            ->join('obat as o', 'o.id_obat', '=', 'd.id_obat')
            ->where('r.id_kunjungan', $idKunjungan)->where('rs.status', '!=', 'batal')
            ->get(['o.nama_obat as nama', 'd.jumlah', 'd.harga_satuan as harga']);

        return $tindakan->concat($obat);
    }

    private function catat(Request $request, string $aksi, string $tabel, int $id): void
    {
        DB::table('log_aktivitas')->insert([
            'id_pengguna' => $request->user()->id_pengguna, 'aksi' => $aksi,
            'nama_tabel' => $tabel, 'id_data' => $id, 'waktu' => now(),
        ]);
    }
}
