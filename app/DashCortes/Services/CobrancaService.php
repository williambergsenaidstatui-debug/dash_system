<?php

namespace App\DashCortes\Services;

use App\DashCortes\Models\AgendamentoModel;
use App\DashCortes\Models\Cobranca;
use App\DashCortes\Models\LojaModel;
use App\DashCortes\Models\PrecoAssinatura;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CobrancaService
{
    public function __construct(private AsaasService $asaas, private AgendaService $agenda) {}

    public function agendamento(AgendamentoModel $reserva, string $metodo): Cobranca
    {
        return DB::transaction(function () use ($reserva, $metodo) {
            $loja = LojaModel::lockForUpdate()->findOrFail($reserva->loja_id);
            $reserva = AgendamentoModel::lockForUpdate()->findOrFail($reserva->id);
            abort_unless($loja->estaDisponivel() && $reserva->status === 'aguardando_pagamento' && $reserva->reserva_ate?->isFuture(), 409, 'A reserva não aguarda pagamento ou já expirou.');
            $this->chaveDaLoja($loja);

            return $reserva->prepararCobranca($metodo);
        }, 3);
    }

    public function mensalidade(LojaModel $loja, string $metodo): Cobranca
    {
        $valor = PrecoAssinatura::atual();
        abort_unless($valor > 0 && filled(config('dashcortes.asaas.api_key')), 409, 'A mensalidade ainda não está configurada.');

        return DB::transaction(function () use ($loja, $metodo, $valor) {
            LojaModel::lockForUpdate()->findOrFail($loja->id);
            $assinatura = $loja->assinatura()->firstOrFail();
            abort_if($assinatura->status === 'cancelada', 409, 'A assinatura foi cancelada.');
            $hoje = today(HorariosLojaService::TIMEZONE);
            abort_if($assinatura->vigenteAte()?->toDateString() > $hoje->toDateString(), 409, 'A assinatura está vigente.');

            return $assinatura->cobrancaAtual() ?? $assinatura->cobrancas()->firstOrCreate(['ciclo' => $assinatura->cicloAtual()], [
                'referencia' => Str::uuid()->toString(), 'loja_id' => $loja->id, 'user_id' => $loja->user_id,
                'metodo' => $metodo, 'valor_centavos' => $valor, 'vencimento_em' => $hoje->toDateString(),
            ]);
        }, 3);
    }

    public function emitir(Cobranca $charge, array $payer): Cobranca
    {
        return Cache::lock('asaas-charge:'.$charge->id, 150)->block(5, function () use ($charge, $payer) {
            $charge->refresh();
            abort_unless(in_array($charge->status, ['pendente', 'emitindo', 'revisao'], true), 409, 'A cobrança não pode mais ser emitida.');
            if ($charge->agendamento_id) {
                $reserva = $charge->agendamento;
                abort_unless($reserva->status === 'aguardando_pagamento' && $reserva->reserva_ate?->isFuture(), 409, 'A reserva expirou.');
            } else {
                abort_if($charge->assinatura->status === 'cancelada', 409, 'A assinatura foi cancelada.');
                abort_if($charge->assinatura->liberada_ate?->toDateString() > today(HorariosLojaService::TIMEZONE)->toDateString(), 409, 'A assinatura está vigente.');
            }

            $key = $this->chave($charge);
            if (! $charge->asaas_payment_id) {
                $customer = $charge->asaas_customer_id;
                if (! $customer) {
                    $reference = 'dashcortes:usuario:'.$charge->user_id;
                    $customers = $this->asaas->request('get', '/customers', ['externalReference' => $reference], $key);
                    $record = collect($customers['data'] ?? [])->first(fn ($row) => ($row['cpfCnpj'] ?? '') === $payer['cpfCnpj']);
                    $record ??= $this->asaas->request('post', '/customers', [...$payer, 'externalReference' => $reference, 'notificationDisabled' => true], $key);
                    abort_unless(filled($record['id'] ?? null), 502, 'Cliente não retornado pelo Asaas.');
                    $customer = $record['id'];
                    $charge->update(['asaas_customer_id' => $customer]);
                }

                $payment = $this->buscarPorReferencia($charge, $key);
                if (! $payment) {
                    abort_if(in_array($charge->status, ['emitindo', 'revisao'], true), 409, 'A emissão anterior precisa ser conciliada.');
                    $charge->update(['status' => 'emitindo']);
                    try {
                        $payment = $this->asaas->request('post', '/payments', [
                            'customer' => $customer, 'billingType' => $charge->metodo,
                            'value' => $charge->valor_centavos / 100,
                            'dueDate' => max(today(HorariosLojaService::TIMEZONE)->toDateString(), $charge->vencimento_em->toDateString()),
                            'externalReference' => $charge->referencia,
                            'description' => $charge->assinatura_id ? 'Mensalidade DashCortes' : 'Agendamento DashCortes',
                        ], $key);
                    } catch (\Throwable $exception) {
                        $charge->update(['status' => $exception instanceof ValidationException ? 'pendente' : 'revisao']);
                        throw $exception;
                    }
                }

                $this->vincular($charge, $payment);
            }

            if ($charge->metodo === 'PIX' && ! $charge->pix) {
                $pix = $this->asaas->request('get', '/payments/'.rawurlencode($charge->asaas_payment_id).'/pixQrCode', [], $key);
                $charge->update(['pix' => array_intersect_key($pix, array_flip(['payload', 'encodedImage', 'expirationDate']))]);
            }

            return $charge->refresh();
        });
    }

    public function reconciliar(Cobranca $charge): void
    {
        Cache::lock('asaas-charge:'.$charge->id, 150)->block(5, function () use ($charge) {
            $charge->refresh();
            $key = $this->chave($charge);
            if (! $charge->asaas_payment_id) {
                $payment = $this->buscarPorReferencia($charge, $key);
                if (! $payment) {
                    return;
                }
                $this->vincular($charge, $payment);
            }

            $payment = $this->asaas->request('get', '/payments/'.rawurlencode($charge->asaas_payment_id), [], $key);
            $this->validar($charge, $payment);

            DB::transaction(function () use ($charge, $payment) {
                $loja = LojaModel::lockForUpdate()->findOrFail($charge->loja_id);
                $locked = Cobranca::lockForUpdate()->findOrFail($charge->id);
                $status = $payment['status'] ?? '';
                if (in_array($status, ['REFUNDED', 'REFUND_REQUESTED', 'CHARGEBACK_REQUESTED', 'CHARGEBACK_DISPUTE', 'AWAITING_CHARGEBACK_REVERSAL'], true)) {
                    $locked->update(['status' => 'estornado']);
                    $locked->agendamento?->update(['status' => 'cancelado', 'reserva_ate' => null]);
                    if ($locked->assinatura_id && ! $locked->assinatura->cobrancas()->where('status', 'pago')->where('id', '>', $locked->id)->exists()) {
                        $locked->assinatura->update(['status' => 'suspensa', 'ativa_ate' => null]);
                    }

                    return;
                }
                if ($locked->pago_em || $locked->status === 'estornado') {
                    return;
                }

                if (! in_array($status, ['RECEIVED', 'CONFIRMED'], true)) {
                    if ($payment['deleted'] ?? false) {
                        $locked->update(['status' => 'cancelada']);
                    } elseif ($status === 'OVERDUE') {
                        $locked->update(['status' => 'vencida']);
                    } elseif ($status === 'AWAITING_RISK_ANALYSIS') {
                        $locked->update(['status' => 'processando']);
                    } elseif ($status === 'PENDING') {
                        $locked->update(['status' => 'pendente']);
                    }

                    return;
                }

                $locked->update(['status' => 'pago', 'pago_em' => now()]);
                if ($assinatura = $locked->assinatura) {
                    $assinatura->update([
                        'status' => $assinatura->status === 'cancelada' ? 'cancelada' : 'ativa',
                        'ativa_ate' => $assinatura->inicioDaExtensao()->addMonthNoOverflow()->toDateString(),
                    ]);
                }

                if ($reserva = $locked->agendamento) {
                    $data = $reserva->inicio->setTimezone(HorariosLojaService::TIMEZONE)->toDateString();
                    $confirmar = $loja->estaDisponivel() && $reserva->profissional->ativo
                        && $reserva->status === 'aguardando_pagamento' && $reserva->reserva_ate?->isFuture()
                        && collect($this->agenda->disponibilidade($loja, $reserva->profissional, $data, $reserva->duracao_minutos, $reserva->id))
                            ->contains('inicio', $reserva->inicio->toIso8601String());
                    $reserva->update(['status' => $confirmar ? 'confirmado' : 'pago_revisao', 'reserva_ate' => null]);
                }
            }, 3);
        });
    }

    private function buscarPorReferencia(Cobranca $charge, ?string $key): ?array
    {
        $payments = $this->asaas->request('get', '/payments', ['externalReference' => $charge->referencia], $key);

        return collect($payments['data'] ?? [])->first(fn ($row) => ($row['externalReference'] ?? '') === $charge->referencia);
    }

    private function vincular(Cobranca $charge, array $payment): void
    {
        $this->validar($charge, $payment);
        $charge->update(['asaas_payment_id' => $payment['id'], 'fatura_url' => $payment['invoiceUrl'] ?? null, 'status' => 'pendente']);
    }

    private function validar(Cobranca $charge, array $payment): void
    {
        abort_unless(filled($payment['id'] ?? null)
            && (! $charge->asaas_payment_id || $payment['id'] === $charge->asaas_payment_id)
            && ($payment['externalReference'] ?? null) === $charge->referencia
            && ($payment['customer'] ?? null) === $charge->asaas_customer_id
            && (int) round(($payment['value'] ?? 0) * 100) === $charge->valor_centavos, 422, 'Cobrança divergente.');
    }

    private function chave(Cobranca $charge): ?string
    {
        return $charge->assinatura_id ? null : $this->chaveDaLoja($charge->loja);
    }

    private function chaveDaLoja(LojaModel $loja): string
    {
        abort_unless(config('dashcortes.recebimento') === 'direto', 409, 'O recebimento de serviços ainda não foi definido.');

        return $this->asaas->storeKey($loja);
    }
}
