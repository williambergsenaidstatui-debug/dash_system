<?php

namespace App\DashCortes\Services;

use App\DashCortes\Models\LojaModel;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class AsaasService
{
    public static function ambienteDaChave(): ?string
    {
        return match (rtrim(config('dashcortes.asaas.url'), '/')) {
            'https://api.asaas.com/v3' => 'prod',
            'https://api-sandbox.asaas.com/v3' => 'hmlg',
            default => null,
        };
    }

    public function conectarLoja(LojaModel $loja, #[\SensitiveParameter] string $chave): void
    {
        $ambiente = self::ambienteDaChave();
        if (! $ambiente || strlen($chave) > 1024 || ! str_starts_with($chave, '$aact_'.$ambiente.'_') || preg_match('/[^!-~]/', $chave)) {
            throw ValidationException::withMessages(['asaas_api_key' => 'Cole a chave completa do ambiente Asaas em uso pela plataforma.']);
        }

        $carteira = $this->carteira($chave);
        $carteiraAtual = $loja->asaas_wallet_id;
        if (! $carteiraAtual && filled($loja->asaas_api_key)) {
            $carteiraAtual = $this->carteira($loja->asaas_api_key, 'A chave anterior precisa estar ativa para confirmar a conta desta loja. Se ela foi revogada, fale com o suporte.');
        }

        if ($carteiraAtual && $carteiraAtual !== $carteira) {
            throw ValidationException::withMessages(['asaas_api_key' => 'Use uma chave da mesma conta Asaas para manter a conciliação das cobranças da loja.']);
        }

        DB::transaction(function () use ($loja, $carteira, $chave) {
            $atual = LojaModel::lockForUpdate()->findOrFail($loja->id);
            abort_unless($atual->getRawOriginal('asaas_api_key') === $loja->getRawOriginal('asaas_api_key'), 409, 'A conexão já foi alterada. Atualize a página e tente novamente.');
            $atual->update(['asaas_api_key' => $chave, 'asaas_wallet_id' => $carteira]);
        }, 3);
    }

    private function carteira(#[\SensitiveParameter] string $chave, string $erro = 'O Asaas recusou a chave. Confira se está ativa e se o ambiente está correto.'): string
    {
        try {
            $resposta = $this->request('get', '/wallets/', key: $chave);
        } catch (ValidationException) {
            throw ValidationException::withMessages(['asaas_api_key' => $erro]);
        }

        $carteira = data_get($resposta, 'data.0.id');
        abort_unless(is_string($carteira) && \Illuminate\Support\Str::isUuid($carteira), 502, 'O Asaas não retornou a identificação da conta.');

        return strtolower($carteira);
    }

    public function request(string $method, string $path, array $data = [], #[\SensitiveParameter] ?string $key = null): array
    {
        $key ??= config('dashcortes.asaas.api_key');
        abort_if(blank($key), 503, 'O Asaas ainda não foi configurado.');
        try {
            $response = Http::acceptJson()->withHeaders(['access_token' => $key, 'User-Agent' => 'DashCortes/1.0'])
                ->withoutRedirecting()->connectTimeout(5)->timeout(25)->send(strtoupper($method), rtrim(config('dashcortes.asaas.url'), '/').$path,
                    [strtolower($method) === 'get' ? 'query' : 'json' => $data]);
        } catch (ConnectionException) {
            abort(503, 'Não foi possível confirmar a operação no Asaas. Consulte o status antes de tentar novamente.');
        }
        abort_if($response->serverError(), 503, 'O Asaas está indisponível. A operação precisa ser conciliada antes de uma nova emissão.');
        if (! $response->successful()) {
            // Never log the request/response: account creation returns secret credentials.
            throw ValidationException::withMessages(['pagamento' => ['O Asaas não concluiu a operação. Confira os dados cadastrais e a situação da conta.']]);
        }
        abort_unless(is_array($response->json()), 502, 'Resposta inválida do Asaas.');

        return $response->json();
    }

    public function storeKey(LojaModel $store): string
    {
        abort_if(blank($store->asaas_api_key), 409, 'O cadastro financeiro da loja ainda precisa ser concluído.');

        return $store->asaas_api_key;
    }
}
