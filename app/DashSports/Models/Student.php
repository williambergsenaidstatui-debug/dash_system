<?php

namespace App\DashSports\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Student extends Authenticatable
{
    protected $table = 'dashsports_students';

    use Notifiable;

    protected $guard = 'dashsports_student';

    protected $fillable = ['name', 'email', 'password', 'access_password', 'room_id', 'gender', 'is_active'];

    protected $hidden = ['password', 'access_password', 'remember_token'];

    protected $casts = [
        'password' => 'hashed',
        'access_password' => 'encrypted',
        'is_active' => 'boolean',
    ];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function modalities()
    {
        return $this->belongsToMany(Modality::class, 'dashsports_modality_student', 'student_id', 'modality_id')
            ->withTimestamps();
    }

    public function scoreEvents()
    {
        return $this->hasMany(GameScoreEvent::class);
    }

    public function stats()
    {
        return $this->hasMany(StudentStat::class);
    }

    public function appNotifications()
    {
        return $this->hasMany(AppNotification::class);
    }
}
