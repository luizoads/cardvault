<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Crie sua conta CardVault e comece sua coleção.">
    <title>Criar conta — CardVault</title>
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
            --error: #ff9aab;
        }

        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            margin: 0;
            padding: 2rem 1rem;
            display: grid;
            place-items: center;
            color: var(--text);
            background:
                radial-gradient(ellipse at 18% 25%, rgba(58, 31, 92, 0.5), transparent 55%),
                radial-gradient(ellipse at 82% 75%, rgba(139, 21, 56, 0.3), transparent 55%),
                var(--bg);
            font-family: Inter, sans-serif;
        }

        main {
            width: min(100%, 480px);
            padding: 2.5rem;
            border: 1px solid rgba(201, 164, 76, 0.4);
            border-radius: 12px;
            background: linear-gradient(180deg, rgba(26, 18, 48, 0.96), rgba(13, 8, 32, 0.98));
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55);
        }

        .brand, h1 { font-family: Cinzel, serif; text-align: center; }
        .brand { color: var(--gold); letter-spacing: 0.35em; text-transform: uppercase; }
        h1 { margin: 0.75rem 0 0.5rem; color: var(--gold-bright); font-size: 1.7rem; }
        .intro { margin: 0 0 1.75rem; color: var(--muted); text-align: center; }
        .field { margin-bottom: 1.1rem; }
        label { display: block; margin-bottom: 0.45rem; color: var(--gold-bright); font-size: 0.85rem; }
        input {
            width: 100%;
            padding: 0.85rem 0.9rem;
            border: 1px solid rgba(201, 164, 76, 0.3);
            border-radius: 5px;
            outline: none;
            background: rgba(7, 5, 13, 0.7);
            color: var(--text);
            font: inherit;
        }
        input:focus { border-color: var(--gold); box-shadow: 0 0 0 3px rgba(201, 164, 76, 0.12); }
        input[aria-invalid="true"] { border-color: var(--error); }
        .field-error { margin-top: 0.4rem; color: var(--error); font-size: 0.8rem; }
        button {
            width: 100%;
            margin-top: 0.4rem;
            padding: 0.95rem;
            border: 1px solid var(--gold);
            border-radius: 5px;
            background: rgba(201, 164, 76, 0.16);
            color: var(--gold-bright);
            cursor: pointer;
            font: 700 0.9rem Cinzel, serif;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }
        button:hover { background: rgba(201, 164, 76, 0.28); }
        .signin { margin: 1.5rem 0 0; color: var(--muted); text-align: center; font-size: 0.9rem; }
        a { color: var(--gold-bright); }

        @media (max-width: 480px) {
            main { padding: 2rem 1.35rem; }
        }
    </style>
</head>
<body>
    <main>
        <div class="brand">CardVault</div>
        <h1>Criar conta</h1>
        <p class="intro">Comece sua coleção com um saldo virtual inicial.</p>

        <form method="POST" action="{{ route('register.store') }}">
            @csrf

            <div class="field">
                <label for="name">Nome</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="100" required autocomplete="name" autofocus aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
                @error('name')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="username">Nome de usuário</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" maxlength="30" required autocomplete="username" aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}">
                @error('username')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" required autocomplete="email" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                @error('email')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="password">Senha</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}">
                @error('password')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Confirme a senha</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>

            <button type="submit">Criar minha conta</button>
        </form>

        <p class="signin">Já possui uma conta? <a href="{{ route('login') }}">Entrar</a></p>
    </main>
</body>
</html>
