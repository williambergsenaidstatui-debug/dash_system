<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashcortes_users', function (Blueprint $table) {
            $table->string('telefone', 20)->nullable();
            $table->string('papel', 20)->default('cliente');
        });

        Schema::create('dashcortes_lojas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('dashcortes_users');
            $table->string('slug', 64)->unique();
            $table->string('nome');
            $table->string('tipo', 20);
            $table->text('descricao')->nullable();
            $table->string('endereco')->nullable();
            $table->string('telefone', 20)->nullable();
            $table->string('imagem')->nullable();
            $table->string('imagem_capa')->nullable();
            $table->json('galeria')->nullable();
            $table->string('cor', 7)->default('#17365D');
            $table->json('horarios_funcionamento')->nullable();
            $table->unsignedSmallInteger('antecedencia_cancelamento')->default(120);
            $table->boolean('ativo')->default(true);
            $table->boolean('publicado')->default(false);
            $table->boolean('pagamento_antecipado')->default(false);
            $table->text('asaas_api_key')->nullable();
            $table->timestamps();
        });

        Schema::create('dashcortes_servicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loja_id')->constrained('dashcortes_lojas');
            $table->string('nome');
            $table->text('descricao')->nullable();
            $table->unsignedInteger('preco_centavos');
            $table->unsignedSmallInteger('duracao_minutos');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('dashcortes_profissionais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loja_id')->constrained('dashcortes_lojas');
            $table->string('nome');
            $table->string('especialidade')->nullable();
            $table->string('imagem')->nullable();
            $table->json('horarios_funcionamento')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('dashcortes_profissional_servico', function (Blueprint $table) {
            $table->foreignId('profissional_id')->constrained('dashcortes_profissionais');
            $table->foreignId('servico_id')->constrained('dashcortes_servicos');
            $table->primary(['profissional_id', 'servico_id']);
        });

        Schema::create('dashcortes_bloqueios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profissional_id')->constrained('dashcortes_profissionais');
            $table->dateTime('inicio');
            $table->dateTime('fim');
            $table->string('motivo')->nullable();
            $table->timestamps();
            $table->index(['profissional_id', 'inicio']);
        });

        Schema::create('dashcortes_agendamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loja_id')->constrained('dashcortes_lojas');
            $table->foreignId('user_id')->constrained('dashcortes_users');
            $table->foreignId('profissional_id')->constrained('dashcortes_profissionais');
            $table->dateTime('inicio');
            $table->dateTime('fim');
            $table->unsignedInteger('valor_centavos');
            $table->unsignedSmallInteger('duracao_minutos');
            $table->json('itens');
            $table->string('status', 32);
            $table->dateTime('reserva_ate')->nullable();
            $table->timestamps();
            $table->index(['profissional_id', 'inicio']);
        });

        Schema::create('dashcortes_assinaturas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loja_id')->unique()->constrained('dashcortes_lojas');
            $table->string('status', 24)->default('pendente');
            $table->date('ativa_ate')->nullable();
            $table->timestamps();
        });

        Schema::create('dashcortes_cobrancas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loja_id')->constrained('dashcortes_lojas');
            $table->foreignId('user_id')->constrained('dashcortes_users');
            $table->foreignId('agendamento_id')->nullable()->unique()->constrained('dashcortes_agendamentos');
            $table->foreignId('assinatura_id')->nullable()->constrained('dashcortes_assinaturas');
            $table->string('ciclo')->nullable()->unique();
            $table->uuid('referencia')->unique();
            $table->string('asaas_payment_id')->nullable()->unique();
            $table->string('asaas_customer_id')->nullable();
            $table->string('status', 32)->default('pendente');
            $table->string('metodo', 16);
            $table->unsignedInteger('valor_centavos');
            $table->date('vencimento_em');
            $table->dateTime('pago_em')->nullable();
            $table->text('fatura_url')->nullable();
            $table->json('pix')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['dashcortes_cobrancas', 'dashcortes_assinaturas', 'dashcortes_agendamentos', 'dashcortes_bloqueios', 'dashcortes_profissional_servico', 'dashcortes_profissionais', 'dashcortes_servicos', 'dashcortes_lojas'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('dashcortes_users', fn (Blueprint $table) => $table->dropColumn(['telefone', 'papel']));
    }
};
