<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashsports_modalities', function (Blueprint $table) {
            $table->boolean('has_individual_scoring')->default(true)->after('is_predefined');
        });

        Schema::create('dashsports_modality_student', function (Blueprint $table) {
            $table->foreignId('modality_id')->constrained('dashsports_modalities')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('dashsports_students')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['modality_id', 'student_id']);
        });

        Schema::create('dashsports_app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('dashsports_students')->cascadeOnDelete();
            $table->string('type')->default('game');
            $table->string('title');
            $table->text('message');
            $table->json('data')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('dashsports_game_score_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('dashsports_games')->cascadeOnDelete();
            $table->foreignId('modality_id')->constrained('dashsports_modalities')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('dashsports_rooms')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('dashsports_students')->cascadeOnDelete();
            $table->unsignedInteger('points')->default(1);
            $table->string('minute')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('dashsports_student_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('dashsports_students')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('dashsports_rooms')->cascadeOnDelete();
            $table->foreignId('modality_id')->constrained('dashsports_modalities')->cascadeOnDelete();
            $table->unsignedInteger('games_played')->default(0);
            $table->unsignedInteger('points')->default(0);
            $table->decimal('average', 8, 2)->default(0);
            $table->timestamps();
            $table->unique(['student_id', 'modality_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashsports_student_stats');
        Schema::dropIfExists('dashsports_game_score_events');
        Schema::dropIfExists('dashsports_app_notifications');
        Schema::dropIfExists('dashsports_modality_student');

        Schema::table('dashsports_modalities', function (Blueprint $table) {
            $table->dropColumn('has_individual_scoring');
        });
    }
};
