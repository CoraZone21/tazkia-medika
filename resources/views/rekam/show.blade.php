@extends('layout')

@section('isi')
    @php($peran = auth()->user()->peran)
    <h2>{{ $kunjungan->nama }} <small>({{ $kunjungan->no_rm }})</small></h2>
    <p>{{ $kunjungan->nama_poli }}, antrean {{ $kunjungan->nomor_antrean }}. Lahir {{ $kunjungan->tgl_lahir }}. Status: {{ $kunjungan->status_antrean }}.</p>

    @if ($peran === 'perawat' && $kunjungan->status_antrean !== 'selesai')
        <form method="post" action="{{ route('rekam.vital', $kunjungan->id_kunjungan) }}" style="max-width:480px">
            @csrf
            @foreach (['sistolik' => 'Sistolik (mmHg)', 'diastolik' => 'Diastolik (mmHg)', 'suhu' => 'Suhu (°C)', 'nadi_per_menit' => 'Nadi per menit', 'laju_napas' => 'Laju napas per menit'] as $kolom => $label)
                <label>{{ $label }} <input type="number" step="{{ $kolom === 'suhu' ? '0.1' : '1' }}" name="{{ $kolom }}" value="{{ old($kolom, $rekam->$kolom ?? '') }}" required></label>
            @endforeach
            <label>Anamnesis (keluhan) <textarea name="anamnesis" required>{{ old('anamnesis', $rekam->anamnesis ?? '') }}</textarea></label>
            <button>Simpan</button>
        </form>
    @else
        <div class="kartu">
            @if ($rekam)
                <p>Tekanan darah {{ $rekam->sistolik }}/{{ $rekam->diastolik }} mmHg, suhu {{ $rekam->suhu }} °C, nadi {{ $rekam->nadi_per_menit }}, napas {{ $rekam->laju_napas }}.</p>
                <p><b>Anamnesis:</b> {{ $rekam->anamnesis }}</p>
                @if ($rekam->diagnosis)
                    <p><b>Diagnosis:</b> {{ $rekam->diagnosis }}</p>
                    @foreach ($tindakanPer[$rekam->id_rekam] ?? [] as $t) <div>Tindakan: {{ $t->nama_tindakan }} x{{ $t->jumlah }}</div> @endforeach
                    @foreach ($obatPer[$rekam->id_rekam] ?? [] as $o) <div>Obat: {{ $o->nama_obat }}, {{ $o->dosis }}, {{ $o->jumlah }}</div> @endforeach
                @endif
            @else
                <p>Tanda vital belum diisi perawat.</p>
            @endif
        </div>
    @endif

    @if ($peran === 'dokter' && $kunjungan->status_antrean === 'diperiksa')
        <h2 style="margin-top:24px">Pemeriksaan Dokter</h2>
        <form method="post" action="{{ route('rekam.periksa', $kunjungan->id_kunjungan) }}">
            @csrf
            <label>Diagnosis <input name="diagnosis" value="{{ old('diagnosis') }}" required maxlength="255"></label>

            <b>Tindakan</b> <small>(isi jumlah, 0 bila tidak ada)</small>
            <div class="grid">
                @foreach ($daftarTindakan as $t)
                    <label>{{ $t->nama_tindakan }} <input type="number" min="0" max="99" name="tindakan[{{ $t->id_tindakan }}]" value="{{ old('tindakan.'.$t->id_tindakan, 0) }}"></label>
                @endforeach
            </div>

            <b>Resep</b> <small>(kosongkan bila tidak perlu obat)</small>
            @for ($i = 0; $i < 5; $i++)
                <div class="grid" style="margin-bottom:0">
                    <select name="resep[{{ $i }}][id_obat]">
                        <option value="">- obat -</option>
                        @foreach ($daftarObat as $o)
                            <option value="{{ $o->id_obat }}" @selected(old("resep.$i.id_obat") == $o->id_obat)>{{ $o->nama_obat }}</option>
                        @endforeach
                    </select>
                    <input name="resep[{{ $i }}][dosis]" value="{{ old("resep.$i.dosis") }}" placeholder="Dosis, mis. 3x1 sesudah makan">
                    <input type="number" min="1" name="resep[{{ $i }}][jumlah]" value="{{ old("resep.$i.jumlah") }}" placeholder="Jumlah">
                </div>
            @endfor
            <button>Simpan dan selesaikan</button>
        </form>
    @endif

    <h2 style="margin-top:24px">Riwayat Kunjungan</h2>
    @forelse ($riwayat as $r)
        <div class="kartu" style="margin-bottom:10px">
            <b>{{ $r->tgl_kunjungan }}</b>: {{ $r->diagnosis }}
            @foreach ($tindakanPer[$r->id_rekam] ?? [] as $t) <small>Tindakan: {{ $t->nama_tindakan }} x{{ $t->jumlah }}</small> @endforeach
            @foreach ($obatPer[$r->id_rekam] ?? [] as $o) <small>Obat: {{ $o->nama_obat }}, {{ $o->dosis }}, {{ $o->jumlah }}</small> @endforeach
        </div>
    @empty
        <p>Belum ada riwayat.</p>
    @endforelse
@endsection
