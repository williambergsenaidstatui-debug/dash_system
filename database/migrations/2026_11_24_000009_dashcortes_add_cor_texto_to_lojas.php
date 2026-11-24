<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashcortes_lojas', fn (Blueprint $table) => $table->string('cor_texto', 7)->nullable());
    }

    public function down(): void
    {
        Schema::table('dashcortes_lojas', fn (Blueprint $table) => $table->dropColumn('cor_texto'));
    }
};
