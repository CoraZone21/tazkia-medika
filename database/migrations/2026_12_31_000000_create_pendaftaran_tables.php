<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pasien', function (Blueprint $t) {
            $t->increments('id_pasien');
            $t->string('no_rm', 12)->unique();
            $t->char('nik', 16)->nullable()->unique();
            $t->string('nama', 100)->index();
            $t->date('tgl_lahir');
            $t->enum('jenis_kelamin', ['L', 'P']);
            $t->string('alamat', 200);
            $t->string('no_telepon', 15)->nullable();
        });

        Schema::create('poli', function (Blueprint $t) {
            $t->increments('id_poli');
            $t->string('nama_poli', 50)->unique();
        });

        Schema::create('jadwal_dokter', function (Blueprint $t) {
            $t->increments('id_jadwal');
            $t->unsignedInteger('id_dokter');
            $t->unsignedInteger('id_poli');
            $t->enum('hari', ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu']);
            $t->time('jam_mulai');
            $t->time('jam_selesai');
            $t->boolean('aktif')->default(true);
            $t->unique(['id_dokter', 'hari', 'jam_mulai']);
            $t->foreign('id_dokter')->references('id_pengguna')->on('pengguna')->restrictOnDelete()->cascadeOnUpdate();
            $t->foreign('id_poli')->references('id_poli')->on('poli')->restrictOnDelete()->cascadeOnUpdate();
        });

        Schema::create('kunjungan', function (Blueprint $t) {
            $t->increments('id_kunjungan');
            $t->unsignedInteger('id_pasien');
            $t->unsignedInteger('id_jadwal');
            $t->date('tgl_kunjungan');
            $t->unsignedSmallInteger('nomor_antrean');
            $t->enum('status_antrean', ['menunggu', 'diperiksa', 'selesai'])->default('menunggu');
            $t->unique(['id_jadwal', 'tgl_kunjungan', 'nomor_antrean']);
            $t->index(['tgl_kunjungan', 'status_antrean']);
            $t->foreign('id_pasien')->references('id_pasien')->on('pasien')->restrictOnDelete()->cascadeOnUpdate();
            $t->foreign('id_jadwal')->references('id_jadwal')->on('jadwal_dokter')->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        foreach (['kunjungan', 'jadwal_dokter', 'poli', 'pasien'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
