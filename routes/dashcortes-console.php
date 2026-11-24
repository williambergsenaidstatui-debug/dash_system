<?php

use App\DashCortes\Models\AgendamentoModel;
use App\DashCortes\Models\Cobranca;
use App\DashCortes\Models\LojaModel;
use App\DashCortes\Models\User;
use App\DashCortes\Services\AsaasService;
use App\DashCortes\Services\CobrancaService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

Artisan::command('dashcortes:admin {email}', function () {
    $email = trim($this->argument('email'));
    if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']])->fails()) {
        $this->error('Informe um e-mail válido.');

        return 1;
    }

    $user = User::where('email', $email)->first();
    if ($user) {
        if (! in_array($user->papel, ['cliente', 'suporte', 'admin'], true)) {
            $this->error('Esse e-mail pertence a uma conta de loja. Use outro e-mail para a administração.');

            return 1;
        }

        $user->forceFill(['papel' => 'admin'])->save();
        $this->info('Conta administrativa configurada. Entre em /dashcortes/login com sua senha atual.');

        return 0;
    }

    if (! $this->input->isInteractive()) {
        $this->error('Execute o comando no terminal interativo para definir a senha da nova conta.');

        return 1;
    }

    $senha = (string) $this->secret('Senha da nova conta (mínimo de 12 caracteres)', false);
    if (mb_strlen($senha) < 12 || strlen($senha) > 72) {
        $this->error('A senha precisa ter pelo menos 12 caracteres e ocupar até 72 bytes.');

        return 1;
    }
    if ($senha !== $this->secret('Confirme a senha', false)) {
        $this->error('As senhas digitadas são diferentes.');

        return 1;
    }

    try {
        $user = new User(['name' => 'Administrador', 'email' => $email, 'password' => $senha]);
        $user->forceFill(['papel' => 'admin'])->save();
    } catch (UniqueConstraintViolationException) {
        $this->error('Esse e-mail foi cadastrado durante a operação. Confira a conta antes de executar o comando novamente.');

        return 1;
    }
    $this->info('Conta administrativa criada. Entre em /dashcortes/login com o e-mail e a senha definidos.');

    return 0;
})->purpose('Cria uma conta administrativa ou promove uma conta existente');

Artisan::command('dashcortes:asaas-chave {slug}', function (AsaasService $asaas) {
    $loja = LojaModel::where('slug', $this->argument('slug'))->firstOrFail();
    $key = trim((string) $this->secret('Chave Asaas da própria loja'));
    if ($key === '') {
        $this->error('Informe a chave da loja.');

        return 1;
    }
    try {
        $asaas->conectarLoja($loja, $key);
    } catch (ValidationException $exception) {
        $this->error($exception->getMessage());

        return 1;
    }
    $this->info('Chave salva com criptografia.');

    return 0;
});

Artisan::command('dashcortes:conciliar', function (CobrancaService $service) {
    AgendamentoModel::where('status', 'aguardando_pagamento')->where('reserva_ate', '<=', now())
        ->update(['status' => 'expirado', 'reserva_ate' => null]);
    $falhas = 0;
    Cobranca::whereIn('status', ['pendente', 'processando', 'revisao', 'emitindo', 'vencida'])
        ->where(fn ($query) => $query->whereNotNull('asaas_payment_id')->orWhereIn('status', ['revisao', 'emitindo']))
        ->eachById(function (Cobranca $charge) use ($service, &$falhas) {
            try {
                $service->reconciliar($charge);
            } catch (Exception $exception) {
                $falhas++;
                $this->error("Falha na conciliação da cobrança {$charge->id}.");
                report($exception);
            }
        });

    return $falhas ? 1 : 0;
});

Schedule::command('dashcortes:conciliar')->everyFiveMinutes()->withoutOverlapping();
