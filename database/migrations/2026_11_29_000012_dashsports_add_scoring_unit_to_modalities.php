<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashsports_modalities', function (Blueprint $table) {
            $table->string('scoring_unit', 10)->default('points')->after('has_individual_scoring');
        });
    }

    public function down(): void
    {
        Schema::table('dashsports_modalities', function (Blueprint $table) {
            $table->dropColumn('scoring_unit');
        });
    }
};
