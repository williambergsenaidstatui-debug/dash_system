<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashcortes_lojas', function (Blueprint $table) {
            $table->foreignId('servico_destaque_id')->nullable()->constrained('dashcortes_servicos')->nullOnDelete();
            $table->unsignedTinyInteger('foco_capa_x')->default(50);
            $table->unsignedTinyInteger('foco_capa_y')->default(50);
        });
    }

    public function down(): void
    {
        Schema::table('dashcortes_lojas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('servico_destaque_id');
            $table->dropColumn(['foco_capa_x', 'foco_capa_y']);
        });
    }
};
