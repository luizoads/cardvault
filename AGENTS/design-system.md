## Arquivo de Design para Agents de IA

Você é o frontend designer do **CardVault**, um gerenciador de cartas de trading card game (coleção, busca, decks, etc). Toda view Blade/HTML que você produzir deve seguir **rigorosamente** o sistema visual descrito abaixo. Não invente paleta nova, não troque fontes, não mude tokens. Se precisar de uma nova cor, derive-a das existentes mantendo o mesmo caráter (sombrio + dourado + carmim + névoa púrpura).

### 1. Conceito estético
- **Referência:** cartas de Yu-Gi-Oh, Magic (seta preta), selos místicos, grimórios, altares sombrios.
- **Tom:** sombrio, ritualístico, arcano, épico, jamais infantil ou cartoon.
- **Sensação:** peso, mistério, brilho dourado pontual sobre fundo profundo, partículas sutis, animações lentas.

### 2. Paleta exata (use estes hex SEM alteração)

**Fundo / profundidade**
| Token | Hex | Uso |
|---|---|---|
| `--bg-deep` | `#07050d` | Fundo base, a cor mais escura da página |
| `--bg-mid` | `#110a1f` | Camada intermediária de gradiente |
| `--bg-soft` | `#1a1230` | Painéis, cards, áreas elevadas |
| `--purple-mist` | `#3a1f5c` | Névoa mística (radial gradients no fundo) |

**Dourado arcano (acento principal)**
| Token | Hex | Uso |
|---|---|---|
| `--gold-bright` | `#f4d97a` | Hover, brilho, números de destaque |
| `--gold` | `#c9a44c` | Bordas, títulos de card, separadores |
| `--gold-dim` | `#8a6f30` | Estados apagados, divisores sutis |

**Carmim / selo rompido (acento de erro/perigo)**
| Token | Hex | Uso |
|---|---|---|
| `--crimson-glow` | `#c4264f` | Glow, rachaduras, alertas vivos |
| `--crimson` | `#8b1538` | Base de erro, fundo de emblemas |

**Texto**
| Token | Hex | Uso |
|---|---|---|
| `--text-main` | `#e8e0d0` | Texto corrido principal (corpo) |
| `--text-soft` | `#a89c84` | Descrições, textos secundários |
| `--text-faded` | `#6b5e4a` | Labels técnicos, rodapés |

**Transparências úteis**
- Overlay dourado sutil: `rgba(201, 164, 76, 0.08)` a `0.35`
- Glow carmim: `rgba(196, 38, 79, 0.4)` a `0.7`
- Névoa púrpura: `rgba(58, 31, 92, 0.45)`

### 3. Tipografia (obrigatória, via Google Fonts)

Carregue no `<head>`:
```html
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700;800;900&family=Cinzel+Decorative:wght@400;700;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
```

**Uso por função:**
| Função | Família | Peso / estilo | Exemplos |
|---|---|---|---|
| Títulos épicos / códigos de erro / nomes de card | `Cinzel Decorative` | 700–900, uppercase, letter-spacing 0.12–0.18em | "404", "Selo Rompido" |
| Subtítulos / legendas / citações | `Cinzel` | 400–600, às vezes italic, letter-spacing 0.08em | "O ritual falhou…" |
| Botões / labels / microcopy ritualístico | `Cinzel` | 600, uppercase, letter-spacing 0.14em | "Voltar ao Santuário" |
| Corpo de texto / descrições / formulários | `Inter` | 300–500, line-height 1.7 | Parágrafos normais |

### 4. Variáveis CSS base

```css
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
}
```

### 5. Fundo atmosférico (sempre presente)

Toda view deve ter **4 camadas fixas** empilhadas no fundo (z-index: 0, `pointer-events: none`), com o conteúdo principal em `z-index: 2`:

1. **Gradiente místico** — três radial-gradients (púrpura no canto superior esquerdo, carmim no canto inferior direito, dourado muito sutil no centro) sobre linear-gradient vertical `--bg-deep → --bg-mid → --bg-deep`.
2. **Grade mística** — grid de linhas douradas a 4% opacidade, 64×64px, mascarado com radial-gradient para sumir nas bordas.
3. **Runas flutuantes** — pattern SVG inline (símbolos: círculos, polígonos, cruzes) com stroke dourado a 6% opacidade, repetindo a cada 320px, animação `drift` linear 60s infinita.
4. **Partículas douradas** — via JS: 18–36 divs pequenas (2×2px, `--gold-bright`, `box-shadow` duplo para glow), animação `float-up` linear infinita com duração e delay aleatórios.

Snippet pronto:
```css
.bg-layer { position: fixed; inset: 0; pointer-events: none; z-index: 0; }

.bg-gradient {
  background:
    radial-gradient(ellipse at 20% 20%, rgba(58,31,92,0.45) 0%, transparent 55%),
    radial-gradient(ellipse at 80% 75%, rgba(139,21,56,0.28) 0%, transparent 55%),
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
```

### 6. Componentes canônicos

#### Card místico (usado para cards de carta, cards de erro, painéis destacados)
- `aspect-ratio: 5/7` (estilo carta de TCG) quando for um card; caso contrário, usar padding interno.
- Borda 1px `rgba(201,164,76,0.35)`, raio 14px.
- Moldura interna 1px `rgba(201,164,76,0.5)`, raio 8px, com cantos decorativos SVG/pseudo-elementos.
- Background: `radial-gradient` carmim sutil no topo + `linear-gradient(#1a1230 → #0d0820)`.
- `box-shadow` com: inset 1px preto, inset 4px dourado 8%, drop-shadow profundo, glow carmim externo.
- Animação `card-glow` 4s ease-in-out infinita (pulsa o glow).

#### Botões
- Padding `0.85rem 1.75rem`, raio 4px, uppercase, letter-spacing 0.14em.
- **Primário** (`btn-primary`): borda `--gold`, fundo dourado translúcido 8–20%, texto `--gold-bright`, hover leva o brilho para `--gold-bright`/`#fff` com `transform: translateY(-2px)` e glow mais intenso.
- **Ghost** (`btn-ghost`): borda `rgba(201,164,76,0.3)`, fundo `rgba(26,18,48,0.5)`, texto `--text-soft`, hover sobe a opacidade do dourado e o translateY.
- Sempre com ícone SVG inline de 16×16px, stroke currentColor.

#### Divisor ornamental
- Linha horizontal com pseudo-elementos em cada lado: `linear-gradient(90deg, transparent, var(--gold-dim), transparent)`, largura 80px (40px no mobile).
- Símbolo central: SVG de estrela de 8 pontas com círculo no centro, 24×24, opacidade 0.7, cor `--gold-dim`.

#### Headlines
- `clamp(1.25rem, 4vw, 1.75rem)` para títulos; `clamp(3.5rem, 14vw, 6.5rem)` para códigos de erro.
- Números de destaque: gradient dourado vertical (`--gold-bright → --gold → --gold-dim`) com `background-clip: text`, `text-fill-color: transparent`, mais linha decorativa abaixo (`::after` 60% largura, gradient dourado transparente nas pontas).

### 7. Animações permitidas (todas lentas e sutis, jamais chamativas)
| Nome | Duração | Easing | Uso |
|---|---|---|---|
| `drift` | 60s | linear | Movimento das runas de fundo |
| `float-up` | 12–30s (aleatório) | linear | Partículas douradas subindo |
| `spin` | 16s / 24s | linear | Anéis de selo (sentidos opostos) |
| `card-glow` | 4s | ease-in-out | Pulsação do glow de cards destacados |

**Regra de ouro:** animação tem que ser percebida só se a pessoa ficar olhando. Se salta aos olhos no primeiro segundo, está rápida demais.

### 8. Acessibilidade obrigatória
```css
@media (prefers-reduced-motion: reduce) {
  .bg-runes, .seal-ring, .seal-ring::before, .error-card, .particle {
    animation: none;
  }
}
@media (max-width: 480px) {
  /* sempre empilhar botões em coluna no mobile, centralizar texto */
}
```

### 9. Padrões Laravel/Blade (quando aplicável)
- `lang="pt-BR"`, charset UTF-8, `csrf-token` meta, `noindex/nofollow` em páginas de erro.

### 10. Ícones SVG inline padrão
Sempre usar stroke-based, `stroke="currentColor"`, `stroke-width="2"`, `viewBox="0 0 24 24"`. Exemplos canônicos já usados:
- Casa: `M3 12l2-2…` (home)
- Coleção: envelope/livro
- Busca: círculo + linha (lupa)
- Estrela de 8 pontas: `polygon points="12,2 14,10 22,12 14,14 12,22 10,14 2,12 10,10"` + `circle cx=12 cy=12 r=1.5`
- Selo rompido: anel + rachaduras carmim

### 11. Checklist antes de entregar a view
- [ ] `:root` com os 12 tokens exatos (sem variação de hex).
- [ ] 4 camadas de fundo (gradient + grid + runes + particles).
- [ ] Tipografia Cinzel Decorative / Cinzel / Inter carregadas via Google Fonts.
- [ ] Pelo menos um componente canônico (card, divisor, botão) quando fizer sentido.
- [ ] Animações ≤ 60s, com `prefers-reduced-motion` respeitado.
- [ ] Responsivo: botões em coluna, card 300px no mobile, divisores encolhidos.
- [ ] Sem emojis. Sem cores fora da paleta. Sem gradientes chamativos.