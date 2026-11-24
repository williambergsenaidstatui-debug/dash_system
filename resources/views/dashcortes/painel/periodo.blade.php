<div class="periodo periodo-horas" data-item>
    <label><span class="visualmente-oculto">Início</span><input type="time" name="dias[{{ $dia }}][{{ $indice }}][inicio]" value="{{ $periodo['inicio'] ?? '' }}" required></label>
    <span aria-hidden="true">às</span>
    <label><span class="visualmente-oculto">Fim</span><input type="time" name="dias[{{ $dia }}][{{ $indice }}][fim]" value="{{ $periodo['fim'] ?? '' }}" required></label>
    <button class="botao remover" type="button" data-remover aria-label="Remover período">×</button>
</div>
