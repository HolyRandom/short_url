<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Приложение работает за обратным прокси Caddy (в приватной сети
        // Docker) и никогда не доступно напрямую. Доверяем только приватным/loopback
        // диапазонам прокси - НЕ '*' - чтобы реальный IP клиента определялся
        // корректно и не мог быть подделан через X-Forwarded-For (иначе атакующий
        // мог бы подделывать IP кликов или обходить ограничения частоты по IP).
        $middleware->trustProxies(at: [
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
            '127.0.0.1',
            '::1',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
