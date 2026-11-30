<?php

namespace App\DashSports\Models;

use Illuminate\Database\Eloquent\Model;

class Game extends Model
{
    protected $table = 'dashsports_games';

    protected $fillable = [
        'modality_id',
        'tournament_id',
        'room_id',
        'home_room_id',
        'away_room_id',
        'tournament_round',
        'round_name',
        'match_number',
        'next_game_id',
        'loser_next_game_id',
        'next_slot',
        'loser_next_slot',
        'winner_room_id',
        'is_bye',
        'is_third_place',
        'category',
        'education_level',
        'location',
        'scheduled_date',
        'scheduled_time',
        'scheduled_at',
        'status',
        'result',
        'home_score',
        'away_score',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'scheduled_date' => 'date',
        'scheduled_time' => 'string',
        'is_bye' => 'boolean',
        'is_third_place' => 'boolean',
    ];

    public function modality()
    {
        return $this->belongsTo(Modality::class);
    }

    public function tournament()
    {
        return $this->belongsTo(Tournament::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function homeRoom()
    {
        return $this->belongsTo(Room::class, 'home_room_id');
    }

    public function awayRoom()
    {
        return $this->belongsTo(Room::class, 'away_room_id');
    }

    public function winnerRoom()
    {
        return $this->belongsTo(Room::class, 'winner_room_id');
    }

    public function nextGame()
    {
        return $this->belongsTo(Game::class, 'next_game_id');
    }

    public function loserNextGame()
    {
        return $this->belongsTo(Game::class, 'loser_next_game_id');
    }

    public function cards()
    {
        return $this->hasMany(GameCard::class);
    }

    public function scoreEvents()
    {
        return $this->hasMany(GameScoreEvent::class);
    }
}
