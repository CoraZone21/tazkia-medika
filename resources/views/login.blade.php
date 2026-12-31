@extends('layout')

@section('isi')
    <h2>Masuk</h2>
    @error('username') <p class="err">{{ $message }}</p> @enderror
    <form method="post" action="{{ route('login') }}">
        @csrf
        <label>Username <input name="username" value="{{ old('username') }}" required autofocus></label>
        <label>Kata sandi <input type="password" name="password" id="sandi" required></label>
        <label style="display:block;margin-bottom:12px">
            <input type="checkbox" style="display:inline;width:auto;margin:0 6px 0 0"
                   onclick="document.getElementById('sandi').type = this.checked ? 'text' : 'password'">
            Lihat kata sandi
        </label>
        <button>Masuk</button>
    </form>
@endsection
