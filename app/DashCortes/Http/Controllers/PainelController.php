<?php

namespace App\DashCortes\Http\Controllers;

use App\DashCortes\Models\Cobranca;
use App\DashCortes\Models\LojaModel;
use App\DashCortes\Models\User;
use App\DashCortes\Services\AgendaService;
use App\DashCortes\Services\AsaasService;
use App\DashCortes\Services\CoresVitrine;
use App\DashCortes\Services\FotosLojaService;
use App\DashCortes\Services\HorariosLojaService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PainelController extends Controller
{
    private const REGRAS_FOTO = ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];

    public function index(Request $request, LojaModel $loja)
    {
        $dia = CarbonImmutable::today(HorariosLojaService::TIMEZONE);
        $mes = $dia->startOfMonth();
        $receita = Cobranca::where('loja_id', $loja->id)->whereNotNull('agendamento_id')->where('status', 'pago');
        $dados = [
            'loja' => $loja,
            'agenda' => $loja->agendamentos()->with('cliente:id,name', 'profissional:id,nome')
                ->where('inicio', '>=', $dia->utc())->where('inicio', '<', $dia->addDay()->utc())->orderBy('inicio')->get(),
            'proximos' => $loja->agendamentos()->where('status', 'confirmado')->where('inicio', '>=', now())->orderBy('inicio')->limit(10)->get(),
            'receita_mes_centavos' => (clone $receita)->where('pago_em', '>=', $mes->utc())->sum('valor_centavos'),
            'receita_mes_anterior_centavos' => (clone $receita)->where('pago_em', '>=', $mes->subMonth()->utc())
                ->where('pago_em', '<', $mes->utc())->sum('valor_centavos'),
            'totais_status' => $loja->agendamentos()->where('inicio', '>=', $mes->utc())->where('inicio', '<', $mes->addMonth()->utc())
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ];

        if ($request->expectsJson()) {
            return $dados;
        }

        $loja->loadCount([
            'servicos as servicos_ativos' => fn ($query) => $query->where('ativo', true),
            'profissionais as profissionais_ativos' => fn ($query) => $query->where('ativo', true),
        ]);
        $dados['proximos']->load('cliente:id,name', 'profissional:id,nome');

        return view('dashcortes.painel', $dados + ['secao' => 'visao']);
    }

    public function gestao(LojaModel $loja, string $secao)
    {
        $dados = match ($secao) {
            'servicos' => ['servicos' => $this->servicos($loja)],
            'equipe' => [
                'profissionais' => $this->profissionais($loja),
                'servicos' => $loja->servicos()->orderBy('nome')->get(),
            ],
            default => [],
        };

        return view('dashcortes.painel', $dados + compact('loja', 'secao'));
    }

    public function atualizarLoja(Request $request, LojaModel $loja, FotosLojaService $fotos)
    {
        $galeriaEnviada = $request->input('galeria');
        if (is_array($galeriaEnviada)) {
            $request->merge(['galeria' => array_map(fn ($foto) => is_string($foto)
                ? ['url' => $foto, 'categoria' => 'cortes', 'legenda' => '']
                : $foto, $galeriaEnviada)]);
        }

        $dados = $request->validate([
            'nome' => ['sometimes', 'required', 'string', 'max:120'],
            'tipo' => ['sometimes', Rule::in(['barbearia', 'salao'])],
            'descricao' => ['nullable', 'string', 'max:3000'],
            'frase_vitrine' => ['sometimes', 'nullable', 'string', 'max:120'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'telefone' => ['nullable', 'string', 'max:20'],
            'imagem' => ['nullable', 'url:http,https', 'max:255'],
            'imagem_capa' => ['nullable', 'url:http,https', 'max:255'],
            'foto_perfil' => self::REGRAS_FOTO,
            'foto_capa' => self::REGRAS_FOTO,
            'fotos_galeria' => ['sometimes', 'array', 'max:12'],
            'fotos_galeria.*' => ['required', ...self::REGRAS_FOTO],
            'categoria_novas' => ['sometimes', Rule::in(['cortes', 'barbearia'])],
            'legenda_novas' => ['nullable', 'string', 'max:120'],
            'remover_imagem' => ['sometimes', 'boolean'],
            'remover_imagem_capa' => ['sometimes', 'boolean'],
            'remover_fotos' => ['sometimes', 'array', 'max:12'],
            'remover_fotos.*' => ['required', 'regex:/^[a-f0-9]{64}$/D'],
            'galeria' => ['sometimes', 'nullable', 'array', 'max:12'],
            'galeria.*.url' => ['required', 'string', 'max:255', 'regex:/^(?:https?:\/\/[^\/\s]+\/[^\s]*|\/[a-z0-9]+(?:-[a-z0-9]+)*\/fotos\/[a-zA-Z0-9]{40}\.(?:jpg|jpeg|png|webp))$/D'],
            'galeria.*.categoria' => ['required', Rule::in(['cortes', 'barbearia'])],
            'galeria.*.legenda' => ['nullable', 'string', 'max:120'],
            'destaque_galeria' => ['nullable', 'string', 'max:255', 'regex:/^(?:https?:\/\/[^\/\s]+\/[^\s]*|\/[a-z0-9]+(?:-[a-z0-9]+)*\/fotos\/[a-zA-Z0-9]{40}\.(?:jpg|jpeg|png|webp))$/D'],
            'cor' => ['sometimes', 'string', 'regex:'.CoresVitrine::HEX],
            'cor_fundo' => ['sometimes', 'nullable', 'string', 'regex:'.CoresVitrine::HEX],
            'cor_texto' => ['sometimes', 'nullable', 'string', 'regex:'.CoresVitrine::HEX],
            'foco_capa_x' => ['sometimes', 'integer', 'between:0,100'],
            'foco_capa_y' => ['sometimes', 'integer', 'between:0,100'],
            'servico_destaque_id' => ['sometimes', 'nullable', 'integer', Rule::exists('dashcortes_servicos', 'id')->where('loja_id', $loja->id)],
            'publicado' => ['sometimes', 'boolean'],
            'pagamento_antecipado' => ['sometimes', 'boolean'],
            'antecedencia_cancelamento' => ['sometimes', 'integer', 'between:0,10080'],
        ]);

        $arquivos = [
            'imagem' => $dados['foto_perfil'] ?? null,
            'imagem_capa' => $dados['foto_capa'] ?? null,
            ...array_values($dados['fotos_galeria'] ?? []),
        ];

        return $fotos->salvar($loja, $arquivos, function (array $urls) use ($loja, $dados, $fotos) {
            return $this->editar($loja, function (LojaModel $loja) use ($dados, $urls, $fotos) {
                if ($dados['pagamento_antecipado'] ?? false) {
                    abort_unless($loja->recebimentoOnlineConfigurado(), 409, 'Configure o recebimento direto desta loja antes de ativar o pagamento antecipado.');
                }

                $anteriores = [$loja->imagem, $loja->imagem_capa, ...array_column($loja->fotosDaGaleria(), 'url')];
                $campos = collect($dados)->except([
                    'foto_perfil', 'foto_capa', 'fotos_galeria', 'remover_imagem', 'remover_imagem_capa', 'remover_fotos',
                    'destaque_galeria', 'categoria_novas', 'legenda_novas',
                ])->all();
                if (isset($campos['cor']) && ! array_key_exists('cor_fundo', $campos) && $loja->cor_fundo === null) {
                    $campos['cor_fundo'] = CoresVitrine::FUNDO_PADRAO;
                }
                if (array_key_exists('cor_texto', $campos) || array_key_exists('cor_fundo', $campos)) {
                    $texto = array_key_exists('cor_texto', $campos) ? $campos['cor_texto'] : $loja->cor_texto;
                    $fundo = array_key_exists('cor_fundo', $campos) ? $campos['cor_fundo'] : $loja->cor_fundo;
                    $cores = new CoresVitrine($campos['cor'] ?? $loja->cor, $fundo, $texto);
                    if ($texto !== null && $cores->texto !== strtolower($texto)) {
                        throw ValidationException::withMessages(['cor_texto' => 'Escolha uma cor de texto com contraste de pelo menos 4,5:1 em relação ao fundo.']);
                    }
                }
                if (array_key_exists('pagamento_antecipado', $campos)) {
                    $campos['cliente_escolhe_pagamento'] = false;
                }
                foreach (['imagem', 'imagem_capa'] as $campo) {
                    if (isset($urls[$campo]) || ($dados['remover_'.$campo] ?? false)) {
                        $campos[$campo] = $urls[$campo] ?? null;
                    }
                }

                $novas = array_filter($urls, 'is_int', ARRAY_FILTER_USE_KEY);
                if (array_key_exists('galeria', $dados) || $novas || isset($dados['remover_fotos'])) {
                    $galeria = array_key_exists('galeria', $dados)
                        ? array_values($dados['galeria'] ?? [])
                        : $loja->fotosDaGaleria();
                    $galeria = array_values(array_filter($galeria, fn ($foto) => ! in_array(hash('sha256', $foto['url']), $dados['remover_fotos'] ?? [], true)));
                    $galeria = array_map(fn ($foto) => [
                        'url' => $foto['url'], 'categoria' => $foto['categoria'], 'legenda' => $foto['legenda'] ?? '',
                        'destaque' => $foto['url'] === ($dados['destaque_galeria'] ?? null),
                    ], $galeria);
                    foreach ($novas as $indice => $url) {
                        $galeria[] = [
                            'url' => $url,
                            'categoria' => $dados['categoria_novas'] ?? 'cortes',
                            'legenda' => $dados['legenda_novas'] ?? '',
                            'destaque' => $url === ($dados['destaque_galeria'] ?? null),
                        ];
                    }
                    if ($galeria && ! collect($galeria)->contains('destaque', true)) {
                        $galeria[0]['destaque'] = true;
                    }
                    $campos['galeria'] = $galeria;
                    if (count($campos['galeria']) > 12) {
                        throw ValidationException::withMessages(['fotos_galeria' => 'A galeria aceita até 12 fotos. Remova algumas fotos para adicionar outras.']);
                    }
                }

                $loja->update($campos);
                $fotos->removerDepoisDeSalvar($loja, $anteriores, [$loja->imagem, $loja->imagem_capa, ...array_column($loja->fotosDaGaleria(), 'url')]);

                return $loja;
            });
        });
    }

    public function horarios(Request $request, LojaModel $loja)
    {
        $dados = $this->validarHorarios($request);

        return $this->editar($loja, function (LojaModel $loja) use ($dados) {
            $loja->update(['horarios_funcionamento' => $dados]);

            return $loja;
        });
    }

    public function conectarAsaas(Request $request, LojaModel $loja, AsaasService $asaas)
    {
        abort_if($request->session()->has('dashcortes_acesso_suporte'), 403);
        abort_unless($request->isSecure() || (app()->environment('local') && AsaasService::ambienteDaChave() === 'hmlg'), 403, 'Abra o painel via HTTPS para conectar o Asaas.');

        $chave = $request->validate(['asaas_api_key' => ['required', 'string', 'max:1024']])['asaas_api_key'];
        $asaas->conectarLoja($loja, $chave);

        return $request->expectsJson() ? response()->noContent()
            : redirect()->route('dashcortes.painel.gestao', [$loja, 'pagamentos'])->with('status', 'Conta Asaas conectada.');
    }

    public function preferenciaPagamento(Request $request, LojaModel $loja)
    {
        $preferencia = $request->validate(['preferencia_pagamento' => ['required', 'in:local,online,ambos']])['preferencia_pagamento'];

        return $this->editar($loja, function (LojaModel $loja) use ($preferencia) {
            if ($preferencia === 'online' && ! $loja->recebimentoOnlineConfigurado()) {
                throw ValidationException::withMessages(['preferencia_pagamento' => 'Configure o recebimento Asaas desta loja para oferecer pagamento no app.']);
            }
            $loja->update([
                'pagamento_antecipado' => $preferencia !== 'local',
                'cliente_escolhe_pagamento' => $preferencia === 'ambos',
            ]);

            return ['preferencia_pagamento' => $loja->preferenciaPagamento()];
        });
    }

    public function servicos(LojaModel $loja)
    {
        return $loja->servicos()->orderBy('nome')->paginate(30);
    }

    public function salvarServico(Request $request, LojaModel $loja, ?int $servico = null)
    {
        if ($request->has('preco_reais')) {
            $preco = $request->validate(['preco_reais' => ['required', 'regex:/^\d{1,7}(?:[,.]\d{1,2})?$/D']])['preco_reais'];
            [$reais, $centavos] = array_pad(explode('.', str_replace(',', '.', $preco)), 2, '');
            $request->merge(['preco_centavos' => (int) $reais * 100 + (int) str_pad($centavos, 2, '0')]);
        }
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'], 'descricao' => ['nullable', 'string', 'max:3000'],
            'preco_centavos' => ['required', 'integer', 'between:0,100000000'],
            'duracao_minutos' => ['required', 'integer', 'between:5,720'], 'ativo' => ['sometimes', 'boolean'],
        ]);

        return $this->editar($loja, function (LojaModel $loja) use ($dados, $servico) {
            $registro = $servico === null ? $loja->servicos()->make() : $loja->servicos()->findOrFail($servico);
            $registro->fill($dados)->save();

            return $registro->refresh();
        }, $servico === null ? 201 : 200);
    }

    public function profissionais(LojaModel $loja)
    {
        return $loja->profissionais()->with('servicos')->orderBy('ordem_vitrine')->orderBy('nome')->paginate(30);
    }

    public function salvarProfissional(Request $request, LojaModel $loja, FotosLojaService $fotos, ?int $profissional = null)
    {
        if ($request->boolean('formulario_equipe') && ! $request->has('servicos')) {
            $request->merge(['servicos' => []]);
        }
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'], 'especialidade' => ['nullable', 'string', 'max:255'],
            'ordem_vitrine' => ['sometimes', 'required', 'integer', 'between:0,9999'],
            'imagem' => ['nullable', 'url:http,https', 'max:255'], 'ativo' => ['sometimes', 'boolean'],
            'foto_profissional' => self::REGRAS_FOTO, 'remover_imagem' => ['sometimes', 'boolean'],
            'servicos' => ['present', 'array', 'max:200'],
            'servicos.*' => ['required', 'integer', 'distinct', Rule::exists('dashcortes_servicos', 'id')->where('loja_id', $loja->id)],
        ]);

        return $fotos->salvar($loja, ['imagem' => $dados['foto_profissional'] ?? null], function (array $urls) use ($loja, $dados, $profissional, $fotos) {
            return $this->editar($loja, function (LojaModel $loja) use ($dados, $urls, $profissional, $fotos) {
                $registro = $profissional === null ? $loja->profissionais()->make() : $loja->profissionais()->findOrFail($profissional);
                $anterior = $registro->imagem;
                $campos = collect($dados)->except(['foto_profissional', 'remover_imagem', 'servicos'])->all();
                if (isset($urls['imagem']) || ($dados['remover_imagem'] ?? false)) {
                    $campos['imagem'] = $urls['imagem'] ?? null;
                }
                $registro->fill($campos)->save();
                $registro->servicos()->sync($dados['servicos']);
                $fotos->removerDepoisDeSalvar($loja, [$anterior], [$registro->imagem]);

                return $registro->refresh()->load('servicos');
            }, $profissional === null ? 201 : 200);
        });
    }

    public function horariosProfissional(Request $request, LojaModel $loja, int $profissional)
    {
        $request->validate(['usar_horario_loja' => ['sometimes', 'boolean']]);
        $dados = $request->boolean('usar_horario_loja') ? null : $this->validarHorarios($request);

        return $this->editar($loja, function (LojaModel $loja) use ($dados, $profissional) {
            $registro = $loja->profissionais()->findOrFail($profissional);
            $registro->update(['horarios_funcionamento' => $dados]);

            return $registro;
        });
    }

    public function bloquear(Request $request, LojaModel $loja, int $profissional, AgendaService $agenda)
    {
        $dados = $request->validate([
            'inicio' => ['required', 'date_format:Y-m-d\TH:i:sP'], 'fim' => ['required', 'date_format:Y-m-d\TH:i:sP', 'after:inicio'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);
        $dados['inicio'] = CarbonImmutable::parse($dados['inicio'])->utc();
        $dados['fim'] = CarbonImmutable::parse($dados['fim'])->utc();

        return $this->editar($loja, function (LojaModel $loja) use ($profissional, $agenda, $dados) {
            $registro = $loja->profissionais()->findOrFail($profissional);
            abort_if($agenda->reservas($registro)->where('inicio', '<', $dados['fim'])->where('fim', '>', $dados['inicio'])->exists(), 409, 'Já há uma reserva neste intervalo.');

            return $registro->bloqueios()->create($dados);
        }, 201);
    }

    public function desbloquear(LojaModel $loja, int $profissional, int $bloqueio)
    {
        return $this->editar($loja, function (LojaModel $loja) use ($profissional, $bloqueio) {
            $loja->profissionais()->findOrFail($profissional)->bloqueios()->findOrFail($bloqueio)->delete();

            return null;
        });
    }

    public function agenda(Request $request, LojaModel $loja)
    {
        $dados = $request->validate([
            'data' => ['required', 'date_format:Y-m-d'], 'periodo' => ['nullable', Rule::in(['dia', 'semana'])],
        ]);
        $inicio = CarbonImmutable::parse($dados['data'], HorariosLojaService::TIMEZONE)->startOfDay();

        return $loja->agendamentos()->with('cliente:id,name,email,telefone', 'profissional:id,nome', 'cobranca:id,agendamento_id,status')
            ->where('inicio', '>=', $inicio->utc())
            ->where('inicio', '<', $inicio->addDays(($dados['periodo'] ?? null) === 'semana' ? 7 : 1)->utc())
            ->orderBy('inicio')->paginate(30);
    }

    public function atendimento(Request $request, LojaModel $loja, int $agendamento)
    {
        $dados = $request->validate(['status' => ['required', Rule::in(['concluido', 'falta'])]]);

        return $this->editar($loja, function (LojaModel $loja) use ($agendamento, $dados) {
            $reserva = $loja->agendamentos()->findOrFail($agendamento);
            abort_unless($reserva->status === 'confirmado' && $reserva->fim->lte(now()), 409);
            $reserva->update($dados);

            return $reserva;
        });
    }

    public function clientes(LojaModel $loja)
    {
        return User::select('id', 'name', 'email', 'telefone')
            ->whereIn('id', $loja->agendamentos()->getQuery()->select('user_id'))->orderBy('name')->paginate(30);
    }

    private function editar(LojaModel $loja, callable $operacao, int $status = 200)
    {
        Gate::authorize('dashcortes.gerenciar-loja', $loja);
        $resultado = DB::transaction(fn () => $operacao(LojaModel::lockForUpdate()->findOrFail($loja->id)), 3);

        return request()->expectsJson() ? response()->json($resultado, $status) : back()->with('status', 'Alterações salvas.');
    }

    private function validarHorarios(Request $request): array
    {
        if ($request->boolean('formulario_horarios')) {
            $dias = $request->input('dias', []);
            if (is_array($dias)) {
                foreach ($dias as $dia => $periodos) {
                    if (is_array($periodos)) {
                        $dias[$dia] = array_values(array_filter($periodos, fn ($periodo) => ! is_array($periodo)
                            || filled($periodo['inicio'] ?? null) || filled($periodo['fim'] ?? null)));
                    }
                }
                $request->merge(['dias' => $dias + array_fill(0, 7, [])]);
            }
            $datas = $request->input('datas_fechadas', []);
            if (is_array($datas)) {
                $request->merge(['datas_fechadas' => array_values(array_filter($datas, fn ($data) => filled($data)))]);
            }
        }

        $dados = $request->validate([
            'intervalo_minutos' => ['required', 'integer', 'between:5,120'],
            'dias' => ['required', 'array:0,1,2,3,4,5,6', 'size:7'],
            'dias.*' => ['present', 'array', 'max:4'],
            'dias.*.*' => ['required', 'array:inicio,fim'],
            'dias.*.*.inicio' => ['required', 'date_format:H:i'],
            'dias.*.*.fim' => ['required', 'date_format:H:i'],
            'datas_fechadas' => ['present', 'array', 'max:366'],
            'datas_fechadas.*' => ['required', 'date_format:Y-m-d', 'distinct'],
        ]);

        foreach ($dados['dias'] as $dia => $periodos) {
            $fimAnterior = null;
            foreach (collect($periodos)->sortBy('inicio') as $periodo) {
                if ($periodo['fim'] <= $periodo['inicio'] || ($fimAnterior && $periodo['inicio'] < $fimAnterior)) {
                    throw ValidationException::withMessages(["dias.$dia" => 'Os períodos devem ter início anterior ao fim e não podem se sobrepor.']);
                }
                $fimAnterior = $periodo['fim'];
            }
        }

        return $dados;
    }
}
