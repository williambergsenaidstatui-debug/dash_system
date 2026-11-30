<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashsports_tournaments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modality_id')->constrained('dashsports_modalities')->restrictOnDelete();
            $table->string('status')->default('active');
            $table->timestamps();
            $table->index(['modality_id', 'status']);
        });

        Schema::table('dashsports_games', function (Blueprint $table) {
            $table->foreignId('tournament_id')->nullable()->after('modality_id')->constrained('dashsports_tournaments')->cascadeOnDelete();
            $table->unsignedSmallInteger('tournament_round')->nullable()->after('tournament_id');
            $table->string('round_name')->nullable()->after('tournament_round');
            $table->unsignedSmallInteger('match_number')->nullable()->after('round_name');
            $table->foreignId('next_game_id')->nullable()->after('match_number')->constrained('dashsports_games')->nullOnDelete();
            $table->string('next_slot', 4)->nullable()->after('next_game_id');
            $table->foreignId('winner_room_id')->nullable()->after('next_slot')->constrained('dashsports_rooms')->nullOnDelete();
            $table->boolean('is_bye')->default(false)->after('winner_room_id');
            $table->unique(['tournament_id', 'tournament_round', 'match_number'], 'dashsports_games_round_match_unique');
        });

        Schema::table('dashsports_games', function (Blueprint $table) {
            $table->foreignId('home_room_id')->nullable()->change();
            $table->foreignId('away_room_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('dashsports_games')->whereNotNull('tournament_id')->delete();

        Schema::table('dashsports_games', function (Blueprint $table) {
            $table->dropUnique('dashsports_games_round_match_unique');
            $table->dropConstrainedForeignId('winner_room_id');
            $table->dropConstrainedForeignId('next_game_id');
            $table->dropConstrainedForeignId('tournament_id');
            $table->dropColumn(['tournament_round', 'round_name', 'match_number', 'next_slot', 'is_bye']);
        });

        Schema::table('dashsports_games', function (Blueprint $table) {
            $table->foreignId('home_room_id')->nullable(false)->change();
            $table->foreignId('away_room_id')->nullable(false)->change();
        });

        Schema::dropIfExists('dashsports_tournaments');
    }
};
