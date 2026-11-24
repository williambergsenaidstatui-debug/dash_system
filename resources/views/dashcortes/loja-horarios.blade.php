<dl class="store-hours">
    @foreach(\App\DashCortes\Services\HorariosLojaService::DIAS as $dia => $nomeDia)
        <div>
            <dt>{{ $nomeDia }}</dt>
            <dd>
                @forelse(collect($dias[$dia] ?? [])->sortBy('inicio') as $periodo)
                    <span>{{ $periodo['inicio'] }}–{{ $periodo['fim'] }}</span>
                @empty
                    <span class="muted">Fechado</span>
                @endforelse
            </dd>
        </div>
    @endforeach
</dl>
