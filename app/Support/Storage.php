<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage as StorageFacade;

class Storage
{
    /**
     * Verifica se um arquivo existe no R2 com cache.
     *
     * Cada `exists()` é um HEAD HTTP para o Cloudflare R2 (~200ms). Páginas
     * públicas consultam a existência de várias imagens (logo, capas, slides),
     * então o cache evita uma dezena de requisições por página.
     */
    public static function exists(?string $path): bool
    {
        if (blank($path)) {
            return false;
        }

        return (bool) Cache::remember(
            'r2:exists:' . md5($path),
            now()->addHours(12),
            fn () => StorageFacade::disk('r2')->exists($path)
        );
    }

    /**
     * Remove do cache o resultado de existência de um arquivo.
     * Deve ser chamado após enviar/substituir/remover arquivos.
     */
    public static function forget(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        Cache::forget('r2:exists:' . md5($path));
    }
}
