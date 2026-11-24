@php($vigencia = $loja->assinatura?->vigenteAte())
@if(\App\DashCortes\Models\PrecoAssinatura::atual() <= 0)
    <span class="situacao ativa">Acesso liberado</span>
@elseif($loja->temAcessoAoPainel())
    <span class="situacao ativa">Vigente</span>
    <small>Expira em {{ $vigencia->format('d/m/Y') }}</small>
@else
    <span class="situacao">{{ match($loja->assinatura?->status) {
        'cancelada' => 'Cancelada',
        'suspensa' => 'Suspensa',
        default => $vigencia ? 'Expirada' : 'Pendente',
    } }}</span>
@endif
