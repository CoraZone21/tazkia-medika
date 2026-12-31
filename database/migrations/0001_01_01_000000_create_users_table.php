<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengguna', function (Blueprint $t) {
            $t->increments('id_pengguna');
            $t->string('nama', 100);
            $t->string('username', 50)->unique();
            $t->string('password_hash');
            $t->enum('peran', ['admin', 'perawat', 'dokter', 'apoteker', 'kasir', 'pimpinan']);
            $t->boolean('aktif')->default(true);
        });

        Schema::create('log_aktivitas', function (Blueprint $t) {
            $t->id('id_log');
            $t->unsignedInteger('id_pengguna');
            $t->string('aksi', 50);
            $t->string('nama_tabel', 40)->nullable();
            $t->unsignedInteger('id_data')->nullable();
            $t->dateTime('waktu')->useCurrent()->index();
            $t->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')
                ->restrictOnDelete()->cascadeOnUpdate();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('log_aktivitas');
        Schema::dropIfExists('pengguna');
    }
};
