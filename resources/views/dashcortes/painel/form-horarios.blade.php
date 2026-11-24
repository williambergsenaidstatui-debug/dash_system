@php
    $formulario = $profissional ? 'horarios-'.$profissional->id : 'horarios-loja';
    $enviado = old('_painel_form') === $formulario;
    $horarios = $profissional ? $profissional->horarios_funcionamento : $loja->horarios_funcionamento;
    $dias = (array) ($enviado ? old('dias', []) : ($horarios['dias'] ?? []));
    $datas = (array) ($enviado ? old('datas_fechadas', []) : ($horarios['datas_fechadas'] ?? []));
    $herdar = $profissional && ($enviado ? old('usar_horario_loja') : $horarios === null);
@endphp
<form class="form-horarios" method="post" action="{{ $profissional ? route('dashcortes.painel.profissionais.horarios', [$loja, $profissional->id]) : route('dashcortes.painel.horarios', $loja) }}">
    @csrf @method('PUT')
    <input type="hidden" name="_painel_form" value="{{ $formulario }}">
    <input type="hidden" name="formulario_horarios" value="1">
    @if($profissional)
        <label class="marcacao"><input type="checkbox" name="usar_horario_loja" value="1" data-herdar @checked($herdar)> Seguir o horário da loja</label>
        <p class="ajuda">Os períodos personalizados ficam limitados ao expediente da loja.</p>
    @endif
    <div class="horarios-editaveis" data-horarios>
        @if($profissional)
            <input type="hidden" name="intervalo_minutos" value="{{ $loja->horarios_funcionamento['intervalo_minutos'] ?? 30 }}">
        @else
            <label class="campo-curto">Intervalo entre horários (min) <input type="number" name="intervalo_minutos" min="5" max="120" required value="{{ $enviado ? old('intervalo_minutos') : ($horarios['intervalo_minutos'] ?? 30) }}"></label>
        @endif
        <div class="semana">
            @foreach(\App\DashCortes\Services\HorariosLojaService::DIAS as $dia => $nomeDia)
                <fieldset class="dia" data-lista data-limite="4">
                    <legend>{{ $nomeDia }}</legend>
                    <div class="periodos" data-itens>
                        @foreach((array) ($dias[$dia] ?? []) as $indice => $periodo)
                            @include('dashcortes.painel.periodo', ['indice' => $indice, 'periodo' => (array) $periodo])
                        @endforeach
                    </div>
                    <span class="ajuda" data-vazio>Fechado</span>
                    <button class="botao discreto" type="button" data-adicionar>+ Adicionar período</button>
                    <template>@include('dashcortes.painel.periodo', ['indice' => '__indice__', 'periodo' => []])</template>
                </fieldset>
            @endforeach
        </div>
        <div class="fechamentos" data-lista data-limite="366">
            <h3>{{ $profissional ? 'Datas de folga' : 'Fechamentos excepcionais' }}</h3>
            <div class="periodos" data-itens>
                @foreach($datas as $data)
                    @include('dashcortes.painel.data-fechada', ['data' => $data])
                @endforeach
            </div>
            <span class="ajuda" data-vazio>Nenhuma data adicionada.</span>
            <button class="botao discreto" type="button" data-adicionar>+ Adicionar data</button>
            <template>@include('dashcortes.painel.data-fechada', ['data' => ''])</template>
        </div>
    </div>
    <div class="acoes"><button class="botao principal">Salvar horários</button></div>
</form>
