<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Error' }} — CardVault</title>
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

        html, body {
            height: 100%;
            overflow-x: hidden;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-deep);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
            padding: 2rem 1rem;
        }

        /* Camadas de fundo */
        .bg-layer {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
        }

        .bg-gradient {
            background:
                radial-gradient(ellipse at 20% 20%, rgba(58, 31, 92, 0.45) 0%, transparent 55%),
                radial-gradient(ellipse at 80% 75%, rgba(139, 21, 56, 0.28) 0%, transparent 55%),
                radial-gradient(ellipse at 50% 50%, rgba(201, 164, 76, 0.08) 0%, transparent 70%),
                linear-gradient(180deg, var(--bg-deep) 0%, var(--bg-mid) 50%, var(--bg-deep) 100%);
        }

        .bg-grid {
            background-image:
                linear-gradient(rgba(201, 164, 76, 0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(201, 164, 76, 0.04) 1px, transparent 1px);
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

        /* Partículas flutuantes */
        .particle {
            position: absolute;
            width: 2px;
            height: 2px;
            background: var(--gold-bright);
            border-radius: 50%;
            box-shadow: 0 0 8px var(--gold-bright), 0 0 16px var(--gold);
            opacity: 0;
            animation: float-up linear infinite;
        }

        @keyframes float-up {
            0% { transform: translateY(0) translateX(0); opacity: 0; }
            10% { opacity: 0.9; }
            90% { opacity: 0.6; }
            100% { transform: translateY(-100vh) translateX(30px); opacity: 0; }
        }

        /* Container principal */
        .stage {
            position: relative;
            z-index: 2;
            max-width: 640px;
            width: 100%;
            text-align: center;
        }

        /* Número do erro */
        .code {
            font-family: 'Cinzel Decorative', serif;
            font-weight: 900;
            font-size: clamp(3.5rem, 14vw, 6.5rem);
            line-height: 1;
            letter-spacing: 0.04em;
            background: linear-gradient(180deg, var(--gold-bright) 0%, var(--gold) 40%, var(--gold-dim) 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 4px 24px rgba(196, 38, 79, 0.25);
            margin-bottom: 0.5rem;
            position: relative;
            display: inline-block;
        }

        .code::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: -6px;
            transform: translateX(-50%);
            width: 60%;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
        }

        /* Título principal */
        .headline {
            font-family: 'Cinzel', serif;
            font-weight: 700;
            font-size: clamp(1.25rem, 4vw, 1.75rem);
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: var(--text-main);
            margin: 1.5rem 0 0.75rem;
            text-shadow: 0 2px 12px rgba(0, 0, 0, 0.6);
        }

        .subtitle {
            font-family: 'Cinzel', serif;
            font-style: italic;
            font-size: 0.95rem;
            color: var(--gold);
            letter-spacing: 0.08em;
            margin-bottom: 1.5rem;
            opacity: 0.85;
        }

        .description strong {
            color: var(--gold-bright);
            font-weight: 500;
        }

        /* Divisor ornamental */
        .divider {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            margin: 2rem 0;
            color: var(--gold-dim);
        }

        .divider::before,
        .divider::after {
            content: '';
            height: 1px;
            width: 80px;
            background: linear-gradient(90deg, transparent, var(--gold-dim), transparent);
        }

        .divider svg {
            width: 24px;
            height: 24px;
            opacity: 0.7;
        }

        /* Botões de ação */
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            justify-content: center;
            margin-bottom: 2.5rem;
        }

        .btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.85rem 1.75rem;
            font-family: 'Cinzel', serif;
            font-weight: 600;
            font-size: 0.85rem;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            text-decoration: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.25s ease;
            overflow: hidden;
            border: 1px solid transparent;
        }

        .btn svg {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
        }

        .btn-primary {
            background: linear-gradient(180deg, rgba(201, 164, 76, 0.2) 0%, rgba(201, 164, 76, 0.08) 100%);
            border-color: var(--gold);
            color: var(--gold-bright);
            box-shadow:
                0 0 0 1px rgba(7, 5, 13, 0.5) inset,
                0 4px 14px -2px rgba(201, 164, 76, 0.4);
        }

        .btn-primary:hover {
            background: linear-gradient(180deg, rgba(201, 164, 76, 0.35) 0%, rgba(201, 164, 76, 0.15) 100%);
            box-shadow:
                0 0 0 1px rgba(7, 5, 13, 0.5) inset,
                0 4px 20px -2px rgba(244, 217, 122, 0.6),
                0 0 30px -5px rgba(201, 164, 76, 0.5);
            transform: translateY(-2px);
            color: #fff;
        }

        .btn-ghost {
            background: rgba(26, 18, 48, 0.5);
            border-color: rgba(201, 164, 76, 0.3);
            color: var(--text-soft);
        }

        .btn-ghost:hover {
            border-color: var(--gold);
            color: var(--gold-bright);
            background: rgba(58, 31, 92, 0.5);
            transform: translateY(-2px);
        }

        /* Detalhe técnico */
        .tech-detail {
            font-family: 'Inter', sans-serif;
            font-size: 0.78rem;
            color: var(--text-faded);
            letter-spacing: 0.04em;
            margin-top: 2rem;
            padding: 0.6rem 1.25rem;
            border: 1px dashed rgba(201, 164, 76, 0.2);
            border-radius: 4px;
            display: inline-block;
            background: rgba(7, 5, 13, 0.4);
        }

        .tech-detail code {
            color: var(--crimson-glow);
            font-family: 'Courier New', monospace;
            font-size: 0.85em;
        }

        /* Rodapé */
        .footer {
            position: relative;
            z-index: 2;
            margin-top: 3rem;
            text-align: center;
            color: var(--text-faded);
            font-size: 0.75rem;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }

        .footer .sigil {
            color: var(--gold-dim);
            margin: 0 0.5rem;
        }

        /* Responsividade */
        @media (max-width: 480px) {
            .error-card { max-width: 300px; }
            .actions { flex-direction: column; align-items: stretch; }
            .btn { justify-content: center; }
            .divider::before, .divider::after { width: 40px; }
        }

        /* Acessibilidade — respeitar preferência por menos movimento */
        @media (prefers-reduced-motion: reduce) {
            .bg-runes, .seal-ring, .seal-ring::before, .error-card, .particle {
                animation: none;
            }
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

        <!-- Código de erro -->
        <div class="code">{{ $code ?? '404' }}</div>

        <!-- Cabeçalho -->
        <h1 class="headline">Página Não Encontrada</h1>
        <p class="subtitle">"Infelizmente a Página que Você está Procurando não Existe."</p>
            
        <!-- Divisor ornamental -->
        <div class="divider">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <polygon points="12,2 14,10 22,12 14,14 12,22 10,14 2,12 10,10"/>
                <circle cx="12" cy="12" r="1.5" fill="currentColor"/>
            </svg>
        </div>

        <!-- Ações -->
        <div class="actions">
            <a href="{{ route('welcome') }}" class="btn btn-primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                Voltar ao Início
            </a>
            <a href="{{ $collectionUrl ?? url('/colecao') }}" class="btn btn-ghost">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2z"/>
                    <path d="M3 7l9 6 9-6"/>
                </svg>
                Minha Coleção
            </a>
            <a href="{{ $searchUrl ?? url('/buscar') }}" class="btn btn-ghost">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="M21 21l-4.3-4.3"/>
                </svg>
                Buscar Cartas
            </a>
        </div>

        <!-- Detalhe técnico -->
        @if(isset($exception) || isset($message))
        <div class="tech-detail">
            <span>Código do Selo: </span>
            <code>{{ $exception ?? $message ?? 'UNKNOWN_RITUAL_FAILURE' }}</code>
        </div>
        @endif

    </main>

    <footer class="footer">
        CardVault <span class="sigil">✦</span> Grimório Digital <span class="sigil">✦</span> @php echo date('Y'); @endphp
    </footer>

    <script>
        // Geração de partículas douradas flutuantes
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
                p.style.transform = `scale(${scale})`;
                container.appendChild(p);
            }
        })();
    </script>

</body>
</html>