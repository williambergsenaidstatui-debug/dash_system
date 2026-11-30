<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashsports_games', function (Blueprint $table) {
            $table->foreignId('home_room_id')->nullable()->after('room_id')->constrained('dashsports_rooms')->nullOnDelete();
            $table->foreignId('away_room_id')->nullable()->after('home_room_id')->constrained('dashsports_rooms')->nullOnDelete();
            $table->string('category')->nullable()->after('away_room_id');
            $table->string('education_level')->nullable()->after('category');
            $table->string('location')->nullable()->after('education_level');
            $table->date('scheduled_date')->nullable()->after('location');
            $table->time('scheduled_time')->nullable()->after('scheduled_date');
            $table->integer('home_score')->nullable()->after('scheduled_time');
            $table->integer('away_score')->nullable()->after('home_score');
        });

        Schema::create('dashsports_room_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('dashsports_rooms')->cascadeOnDelete();
            $table->foreignId('modality_id')->nullable()->constrained('dashsports_modalities')->nullOnDelete();
            $table->integer('matches_played')->default(0);
            $table->integer('wins')->default(0);
            $table->integer('draws')->default(0);
            $table->integer('losses')->default(0);
            $table->integer('goals_for')->default(0);
            $table->integer('goals_against')->default(0);
            $table->integer('goal_difference')->default(0);
            $table->integer('points')->default(0);
            $table->decimal('win_percentage', 5, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashsports_room_stats');

        Schema::table('dashsports_games', function (Blueprint $table) {
            $table->dropConstrainedForeignId('home_room_id');
            $table->dropConstrainedForeignId('away_room_id');
            $table->dropColumn(['category', 'education_level', 'location', 'scheduled_date', 'scheduled_time', 'home_score', 'away_score']);
        });
    }
};
