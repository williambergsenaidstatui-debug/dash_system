<?php

namespace App\DashSports\Models;

use Illuminate\Database\Eloquent\Model;

class Modality extends Model
{
    protected $table = 'dashsports_modalities';

    protected $fillable = ['name', 'description', 'is_active', 'identifier', 'category', 'education_level', 'is_predefined', 'has_individual_scoring', 'scoring_unit'];

    protected $casts = [
        'is_active' => 'boolean',
        'is_predefined' => 'boolean',
        'has_individual_scoring' => 'boolean',
    ];

    public function rooms()
    {
        return $this->belongsToMany(Room::class, 'dashsports_modality_room');
    }

    public function games()
    {
        return $this->hasMany(Game::class);
    }

    public function tournaments()
    {
        return $this->hasMany(Tournament::class);
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'dashsports_modality_student', 'modality_id', 'student_id')
            ->withTimestamps();
    }
}
