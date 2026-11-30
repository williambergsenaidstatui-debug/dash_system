<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashsports_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('level')->default('fundamental_ii');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        if (Schema::hasTable('dashsports_students') && Schema::hasColumn('dashsports_students', 'room_id')) {
            Schema::table('dashsports_students', function (Blueprint $table) {
                $table->foreign('room_id')->references('id')->on('dashsports_rooms')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dashsports_students') && Schema::hasColumn('dashsports_students', 'room_id')) {
            Schema::table('dashsports_students', function (Blueprint $table) {
                $table->dropForeign(['room_id']);
            });
        }

        Schema::dropIfExists('dashsports_rooms');
    }
};
