<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <style>
        :root { color-scheme: light dark; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: radial-gradient(circle at top, #1e293b, #0f172a);
            color: #e2e8f0;
            padding: 1.5rem;
        }
        .card {
            width: 100%;
            max-width: 34rem;
            background: rgba(15, 23, 42, 0.7);
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 1rem;
            padding: 2.5rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.45);
            text-align: center;
        }
        h1 { font-size: 2rem; margin: 0 0 0.5rem; }
        .brand { color: #38bdf8; }
        p { color: #94a3b8; line-height: 1.6; margin: 0 0 2rem; }
        .actions { display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap; }
        a.btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.05s ease, opacity 0.15s ease;
        }
        a.btn:active { transform: translateY(1px); }
        .btn-primary { background: #38bdf8; color: #0f172a; }
        .btn-secondary { background: transparent; color: #e2e8f0; border: 1px solid rgba(148, 163, 184, 0.4); }
        .btn:hover { opacity: 0.9; }
        .features { margin-top: 2rem; text-align: left; color: #cbd5e1; font-size: 0.95rem; list-style: none; padding: 0; }
        .features li { margin: 0.35rem 0; }
    </style>
</head>
<body>
    <main class="card">
        <h1><span class="brand">🔗 {{ config('app.name') }}</span></h1>
        <p>Создавайте короткие ссылки, делитесь ими где угодно и отслеживайте каждый переход в личном кабинете.</p>

        <div class="actions">
            @auth
                <a class="btn btn-primary" href="/dashboard">Перейти в кабинет</a>
            @else
                <a class="btn btn-primary" href="/dashboard/login">Войти</a>
                <a class="btn btn-secondary" href="/dashboard/register">Регистрация</a>
            @endauth
        </div>

        <ul class="features">
            <li>✅ Сокращайте любой URL в один клик</li>
            <li>✅ Автоматический учёт переходов (IP и время)</li>
            <li>✅ Статистика и итоги по каждой ссылке</li>
            <li>✅ Управляйте и удаляйте ссылки в любой момент</li>
        </ul>
    </main>
</body>
</html>
