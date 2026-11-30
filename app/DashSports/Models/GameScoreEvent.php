<?php

namespace App\DashSports\Models;

use Illuminate\Database\Eloquent\Model;

class GameScoreEvent extends Model
{
    protected $table = 'dashsports_game_score_events';

    protected $fillable = ['game_id', 'modality_id', 'room_id', 'student_id', 'points', 'goals', 'minute', 'description'];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function modality()
    {
        return $this->belongsTo(Modality::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
