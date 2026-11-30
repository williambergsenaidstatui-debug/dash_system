<?php

namespace App\DashSports\Models;

use Illuminate\Database\Eloquent\Model;

class TournamentPlacement extends Model
{
    protected $table = 'dashsports_tournament_placements';

    protected $fillable = ['tournament_id', 'room_id', 'placement', 'points'];

    public function tournament()
    {
        return $this->belongsTo(Tournament::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}
