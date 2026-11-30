<?php

namespace App\DashSports\Models;

use Illuminate\Database\Eloquent\Model;

class StudentStat extends Model
{
    protected $table = 'dashsports_student_stats';

    protected $fillable = ['student_id', 'room_id', 'modality_id', 'games_played', 'points', 'average'];

    protected $casts = [
        'average' => 'decimal:2',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function modality()
    {
        return $this->belongsTo(Modality::class);
    }
}
