<?php

namespace App\Providers;

use App\Models\Config;
use App\Models\Menu;
use App\Models\Post;
use App\Models\Property;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
        Blade::aliasComponent('admin.components.message', 'message');
        Paginator::useBootstrap();

        // Em produção o site fica atrás de proxy (Traefik/Cloudflare). Forçar
        // HTTPS garante que asset()/url() não gerem links http:// (mixed content).
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        /*
         * Dados globais das views (menu, configurações, posts do rodapé e lançamentos).
         *
         * Eles são carregados de forma preguiçosa, apenas quando uma view é renderizada.
         * Consultar o banco diretamente no boot() quebrava comandos de console que rodam
         * sem acesso ao banco — como o `php artisan config:cache` executado durante o build
         * no Coolify (Railpack), que falhava com "getaddrinfo ... failed".
         */
        View::composer('*', function ($view) {
            static $shared = null;

            if ($shared === null) {
                $shared = [
                    'Links' => Menu::whereNull('id_pai')
                        ->orderBy('created_at', 'DESC')
                        ->available()
                        ->get(),
                    'configuracoes' => Config::first(),
                    'postsfooter' => Post::where('type', 'artigo')
                        ->orWhere('type', 'noticia')
                        ->postson()
                        ->limit(3)
                        ->get(),
                    'lancamentoMenu' => Property::where('highlight', 1)
                        ->available()
                        ->get(),
                ];
            }

            $view->with($shared);
        });
    }
}
