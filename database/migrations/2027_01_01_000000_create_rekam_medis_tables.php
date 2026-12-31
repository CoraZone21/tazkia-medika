<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekam_medis', function (Blueprint $t) {
            $t->increments('id_rekam');
            $t->unsignedInteger('id_kunjungan')->unique();
            $t->unsignedInteger('id_perawat')->nullable();
            $t->unsignedSmallInteger('sistolik')->nullable();
            $t->unsignedSmallInteger('diastolik')->nullable();
            $t->decimal('suhu', 4, 1)->nullable();
            $t->unsignedSmallInteger('nadi_per_menit')->nullable();
            $t->unsignedSmallInteger('laju_napas')->nullable();
            $t->text('anamnesis')->nullable();
            $t->string('diagnosis')->nullable();
            $t->foreign('id_kunjungan')->references('id_kunjungan')->on('kunjungan')->restrictOnDelete()->cascadeOnUpdate();
            $t->foreign('id_perawat')->references('id_pengguna')->on('pengguna')->restrictOnDelete()->cascadeOnUpdate();
        });

        Schema::create('tindakan', function (Blueprint $t) {
            $t->increments('id_tindakan');
            $t->string('nama_tindakan', 100)->unique();
            $t->decimal('tarif', 12, 2);
            $t->boolean('aktif')->default(true);
        });

        Schema::create('tindakan_medis', function (Blueprint $t) {
            $t->increments('id_tindakan_medis');
            $t->unsignedInteger('id_rekam');
            $t->unsignedInteger('id_tindakan');
            $t->unsignedSmallInteger('jumlah');
            $t->decimal('biaya_satuan', 12, 2);
            $t->unique(['id_rekam', 'id_tindakan']);
            $t->foreign('id_rekam')->references('id_rekam')->on('rekam_medis')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('id_tindakan')->references('id_tindakan')->on('tindakan')->restrictOnDelete()->cascadeOnUpdate();
        });

        Schema::create('obat', function (Blueprint $t) {
            $t->increments('id_obat');
            $t->string('nama_obat', 100)->unique();
            $t->string('satuan', 20);
            $t->decimal('harga', 12, 2);
            $t->unsignedInteger('stok_minimum')->default(0);
            $t->boolean('aktif')->default(true);
        });

        Schema::create('resep', function (Blueprint $t) {
            $t->increments('id_resep');
            $t->unsignedInteger('id_rekam')->unique();
            $t->unsignedInteger('id_apoteker')->nullable();
            $t->dateTime('tgl_resep');
            $t->enum('status', ['menunggu', 'diserahkan', 'batal'])->default('menunggu');
            $t->dateTime('waktu_diserahkan')->nullable();
            $t->foreign('id_rekam')->references('id_rekam')->on('rekam_medis')->restrictOnDelete()->cascadeOnUpdate();
            $t->foreign('id_apoteker')->references('id_pengguna')->on('pengguna')->restrictOnDelete()->cascadeOnUpdate();
        });

        Schema::create('detail_resep', function (Blueprint $t) {
            $t->increments('id_detail');
            $t->unsignedInteger('id_resep');
            $t->unsignedInteger('id_obat');
            $t->string('dosis', 100);
            $t->unsignedSmallInteger('jumlah');
            $t->decimal('harga_satuan', 12, 2);
            $t->unique(['id_resep', 'id_obat']);
            $t->foreign('id_resep')->references('id_resep')->on('resep')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('id_obat')->references('id_obat')->on('obat')->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        foreach (['detail_resep', 'resep', 'obat', 'tindakan_medis', 'tindakan', 'rekam_medis'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
