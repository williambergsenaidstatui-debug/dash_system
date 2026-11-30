<?php

namespace App\DashSports\Models;

use Illuminate\Database\Eloquent\Model;

class GameCard extends Model
{
    protected $table = 'dashsports_game_cards';

    protected $fillable = ['game_id', 'room_id', 'student_id', 'card_type', 'minute', 'description'];

    public function game()
    {
        return $this->belongsTo(Game::class);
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
