<?php

namespace App\Console\Commands;

use App\DashSports\Models\Student;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PrepareStudentCredentials extends Command
{
    protected $signature = 'dashsports:prepare-student-credentials';

    protected $description = 'Define uma senha informada para alunos sem credencial exportável';

    public function handle(): int
    {
        $password = $this->secret('Senha de acesso para os alunos antigos');
        if (! is_string($password) || strlen($password) < 7 || strlen($password) > 72) {
            $this->error('Informe uma senha entre 7 e 72 bytes.');

            return self::FAILURE;
        }

        $count = DB::transaction(function () use ($password) {
            $count = 0;
            Student::whereNull('access_password')->chunkById(100, function ($students) use ($password, &$count) {
                foreach ($students as $student) {
                    $student->password = $password;
                    $student->access_password = $password;
                    $student->setRememberToken(Str::random(60));
                    $student->save();
                    $count++;
                }
            });

            return $count;
        });
        $this->info($count.' aluno(s) atualizado(s).');

        return self::SUCCESS;
    }
}
