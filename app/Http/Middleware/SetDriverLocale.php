<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetDriverLocale
{
    /**
     * Handle an incoming request.
     *
     * Локаль Driver PWA: пока из config (ru по умолчанию).
     * Переключатель языков добавим позже (supported: lv, ru, hu).
     */
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale(config('app.locale', 'ru'));

        return $next($request);
    }
}

