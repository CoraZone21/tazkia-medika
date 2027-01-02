<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    private const ZONA = 'Asia/Jakarta';

    public function index(Request $request)
    {
        return view('laporan.index', $this->data($request));
    }

    /** FR-20: ekspor CSV yang dapat dibuka di Excel. PDF lewat tombol cetak. */
    public function csv(Request $request)
    {
        $d = $this->data($request);

        return response()->streamDownload(function () use ($d) {
            // Disusun di memori dulu, lalu dikirim sebagai UTF-16LE bertanda BOM dengan
            // pemisah tab: Excel memisahkannya per kolom tanpa bergantung pada setelan wilayah.
            $f = fopen('php://temp', 'w+');
            // Cegah teks diagnosis dibaca Excel sebagai rumus.
            $aman = fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'".$v : $v;
            $tulis = fn (array $baris) => fputcsv($f, array_map($aman, $baris), "\t", '"', '');

            $tulis(['Laporan TazkiaMedika', $d['dari'], $d['sampai']]);
            $tulis(['Total kunjungan', $d['totalKunjungan']]);
            $tulis(['Pendapatan', (int) $d['pendapatan']]);
            foreach ($d['perPoli'] as $p) {
                $tulis(['Kunjungan '.$p->nama_poli, $p->total]);
            }
            foreach ($d['diagnosis'] as $x) {
                $tulis(['Diagnosis '.$x->diagnosis, $x->total]);
            }
            foreach ($d['stok'] as $s) {
                $tulis(['Stok '.$s->nama_obat, (int) $s->sisa, $s->satuan]);
            }
            rewind($f);
            echo "\xFF\xFE".mb_convert_encoding(stream_get_contents($f), 'UTF-16LE', 'UTF-8');
            fclose($f);
        }, "laporan_{$d['dari']}_{$d['sampai']}.csv", ['Content-Type' => 'text/csv; charset=UTF-16LE']);
    }

    /** FR-18, FR-19, FR-21. Hanya angka ringkasan, tanpa identitas pasien. */
    private function data(Request $request): array
    {
        $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ], ['sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);

        $sampai = $request->query('sampai') ?: today(self::ZONA)->toDateString();
        $dari = $request->query('dari') ?: Carbon::parse($sampai)->subDays(29)->toDateString();

        $perPoli = DB::table('kunjungan as k')
            ->join('jadwal_dokter as j', 'j.id_jadwal', '=', 'k.id_jadwal')
            ->join('poli', 'poli.id_poli', '=', 'j.id_poli')
            ->whereBetween('k.tgl_kunjungan', [$dari, $sampai])
            ->groupBy('poli.nama_poli')->selectRaw('poli.nama_poli, count(*) as total')->get();

        // Waktu bayar disimpan dalam zona aplikasi, rentang dipilih dalam WIB.
        $zonaApp = config('app.timezone');
        $pendapatan = DB::table('pembayaran as b')
            ->join('tagihan as t', 't.id_tagihan', '=', 'b.id_tagihan')
            ->where('t.status', 'lunas')
            ->whereBetween('b.tgl_bayar', [
                Carbon::parse($dari, self::ZONA)->startOfDay()->setTimezone($zonaApp)->toDateTimeString(),
                Carbon::parse($sampai, self::ZONA)->endOfDay()->setTimezone($zonaApp)->toDateTimeString(),
            ])
            ->sum('t.total_tagihan');

        $diagnosis = DB::table('rekam_medis as r')
            ->join('kunjungan as k', 'k.id_kunjungan', '=', 'r.id_kunjungan')
            ->whereNotNull('r.diagnosis')->whereBetween('k.tgl_kunjungan', [$dari, $sampai])
            ->groupBy('r.diagnosis')->selectRaw('r.diagnosis, count(*) as total')
            ->orderByDesc('total')->limit(10)->get();

        $hariIni = today(self::ZONA)->toDateString();
        $sisa = DB::table('stok_masuk')->where('tgl_kedaluwarsa', '>', $hariIni)
            ->groupBy('id_obat')->selectRaw('id_obat, SUM(jumlah_sisa) as total')->pluck('total', 'id_obat');
        $stok = DB::table('obat')->where('aktif', true)->orderBy('nama_obat')->get()
            ->each(fn ($o) => $o->sisa = (int) ($sisa[$o->id_obat] ?? 0));

        return [
            'dari' => $dari, 'sampai' => $sampai, 'perPoli' => $perPoli,
            'totalKunjungan' => (int) $perPoli->sum('total'), 'pendapatan' => $pendapatan,
            'diagnosis' => $diagnosis, 'stok' => $stok,
        ];
    }
}
