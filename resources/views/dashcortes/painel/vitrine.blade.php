<p class="introducao">Atualize as informações, as cores e as fotos que seus clientes veem na página de agendamento.</p>
@include('dashcortes.painel.cores-vitrine')
<form class="pilha" method="post" action="{{ route('dashcortes.painel.loja', $loja) }}" enctype="multipart/form-data">
    @csrf @method('PATCH')
    <section class="cartao">
        <h2>Informações da loja</h2>
        <div class="campos">
            <label>Nome da loja <input name="nome" value="{{ old('nome', $loja->nome) }}" required maxlength="120"></label>
            <label>Frase da vitrine <input name="frase_vitrine" value="{{ old('frase_vitrine', $loja->frase_vitrine) }}" maxlength="120"></label>
            <label>Tipo de estabelecimento
                <select name="tipo">
                    <option value="barbearia" @selected(old('tipo', $loja->tipo) === 'barbearia')>Barbearia</option>
                    <option value="salao" @selected(old('tipo', $loja->tipo) === 'salao')>Salão de beleza</option>
                </select>
            </label>
            <label>Endereço <input name="endereco" value="{{ old('endereco', $loja->endereco) }}" maxlength="255"></label>
            <label>Telefone <input name="telefone" type="tel" value="{{ old('telefone', $loja->telefone) }}" maxlength="20"></label>
            <label class="campo-completo">Sobre o espaço <textarea name="descricao" rows="4" maxlength="3000">{{ old('descricao', $loja->descricao) }}</textarea></label>
            <label>Serviço em destaque
                <select name="servico_destaque_id"><option value="">Escolher automaticamente</option>
                    @foreach($loja->servicos()->where('ativo', true)->orderBy('nome')->get() as $servico)
                        <option value="{{ $servico->id }}" @selected((string) old('servico_destaque_id', $loja->servico_destaque_id) === (string) $servico->id)>{{ $servico->nome }}</option>
                    @endforeach
                </select>
            </label>
        </div>
    </section>
    <section class="cartao">
        <h2>Fotos da vitrine</h2>
        <p class="ajuda">Envie arquivos JPG, PNG ou WebP de até 5 MB por foto.</p>
        <div class="campos">
            @foreach(['imagem' => ['Foto de perfil', 'foto_perfil'], 'imagem_capa' => ['Foto de capa', 'foto_capa']] as $campo => [$rotulo, $nome])
                <div class="campo-foto">
                    @if($loja->{$campo}) <img src="{{ $loja->{$campo} }}" alt="{{ $rotulo }} atual"> @endif
                    <label>{{ $rotulo }} <input type="file" name="{{ $nome }}" accept="image/jpeg,image/png,image/webp"></label>
                    @if($loja->{$campo})
                        <label class="marcacao"><input type="checkbox" name="remover_{{ $campo }}" value="1" @checked(old('remover_'.$campo))> Remover foto atual</label>
                    @endif
                </div>
            @endforeach
            <label>Enquadramento horizontal da capa <output data-foco-x-valor>{{ $loja->foco_capa_x ?? 50 }}%</output><input type="range" name="foco_capa_x" min="0" max="100" value="{{ old('foco_capa_x', $loja->foco_capa_x ?? 50) }}" data-foco-x></label>
            <label>Enquadramento vertical da capa <output data-foco-y-valor>{{ $loja->foco_capa_y ?? 50 }}%</output><input type="range" name="foco_capa_y" min="0" max="100" value="{{ old('foco_capa_y', $loja->foco_capa_y ?? 50) }}" data-foco-y></label>
        </div>
    </section>
    <section class="cartao">
        <div class="titulo-secao"><h2>Galeria da barbearia</h2><span>{{ count($loja->galeria ?? []) }} de 12 fotos</span></div>
        @if($loja->fotosDaGaleria())
            <div class="fotos-galeria" data-galeria-painel>
                @foreach($loja->fotosDaGaleria() as $indice => $foto)
                    @php($chave = hash('sha256', $foto['url']))
                    <div class="campo-foto galeria-item" data-galeria-item>
                        <img src="{{ $foto['url'] }}" alt="Foto {{ $loop->iteration }} da galeria" loading="lazy">
                        <input type="hidden" name="galeria[{{ $indice }}][url]" value="{{ $foto['url'] }}">
                        <label>Categoria <select name="galeria[{{ $indice }}][categoria]"><option value="cortes" @selected($foto['categoria'] === 'cortes')>Cortes</option><option value="barbearia" @selected($foto['categoria'] === 'barbearia')>A barbearia</option></select></label>
                        <label>Legenda <input name="galeria[{{ $indice }}][legenda]" value="{{ $foto['legenda'] }}" maxlength="120" placeholder="Opcional"></label>
                        <label class="marcacao"><input type="radio" name="destaque_galeria" value="{{ $foto['url'] }}" @checked($foto['destaque'] || (!collect($loja->fotosDaGaleria())->contains('destaque', true) && $loop->first))> Imagem em destaque</label>
                        <div class="acoes-foto"><button type="button" data-mover-foto="cima" aria-label="Mover foto para cima">↑</button><button type="button" data-mover-foto="baixo" aria-label="Mover foto para baixo">↓</button></div>
                        <label class="marcacao"><input type="checkbox" name="remover_fotos[]" value="{{ $chave }}" @checked(in_array($chave, (array) old('remover_fotos', []), true))> Remover <span class="visualmente-oculto">foto {{ $loop->iteration }}</span></label>
                    </div>
                @endforeach
            </div>
        @endif
        <div class="campos envio-galeria"><label>Adicionar fotos <input type="file" name="fotos_galeria[]" accept="image/jpeg,image/png,image/webp" multiple></label><label>Categoria das novas fotos <select name="categoria_novas"><option value="cortes">Cortes</option><option value="barbearia">A barbearia</option></select></label><label>Legenda das novas fotos <input name="legenda_novas" maxlength="120" placeholder="Opcional"></label></div>
    </section>
    <div class="acoes"><button class="botao principal">Salvar vitrine</button></div>
</form>
