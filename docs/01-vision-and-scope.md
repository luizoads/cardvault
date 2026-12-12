# CardVault — Visão e Escopo do Produto

> **Documento 1 de 3** · Os demais são [`02-requisitos.md`](02-requisitos.md) e [`03-modelagem-banco-de-dados.md`](03-modelagem-banco-de-dados.md).
> **Status do projeto:** estágio inicial. Este documento descreve o produto **desejado**, não o estado atual do código (hoje existem apenas três views Blade: landing page, página de fallback e tela de login).

---

## 1. O que é o CardVault

O **CardVault** é uma plataforma web de **coleção de cartas colecionáveis virtuais**. Ele recria no ambiente digital a experiência de colecionar cartas físicas: comprar pacotes (*boosters*), abrir, descobrir quais cartas vieram, montar uma coleção, vender cartas repetidas e trocar com amigos.

A plataforma é organizada em **franquias** (por exemplo Pokémon, Naruto e Yu-Gi-Oh!). Cada franquia tem suas próprias cartas e seus próprios boosters. Esses três nomes são apenas os exemplos iniciais: a arquitetura deve permitir cadastrar novas franquias sem mudanças estruturais no sistema.

Tudo gira em torno de uma **economia virtual própria**. A moeda (representada por `$`) existe apenas dentro do CardVault e **não tem nenhum valor monetário real**: não há compra de moeda com dinheiro, nem conversão para dinheiro.

## 2. Objetivo principal

Construir uma plataforma web funcional, completa e bem estruturada em que um usuário possa:

1. criar uma conta e receber um saldo inicial de moeda virtual;
2. comprar e abrir boosters de 7 cartas sorteadas por raridade;
3. construir e exibir sua coleção;
4. vender cartas por moeda virtual;
5. interagir com outros usuários (amizades, mensagens e trocas de cartas);

e em que administradores possam gerenciar todo o conteúdo (franquias, cartas, raridades, boosters, valores e probabilidades) e os usuários.

## 3. Motivação

O CardVault é um **projeto pessoal**, feito principalmente por **interesse, diversão e aprendizado** de desenvolvimento de software. Ele serve como um projeto "de verdade" para praticar:

- modelagem de banco de dados relacional (integridade, transações, concorrência);
- desenvolvimento com Laravel (Eloquent, migrations, autenticação, autorização);
- regras de negócio com aleatoriedade controlada e economia consistente;
- documentação de engenharia de software proporcional ao tamanho do projeto.

Por ser um projeto pessoal, a documentação busca ser **útil e enxuta**, sem processos corporativos.

## 4. Visão do produto

> Um espaço virtual onde abrir pacotes de cartas é divertido, colecionar tem sentido e a economia é justa e confiável: cada carta tem dono verificável, cada moeda movimentada deixa rastro e nada se perde por falha ou duplicidade.

Princípios que guiam as decisões:

| Princípio | Significado prático |
|---|---|
| **Integridade acima de tudo** | Compra, abertura, venda e troca são operações transacionais e auditáveis. |
| **Simplicidade** | Soluções simples e compatíveis com Laravel são preferidas a arquiteturas sofisticadas. |
| **Configurável, não fixo** | Saldo inicial, preço de booster, valores das cartas e probabilidades ficam em dados/configuração, não espalhados pelo código. |
| **Extensível por dados** | Novas franquias, cartas, raridades e boosters entram pelo painel administrativo, sem alterar a estrutura. |
| **Autossuficiente** | Sem dependência de serviços externos (preços, cotações, pagamentos). |

## 5. Público-alvo

- **Jogadores/colecionadores casuais** que gostam de cartas colecionáveis (físicas ou digitais) e querem a sensação de abrir pacotes e completar coleções, sem gastar dinheiro real.
- **Amigos e pequena comunidade** que querem comparar coleções, conversar e trocar cartas.
- **Administradores** (inicialmente, o próprio desenvolvedor) que cadastram e mantêm o conteúdo.
- **O próprio desenvolvedor**, como público secundário: o projeto é também um espaço de aprendizado.

## 6. Proposta de valor

- Experiência de **colecionar e abrir boosters** sem custo real.
- **Economia virtual transparente**: todo saldo tem histórico com origem e natureza.
- **Várias franquias em uma só plataforma**, com raridades e probabilidades configuráveis.
- **Dimensão social**: perfis, coleções públicas, amizades, mensagens e trocas seguras.
- **Confiança**: ninguém perde moeda ou carta por falha técnica ou operação duplicada.

## 7. Descrição geral das funcionalidades

### 7.1. Contas e perfis
Cadastro, login/logout, gerenciamento de sessões, recuperação de senha, edição de perfil, avatar, biografia e configuração de visibilidade da coleção. Cada usuário possui uma **carteira** de moeda virtual (saldo inicial planejado: **$300**).

### 7.2. Franquias, raridades e cartas
O conteúdo é dividido em franquias. Cada carta pertence a uma franquia e possui nome, descrição (quando aplicável), imagem, raridade, valor virtual de venda e informações adicionais. Os valores são definidos **manualmente** por administradores, sem integração com mercados externos. O sistema distingue a **carta do catálogo** (o "modelo") de cada **cópia** pertencente a um usuário.

### 7.3. Boosters
Cada booster pertence a uma franquia, tem um preço (valor inicial planejado: **$10**) e define quais cartas podem sair nele. Cada booster contém **exatamente 7 cartas**, sorteadas por **aleatoriedade ponderada** conforme probabilidades por raridade, configuráveis pelos administradores. Compra e abertura são operações consistentes (nunca se cobra sem entregar, nem se entrega sem registrar) e cada abertura fica registrada em histórico.

### 7.4. Coleção pessoal
O usuário vê todas as cartas que possui, quantas cópias de cada, franquia, raridade e valor virtual, pode **vender** cartas e consulta o histórico de aquisições e vendas.

### 7.5. Catálogo público
Todas as cartas cadastradas na plataforma (não só as do usuário) podem ser exploradas com filtros por franquia, raridade e outros critérios.

### 7.6. Economia virtual
Saldo inicial, compra de boosters, venda de cartas e (indiretamente) trocas. **Toda movimentação de saldo gera registro histórico** com origem, tipo, valor e saldos antes/depois. O saldo nunca fica negativo.

### 7.7. Recursos sociais
Amizades (solicitações, aceite, lista), perfis e coleções públicas de outros usuários, mensagens privadas e trocas de cartas com fluxo de estados (pendente, aceita, recusada, cancelada).

### 7.8. Painel administrativo
Área própria para CRUD de franquias, cartas, raridades e boosters, definição de valores e probabilidades, parâmetros econômicos e gestão de usuários, com separação clara entre usuários comuns e administradores.

## 8. Escopo funcional

### 8.1. Dentro do escopo

- Tudo descrito na seção 7.
- Aplicação web em **Blade + Tailwind CSS**, renderizada no servidor, com autenticação por **sessão** do Laravel.
- Banco **MariaDB** com modelagem relacional completa (documento 3).
- Regras de negócio e integridade transacional nas operações críticas.

### 8.2. Escopo por fases (sugestão de ordem — a confirmar)

| Fase | Conteúdo |
|---|---|
| **1. Fundação** | Autenticação, perfis, carteira, configurações, painel admin básico (franquias, raridades, cartas), catálogo. |
| **2. Núcleo do jogo** | Boosters, compra, abertura com sorteio ponderado, coleção, venda de cartas, histórico financeiro. |
| **3. Social** | Amizades, perfis/coleções públicas, mensagens privadas. |
| **4. Trocas** | Fluxo de trocas com reserva de cartas. |
| **5. Refinamento** | Auditoria administrativa, melhorias de UX e itens das "Decisões pendentes". |

## 9. Limites do escopo (o que o CardVault **não** é)

- **Não** é um sistema financeiro: não há dinheiro real, compra de moeda, saque, pagamento nem conversão.
- **Não** consulta preços externos: nada de APIs de cotação ou marketplaces; valores são manuais.
- **Não** é um jogo de batalha/duelo (apenas coleção, economia e interação social).
- **Não** inclui, nesta versão: leilões ou mercado aberto entre usuários, trocas envolvendo moeda, grupos/canais de chat, notificações push, aplicativo móvel nativo, API pública, múltiplos idiomas ou conteúdo gerado pelos usuários além do perfil.
- **Não** exige animações ou efeitos visuais de abertura de pacote para a modelagem funcional (podem ser adicionados depois como camada de interface).
- **Não** pretende ter alta escala nem infraestrutura corporativa: o alvo é um projeto pessoal, com escalabilidade razoável.
- **Não** utiliza Laravel Sanctum nem autenticação por token.
- **Não** muda de stack sem justificativa técnica relevante.

> Aspectos ainda não definidos (por exemplo, trocas com moeda, verificação de e-mail, expiração de trocas) estão listados em **"Decisões pendentes e sugestões"** no documento 2 e **não** são tratados aqui como decididos.

## 10. Tecnologias planejadas

| Camada | Escolha |
|---|---|
| Linguagem | PHP 8.2 ou superior |
| Framework | Laravel 12 |
| Banco de dados | MariaDB |
| Front-end | Blade Templates |
| CSS | Tailwind CSS (planejado para as futuras interfaces) |
| Arquitetura | MVC (Model-View-Controller) |
| Autenticação | Sessão convencional do Laravel (sem Sanctum) |
| ORM / Migrations | Eloquent ORM / Laravel Migrations |

## 11. Objetivo final do projeto

Ter o CardVault funcionando de ponta a ponta como uma plataforma divertida de coleção de cartas virtuais, com economia consistente e auditável, múltiplas franquias gerenciáveis por um painel administrativo e recursos sociais, e, no caminho, consolidar o aprendizado em Laravel, modelagem de dados e engenharia de software. Estes três documentos são a **principal referência de engenharia** durante o desenvolvimento.

## 12. Glossário

| Termo | Significado |
|---|---|
| **Franquia** | Universo de cartas (ex.: Pokémon, Naruto, Yu-Gi-Oh!). |
| **Carta** | Item do catálogo (o "modelo" da carta). |
| **Cópia de carta** | Exemplar individual de uma carta pertencente a um usuário (*user card*). |
| **Raridade** | Nível de raridade de uma carta (ex.: Comum, Rara), usado no sorteio. |
| **Booster** | Pacote de cartas à venda; contém 7 cartas ao ser aberto. |
| **Compra de booster** | Aquisição de um booster com moeda virtual. |
| **Abertura** | Ato de abrir um booster comprado e receber as 7 cartas. |
| **Carteira** | Saldo de moeda virtual do usuário. |
| **Transação financeira** | Registro imutável de cada movimentação de saldo. |
| **Troca** | Negociação de cartas entre dois usuários. |
| **Administrador** | Usuário com permissão para o painel administrativo. |
