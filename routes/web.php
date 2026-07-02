<?php

declare(strict_types=1);

use App\Http\Controllers\RedirectController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

/*
|--------------------------------------------------------------------------
| Публичный редирект по короткой ссылке
|--------------------------------------------------------------------------
|
| Регистрируется последним и ограничивается ровно заданной в конфигурации
| длиной кода с использованием алфавита base62, поэтому никогда не может
| перекрыть маршруты приложения, например панель Filament, смонтированную
| по адресу /dashboard.
|
*/
Route::get('/{code}', RedirectController::class)
    ->where('code', '[A-Za-z0-9]{'.config('shortener.code_length').'}')
    ->middleware('throttle:'.config('shortener.redirect_rate_limit').',1')
    ->name('shortlink.redirect');
