<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Painel — CardVault</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            color-scheme: dark;
            --bg: #07050d;
            --panel: #130d22;
            --gold: #c9a44c;
            --gold-bright: #f4d97a;
            --text: #e8e0d0;
            --muted: #a89c84;
        }

        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            margin: 0;
            color: var(--text);
            background:
                radial-gradient(ellipse at 18% 25%, rgba(58, 31, 92, 0.5), transparent 55%),
                radial-gradient(ellipse at 82% 75%, rgba(139, 21, 56, 0.3), transparent 55%),
                var(--bg);
            font-family: Inter, sans-serif;
        }

        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1.25rem clamp(1rem, 5vw, 4rem);
            border-bottom: 1px solid rgba(201, 164, 76, 0.25);
        }

        .brand { color: var(--gold-bright); font: 700 1rem Cinzel, serif; letter-spacing: 0.2em; }
        main { width: min(100% - 2rem, 1000px); margin: 4rem auto; }
        h1, h2 { font-family: Cinzel, serif; }
        h1 { color: var(--gold-bright); }
        .welcome { color: var(--muted); }
        .panel {
            margin-top: 2rem;
            padding: clamp(1.5rem, 4vw, 2.5rem);
            border: 1px solid rgba(201, 164, 76, 0.35);
            border-radius: 10px;
            background: linear-gradient(180deg, rgba(26, 18, 48, 0.96), rgba(13, 8, 32, 0.98));
        }
        .balance { margin: 0.5rem 0; color: var(--gold-bright); font: 700 clamp(2rem, 6vw, 3rem) Cinzel, serif; }
        .note { color: var(--muted); font-size: 0.9rem; }
        .actions { display: flex; align-items: center; gap: 1rem; }
        a, button {
            color: var(--gold-bright);
            font: 600 0.85rem Cinzel, serif;
        }
        button {
            padding: 0.65rem 0.9rem;
            border: 1px solid rgba(201, 164, 76, 0.5);
            border-radius: 4px;
            background: rgba(201, 164, 76, 0.1);
            cursor: pointer;
        }
        a { text-decoration-color: rgba(244, 217, 122, 0.5); }

        @media (max-width: 480px) {
            header { align-items: flex-start; flex-direction: column; }
            main { margin-top: 2rem; }
        }
    </style>
</head>
<body>
    <header>
        <a class="brand" href="{{ route('dashboard') }}">CardVault</a>
        <div class="actions">
            <span>{{ $user->username }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Sair</button>
            </form>
        </div>
    </header>

    <main>
        <h1>Bem-vindo, {{ $user->name }}</h1>
        <p class="welcome">Sua jornada de colecionador começa aqui.</p>

        <section class="panel" aria-labelledby="wallet-title">
            <h2 id="wallet-title">Sua carteira</h2>
            <p class="balance">${{ number_format((float) $user->wallet->balance, 2, ',', '.') }}</p>
            <p class="note">Moeda virtual sem valor monetário real.</p>
        </section>
    </main>
</body>
</html>
