<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="CardVault — Faça parte da sua coleção de cartas.">
    <title>CardVaultLogin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700;800;900&family=Cinzel+Decorative:wght@400;700;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-deep: #07050d;
            --bg-mid: #110a1f;
            --bg-soft: #1a1230;
            --gold: #c9a44c;
            --gold-bright: #f4d97a;
            --gold-dim: #8a6f30;
            --crimson: #8b1538;
            --crimson-glow: #c4264f;
            --purple-mist: #3a1f5c;
            --text-main: #e8e0d0;
            --text-soft: #a89c84;
            --text-faded: #6b5e4a;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        html, body { height: 100%; overflow-x: hidden; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-deep);
            color: var(--text-main);
            min-height: 100vh;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }

        /* === Camadas de fundo atmosféricas === */
        .bg-layer { position: fixed; inset: 0; pointer-events: none; z-index: 0; }

        .bg-gradient {
            background:
                radial-gradient(ellipse at 18% 25%, rgba(58,31,92,0.5) 0%, transparent 55%),
                radial-gradient(ellipse at 82% 75%, rgba(139,21,56,0.3) 0%, transparent 55%),
                radial-gradient(ellipse at 50% 50%, rgba(201,164,76,0.08) 0%, transparent 70%),
                linear-gradient(180deg, var(--bg-deep) 0%, var(--bg-mid) 50%, var(--bg-deep) 100%);
        }

        .bg-grid {
            background-image:
                linear-gradient(rgba(201,164,76,0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(201,164,76,0.04) 1px, transparent 1px);
            background-size: 64px 64px;
            mask-image: radial-gradient(ellipse at center, black 0%, transparent 75%);
            -webkit-mask-image: radial-gradient(ellipse at center, black 0%, transparent 75%);
        }

        .bg-runes {
            background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='200' height='200' viewBox='0 0 200 200'><g fill='none' stroke='%23c9a44c' stroke-width='0.8' opacity='0.06'><circle cx='40' cy='40' r='18'/><circle cx='160' cy='160' r='22'/><polygon points='100,20 120,60 80,60'/><polygon points='30,150 50,170 10,170'/><path d='M150,30 L170,50 L150,70 L130,50 Z'/><path d='M70,180 L90,200 M80,170 L80,210'/></g></svg>");
            background-repeat: repeat;
            background-size: 320px 320px;
            opacity: 0.4;
            animation: drift 60s linear infinite;
        }
        @keyframes drift {
            from { background-position: 0 0; }
            to { background-position: 320px 320px; }
        }

        .particle {
            position: absolute;
            width: 2px; height: 2px;
            background: var(--gold-bright);
            border-radius: 50%;
            box-shadow: 0 0 8px var(--gold-bright), 0 0 16px var(--gold);
            opacity: 0;
            animation: float-up linear infinite;
        }
        @keyframes float-up {
            0%   { transform: translateY(0) translateX(0); opacity: 0; }
            10%  { opacity: 0.9; }
            90%  { opacity: 0.6; }
            100% { transform: translateY(-100vh) translateX(30px); opacity: 0; }
        }

        /* === Card de login === */
        .stage {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 440px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /* Sigilo superior */
        .sigil-top {
            color: var(--gold);
            opacity: 0.85;
            margin-bottom: 1rem;
            animation: sigil-pulse 5s ease-in-out infinite;
        }
        @keyframes sigil-pulse {
            0%, 100% { opacity: 0.6; filter: drop-shadow(0 0 6px rgba(201,164,76,0.3)); }
            50%      { opacity: 0.95; filter: drop-shadow(0 0 14px rgba(244,217,122,0.5)); }
        }
        .sigil-top svg { width: 48px; height: 48px; display: block; }

        /* Card místico */
        .login-card {
            position: relative;
            width: 100%;
            padding: 2.25rem 2rem 1.75rem;
            border-radius: 14px;
            background:
                radial-gradient(ellipse at 50% 0%, rgba(196,38,79,0.12) 0%, transparent 60%),
                linear-gradient(180deg, var(--bg-soft) 0%, #0d0820 100%);
            border: 1px solid rgba(201,164,76,0.35);
            box-shadow:
                0 0 0 1px rgba(7,5,13,0.9) inset,
                0 0 0 4px rgba(201,164,76,0.08) inset,
                0 24px 60px -10px rgba(0,0,0,0.9),
                0 0 80px -20px rgba(196,38,79,0.4);
            animation: card-glow 4s ease-in-out infinite;
        }
        @keyframes card-glow {
            0%, 100% {
                box-shadow:
                    0 0 0 1px rgba(7,5,13,0.9) inset,
                    0 0 0 4px rgba(201,164,76,0.08) inset,
                    0 24px 60px -10px rgba(0,0,0,0.9),
                    0 0 80px -20px rgba(196,38,79,0.4);
            }
            50% {
                box-shadow:
                    0 0 0 1px rgba(7,5,13,0.9) inset,
                    0 0 0 4px rgba(201,164,76,0.15) inset,
                    0 28px 70px -8px rgba(0,0,0,0.95),
                    0 0 100px -15px rgba(196,38,79,0.55);
            }
        }

        /* Moldura interna decorativa */
        .login-card::before {
            content: '';
            position: absolute;
            inset: 10px;
            border: 1px solid rgba(201,164,76,0.25);
            border-radius: 8px;
            pointer-events: none;
        }

        /* Cabeçalho do card */
        .card-header {
            text-align: center;
            margin-bottom: 1.75rem;
            position: relative;
            z-index: 1;
        }

        .brand {
            font-family: 'Cinzel', serif;
            font-weight: 500;
            font-size: 0.7rem;
            letter-spacing: 0.45em;
            text-transform: uppercase;
            color: var(--gold-dim);
            margin-bottom: 0.5rem;
            padding-left: 0.45em;
        }

        .card-title {
            font-family: 'Cinzel Decorative', serif;
            font-weight: 900;
            font-size: 1.7rem;
            letter-spacing: 0.04em;
            background: linear-gradient(180deg, var(--gold-bright) 0%, var(--gold) 50%, var(--gold-dim) 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
            line-height: 1.1;
        }

        .card-subtitle {
            font-family: 'Cinzel', serif;
            font-style: italic;
            font-size: 0.82rem;
            color: var(--text-soft);
            letter-spacing: 0.06em;
        }

        /* Ornamento divisório */
        .ornament {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.65rem;
            margin: 1.25rem 0 1.5rem;
            color: var(--gold-dim);
            position: relative;
            z-index: 1;
        }
        .ornament::before,
        .ornament::after {
            content: '';
            height: 1px;
            flex: 1;
            background: linear-gradient(90deg, transparent, var(--gold-dim), transparent);
        }
        .ornament span {
            font-size: 0.6rem;
            letter-spacing: 0.4em;
            color: var(--gold);
            opacity: 0.8;
        }

        /* Formulário */
        .form { display: flex; flex-direction: column; gap: 1rem; position: relative; z-index: 1; }

        .field { display: flex; flex-direction: column; gap: 0.4rem; }

        .field-label {
            font-family: 'Cinzel', serif;
            font-weight: 600;
            font-size: 0.72rem;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: var(--gold);
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 0.85rem;
            width: 16px;
            height: 16px;
            color: var(--gold-dim);
            pointer-events: none;
            transition: color 0.25s ease;
            z-index: 1;
        }

        .input {
            width: 100%;
            padding: 0.78rem 1rem 0.78rem 2.6rem;
            background: rgba(7,5,13,0.55);
            border: 1px solid rgba(201,164,76,0.25);
            border-radius: 4px;
            color: var(--text-main);
            font-family: 'Inter', sans-serif;
            font-size: 0.92rem;
            letter-spacing: 0.02em;
            transition: all 0.25s ease;
            outline: none;
        }
        .input::placeholder {
            color: var(--text-faded);
            font-style: italic;
            letter-spacing: 0.04em;
        }
        .input:focus {
            border-color: var(--gold);
            background: rgba(26,18,48,0.7);
            box-shadow:
                0 0 0 1px rgba(201,164,76,0.3) inset,
                0 0 0 4px rgba(201,164,76,0.08),
                0 0 18px -4px rgba(244,217,122,0.4);
        }
        .input:focus + .input-icon,
        .input-wrap:focus-within .input-icon { color: var(--gold-bright); }

        /* Toggle de senha */
        .toggle-pass {
            position: absolute;
            right: 0.7rem;
            background: none;
            border: none;
            color: var(--text-faded);
            cursor: pointer;
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s ease;
            z-index: 1;
        }
        .toggle-pass:hover { color: var(--gold-bright); }
        .toggle-pass svg { width: 16px; height: 16px; display: block; }

        /* Linha: lembrar + esqueci a senha */
        .form-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-top: 0.25rem;
            flex-wrap: wrap;
        }

        .check-wrap {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            user-select: none;
        }
        .check-wrap input {
            position: absolute;
            opacity: 0;
            width: 0; height: 0;
        }
        .check-box {
            width: 16px;
            height: 16px;
            border: 1px solid rgba(201,164,76,0.4);
            border-radius: 3px;
            background: rgba(7,5,13,0.6);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        .check-box svg {
            width: 12px; height: 12px;
            color: var(--bg-deep);
            opacity: 0;
            transition: opacity 0.15s ease;
        }
        .check-wrap input:checked + .check-box {
            background: linear-gradient(180deg, var(--gold-bright) 0%, var(--gold) 100%);
            border-color: var(--gold-bright);
            box-shadow: 0 0 10px -2px rgba(244,217,122,0.5);
        }
        .check-wrap input:checked + .check-box svg { opacity: 1; }
        .check-wrap input:focus + .check-box {
            box-shadow: 0 0 0 3px rgba(201,164,76,0.2);
        }
        .check-label {
            font-family: 'Inter', sans-serif;
            font-size: 0.82rem;
            color: var(--text-soft);
            letter-spacing: 0.02em;
        }

        .forgot {
            font-family: 'Cinzel', serif;
            font-weight: 500;
            font-size: 0.75rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--gold);
            text-decoration: none;
            transition: color 0.2s ease;
            white-space: nowrap;
        }
        .forgot:hover { color: var(--gold-bright); text-shadow: 0 0 10px rgba(244,217,122,0.4); }

        /* Botão principal de submeter */
        .btn-primary {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            padding: 0.9rem 1.5rem;
            margin-top: 0.5rem;
            font-family: 'Cinzel', serif;
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            text-decoration: none;
            color: var(--gold-bright);
            background: linear-gradient(180deg, rgba(201,164,76,0.25) 0%, rgba(201,164,76,0.1) 100%);
            border: 1px solid var(--gold);
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
            overflow: hidden;
            box-shadow:
                0 0 0 1px rgba(7,5,13,0.5) inset,
                0 6px 22px -4px rgba(201,164,76,0.5);
        }
        .btn-primary svg { width: 16px; height: 16px; flex-shrink: 0; }
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(244,217,122,0.25), transparent);
            transition: left 0.6s ease;
        }
        .btn-primary:hover {
            color: #fff;
            background: linear-gradient(180deg, rgba(201,164,76,0.42) 0%, rgba(201,164,76,0.15) 100%);
            box-shadow:
                0 0 0 1px rgba(7,5,13,0.5) inset,
                0 8px 28px -4px rgba(244,217,122,0.7),
                0 0 40px -5px rgba(201,164,76,0.6);
            transform: translateY(-2px);
        }
        .btn-primary:hover::before { left: 100%; }

        /* Divisor "ou" */
        .divider {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.85rem;
            margin: 1.25rem 0 1rem;
            color: var(--text-faded);
            position: relative;
            z-index: 1;
        }
        .divider::before,
        .divider::after {
            content: '';
            height: 1px;
            flex: 1;
            background: linear-gradient(90deg, transparent, rgba(201,164,76,0.25), transparent);
        }
        .divider span {
            font-family: 'Cinzel', serif;
            font-size: 0.7rem;
            letter-spacing: 0.3em;
            text-transform: uppercase;
            color: var(--text-faded);
        }

        /* Botão social (Google) */
        .btn-social {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.7rem;
            padding: 0.78rem 1.25rem;
            font-family: 'Inter', sans-serif;
            font-weight: 500;
            font-size: 0.86rem;
            letter-spacing: 0.04em;
            color: var(--text-main);
            background: rgba(26,18,48,0.5);
            border: 1px solid rgba(201,164,76,0.3);
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.25s ease;
            position: relative;
            z-index: 1;
        }
        .btn-social:hover {
            border-color: var(--gold);
            color: var(--gold-bright);
            background: rgba(58,31,92,0.55);
            transform: translateY(-2px);
            box-shadow: 0 6px 18px -6px rgba(201,164,76,0.35);
        }
        .btn-social svg { width: 18px; height: 18px; flex-shrink: 0; }

        /* Link de cadastro */
        .signup {
            text-align: center;
            margin-top: 1.5rem;
            font-family: 'Inter', sans-serif;
            font-size: 0.86rem;
            color: var(--text-soft);
            letter-spacing: 0.02em;
            position: relative;
            z-index: 1;
        }
        .signup a {
            color: var(--gold-bright);
            text-decoration: none;
            font-family: 'Cinzel', serif;
            font-weight: 600;
            font-size: 0.84rem;
            letter-spacing: 0.08em;
            margin-left: 0.4rem;
            transition: all 0.2s ease;
            border-bottom: 1px solid rgba(244,217,122,0.4);
            padding-bottom: 1px;
        }
        .signup a:hover {
            color: #fff;
            border-bottom-color: var(--gold-bright);
            text-shadow: 0 0 10px rgba(244,217,122,0.4);
        }

        /* Voltar para home */
        .back-home {
            margin-top: 1.5rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-family: 'Cinzel', serif;
            font-weight: 500;
            font-size: 0.75rem;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--text-faded);
            text-decoration: none;
            transition: color 0.2s ease;
        }
        .back-home:hover { color: var(--gold-bright); }
        .back-home svg { width: 14px; height: 14px; }

        /* Erros de validação (Laravel) */
        .field-error {
            font-family: 'Inter', sans-serif;
            font-size: 0.75rem;
            color: var(--crimson-glow);
            margin-top: 0.25rem;
            letter-spacing: 0.02em;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .field-error::before { content: '⚠'; font-size: 0.85rem; }
        .input.has-error {
            border-color: var(--crimson-glow) !important;
            box-shadow: 0 0 0 4px rgba(196,38,79,0.1) inset;
        }

        /* Responsividade */
        @media (max-width: 480px) {
            .login-card { padding: 1.75rem 1.25rem 1.5rem; }
            .card-title { font-size: 1.45rem; }
            .form-row { justify-content: space-between; }
            .forgot { font-size: 0.7rem; }
        }

        @media (prefers-reduced-motion: reduce) {
            .bg-runes, .particle, .sigil-top, .login-card { animation: none; }
        }
    </style>
</head>
<body>

    <!-- Camadas de fundo atmosféricas -->
    <div class="bg-layer bg-gradient"></div>
    <div class="bg-layer bg-grid"></div>
    <div class="bg-layer bg-runes"></div>
    <div class="bg-layer" id="particles"></div>

    <main class="stage">

        <!-- Sigilo superior -->
        <div class="sigil-top" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
                <polygon points="12,2 14,10 22,12 14,14 12,22 10,14 2,12 10,10"/>
                <circle cx="12" cy="12" r="2.5" fill="currentColor" opacity="0.4"/>
                <circle cx="12" cy="12" r="6" stroke-dasharray="2 3"/>
            </svg>
        </div>

        <!--
        ════════════════════════════════════════════════════════════════════════
            CARD DE LOGIN
            ═══════════════════════════════════════════════════════════════════
            O form abaixo usa method=POST e action apontando para uma variável
            opcional $loginUrl (com fallback url('/login')). Ajuste conforme
            sua rota nomeada no backend.

            Para o Google OAuth, ajuste $googleUrl para sua rota de redirect.
            Para "esqueci a senha", ajuste $forgotUrl.
            Para "cadastre-se", ajuste $registerUrl.
        ════════════════════════════════════════════════════════════════════════
        -->
        <article class="login-card">

            <header class="card-header">
                <div class="brand">CardVault</div>
                <h1 class="card-title">Entrar</h1>
                <p class="card-subtitle">"Entre com uma conta existente."</p>
            </header>

            <form class="form" method="POST" action="{{ $loginUrl ?? url('/login') }}">
                @csrf

                <!-- E-mail -->
                <div class="field">
                    <label class="field-label" for="email">E-mail</label>
                    <div class="input-wrap">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2z"/>
                            <path d="M3 7l9 6 9-6"/>
                        </svg>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="input @error('email') has-error @enderror"
                            placeholder="user@exemplo.com"
                            value="{{ old('email') }}"
                            required
                            autocomplete="email"
                            autofocus>
                    </div>
                    @error('email')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Senha -->
                <div class="field">
                    <label class="field-label" for="password">Senha</label>
                    <div class="input-wrap">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="5" y="11" width="14" height="10" rx="2"/>
                            <path d="M8 11V7a4 4 0 018 0v4"/>
                        </svg>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="input @error('password') has-error @enderror"
                            placeholder="••••••••"
                            required
                            autocomplete="current-password">
                        <button type="button" class="toggle-pass" aria-label="Mostrar senha" onclick="ArcanumTogglePass(this)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Lembrar + esqueci a senha -->
                <div class="form-row">
                    <label class="check-wrap">
                        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                        <span class="check-box">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                        </span>
                        <span class="check-label">Manter-me Conectado</span>
                    </label>
                    <a href="{{ $forgotUrl ?? url('/esqueci-senha') }}" class="forgot">Esqueci a Senha</a>
                </div>

                <!-- Submeter -->
                <button type="submit" class="btn-primary">
                    Entrar
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14M13 6l6 6-6 6"/>
                    </svg>
                </button>
            </form>

            <!-- Divisor -->
            <div class="divider"><span>ou entre por</span></div>

            <!-- Continuar com Google -->
            <a href="{{ $googleUrl ?? url('/auth/google') }}" class="btn-social">
                <svg viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                </svg>
                Continuar com Google
            </a>

            <!-- Cadastro -->
            <p class="signup">
                Ainda não possui uma conta?
                <a href="{{ $registerUrl ?? url('/cadastro') }}">Cadastrar</a>
            </p>

        </article>

        <!-- Voltar para a entrada -->
        <a href="{{ route('welcome') }}" class="back-home">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 12H5M12 19l-7-7 7-7"/>
            </svg>
            Voltar
        </a>

    </main>

    <script>
        // Toggle de mostrar/esconder senha
        function ArcanumTogglePass(btn) {
            const input = btn.parentElement.querySelector('input');
            if (!input) return;
            const isPass = input.type === 'password';
            input.type = isPass ? 'text' : 'password';
            btn.setAttribute('aria-label', isPass ? 'Esconder senha' : 'Mostrar senha');
            // Alterna o ícone do olho
            const svg = btn.querySelector('svg');
            if (svg) {
                svg.innerHTML = isPass
                    ? '<path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>'
                    : '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
            }
        }

        // Partículas douradas flutuantes
        (function() {
            const container = document.getElementById('particles');
            if (!container) return;
            const count = window.innerWidth < 600 ? 18 : 36;
            for (let i = 0; i < count; i++) {
                const p = document.createElement('div');
                p.className = 'particle';
                p.style.left = Math.random() * 100 + '%';
                p.style.bottom = '-10px';
                const duration = 12 + Math.random() * 18;
                const delay = Math.random() * 20;
                p.style.animationDuration = duration + 's';
                p.style.animationDelay = delay + 's';
                const scale = 0.5 + Math.random() * 1.5;
                p.style.transform = 'scale(' + scale + ')';
                container.appendChild(p);
            }
        })();
    </script>

</body>
</html>