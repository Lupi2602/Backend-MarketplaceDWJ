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
        Schema::create('pengirimans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanans')->cascadeOnDelete();
        
            $table->string('metode_pengiriman'); 
            // antar_toko | ekspedisi
        
            $table->decimal('ongkir', 12, 2)->nullable();
            $table->string('status_pengiriman')->default('waiting');
            // waiting | shipped | delivered
        
            $table->text('catatan_admin')->nullable();
            $table->timestamps();
        });
        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengirimans');
    }
};
