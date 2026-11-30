<?php

namespace App\DashSports\Http\Controllers;

use App\DashSports\Models\AppNotification;
use App\DashSports\Models\Game;
use App\DashSports\Models\RoomStat;
use App\DashSports\Models\StudentStat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentDashboardController extends Controller
{
    public function dashboard()
    {
        $student = Auth::guard('dashsports_student')->user();

        $room = $student?->room;
        $roomStats = $room ? RoomStat::query()->where('room_id', $room->id)->get() : collect();
        $games = $room ? Game::query()->with(['modality', 'homeRoom', 'awayRoom', 'tournament'])->where(function ($query) use ($room) {
            $query->where('home_room_id', $room->id)
                ->orWhere('away_room_id', $room->id);
        })->latest('scheduled_at')->take(5)->get() : collect();
        $notifications = $student->appNotifications()->latest()->take(8)->get();

        return view('dashsports.student.dashboard', [
            'student' => $student,
            'room' => $room,
            'roomStats' => $roomStats,
            'games' => $games,
            'notifications' => $notifications,
            'unreadNotifications' => $notifications->where('is_read', false)->count(),
        ]);
    }

    public function profile()
    {
        $student = Auth::guard('dashsports_student')->user();
        $student->load(['room', 'modalities']);

        $stats = StudentStat::query()
            ->with('modality')
            ->where('student_id', $student->id)
            ->orderByDesc('points')
            ->get();

        $rankPositions = $stats->mapWithKeys(function (StudentStat $stat) use ($student) {
            $ranking = StudentStat::query()
                ->where('modality_id', $stat->modality_id)
                ->orderByDesc('points')
                ->orderByDesc('average')
                ->pluck('student_id')
                ->values();

            return [$stat->modality_id => $ranking->search($student->id) + 1];
        });

        return view('dashsports.student.profile', [
            'student' => $student,
            'stats' => $stats,
            'rankPositions' => $rankPositions,
            'notifications' => $student->appNotifications()->latest()->take(8)->get(),
        ]);
    }

    public function markNotificationRead(AppNotification $notification)
    {
        $student = Auth::guard('dashsports_student')->user();
        abort_unless($notification->student_id === $student->id, 403);

        $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return back()->with('success', 'Notificação marcada como lida.');
    }

    public function clearNotifications(Request $request)
    {
        $student = Auth::guard('dashsports_student')->user();
        $student->appNotifications()->delete();

        return back()->with('success', 'Notificações limpas.');
    }
}
