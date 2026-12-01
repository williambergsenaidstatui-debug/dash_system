<?php

namespace App\DashSports\Http\Controllers;

use App\DashSports\Models\AppNotification;
use App\DashSports\Models\StudentStat;
use App\DashSports\Services\StudentDashboardData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentDashboardController extends Controller
{
    public function dashboard(StudentDashboardData $dashboardData)
    {
        $student = Auth::guard('dashsports_student')->user();

        $room = $student?->room;
        $notifications = $student->appNotifications()->latest()->orderByDesc('id')->take(8)->get();

        return view('dashsports.student.dashboard', array_merge($dashboardData->forRoom($room), [
            'student' => $student,
            'room' => $room,
            'notifications' => $notifications,
            'unreadNotifications' => $student->appNotifications()->where('is_read', false)->count(),
        ]));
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
