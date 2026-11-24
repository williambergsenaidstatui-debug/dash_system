<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashcortes_assinaturas', fn (Blueprint $table) => $table->date('liberada_ate')->nullable());
    }

    public function down(): void
    {
        Schema::table('dashcortes_assinaturas', fn (Blueprint $table) => $table->dropColumn('liberada_ate'));
    }
};
