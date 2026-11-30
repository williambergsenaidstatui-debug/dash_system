<?php

namespace App\DashSports\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $table = 'dashsports_app_notifications';

    protected $fillable = ['student_id', 'type', 'title', 'message', 'data', 'is_read', 'read_at'];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
