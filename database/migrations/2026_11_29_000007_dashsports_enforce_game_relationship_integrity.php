<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashsports_games', function (Blueprint $table) {
            $table->dropForeign(['modality_id']);
            $table->dropForeign(['home_room_id']);
            $table->dropForeign(['away_room_id']);
        });

        DB::table('dashsports_games')
            ->whereNull('modality_id')
            ->orWhereNull('home_room_id')
            ->orWhereNull('away_room_id')
            ->delete();

        Schema::table('dashsports_games', function (Blueprint $table) {
            $table->foreignId('modality_id')->nullable(false)->change();
            $table->foreignId('home_room_id')->nullable(false)->change();
            $table->foreignId('away_room_id')->nullable(false)->change();
        });

        Schema::table('dashsports_games', function (Blueprint $table) {
            $table->foreign('modality_id')->references('id')->on('dashsports_modalities')->restrictOnDelete();
            $table->foreign('home_room_id')->references('id')->on('dashsports_rooms')->restrictOnDelete();
            $table->foreign('away_room_id')->references('id')->on('dashsports_rooms')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('dashsports_games', function (Blueprint $table) {
            $table->dropForeign(['modality_id']);
            $table->dropForeign(['home_room_id']);
            $table->dropForeign(['away_room_id']);
        });

        Schema::table('dashsports_games', function (Blueprint $table) {
            $table->foreignId('modality_id')->nullable()->change();
            $table->foreignId('home_room_id')->nullable()->change();
            $table->foreignId('away_room_id')->nullable()->change();
        });

        Schema::table('dashsports_games', function (Blueprint $table) {
            $table->foreign('modality_id')->references('id')->on('dashsports_modalities')->nullOnDelete();
            $table->foreign('home_room_id')->references('id')->on('dashsports_rooms')->nullOnDelete();
            $table->foreign('away_room_id')->references('id')->on('dashsports_rooms')->nullOnDelete();
        });
    }
};
