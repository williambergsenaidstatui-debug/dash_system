<?php

namespace App\DashCortes\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPassword extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $loja = request()->route('loja');
        $dados = ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()];
        $url = $loja
            ? route('dashcortes.lojas.password.reset', ['loja' => $loja, ...$dados])
            : route('dashcortes.password.reset', $dados);

        return (new MailMessage)->subject('Recupere sua senha | DashCortes')->view([
            'html' => 'dashcortes.emails.password-reset',
            'text' => 'dashcortes.emails.password-reset-text',
        ], [
            'nome' => $notifiable->name,
            'urlRedefinicao' => $url,
            'validadeMinutos' => config('auth.passwords.dashcortes.expire'),
        ]);
    }
}
