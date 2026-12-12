<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Arcanum TCG — gerencie sua coleção de cartas, busque, monte decks e domine o grimório.">
    <title>Arcanum TCG — Desperte o Ritual</title>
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

        /* === Layout principal em 2 colunas === */
        .stage {
            position: relative;
            z-index: 2;
            flex: 1;
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1.05fr);
            align-items: center;
            gap: clamp(2rem, 5vw, 5rem);
            max-width: 1240px;
            width: 100%;
            margin: 0 auto;
            padding: 1.5rem clamp(1.5rem, 4vw, 4rem);
            min-height: 100vh;
        }

        /* === Coluna esquerda — leque de cartas === */
        .card-fan {
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            height: clamp(380px, 56vh, 520px);
            perspective: 1400px;
        }

        .showcase-card {
            --rotation: 0deg;
            --offset-y: 0px;
            --depth: 0;
            position: absolute;
            width: clamp(170px, 22vw, 230px);
            aspect-ratio: 5 / 7;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid rgba(201,164,76,0.45);
            box-shadow:
                0 0 0 1px rgba(7,5,13,0.9) inset,
                0 0 0 3px rgba(201,164,76,0.08) inset,
                0 20px 50px -10px rgba(0,0,0,0.85),
                0 0 60px -10px rgba(196,38,79,0.35);
            background: linear-gradient(180deg, #1a1230 0%, #0d0820 100%);
            transform: rotate(var(--rotation)) translateY(var(--offset-y));
            transition: transform 0.4s ease, box-shadow 0.4s ease;
            cursor: pointer;
            z-index: calc(3 - var(--depth));
        }

        .showcase-card::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, transparent 0%, rgba(7,5,13,0.35) 100%);
            pointer-events: none;
        }

        .showcase-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            filter: saturate(0.92) contrast(1.05);
        }

        .showcase-card .card-tag {
            position: absolute;
            bottom: 8px;
            left: 8px;
            right: 8px;
            padding: 5px 9px;
            background: linear-gradient(90deg, rgba(201,164,76,0.22) 0%, rgba(201,164,76,0.04) 100%);
            border-left: 2px solid var(--gold);
            border-radius: 2px;
            font-family: 'Cinzel', serif;
            font-weight: 600;
            font-size: 0.62rem;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: var(--gold-bright);
            text-align: left;
            text-shadow: 0 1px 3px rgba(0,0,0,0.9);
            z-index: 2;
        }

        /* Leque horizontal compacto — 3 cartas com leve rotação lateral */
        .showcase-card:nth-child(1) { --rotation: -10deg; --offset-y: 12px; --depth: 2; left: calc(50% - 230px); }
        .showcase-card:nth-child(2) { --rotation: 0deg;   --offset-y: -6px; --depth: 0; left: calc(50% - 110px); z-index: 3; }
        .showcase-card:nth-child(3) { --rotation: 10deg;  --offset-y: 12px; --depth: 2; left: calc(50% + 10px); }

        .showcase-card:hover {
            --offset-y: -18px;
            box-shadow:
                0 0 0 1px rgba(7,5,13,0.9) inset,
                0 0 0 3px rgba(201,164,76,0.18) inset,
                0 28px 60px -8px rgba(0,0,0,0.9),
                0 0 80px -8px rgba(244,217,122,0.45);
            z-index: 10;
        }

        /* === Coluna direita — texto + CTA === */
        .panel {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            text-align: left;
            gap: 0.9rem;
        }

        .sigil-top {
            color: var(--gold);
            opacity: 0.85;
            animation: sigil-pulse 5s ease-in-out infinite;
            margin-bottom: 0.4rem;
        }
        @keyframes sigil-pulse {
            0%, 100% { opacity: 0.6; filter: drop-shadow(0 0 6px rgba(201,164,76,0.3)); }
            50%      { opacity: 0.95; filter: drop-shadow(0 0 14px rgba(244,217,122,0.5)); }
        }
        .sigil-top svg { width: 42px; height: 42px; display: block; }

        .brand {
            font-family: 'Cinzel', serif;
            font-weight: 500;
            font-size: 0.74rem;
            letter-spacing: 0.5em;
            text-transform: uppercase;
            color: var(--gold-dim);
            padding-left: 0.5em;
        }

        .headline {
            font-family: 'Cinzel Decorative', serif;
            font-weight: 900;
            font-size: clamp(2.2rem, 6vw, 4rem);
            line-height: 1.05;
            letter-spacing: 0.04em;
            background: linear-gradient(180deg, var(--gold-bright) 0%, var(--gold) 45%, var(--gold-dim) 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0.25rem 0 0;
            text-shadow: 0 4px 24px rgba(196, 38, 79, 0.18);
        }

        .subtitle {
            font-family: 'Cinzel', serif;
            font-style: italic;
            font-size: clamp(0.92rem, 2vw, 1.08rem);
            color: var(--text-soft);
            letter-spacing: 0.1em;
            max-width: 480px;
            margin: 0;
            line-height: 1.5;
        }

        .ornament {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin: 0.3rem 0 0.5rem;
            color: var(--gold-dim);
            width: 100%;
            max-width: 380px;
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

        .cta-wrap { margin-top: 0.5rem; }

        .cta {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem 2.4rem;
            font-family: 'Cinzel', serif;
            font-weight: 700;
            font-size: 0.92rem;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            text-decoration: none;
            color: var(--gold-bright);
            background: linear-gradient(180deg, rgba(201,164,76,0.22) 0%, rgba(201,164,76,0.08) 100%);
            border: 1px solid var(--gold);
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
            overflow: hidden;
            box-shadow:
                0 0 0 1px rgba(7,5,13,0.5) inset,
                0 6px 22px -4px rgba(201,164,76,0.5);
        }
        .cta svg { width: 18px; height: 18px; flex-shrink: 0; }

        .cta::before {
            content: '';
            position: absolute;
            top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(244,217,122,0.25), transparent);
            transition: left 0.6s ease;
        }
        .cta:hover {
            color: #fff;
            background: linear-gradient(180deg, rgba(201,164,76,0.4) 0%, rgba(201,164,76,0.15) 100%);
            box-shadow:
                0 0 0 1px rgba(7,5,13,0.5) inset,
                0 8px 28px -4px rgba(244,217,122,0.7),
                0 0 40px -5px rgba(201,164,76,0.6);
            transform: translateY(-2px);
        }
        .cta:hover::before { left: 100%; }

        .cta-hint {
            margin-top: 0.85rem;
            font-family: 'Inter', sans-serif;
            font-size: 0.78rem;
            color: var(--text-faded);
            letter-spacing: 0.08em;
        }

        /* === Footer === */
        .footer {
            position: relative;
            z-index: 2;
            padding: 1rem;
            text-align: center;
            color: var(--text-faded);
            font-family: 'Cinzel', serif;
            font-size: 0.7rem;
            letter-spacing: 0.3em;
            text-transform: uppercase;
        }
        .footer .sigil-dot { color: var(--gold-dim); margin: 0 0.6rem; }

        /* === Responsividade === */
        @media (max-width: 880px) {
            .stage {
                grid-template-columns: 1fr;
                grid-template-rows: auto 1fr;
                gap: 1.5rem;
                padding: 1.5rem 1.25rem 1rem;
                min-height: auto;
            }
            .card-fan { height: clamp(320px, 48vw, 380px); order: 1; }
            .panel   { order: 2; align-items: center; text-align: center; }
            .ornament { justify-content: center; }
            .headline { font-size: clamp(2rem, 9vw, 3.2rem); }
            .showcase-card { width: clamp(140px, 32vw, 180px); }
            .showcase-card:nth-child(1) { left: calc(50% - 175px); }
            .showcase-card:nth-child(2) { left: calc(50% - 85px); }
            .showcase-card:nth-child(3) { left: calc(50% + 5px); }
        }

        @media (max-width: 480px) {
            .card-fan { height: 280px; }
            .showcase-card { width: 120px; }
            .showcase-card:nth-child(1) { left: calc(50% - 145px); --rotation: -12deg; }
            .showcase-card:nth-child(2) { left: calc(50% - 60px); }
            .showcase-card:nth-child(3) { left: calc(50% + 25px); --rotation: 12deg; }
            .cta { padding: 0.85rem 1.75rem; font-size: 0.8rem; letter-spacing: 0.16em; }
        }

        @media (prefers-reduced-motion: reduce) {
            .bg-runes, .particle, .sigil-top { animation: none; }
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

        <!--
        ════════════════════════════════════════════════════════════════════════
            COLUNA ESQUERDA — LEQUE DE CARTAS EM DESTAQUE
            ═══════════════════════════════════════════════════════════════════
            As 3 imagens abaixo foram buscadas automaticamente e são reais.
            Para trocar por cartas específicas do seu projeto, basta
            substituir a URL do atributo src= em cada <img>.

            Recomendação de proporção: 5:7 (vertical, estilo carta de TCG).
            Fontes públicas de imagens de cartas:
              - Pokémon TCG API:  https://images.pokemontcg.io
              - YGOPRODeck API:    https://images.ygoprodeck.com
              - Scryfall (MTG):   https://cards.scryfall.io
        ════════════════════════════════════════════════════════════════════════
        -->
        <section class="card-fan" aria-label="Cartas em destaque">

            <!-- Card 1 — esquerda -->
            <div class="showcase-card">
                {{-- Troque pela URL da sua carta preferida (proporção 5:7 recomendada) --}}
                <img src="https://z-cdn.chatglm.cn/image-search-mcp/images-ppt/a8fc479192b9.jpg"
                     alt="Carta de Pokémon TCG em destaque"
                     loading="lazy">
                <span class="card-tag">Pokémon TCG</span>
            </div>

            <!-- Card 2 — centro (principal) -->
            <div class="showcase-card">
                {{-- Troque pela URL da sua carta preferida (proporção 5:7 recomendada) --}}
                <img src="https://z-cdn.chatglm.cn/image-search-mcp/images-ppt/9098ce02a095.jpg"
                     alt="Carta em destaque no centro do leque"
                     loading="lazy">
                <span class="card-tag">Sua Coleção</span>
            </div>

            <!-- Card 3 — direita -->
            <div class="showcase-card">
                {{-- Troque pela URL da sua carta preferida (proporção 5:7 recomendada) --}}
                <img src="https://z-cdn.chatglm.cn/image-search-mcp/images-ppt/7c50d94e1024.jpg"
                     alt="Carta de Yu-Gi-Oh! em destaque"
                     loading="lazy">
                <span class="card-tag">Yu-Gi-Oh!</span>
            </div>

        </section>

        <!--
        ════════════════════════════════════════════════════════════════════════
            COLUNA DIREITA — TEXTO + CTA
        ════════════════════════════════════════════════════════════════════════
        -->
        <section class="panel">

            <div class="sigil-top" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
                    <polygon points="12,2 14,10 22,12 14,14 12,22 10,14 2,12 10,10"/>
                    <circle cx="12" cy="12" r="2.5" fill="currentColor" opacity="0.4"/>
                    <circle cx="12" cy="12" r="6" stroke-dasharray="2 3"/>
                </svg>
            </div>

            <div class="brand">CardVault</div>

            <h1 class="headline">Complete Sua Coleção</h1>

            <p class="subtitle">
                Gerencie sua coleção, busque cartas raras e troque com outros colecionadores.
            </p>

            <div class="ornament"><span>✦</span></div>

            <div class="cta-wrap">
                <a href="{{ route('login') }}" class="cta">
                    Começar Agora
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14M13 6l6 6-6 6"/>
                    </svg>
                </a>
                <div class="cta-hint">Acesso gratuito · crie sua conta agora.</div>
            </div>

        </section>

    </main>

    <footer class="footer">
        CardVault <span class="sigil-dot">✦</span> Grimório Digital
    </footer>

    <script>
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