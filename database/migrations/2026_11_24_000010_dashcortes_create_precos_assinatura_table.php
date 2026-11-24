<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashcortes_precos_assinatura', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedInteger('valor_centavos')->nullable();
        });

        DB::table('dashcortes_precos_assinatura')->insert(['id' => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('dashcortes_precos_assinatura');
    }
};
