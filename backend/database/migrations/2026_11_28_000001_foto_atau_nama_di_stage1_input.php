<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stage1_input', function (Blueprint $table) {
            $table->string('jalur_foto')->nullable()->change();
            $table->string('nama_makanan', 100)->nullable()->after('jalur_foto');
        });
    }

    public function down(): void
    {
        Schema::table('stage1_input', function (Blueprint $table) {
            $table->dropColumn('nama_makanan');
            $table->string('jalur_foto')->nullable(false)->change();
        });
    }
};
