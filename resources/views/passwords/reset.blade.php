<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Nova senha — CardVault</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { color-scheme: dark; --gold: #c9a44c; --bright: #f4d97a; --text: #e8e0d0; --muted: #a89c84; }
        * { box-sizing: border-box; }
        body {
            min-height: 100vh; margin: 0; padding: 2rem 1rem; display: grid; place-items: center;
            color: var(--text); font-family: Inter, sans-serif; background: radial-gradient(ellipse at 18% 25%, rgba(58,31,92,.5), transparent 55%), #07050d;
        }
        main { width: min(100%, 440px); padding: 2.5rem; border: 1px solid rgba(201,164,76,.4); border-radius: 12px; background: #130d22; }
        .brand, h1 { font-family: Cinzel, serif; text-align: center; }
        .brand { color: var(--gold); letter-spacing: .3em; text-transform: uppercase; }
        h1 { margin: .75rem 0 1.5rem; color: var(--bright); font-size: 1.5rem; }
        label { display: block; margin: 1rem 0 .45rem; color: var(--bright); font-size: .85rem; }
        input { width: 100%; padding: .85rem; border: 1px solid rgba(201,164,76,.35); border-radius: 5px; background: #0b0813; color: var(--text); font: inherit; }
        input:focus { outline: 2px solid rgba(201,164,76,.35); }
        button { width: 100%; margin-top: 1.4rem; padding: .9rem; border: 1px solid var(--gold); border-radius: 5px; background: rgba(201,164,76,.16); color: var(--bright); cursor: pointer; font: 700 .85rem Cinzel, serif; }
        .error { margin-top: .4rem; color: #ff9aab; font-size: .85rem; }
        @media (max-width: 480px) { main { padding: 2rem 1.35rem; } }
    </style>
</head>
<body>
    <main>
        <div class="brand">CardVault</div>
        <h1>Escolha uma nova senha</h1>

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" maxlength="255" required autocomplete="email" autofocus>
            @error('email')
                <p class="error">{{ $message }}</p>
            @enderror

            <label for="password">Nova senha</label>
            <input id="password" name="password" type="password" required autocomplete="new-password">
            @error('password')
                <p class="error">{{ $message }}</p>
            @enderror

            <label for="password_confirmation">Confirme a nova senha</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">

            <button type="submit">Salvar nova senha</button>
        </form>
    </main>
</body>
</html>
