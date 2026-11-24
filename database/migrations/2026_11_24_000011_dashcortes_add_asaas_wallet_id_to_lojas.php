<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashcortes_lojas', fn (Blueprint $table) => $table->uuid('asaas_wallet_id')->nullable());
    }

    public function down(): void
    {
        Schema::table('dashcortes_lojas', fn (Blueprint $table) => $table->dropColumn('asaas_wallet_id'));
    }
};
