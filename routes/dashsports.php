<?php

use App\DashSports\Http\Controllers\AuthController;
use App\DashSports\Http\Controllers\PaulaoController;
use App\DashSports\Http\Controllers\StudentDashboardController;
use App\DashSports\Http\Controllers\TeacherDashboardController;
use App\DashSports\Http\Middleware\AuthenticateStudent;
use App\DashSports\Http\Middleware\AuthenticateTeacher;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('dashsports.welcome');
})->name('home');
Route::get('/paulao', [PaulaoController::class, 'index'])->name('paulao.inicio');
Route::get('/acompanhar', \App\DashSports\Http\Controllers\PublicDashboardController::class)->name('public.dashboard');

Route::get('/professor/cadastro', [AuthController::class, 'teacherRegister'])->name('teacher.register');
Route::post('/professor/cadastro', [AuthController::class, 'teacherStore'])->name('teacher.register.store')->middleware('throttle:5,1');
Route::get('/professor/login', [AuthController::class, 'teacherLogin'])->name('teacher.login');
Route::post('/professor/login', [AuthController::class, 'teacherAuthenticate'])->name('teacher.login.store')->middleware('throttle:5,1');

Route::get('/aluno/login', [AuthController::class, 'studentLogin'])->name('student.login');
Route::post('/aluno/login', [AuthController::class, 'studentAuthenticate'])->name('student.login.store')->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware([AuthenticateTeacher::class])->group(function () {
    Route::get('/professor/pontos', \App\DashSports\Http\Controllers\TeacherPointsController::class)->name('teacher.points');
    Route::get('/professor/salas/alunos.pdf', \App\DashSports\Http\Controllers\StudentCredentialsPdfController::class)->name('teacher.rooms.credentials');
    Route::get('/professor/salas/{room}/alunos.pdf', \App\DashSports\Http\Controllers\StudentCredentialsPdfController::class)->name('teacher.rooms.credentials.show');
    Route::get('/professor/dashboard', [TeacherDashboardController::class, 'dashboard'])->name('teacher.dashboard');
    Route::get('/professor/modalidades', [TeacherDashboardController::class, 'modalities'])->name('teacher.modalities');
    Route::post('/professor/modalidades', [TeacherDashboardController::class, 'storeModality'])->name('teacher.modalities.store');
    Route::put('/professor/modalidades/{modality}', [TeacherDashboardController::class, 'updateModality'])->name('teacher.modalities.update');
    Route::delete('/professor/modalidades/{modality}', [TeacherDashboardController::class, 'destroyModality'])->name('teacher.modalities.destroy');
    Route::get('/professor/salas', [TeacherDashboardController::class, 'rooms'])->name('teacher.rooms');
    Route::post('/professor/salas', [TeacherDashboardController::class, 'storeRoom'])->name('teacher.rooms.store');
    Route::delete('/professor/salas/{room}', [TeacherDashboardController::class, 'destroyRoom'])->name('teacher.rooms.destroy');
    Route::get('/professor/partidas', [TeacherDashboardController::class, 'games'])->name('teacher.games');
    Route::post('/professor/partidas', [TeacherDashboardController::class, 'storeGame'])->name('teacher.games.store');
    Route::post('/professor/campeonatos', [TeacherDashboardController::class, 'storeTournament'])->name('teacher.tournaments.store');
    Route::delete('/professor/campeonatos/{tournament}', [TeacherDashboardController::class, 'destroyTournament'])->name('teacher.tournaments.destroy');
    Route::put('/professor/partidas/{game}', [TeacherDashboardController::class, 'updateGame'])->name('teacher.games.update');
    Route::delete('/professor/partidas/{game}', [TeacherDashboardController::class, 'destroyTournamentGame'])->name('teacher.tournaments.games.destroy');
    Route::get('/professor/partidas/{game}/salas/{room}/alunos-pontuacao', [TeacherDashboardController::class, 'eligibleScoreStudents'])->name('teacher.games.scores.students');
    Route::get('/professor/participantes', [TeacherDashboardController::class, 'participants'])->name('teacher.participants');
    Route::post('/professor/participantes/alunos', [TeacherDashboardController::class, 'storeParticipant'])->name('teacher.participants.store');
    Route::put('/professor/participantes/alunos/{student}/senha', [TeacherDashboardController::class, 'updateStudentPassword'])->name('teacher.participants.password')->middleware('throttle:20,1');
    Route::post('/professor/participantes', [TeacherDashboardController::class, 'syncParticipants'])->name('teacher.participants.sync');
    Route::get('/professor/partidas/{game}/pontuacao-individual', [TeacherDashboardController::class, 'individualScores'])->name('teacher.games.scores');
    Route::post('/professor/partidas/{game}/pontuacao-individual', [TeacherDashboardController::class, 'storeIndividualScores'])->name('teacher.games.scores.store');
    Route::get('/professor/ranking-alunos', [TeacherDashboardController::class, 'studentRankings'])->name('teacher.student-rankings');
});

Route::middleware([AuthenticateStudent::class])->group(function () {
    Route::get('/aluno/dashboard', [StudentDashboardController::class, 'dashboard'])->name('student.dashboard');
    Route::get('/aluno/perfil-esportivo', [StudentDashboardController::class, 'profile'])->name('student.profile');
    Route::post('/aluno/notificacoes/{notification}/ler', [StudentDashboardController::class, 'markNotificationRead'])->name('student.notifications.read');
    Route::delete('/aluno/notificacoes', [StudentDashboardController::class, 'clearNotifications'])->name('student.notifications.clear');
});
