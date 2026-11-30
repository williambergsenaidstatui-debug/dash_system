<?php

namespace App\DashSports\Models;

use Illuminate\Database\Eloquent\Model;

class Tournament extends Model
{
    protected $table = 'dashsports_tournaments';

    protected $fillable = ['modality_id', 'status'];

    public function modality()
    {
        return $this->belongsTo(Modality::class);
    }

    public function games()
    {
        return $this->hasMany(Game::class)->orderBy('tournament_round')->orderBy('match_number');
    }

    public function placements()
    {
        return $this->hasMany(TournamentPlacement::class);
    }
}
