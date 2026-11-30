<?php

namespace App\DashSports\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $table = 'dashsports_rooms';

    protected $fillable = ['name', 'level', 'description'];

    public function students()
    {
        return $this->hasMany(Student::class);
    }

    public function modalities()
    {
        return $this->belongsToMany(Modality::class, 'dashsports_modality_room');
    }

    public function scoreEvents()
    {
        return $this->hasMany(GameScoreEvent::class);
    }
}
