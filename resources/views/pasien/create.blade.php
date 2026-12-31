@extends('layout')

@section('isi')
    <h2>Pasien Baru</h2>
    <form method="post" action="{{ route('pasien.store') }}" style="max-width:480px">
        @csrf
        <label>Nama lengkap <input name="nama" value="{{ old('nama') }}" required maxlength="100"></label>
        <label>NIK (boleh kosong) <input name="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="16"></label>
        <label>Tanggal lahir <input type="date" name="tgl_lahir" value="{{ old('tgl_lahir') }}" required></label>
        <label>Jenis kelamin
            <select name="jenis_kelamin" required>
                <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
                <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
            </select>
        </label>
        <label>Alamat <textarea name="alamat" required maxlength="200">{{ old('alamat') }}</textarea></label>
        <label>No. telepon <input name="no_telepon" value="{{ old('no_telepon') }}" maxlength="15"></label>
        <button>Simpan</button>
    </form>
@endsection
