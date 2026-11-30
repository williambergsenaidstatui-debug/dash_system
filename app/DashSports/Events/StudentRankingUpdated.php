<?php

namespace App\DashSports\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StudentRankingUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(public int $modalityId) {}

}
