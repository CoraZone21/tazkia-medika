@extends('layout')

@section('isi')
    <h2>Stok Obat</h2>
    @foreach ($hampir as $h)
        <p class="err">{{ $h->nama_obat }} ({{ $h->jumlah_sisa }}) {{ $h->tgl_kedaluwarsa <= $hariIni ? 'sudah' : 'mendekati' }} kedaluwarsa: {{ $h->tgl_kedaluwarsa }}</p>
    @endforeach

    <div class="tabel">
        <table>
            <tr><th>Obat</th><th>Stok layak pakai</th><th>Minimum</th><th>Keterangan</th></tr>
            @foreach ($obat as $o)
                <tr>
                    <td>{{ $o->nama_obat }}</td>
                    <td>{{ $tersedia[$o->id_obat] ?? 0 }} {{ $o->satuan }}</td>
                    <td>{{ $o->stok_minimum }}</td>
                    <td>{{ ($tersedia[$o->id_obat] ?? 0) < $o->stok_minimum ? 'Stok menipis' : 'Aman' }}</td>
                </tr>
            @endforeach
        </table>
    </div>

    <h2 style="margin-top:24px">Stok Masuk</h2>
    <form method="post" action="{{ route('stok.masuk') }}" style="max-width:480px">
        @csrf
        <label>Obat
            <select name="id_obat" required>
                @foreach ($obat as $o)
                    <option value="{{ $o->id_obat }}" @selected(old('id_obat') == $o->id_obat)>{{ $o->nama_obat }}</option>
                @endforeach
            </select>
        </label>
        <label>Jumlah <input type="number" name="jumlah" min="1" value="{{ old('jumlah') }}" required></label>
        <label>Tanggal kedaluwarsa <input type="date" name="tgl_kedaluwarsa" value="{{ old('tgl_kedaluwarsa') }}" required></label>
        <button>Simpan stok</button>
    </form>
@endsection
