<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashsports_students', function (Blueprint $table) {
            $table->string('gender')->nullable()->after('room_id');
        });

        Schema::table('dashsports_game_score_events', function (Blueprint $table) {
            $table->unsignedSmallInteger('goals')->default(0)->after('points');
        });

        Schema::table('dashsports_games', function (Blueprint $table) {
            $table->foreignId('loser_next_game_id')->nullable()->after('next_game_id')->constrained('dashsports_games')->nullOnDelete();
            $table->string('loser_next_slot', 4)->nullable()->after('loser_next_game_id');
            $table->boolean('is_third_place')->default(false)->after('is_bye');
        });

        Schema::create('dashsports_game_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('dashsports_games')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('dashsports_rooms')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('dashsports_students')->cascadeOnDelete();
            $table->string('card_type', 10);
            $table->string('minute', 20)->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
            $table->index(['game_id', 'card_type']);
        });

        Schema::create('dashsports_tournament_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained('dashsports_tournaments')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('dashsports_rooms')->cascadeOnDelete();
            $table->unsignedSmallInteger('placement')->nullable();
            $table->unsignedSmallInteger('points');
            $table->timestamps();
            $table->unique(['tournament_id', 'room_id'], 'dashsports_placements_tournament_room_unique');
            $table->index(['room_id', 'points']);
        });

        DB::table('dashsports_room_stats')->update(['points' => 0]);
    }

    public function down(): void
    {
        Schema::dropIfExists('dashsports_tournament_placements');
        Schema::dropIfExists('dashsports_game_cards');

        Schema::table('dashsports_games', function (Blueprint $table) {
            $table->dropConstrainedForeignId('loser_next_game_id');
            $table->dropColumn(['loser_next_slot', 'is_third_place']);
        });

        Schema::table('dashsports_game_score_events', function (Blueprint $table) {
            $table->dropColumn('goals');
        });

        Schema::table('dashsports_students', function (Blueprint $table) {
            $table->dropColumn('gender');
        });
    }
};
