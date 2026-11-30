<?php

namespace App\DashSports\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $table = 'dashsports_activity_logs';

    protected $fillable = ['teacher_id', 'action', 'subject_type', 'subject_id', 'details'];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
}
