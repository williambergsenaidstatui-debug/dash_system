<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashcortes_lojas', fn (Blueprint $table) => $table->string('frase_vitrine', 120)->nullable());
        Schema::table('dashcortes_profissionais', fn (Blueprint $table) => $table->unsignedSmallInteger('ordem_vitrine')->default(0));
    }

    public function down(): void
    {
        Schema::table('dashcortes_lojas', fn (Blueprint $table) => $table->dropColumn('frase_vitrine'));
        Schema::table('dashcortes_profissionais', fn (Blueprint $table) => $table->dropColumn('ordem_vitrine'));
    }
};
