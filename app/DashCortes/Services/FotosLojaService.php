<?php

namespace App\DashCortes\Services;

use App\DashCortes\Models\LojaModel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class FotosLojaService
{
    public function caminho(LojaModel $loja, string $foto): string
    {
        return "dashcortes/fotos-lojas/{$loja->id}/$foto";
    }

    public function salvar(LojaModel $loja, array $arquivos, callable $operacao)
    {
        $caminhos = [];
        $urls = [];

        try {
            foreach ($arquivos as $chave => $arquivo) {
                if (! $arquivo instanceof UploadedFile) {
                    continue;
                }
                $caminho = $arquivo->store("dashcortes/fotos-lojas/{$loja->id}", 'local');
                if (! $caminho) {
                    throw ValidationException::withMessages(['fotos' => 'Não foi possível salvar a foto. Tente novamente.']);
                }
                $caminhos[] = $caminho;
                $urls[$chave] = route('dashcortes.lojas.foto', [$loja, basename($caminho)], false);
            }

            return $operacao($urls);
        } catch (\Throwable $erro) {
            Storage::disk('local')->delete($caminhos);

            throw $erro;
        }
    }

    public function removerDepoisDeSalvar(LojaModel $loja, array $anteriores, array $atuais): void
    {
        $prefixo = '/dashcortes/'.$loja->slug.'/fotos/';
        $caminhos = [];
        foreach (array_diff(array_filter($anteriores), $atuais) as $url) {
            if (str_starts_with($url, $prefixo) && preg_match('/^[a-zA-Z0-9]{40}\.(jpg|jpeg|png|webp)$/D', substr($url, strlen($prefixo)))) {
                $caminhos[] = $this->caminho($loja, basename($url));
            }
        }
        if ($caminhos) {
            DB::afterCommit(fn () => Storage::disk('local')->delete($caminhos));
        }
    }
}
