<?php

namespace App\DashSports\Events;

use App\DashSports\Models\Game;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GameScoreUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(public Game $game)
    {
        $this->game->loadMissing(['modality', 'homeRoom', 'awayRoom']);
    }

}
