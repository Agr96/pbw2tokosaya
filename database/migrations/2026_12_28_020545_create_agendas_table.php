<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('agendas', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 100);
            $table->enum('jenis', ['promosi', 'pengiriman', 'lainnya'])->default('lainnya');

            // Keduanya inklusif: promo 20–26 Desember disimpan 20 dan 26
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');

            $table->text('keterangan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['tanggal_mulai', 'tanggal_selesai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agendas');
    }

};
