@extends('layout')

@section('isi')
    <h2>Data Pasien</h2>
    <form class="baris" method="get" action="{{ route('pasien.index') }}">
        <input name="cari" value="{{ $cari }}" placeholder="Nama, NIK, atau No. RM" style="margin:0">
        <button>Cari</button>
        <a class="tombol" href="{{ route('pasien.create') }}">+ Pasien baru</a>
    </form>
    <p></p>
    @if ($jadwal->isEmpty()) <p class="err">Belum ada jadwal dokter hari ini.</p> @endif
    <div class="tabel">
        <table>
            <tr><th>No. RM</th><th>Nama</th><th>Tanggal lahir</th><th>Daftarkan antrean</th></tr>
            @forelse ($pasien as $p)
                <tr>
                    <td>{{ $p->no_rm }}</td>
                    <td>{{ $p->nama }}</td>
                    <td>{{ $p->tgl_lahir }}</td>
                    <td>
                        <form method="post" action="{{ route('antrean.store') }}">
                            @csrf
                            <input type="hidden" name="id_pasien" value="{{ $p->id_pasien }}">
                            <select name="id_jadwal" required>
                                @foreach ($jadwal as $j)
                                    <option value="{{ $j->id_jadwal }}">{{ $j->nama_poli }} - {{ $j->dokter }}</option>
                                @endforeach
                            </select>
                            <button>Daftar</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Pasien tidak ditemukan.</td></tr>
            @endforelse
        </table>
    </div>
@endsection
