<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashcortes_lojas', function (Blueprint $table) {
            $table->boolean('cliente_escolhe_pagamento')->default(false);
        });

        Schema::table('dashcortes_agendamentos', function (Blueprint $table) {
            $table->string('forma_pagamento', 12)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('dashcortes_agendamentos', fn (Blueprint $table) => $table->dropColumn('forma_pagamento'));
        Schema::table('dashcortes_lojas', fn (Blueprint $table) => $table->dropColumn('cliente_escolhe_pagamento'));
    }
};
