<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashcortes_chamados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loja_id')->constrained('dashcortes_lojas');
            $table->string('assunto');
            $table->string('status', 24)->default('aberto');
            $table->string('prioridade', 16)->default('normal');
            $table->timestamps();
        });
        Schema::create('dashcortes_mensagens_chamado', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamado_id')->constrained('dashcortes_chamados');
            $table->foreignId('user_id')->constrained('dashcortes_users');
            $table->text('mensagem');
            $table->timestamps();
        });
        Schema::create('dashcortes_auditoria_admin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('dashcortes_users');
            $table->string('acao');
            $table->string('alvo');
            $table->text('alteracoes');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashcortes_auditoria_admin');
        Schema::dropIfExists('dashcortes_mensagens_chamado');
        Schema::dropIfExists('dashcortes_chamados');
    }
};
