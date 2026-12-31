<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stok_masuk', function (Blueprint $t) {
            $t->increments('id_stok');
            $t->unsignedInteger('id_obat');
            $t->unsignedInteger('id_apoteker');
            $t->date('tgl_masuk');
            $t->date('tgl_kedaluwarsa');
            $t->unsignedInteger('jumlah');
            $t->unsignedInteger('jumlah_sisa');
            $t->index(['id_obat', 'tgl_kedaluwarsa']);
            $t->foreign('id_obat')->references('id_obat')->on('obat')->restrictOnDelete()->cascadeOnUpdate();
            $t->foreign('id_apoteker')->references('id_pengguna')->on('pengguna')->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_masuk');
    }
};
