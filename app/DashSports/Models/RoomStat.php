<?php

namespace App\DashSports\Models;

use Illuminate\Database\Eloquent\Model;

class RoomStat extends Model
{
    protected $table = 'dashsports_room_stats';

    protected $fillable = ['room_id', 'modality_id', 'matches_played', 'wins', 'draws', 'losses', 'goals_for', 'goals_against', 'goal_difference', 'points', 'win_percentage'];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function modality()
    {
        return $this->belongsTo(Modality::class);
    }
}
