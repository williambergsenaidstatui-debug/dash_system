<?php

namespace App\DashSports\Events;

use App\DashSports\Models\AppNotification;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StudentNotificationCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public AppNotification $notification)
    {
        $this->notification->loadMissing('student');
    }

}
