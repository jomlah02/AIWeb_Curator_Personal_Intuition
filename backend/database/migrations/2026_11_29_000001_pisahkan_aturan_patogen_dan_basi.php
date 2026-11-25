<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aturan_patogen', function (Blueprint $table) {
            $table->id();
            $table->string('kondisi', 50);
            $table->enum('suhu', ['freezer', 'panas', 'ruang', 'dingin']);
            $table->unsignedInteger('batas_menit')->nullable();
            $table->text('teks_edukasi');
            $table->foreignId('sumber_id')->constrained('sumber_referensi')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['kondisi', 'suhu']);
        });

        Schema::dropIfExists('aturan_global_suhu');

        Schema::table('aturan_komponen', function (Blueprint $table) {
            $table->dropColumn('peringatan_patogen');
        });

        Schema::table('komponen_makanan', function (Blueprint $table) {
            $table->enum('cek_patogen', ['lolos', 'melewati_batas', 'tanpa_batas'])->default('tanpa_batas')->after('hasil_cek');
        });
    }

    public function down(): void
    {
        Schema::table('komponen_makanan', function (Blueprint $table) {
            $table->dropColumn('cek_patogen');
        });

        Schema::table('aturan_komponen', function (Blueprint $table) {
            $table->boolean('peringatan_patogen')->default(true);
        });

        Schema::create('aturan_global_suhu', function (Blueprint $table) {
            $table->id();
            $table->enum('suhu', ['freezer', 'panas', 'ruang', 'dingin'])->unique();
            $table->unsignedInteger('batas_menit')->nullable();
            $table->text('teks_edukasi');
            $table->foreignId('sumber_id')->constrained('sumber_referensi')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::dropIfExists('aturan_patogen');
    }
};
