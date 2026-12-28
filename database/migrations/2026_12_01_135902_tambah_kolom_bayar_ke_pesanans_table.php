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
        Schema::table('pesanans', function (Blueprint $t) {
            if (! Schema::hasColumn('pesanans', 'metode_bayar'))
                $t->string('metode_bayar', 50)->nullable();
            if (! Schema::hasColumn('pesanans', 'dibayar_pada'))
                $t->timestamp('dibayar_pada')->nullable();
            if (! Schema::hasColumn('pesanans', 'stok_dikembalikan'))
                $t->boolean('stok_dikembalikan')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pesanans', function (Blueprint $t) {
            $t->dropColumn(['metode_bayar', 'dibayar_pada', 'stok_dikembalikan']);
        });
    }
};
