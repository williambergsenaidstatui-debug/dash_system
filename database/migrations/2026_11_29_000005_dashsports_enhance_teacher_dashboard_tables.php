<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashsports_modalities', function (Blueprint $table) {
            $table->string('identifier')->nullable()->unique()->after('name');
            $table->string('category')->default('Misto')->after('identifier');
            $table->string('education_level')->default('Fundamental II')->after('category');
            $table->boolean('is_predefined')->default(false)->after('is_active');
        });

        Schema::create('dashsports_games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modality_id')->nullable()->constrained('dashsports_modalities')->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('dashsports_rooms')->nullOnDelete();
            $table->string('status')->default('pending');
            $table->dateTime('scheduled_at')->nullable();
            $table->string('result')->nullable();
            $table->timestamps();
        });

        Schema::create('dashsports_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->nullable()->constrained('dashsports_teachers')->nullOnDelete();
            $table->string('action');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->text('details')->nullable();
            $table->timestamps();
        });

        Schema::create('dashsports_modality_room', function (Blueprint $table) {
            $table->foreignId('modality_id')->constrained('dashsports_modalities')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('dashsports_rooms')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['modality_id', 'room_id']);
        });

        $defaultRooms = [
            ['name' => '6ºA', 'level' => 'Fundamental II', 'description' => 'Sala padrão do Fundamental II'],
            ['name' => '6ºB', 'level' => 'Fundamental II', 'description' => 'Sala padrão do Fundamental II'],
            ['name' => '7ºA', 'level' => 'Fundamental II', 'description' => 'Sala padrão do Fundamental II'],
            ['name' => '7ºB', 'level' => 'Fundamental II', 'description' => 'Sala padrão do Fundamental II'],
            ['name' => '8ºA', 'level' => 'Fundamental II', 'description' => 'Sala padrão do Fundamental II'],
            ['name' => '8ºB', 'level' => 'Fundamental II', 'description' => 'Sala padrão do Fundamental II'],
            ['name' => '9ºA', 'level' => 'Ensino Médio', 'description' => 'Sala padrão do Ensino Médio'],
            ['name' => '9ºB', 'level' => 'Ensino Médio', 'description' => 'Sala padrão do Ensino Médio'],
            ['name' => '1ºA', 'level' => 'Ensino Médio', 'description' => 'Sala padrão do Ensino Médio'],
            ['name' => '1ºB', 'level' => 'Ensino Médio', 'description' => 'Sala padrão do Ensino Médio'],
            ['name' => '2ºA', 'level' => 'Ensino Médio', 'description' => 'Sala padrão do Ensino Médio'],
            ['name' => '2ºB', 'level' => 'Ensino Médio', 'description' => 'Sala padrão do Ensino Médio'],
            ['name' => '3ºA', 'level' => 'Ensino Médio', 'description' => 'Sala padrão do Ensino Médio'],
            ['name' => '3ºB', 'level' => 'Ensino Médio', 'description' => 'Sala padrão do Ensino Médio'],
        ];

        foreach ($defaultRooms as $room) {
            if (! DB::table('dashsports_rooms')->where('name', $room['name'])->exists()) {
                DB::table('dashsports_rooms')->insert(array_merge($room, ['created_at' => now(), 'updated_at' => now()]));
            }
        }

        foreach (DB::table('dashsports_modalities')->where(function ($query) {
            $query->whereNull('identifier')->orWhere('identifier', '');
        })->get() as $modality) {
            DB::table('dashsports_modalities')->where('id', $modality->id)->update([
                'identifier' => 'MOD-'.Str::upper(Str::random(4)),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dashsports_modality_room');
        Schema::dropIfExists('dashsports_activity_logs');
        Schema::dropIfExists('dashsports_games');

        Schema::table('dashsports_modalities', function (Blueprint $table) {
            $table->dropColumn(['identifier', 'category', 'education_level', 'is_predefined']);
        });
    }
};
