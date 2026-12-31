<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihan', function (Blueprint $t) {
            $t->increments('id_tagihan');
            $t->unsignedInteger('id_kunjungan')->unique();
            $t->decimal('total_tagihan', 12, 2);
            $t->enum('status', ['belum_bayar', 'lunas', 'batal'])->default('belum_bayar');
            $t->dateTime('dibuat_pada');
            $t->foreign('id_kunjungan')->references('id_kunjungan')->on('kunjungan')->restrictOnDelete()->cascadeOnUpdate();
        });

        Schema::create('pembayaran', function (Blueprint $t) {
            $t->increments('id_pembayaran');
            $t->unsignedInteger('id_tagihan')->unique();
            $t->unsignedInteger('id_kasir');
            $t->enum('metode', ['tunai', 'transfer', 'qris']);
            $t->decimal('jumlah_bayar', 12, 2);
            $t->dateTime('tgl_bayar');
            $t->foreign('id_tagihan')->references('id_tagihan')->on('tagihan')->restrictOnDelete()->cascadeOnUpdate();
            $t->foreign('id_kasir')->references('id_pengguna')->on('pengguna')->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('tagihan');
    }
};
