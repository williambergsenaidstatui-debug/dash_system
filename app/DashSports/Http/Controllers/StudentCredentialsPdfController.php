<?php

namespace App\DashSports\Http\Controllers;

use App\DashSports\Models\Room;
use App\DashSports\Models\Student;
use App\Http\Controllers\Controller;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Hash;

class StudentCredentialsPdfController extends Controller
{
    public function __invoke(?Room $room = null)
    {
        $rooms = Room::query()->when($room, fn ($query) => $query->whereKey($room->id))
            ->with(['students' => fn ($query) => $query->orderBy('name')->orderBy('id')])
            ->orderBy('level')->orderBy('name')->get();

        $groups = $rooms->map(fn ($item) => [
            'name' => $item->name,
            'level' => $item->level,
            'students' => $item->students,
        ]);
        if (! $room) {
            $unassigned = Student::whereNull('room_id')->orderBy('name')->get();
            if ($unassigned->isNotEmpty()) {
                $groups->push(['name' => 'Alunos sem sala', 'level' => '', 'students' => $unassigned]);
            }
        }

        // Never print a stale credential if the authentication password changed elsewhere.
        foreach ($groups as $group) {
            foreach ($group['students'] as $student) {
                $password = $student->access_password;
                $student->pdf_password = $password && Hash::check($password, $student->password)
                    ? $password : 'Indisponível - redefina em Participantes';
            }
        }

        $pdf = new Dompdf(['isRemoteEnabled' => false, 'isPhpEnabled' => false]);
        $pdf->loadHtml(view('dashsports.teacher.credentials-pdf', compact('groups'))->render());
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="alunos-'.($room ? 'sala-'.$room->id : 'todas-as-salas').'.pdf"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
