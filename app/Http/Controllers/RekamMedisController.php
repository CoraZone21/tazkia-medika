<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RekamMedisController extends Controller
{
    public function show(Request $request, int $id)
    {
        $kunjungan = $this->kunjungan($request, $id);

        $riwayat = DB::table('rekam_medis as r')
            ->join('kunjungan as k', 'k.id_kunjungan', '=', 'r.id_kunjungan')
            ->where('k.id_pasien', $kunjungan->id_pasien)
            ->where('k.status_antrean', 'selesai')
            ->where('k.id_kunjungan', '!=', $id)
            ->orderByDesc('k.tgl_kunjungan')->orderByDesc('k.id_kunjungan')
            ->get(['r.id_rekam', 'r.diagnosis', 'k.tgl_kunjungan']);

        $rekam = DB::table('rekam_medis')->where('id_kunjungan', $id)->first();
        $ids = $riwayat->pluck('id_rekam')->push($rekam->id_rekam ?? 0);

        return view('rekam.show', [
            'kunjungan' => $kunjungan,
            'rekam' => $rekam,
            'riwayat' => $riwayat,
            'tindakanPer' => DB::table('tindakan_medis as tm')
                ->join('tindakan as t', 't.id_tindakan', '=', 'tm.id_tindakan')
                ->whereIn('tm.id_rekam', $ids)
                ->get(['tm.id_rekam', 'tm.jumlah', 't.nama_tindakan'])->groupBy('id_rekam'),
            'obatPer' => DB::table('resep as rs')
                ->join('detail_resep as d', 'd.id_resep', '=', 'rs.id_resep')
                ->join('obat as o', 'o.id_obat', '=', 'd.id_obat')
                ->whereIn('rs.id_rekam', $ids)
                ->get(['rs.id_rekam', 'o.nama_obat', 'd.dosis', 'd.jumlah'])->groupBy('id_rekam'),
            'daftarTindakan' => DB::table('tindakan')->where('aktif', true)->orderBy('nama_tindakan')->get(),
            'daftarObat' => DB::table('obat')->where('aktif', true)->orderBy('nama_obat')->get(),
        ]);
    }

    /** FR-06: tanda vital dan anamnesis oleh perawat. */
    public function vital(Request $request, int $id)
    {
        $this->kunjungan($request, $id);

        $data = $request->validate([
            'sistolik' => ['required', 'integer', 'between:50,300'],
            'diastolik' => ['required', 'integer', 'between:30,200', 'lt:sistolik'],
            'suhu' => ['required', 'numeric', 'between:30,45'],
            'nadi_per_menit' => ['required', 'integer', 'between:20,250'],
            'laju_napas' => ['required', 'integer', 'between:5,80'],
            'anamnesis' => ['required', 'string', 'max:2000'],
        ]);

        $tersimpan = DB::transaction(function () use ($data, $request, $id) {
            $status = DB::table('kunjungan')->where('id_kunjungan', $id)->lockForUpdate()->value('status_antrean');

            if ($status === 'selesai') {
                return false;
            }

            DB::table('rekam_medis')->updateOrInsert(
                ['id_kunjungan' => $id],
                $data + ['id_perawat' => $request->user()->id_pengguna]
            );
            DB::table('kunjungan')->where('id_kunjungan', $id)->update(['status_antrean' => 'diperiksa']);
            $this->catat($request, 'isi_tanda_vital', $id);

            return true;
        });

        return $tersimpan
            ? redirect()->route('antrean.index')->with('sukses', 'Tanda vital tersimpan. Pasien siap diperiksa dokter.')
            : back()->withErrors(['status' => 'Kunjungan sudah selesai.']);
    }

    /** FR-09 dan FR-10: diagnosis, tindakan, dan resep oleh dokter. */
    public function periksa(Request $request, int $id)
    {
        $this->kunjungan($request, $id);

        $data = $request->validate([
            'diagnosis' => ['required', 'string', 'max:255'],
            'tindakan' => ['array'],
            'tindakan.*' => ['nullable', 'integer', 'between:0,99'],
            'resep' => ['array', 'max:5'],
            'resep.*.id_obat' => ['nullable', 'integer', 'exists:obat,id_obat', 'distinct'],
            'resep.*.dosis' => ['nullable', 'required_with:resep.*.id_obat', 'string', 'max:100'],
            'resep.*.jumlah' => ['nullable', 'required_with:resep.*.id_obat', 'integer', 'between:1,1000'],
        ], [
            'resep.*.id_obat.distinct' => 'Obat yang sama dipilih dua kali.',
            'resep.*.dosis.required_with' => 'Dosis wajib diisi untuk obat yang dipilih.',
            'resep.*.jumlah.required_with' => 'Jumlah wajib diisi untuk obat yang dipilih.',
        ]);

        $tersimpan = DB::transaction(function () use ($data, $request, $id) {
            $status = DB::table('kunjungan')->where('id_kunjungan', $id)->lockForUpdate()->value('status_antrean');

            if ($status !== 'diperiksa') {
                return false;
            }

            DB::table('rekam_medis')->updateOrInsert(['id_kunjungan' => $id], ['diagnosis' => $data['diagnosis']]);
            $idRekam = DB::table('rekam_medis')->where('id_kunjungan', $id)->value('id_rekam');

            $jumlah = array_filter($data['tindakan'] ?? []);
            foreach (DB::table('tindakan')->where('aktif', true)->whereIn('id_tindakan', array_keys($jumlah))->get() as $t) {
                DB::table('tindakan_medis')->insert([
                    'id_rekam' => $idRekam, 'id_tindakan' => $t->id_tindakan,
                    'jumlah' => $jumlah[$t->id_tindakan], 'biaya_satuan' => $t->tarif,
                ]);
            }

            $obat = array_filter($data['resep'] ?? [], fn ($baris) => ! empty($baris['id_obat']));
            if ($obat) {
                $idResep = DB::table('resep')->insertGetId(['id_rekam' => $idRekam, 'tgl_resep' => now()]);

                foreach ($obat as $baris) {
                    DB::table('detail_resep')->insert([
                        'id_resep' => $idResep, 'id_obat' => $baris['id_obat'],
                        'dosis' => $baris['dosis'], 'jumlah' => $baris['jumlah'],
                        'harga_satuan' => DB::table('obat')->where('id_obat', $baris['id_obat'])->value('harga'),
                    ]);
                }
            }

            DB::table('kunjungan')->where('id_kunjungan', $id)->update(['status_antrean' => 'selesai']);
            $this->catat($request, 'periksa_pasien', $id);

            return true;
        });

        return $tersimpan
            ? redirect()->route('antrean.index')->with('sukses', 'Pemeriksaan selesai dan tersimpan.')
            : back()->withInput()->withErrors(['status' => 'Pasien belum dipanggil perawat atau pemeriksaan sudah selesai.']);
    }

    private function kunjungan(Request $request, int $id): object
    {
        $k = DB::table('kunjungan as k')
            ->join('pasien as p', 'p.id_pasien', '=', 'k.id_pasien')
            ->join('jadwal_dokter as j', 'j.id_jadwal', '=', 'k.id_jadwal')
            ->join('poli', 'poli.id_poli', '=', 'j.id_poli')
            ->where('k.id_kunjungan', $id)
            ->first(['k.*', 'p.nama', 'p.no_rm', 'p.tgl_lahir', 'j.id_dokter', 'poli.nama_poli']);

        abort_if(! $k, 404);
        // Dokter hanya membuka pasien pada jadwalnya sendiri.
        abort_if($request->user()->peran === 'dokter' && (int) $k->id_dokter !== (int) $request->user()->id_pengguna, 403);

        return $k;
    }

    private function catat(Request $request, string $aksi, int $id): void
    {
        DB::table('log_aktivitas')->insert([
            'id_pengguna' => $request->user()->id_pengguna, 'aksi' => $aksi,
            'nama_tabel' => 'rekam_medis', 'id_data' => $id, 'waktu' => now(),
        ]);
    }
}
