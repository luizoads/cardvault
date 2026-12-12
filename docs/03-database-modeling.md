# CardVault — Modelagem do Banco de Dados

> **Documento 3 de 3.** Suporta os requisitos de [`02-requisitos.md`](02-requisitos.md) (RF, RN, RNF, DP) e a visão de [`01-visao-e-escopo.md`](01-visao-e-escopo.md).
> Banco **MariaDB** (≥ 10.6 recomendado), **Laravel 12**, **Eloquent** e **Migrations**.
> Nada disto está implementado: é a referência para criar *migrations* e *models* depois.
> Itens marcados **(Sugestão)** dependem de aprovação e correspondem às decisões pendentes (DP) do documento 2.

## Sumário

1. [Estrutura geral](#31-estrutura-geral)
2. [Entidades e tabelas](#32-entidades-e-tabelas)
3. [Detalhamento das tabelas](#33-detalhamento-das-tabelas)
4. [Relacionamentos e diagramas ER](#34-relacionamentos)
5. [Integridade e regras críticas](#35-integridade-e-regras-críticas)
6. [Índices e desempenho](#36-índices-e-desempenho)
7. [Compatibilidade com Laravel](#37-compatibilidade-com-laravel)
8. [Rastreabilidade requisitos → tabelas](#38-rastreabilidade-requisitos--tabelas)

---

## 3.1. Estrutura geral

### Visão geral

A modelagem separa quatro ideias que costumam ser misturadas:

1. **Catálogo** (`franchises`, `rarities`, `cards`, `boosters`…): o que *existe* na plataforma, gerenciado por administradores.
2. **Propriedade** (`user_cards`): cada **cópia** individual de uma carta que pertence a um usuário.
3. **Economia** (`wallets`, `wallet_transactions`): saldo e extrato imutável.
4. **Operações** (`booster_purchases`, `booster_openings`, `card_sales`, `trades`…): o que aconteceu, com tudo que precisa ser auditável.

Decisão central de modelagem — **uma linha por cópia** (`user_cards`), e não uma coluna `quantity`:

| Critério | Linha por cópia (`user_cards`) ✅ | Quantidade (`user_id`, `card_id`, `quantity`) |
|---|---|---|
| Trocas seguras | Reserva e transferência de cópias específicas; fácil garantir que uma cópia não vai para duas pessoas | Exige controle de "quantidade reservada" e risco de inconsistência |
| Rastreabilidade | Cada cópia tem histórico próprio (aberta em qual booster, trocada com quem) | Histórico agregado, sem identidade |
| Funcionalidades futuras | Cópias com estado/condição/número de série | Precisaria ser reestruturado |
| Consulta de quantidade | `COUNT(*) … GROUP BY card_id` (barato com índice) | Leitura direta |
| Custo | Mais linhas (aceitável: milhares/dezenas de milhares) | Menos linhas |

Quantidade por carta é **derivada**: `COUNT(*)` das cópias `owned` agrupadas por `card_id`.

### Convenções

| Tema | Convenção |
|---|---|
| Idioma e caixa | Inglês, `snake_case`; tabelas no **plural** (`cards`), pivôs no singular ordenado quando for N:N puro (aqui usamos `booster_cards`, por nome de domínio), colunas sem PascalCase |
| Chaves estrangeiras | `<singular>_id` (ex.: `franchise_id`); papéis específicos usam nome descritivo (`proposer_id`, `from_user_id`) |
| Engine / charset | InnoDB; `utf8mb4` / `utf8mb4_unicode_ci` |
| Booleanos | `TINYINT(1)` (`$table->boolean()`), prefixo `is_` |
| Estados/tipos | `VARCHAR` + *Backed Enum* do PHP (cast no model) + `CHECK` com os valores válidos. Evita `ALTER TABLE` para novos valores, ao contrário do `ENUM` nativo |
| Dinheiro | `DECIMAL(12,2)` **(DP02)**; nunca `FLOAT`/`DOUBLE` |
| Datas | `TIMESTAMP` do Laravel (`created_at`, `updated_at`, `deleted_at`, `*_at`); armazenar em UTC |
| Imagens | Guardar **caminho relativo** (`*_path`), não a imagem (DP12) |
| JSON | Só em 3 pontos com justificativa (`cards.extra_attributes`, `booster_openings.rates_snapshot`, `admin_audit_logs.*_values`) |

### Estratégia de chaves primárias

- `id BIGINT UNSIGNED AUTO_INCREMENT` (`$table->id()`), padrão do Laravel, em todas as tabelas de entidade.
- **Exceções:** tabelas pivô puras com chave composta (`booster_cards`, `booster_rarity_rates`), e tabelas padrão do Laravel (`sessions`, `password_reset_tokens`).
- IDs sequenciais não são expostos como segredos: autorização sempre verifica o dono (RNF006). Se necessário no futuro, `uuid` público pode ser adicionado sem mudar as chaves internas.

### Estratégia de relacionamentos

- Integridade referencial **obrigatória** com FKs `InnoDB`.
- `ON DELETE`:
  - **`RESTRICT`** (padrão) para tudo que é histórico ou referenciado por operações: o dado histórico nunca some por cascata.
  - **`CASCADE`** apenas para dependentes puros sem valor histórico próprio (`user_profiles`, `booster_cards`, `booster_rarity_rates`, `messages`→`conversations`, `trade_items`→`trades`).
  - **`SET NULL`** em referências opcionais (`created_by`, `updated_by`).
- Pares simétricos (amizade e conversa) guardam a **dupla ordenada** (`user_one_id < user_two_id`) com `UNIQUE`, garantindo uma única linha por par.

### Normalização

O modelo segue a **3FN**. Redundâncias existem somente como **instantâneos (*snapshots*) intencionais**, para preservar histórico:

| Redundância | Motivo |
|---|---|
| `booster_purchases.price_paid` | Preço pode mudar depois; histórico precisa do preço real |
| `card_sale_items.unit_price` | Valor da carta muda; a venda guarda o valor pago |
| `booster_opening_cards.rarity_id` | Raridade da carta pode ser editada depois |
| `booster_openings.rates_snapshot` | Pesos configuráveis mudam; auditoria do sorteio |
| `wallets.balance` | Derivável do extrato, mas necessário para leitura e bloqueio rápidos; protegido por `CHECK` e por `balance_before/after` |
| `trade_items.card_id` | Evita junção para exibir a troca; imutável |
| `conversations.last_message_at` | Ordenar conversas sem agregar mensagens |

### Timestamps

- Entidades editáveis: `created_at` + `updated_at` (`$table->timestamps()`).
- **Registros imutáveis** (histórico): somente `created_at` (ou `opened_at`), sem `updated_at`: `wallet_transactions`, `card_movements`, `booster_purchases`, `card_sales`, `messages`, `admin_audit_logs`. No model: `const UPDATED_AT = null;` e `public $timestamps = true;`.

### Soft deletes

| Tabela | Soft delete? | Motivo |
|---|---|---|
| `franchises`, `cards`, `boosters` | **Sim** (`deleted_at`) | Há histórico, coleções e compras que referenciam; precisam sair do catálogo/loja sem quebrar o passado |
| `rarities` | Não | Usa `is_active`; exclusão física é bloqueada por FK `RESTRICT` |
| `users` | **Não** | Usa `suspended_at`; exclusão/anonimização futura (DP14) |
| Tabelas de histórico | **Não** | Imutáveis |

> **Atenção:** com soft delete, `UNIQUE` continua valendo para linhas excluídas. Para reutilizar um `slug`, é preciso restaurar o registro ou renomeá-lo ao excluir (ex.: adicionar sufixo).

### Restrições de integridade (resumo)

`PRIMARY KEY`, `FOREIGN KEY`, `UNIQUE` (unicidade e idempotência), `NOT NULL`, valores `DEFAULT` e **`CHECK`** (MariaDB ≥ 10.2 aplica `CHECK`): saldo ≥ 0, valores ≥ 0, posição 1–7, estados válidos, `balance_after = balance_before + amount`, pares ordenados. O Laravel não tem *Blueprint* para `CHECK`; usar `DB::statement('ALTER TABLE … ADD CONSTRAINT … CHECK (…)')` na própria migration.

---

## 3.2. Entidades e tabelas

| Domínio | Tabela | Finalidade |
|---|---|---|
| **Usuários e autenticação** | `users` | Conta, credenciais, papel (`user`/`admin`) e suspensão |
| | `user_profiles` | Avatar, biografia e visibilidade da coleção (separado para manter `users` enxuta e focada em autenticação) |
| | `password_reset_tokens` | Tokens de recuperação de senha (padrão Laravel) |
| | `sessions` | Sessões em banco (RF004; padrão Laravel) |
| | `settings` | Parâmetros configuráveis (saldo inicial, preço padrão de booster) |
| **Franquias e catálogo** | `franchises` | Franquias (Pokémon, Naruto, Yu-Gi-Oh!…) |
| | `rarities` | Raridades |
| | `cards` | Cartas do catálogo (o "modelo") |
| **Boosters** | `boosters` | Produtos à venda, por franquia |
| | `booster_cards` | Cartas que podem sair em cada booster |
| | `booster_rarity_rates` | Peso (probabilidade) de cada raridade em cada booster |
| | `booster_purchases` | Compras de boosters (um registro por booster comprado) |
| | `booster_openings` | Aberturas (uma por compra) |
| | `booster_opening_cards` | As 7 cartas entregues em cada abertura |
| **Coleções** | `user_cards` | Cópias individuais pertencentes a usuários |
| | `card_movements` | Histórico imutável de mudanças de propriedade |
| **Economia** | `wallets` | Carteira (saldo) de cada usuário |
| | `wallet_transactions` | Extrato imutável de movimentações de saldo |
| | `card_sales` | Cabeçalho de cada venda de cartas |
| | `card_sale_items` | Cópias vendidas em cada venda |
| **Recursos sociais** | `friendships` | Amizades e solicitações (uma linha por par) |
| | `conversations` | Conversa privada entre dois usuários |
| | `messages` | Mensagens de uma conversa |
| | `trades` | Trocas entre usuários, com estado |
| | `trade_items` | Cópias envolvidas em cada troca |
| **Administração** | `admin_audit_logs` | Registro de ações administrativas sensíveis (RF048, *Sugestão*) |

**Decisões de estrutura:**

- **Não há tabela de permissões/papéis**: coluna `users.role` (`user` / `admin`) + Gate/Policy resolve (RN049, DP16).
- **Não há tabela `purchases` separada para vendas**: o histórico de vendas é `card_sales` + `card_sale_items`; o histórico de compras de boosters é `booster_purchases`.
- **Não há tabela de "inventário" de boosters**: uma compra sem abertura associada *é* um booster fechado (DP05).
- **Não há tabela `friend_requests`**: a solicitação é uma `friendships` com `status = 'pending'`.
- **Não há `conversation_participants`**: conversas são sempre de dois usuários (par ordenado).
- **Tabelas padrão do Laravel** também serão criadas: `migrations`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` (se usar fila/cache em banco).

---

## 3.3. Detalhamento das tabelas

> **Legenda:** PK = chave primária · FK = chave estrangeira · UK = única · `NULL` = aceita nulo. Em "Tipo", `ID` = `BIGINT UNSIGNED`. Todos os `DECIMAL` monetários são `DECIMAL(12,2)`.

### 3.3.1. Usuários e autenticação

#### `users`
**Finalidade:** conta de acesso. **Model:** `User` (autenticável).

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `name` | VARCHAR(100) | não | Nome de exibição |
| `username` | VARCHAR(30) | não | **UK**; sem espaços; usado em URLs de perfil |
| `email` | VARCHAR(255) | não | **UK** |
| `email_verified_at` | TIMESTAMP | sim | Preparado para DP01 |
| `password` | VARCHAR(255) | não | Hash |
| `role` | VARCHAR(20) | não | Padrão `'user'`; `CHECK role IN ('user','admin')` |
| `suspended_at` | TIMESTAMP | sim | Preenchido = usuário suspenso (RN005) |
| `remember_token` | VARCHAR(100) | sim | Padrão Laravel |
| `created_at`, `updated_at` | TIMESTAMP | sim | |

**Índices:** `UNIQUE(username)`, `UNIQUE(email)`, `INDEX(role)` (listar administradores).
**Observações:** sem soft delete. O cadastro cria, na mesma transação, `users` + `user_profiles` + `wallets` + 1 `wallet_transactions` (`signup_bonus`).

#### `user_profiles`
**Finalidade:** dados públicos/personalizáveis do perfil. **Relação:** 1:1 com `users`. **Model:** `UserProfile`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `user_id` | ID | não | **FK** → `users.id` `ON DELETE CASCADE`; **UK** |
| `avatar_path` | VARCHAR(255) | sim | Caminho relativo |
| `bio` | VARCHAR(500) | sim | |
| `collection_visibility` | VARCHAR(10) | não | Padrão `'friends'` (DP07); `CHECK IN ('public','friends','private')` |
| `created_at`, `updated_at` | TIMESTAMP | sim | |

#### `password_reset_tokens` e `sessions` (padrão Laravel)
- `password_reset_tokens`: `email` (PK), `token`, `created_at`.
- `sessions`: `id` (PK, VARCHAR), `user_id` (ID, sim, índice), `ip_address`, `user_agent`, `payload`, `last_activity` (índice). Exige `SESSION_DRIVER=database` (necessário para RF004 e para encerrar sessões de usuários suspensos).

#### `settings`
**Finalidade:** parâmetros ajustáveis sem mexer no código (RN016, RN032, RNF030). **Model:** `Setting`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `name` | VARCHAR(100) | não | **UK**; ex.: `wallet.initial_balance`, `booster.default_price` |
| `value` | VARCHAR(255) | não | Valor serializado como texto |
| `value_type` | VARCHAR(20) | não | `decimal`, `integer`, `boolean`, `string` (conversão no model) |
| `description` | VARCHAR(255) | sim | Texto do painel |
| `updated_by` | ID | sim | **FK** → `users.id` `ON DELETE SET NULL` |
| `created_at`, `updated_at` | TIMESTAMP | sim | |

**Valores iniciais (*seeder*):** `wallet.initial_balance = 300.00`, `booster.default_price = 10.00`.
**Observações:** a coluna se chama `name` (e não `key`) para evitar a palavra reservada. Ler via cache, invalidando ao salvar (RNF021). O **tamanho do booster (7)** é uma **regra de negócio estabelecida**, mantida como constante (`config/cardvault.php`) e reforçada por `CHECK(position BETWEEN 1 AND 7)`, e não como configuração livre.

### 3.3.2. Franquias e catálogo

#### `franchises`
**Model:** `Franchise`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `name` | VARCHAR(100) | não | **UK** |
| `slug` | VARCHAR(120) | não | **UK** |
| `description` | TEXT | sim | |
| `logo_path` | VARCHAR(255) | sim | |
| `is_active` | BOOLEAN | não | Padrão `1`; esconde a franquia sem excluí-la |
| `created_at`, `updated_at`, `deleted_at` | TIMESTAMP | sim | Soft delete |

#### `rarities`
**Finalidade:** níveis de raridade, **globais** (DP03). **Model:** `Rarity`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `name` | VARCHAR(50) | não | **UK**; ex.: Comum, Incomum, Rara, Épica, Lendária |
| `slug` | VARCHAR(60) | não | **UK** |
| `sort_order` | SMALLINT UNSIGNED | não | Padrão `0`; ordem de exibição/ordenação (menor = mais comum) |
| `color` | VARCHAR(7) | sim | Cor hexadecimal para a UI (`#RRGGBB`) |
| `is_active` | BOOLEAN | não | Padrão `1` |
| `created_at`, `updated_at` | TIMESTAMP | sim | |

**Índices:** `INDEX(sort_order)`. **Observações:** não há exclusão física quando em uso (FK `RESTRICT` a partir de `cards`, `booster_rarity_rates`).

#### `cards`
**Finalidade:** carta do **catálogo** (modelo). Não é propriedade de ninguém; as cópias estão em `user_cards`. **Model:** `Card`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `franchise_id` | ID | não | **FK** → `franchises.id` `RESTRICT` |
| `rarity_id` | ID | não | **FK** → `rarities.id` `RESTRICT` |
| `name` | VARCHAR(150) | não | |
| `slug` | VARCHAR(180) | não | `UNIQUE(franchise_id, slug)` |
| `description` | TEXT | sim | Descrição, quando aplicável |
| `image_path` | VARCHAR(255) | não | Imagem (caminho relativo) |
| `collector_number` | VARCHAR(30) | sim | Identificação opcional na franquia/coleção; `UNIQUE(franchise_id, collector_number)` |
| `sale_value` | DECIMAL(12,2) | não | `CHECK sale_value >= 0`; valor virtual de venda, **definido manualmente** (RN014) |
| `extra_attributes` | JSON | sim | Atributos específicos da franquia, **apenas para exibição** (ex.: tipo, HP, ATK) |
| `is_active` | BOOLEAN | não | Padrão `1` |
| `created_at`, `updated_at`, `deleted_at` | TIMESTAMP | sim | Soft delete |

**Índices:** `INDEX(franchise_id, rarity_id)`, `INDEX(rarity_id)`, `INDEX(name)` (busca por prefixo), `UNIQUE(franchise_id, slug)`, `UNIQUE(franchise_id, collector_number)`.
**Observações:**
- `extra_attributes` usa JSON com justificativa real: cada franquia tem atributos diferentes e **nunca** são filtrados nem relacionados. Se um atributo precisar de filtro (ex.: "tipo"), vira coluna/tabela (`card_types`) em evolução futura.
- Alterar `sale_value` **não** afeta vendas já feitas (`card_sale_items.unit_price`).

### 3.3.3. Boosters

#### `boosters`
**Model:** `Booster`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `franchise_id` | ID | não | **FK** → `franchises.id` `RESTRICT` |
| `name` | VARCHAR(150) | não | |
| `slug` | VARCHAR(180) | não | **UK** |
| `description` | TEXT | sim | |
| `image_path` | VARCHAR(255) | sim | |
| `price` | DECIMAL(12,2) | não | `CHECK price >= 0`; no cadastro, o formulário sugere `settings.booster.default_price` ($10 planejado) |
| `is_active` | BOOLEAN | não | Padrão `0`; só pode ser `1` se o booster estiver válido (RN018, RN030) |
| `created_at`, `updated_at`, `deleted_at` | TIMESTAMP | sim | Soft delete |

**Índices:** `INDEX(franchise_id, is_active)` (loja), `UNIQUE(slug)`.

#### `booster_cards`
**Finalidade:** quais cartas podem aparecer em cada booster (N:N). **Model:** sem model próprio (`belongsToMany`).

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `booster_id` | ID | não | **FK** → `boosters.id` `CASCADE` |
| `card_id` | ID | não | **FK** → `cards.id` `RESTRICT` |

**PK:** composta `(booster_id, card_id)`. **Índices:** `INDEX(card_id)`.
**Observação:** a carta precisa ser da mesma franquia do booster. O banco não impõe isso sozinho (exigiria chave composta redundante); **validar na aplicação** (FormRequest + serviço).

#### `booster_rarity_rates`
**Finalidade:** probabilidade (peso) de cada raridade em cada booster, configurável por administradores (RN020, RN021). **Model:** `BoosterRarityRate` (ou `withPivot('weight')` em `belongsToMany`).

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `booster_id` | ID | não | **FK** → `boosters.id` `CASCADE` |
| `rarity_id` | ID | não | **FK** → `rarities.id` `RESTRICT` |
| `weight` | INT UNSIGNED | não | `CHECK weight >= 0`; peso relativo (chance = `weight / SUM(weight)` do booster) |
| `created_at`, `updated_at` | TIMESTAMP | sim | |

**PK:** composta `(booster_id, rarity_id)`.
**Observações:** peso é relativo, então **não** precisa somar 100 (a UI pode exibir a porcentagem efetiva). Raridade sem linha = peso 0.
**Regra de ativação (aplicação):** para todo `weight > 0` deve existir ≥ 1 carta daquela raridade em `booster_cards` do booster; e a soma dos pesos > 0.

#### `booster_purchases`
**Finalidade:** compra de **um** booster. Cada linha é um booster adquirido; sem abertura associada, está fechado (DP05). **Model:** `BoosterPurchase`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `user_id` | ID | não | **FK** → `users.id` `RESTRICT` |
| `booster_id` | ID | não | **FK** → `boosters.id` `RESTRICT` |
| `price_paid` | DECIMAL(12,2) | não | `CHECK price_paid >= 0`; preço cobrado (*snapshot*) |
| `idempotency_key` | CHAR(36) | não | UUID gerado ao renderizar o formulário; evita compra duplicada |
| `created_at` | TIMESTAMP | sim | Imutável |

**Índices:** `UNIQUE(user_id, idempotency_key)`, `INDEX(user_id, created_at)`, `INDEX(booster_id)`.
**Observações:** a transação financeira correspondente aponta para esta compra (`wallet_transactions.reference_*`). "Boosters fechados do usuário": compras sem `booster_openings`.

#### `booster_openings`
**Finalidade:** registro da abertura de uma compra. **Relação:** 1:1 com `booster_purchases`. **Model:** `BoosterOpening`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `booster_purchase_id` | ID | não | **FK** → `booster_purchases.id` `RESTRICT`; **UK** (uma compra só abre uma vez, RN027) |
| `rates_snapshot` | JSON | não | Pesos efetivamente usados (`[{rarity_id, weight}]`) |
| `opened_at` | TIMESTAMP | não | |

**Observações:** `rates_snapshot` usa JSON porque é um instantâneo de auditoria, imutável e nunca consultado relacionalmente.

#### `booster_opening_cards`
**Finalidade:** as 7 cartas entregues em cada abertura. **Model:** `BoosterOpeningCard`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `booster_opening_id` | ID | não | **FK** → `booster_openings.id` `RESTRICT` |
| `position` | TINYINT UNSIGNED | não | `CHECK position BETWEEN 1 AND 7` |
| `card_id` | ID | não | **FK** → `cards.id` `RESTRICT` |
| `rarity_id` | ID | não | **FK** → `rarities.id` `RESTRICT` (*snapshot* da raridade sorteada) |
| `user_card_id` | ID | não | **FK** → `user_cards.id` `RESTRICT`; **UK**: liga ao exemplar criado |

**Índices:** `UNIQUE(booster_opening_id, position)`, `UNIQUE(user_card_id)`, `INDEX(card_id)`.
**Observações:** o banco **limita a no máximo 7 linhas** por abertura (posições únicas 1–7); que sejam **exatamente 7** é garantido pela transação da aplicação (seção 3.5).

### 3.3.4. Coleções

#### `user_cards`
**Finalidade:** **cópia individual** de uma carta pertencente a um usuário. **Model:** `UserCard`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK (identidade da cópia) |
| `user_id` | ID | não | **FK** → `users.id` `RESTRICT`; dono atual (ou último dono, se vendida) |
| `card_id` | ID | não | **FK** → `cards.id` `RESTRICT` |
| `status` | VARCHAR(10) | não | Padrão `'owned'`; `CHECK IN ('owned','sold')` |
| `reserved_trade_id` | ID | sim | **FK** → `trades.id` `RESTRICT`; preenchido = cópia reservada em troca pendente |
| `acquired_at` | TIMESTAMP | não | Quando o dono atual a obteve |
| `sold_at` | TIMESTAMP | sim | Quando foi vendida |
| `created_at`, `updated_at` | TIMESTAMP | sim | |

**Constraints:** `CHECK (status = 'owned' OR reserved_trade_id IS NULL)` e `CHECK ((status = 'sold') = (sold_at IS NOT NULL))`.
**Índices:** `INDEX(user_id, status, card_id)` (coleção do usuário e contagem por carta), `INDEX(card_id)`, `INDEX(reserved_trade_id)`.
**Observações:**
- **Cópia livre** = `status='owned' AND reserved_trade_id IS NULL`.
- Venda marca `status='sold'` (a linha permanece para auditoria; não é apagada).
- Trocas alteram `user_id` e `acquired_at` na própria linha; o histórico fica em `card_movements`.
- Quantidade de cópias de uma carta: `COUNT(*)` com `status='owned'` agrupado por `card_id`.

#### `card_movements`
**Finalidade:** **histórico imutável** de mudanças de propriedade (RF029). **Model:** `CardMovement`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `user_card_id` | ID | não | **FK** → `user_cards.id` `RESTRICT` |
| `type` | VARCHAR(20) | não | `CHECK IN ('booster_opening','sale','trade')` |
| `from_user_id` | ID | sim | **FK** → `users.id` `RESTRICT`; `NULL` na abertura |
| `to_user_id` | ID | sim | **FK** → `users.id` `RESTRICT`; `NULL` na venda |
| `booster_opening_id` | ID | sim | **FK** → `booster_openings.id` |
| `card_sale_id` | ID | sim | **FK** → `card_sales.id` |
| `trade_id` | ID | sim | **FK** → `trades.id` |
| `created_at` | TIMESTAMP | não | Imutável |

**Constraints (consistência tipo × referência × origem/destino):**
```
CHECK (
  (type = 'booster_opening' AND booster_opening_id IS NOT NULL AND card_sale_id IS NULL AND trade_id IS NULL AND from_user_id IS NULL AND to_user_id IS NOT NULL)
  OR (type = 'sale' AND card_sale_id IS NOT NULL AND booster_opening_id IS NULL AND trade_id IS NULL AND from_user_id IS NOT NULL AND to_user_id IS NULL)
  OR (type = 'trade' AND trade_id IS NOT NULL AND booster_opening_id IS NULL AND card_sale_id IS NULL AND from_user_id IS NOT NULL AND to_user_id IS NOT NULL AND from_user_id <> to_user_id)
)
```
**Índices:** `INDEX(to_user_id, created_at)`, `INDEX(from_user_id, created_at)`, `INDEX(user_card_id)`.
**Observação:** usa FKs reais (e não polimórficas) para manter integridade referencial; o `CHECK` garante que exatamente uma referência é preenchida.

### 3.3.5. Economia

#### `wallets`
**Finalidade:** saldo atual do usuário. **Relação:** 1:1 com `users`. **Model:** `Wallet`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `user_id` | ID | não | **FK** → `users.id` `RESTRICT`; **UK** |
| `balance` | DECIMAL(12,2) | não | Padrão `0.00`; **`CHECK balance >= 0`** (RN031) |
| `created_at`, `updated_at` | TIMESTAMP | sim | |

**Observações:** a linha é **bloqueada** (`SELECT … FOR UPDATE`) em toda operação que mexe no saldo. O saldo é atualizado **somente** pelo `WalletService`, na mesma transação que insere a `wallet_transactions`.

#### `wallet_transactions`
**Finalidade:** **extrato imutável** de todas as movimentações de saldo (RN033). **Model:** `WalletTransaction` (somente inserção).

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `wallet_id` | ID | não | **FK** → `wallets.id` `RESTRICT` (o usuário é `wallets.user_id`) |
| `type` | VARCHAR(30) | não | `signup_bonus`, `booster_purchase`, `card_sale`, `admin_adjustment`; `CHECK` com a lista |
| `amount` | DECIMAL(12,2) | não | **Com sinal**: crédito positivo, débito negativo; `CHECK amount <> 0` |
| `balance_before` | DECIMAL(12,2) | não | `CHECK >= 0` |
| `balance_after` | DECIMAL(12,2) | não | `CHECK >= 0` |
| `reference_type` | VARCHAR(40) | sim | Origem: `user` (signup), `booster_purchase`, `card_sale` |
| `reference_id` | ID | sim | ID da origem (referência polimórfica, sem FK) |
| `description` | VARCHAR(255) | sim | Texto legível / justificativa (obrigatória em ajustes) |
| `created_by` | ID | sim | **FK** → `users.id` `SET NULL`; administrador, em ajustes |
| `created_at` | TIMESTAMP | não | Imutável |

**Constraints:**
- `CHECK (balance_after = balance_before + amount)`
- `UNIQUE (type, reference_type, reference_id)`: cada operação de origem gera **no máximo uma** transação do seu tipo (impede débito/crédito duplicado). Em ajustes administrativos, `reference_*` é `NULL` (nulos não colidem na `UNIQUE`).

**Índices:** `INDEX(wallet_id, created_at, id)` (extrato paginado), `UNIQUE(type, reference_type, reference_id)`.
**Observação:** a referência é polimórfica (sem FK) porque as origens são heterogêneas (inclusive o próprio usuário no bônus de cadastro). Integridade é garantida pela `UNIQUE` e pelo serviço. Compras/vendas apontam para a transação de volta **por busca** na referência, evitando ciclos de FK.

#### `card_sales`
**Finalidade:** cabeçalho de uma venda de cartas (RF035). **Model:** `CardSale`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `user_id` | ID | não | **FK** → `users.id` `RESTRICT` (vendedor) |
| `total_amount` | DECIMAL(12,2) | não | `CHECK total_amount >= 0`; soma dos itens |
| `idempotency_key` | CHAR(36) | não | UUID do formulário |
| `created_at` | TIMESTAMP | não | Imutável |

**Índices:** `UNIQUE(user_id, idempotency_key)`, `INDEX(user_id, created_at)`.

#### `card_sale_items`
**Finalidade:** cada cópia vendida. **Model:** `CardSaleItem`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `card_sale_id` | ID | não | **FK** → `card_sales.id` `RESTRICT` |
| `user_card_id` | ID | não | **FK** → `user_cards.id` `RESTRICT`; **UK** (uma cópia só é vendida uma vez, RN036) |
| `card_id` | ID | não | **FK** → `cards.id` `RESTRICT` |
| `unit_price` | DECIMAL(12,2) | não | `CHECK >= 0`; valor da carta na hora da venda (*snapshot*) |

**Índices:** `UNIQUE(user_card_id)`, `INDEX(card_sale_id)`, `INDEX(card_id)`.
**Observação:** "quantidade vendida" = nº de itens (um item por cópia). Vender várias cópias de uma vez gera **uma** venda e **uma** transação financeira de crédito.

### 3.3.6. Recursos sociais

#### `friendships`
**Finalidade:** amizades **e** solicitações (uma linha por par). **Model:** `Friendship`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `user_one_id` | ID | não | **FK** → `users.id` `CASCADE`; **menor** dos dois IDs |
| `user_two_id` | ID | não | **FK** → `users.id` `CASCADE`; **maior** dos dois IDs |
| `requested_by_id` | ID | não | **FK** → `users.id`; quem enviou a solicitação |
| `status` | VARCHAR(10) | não | Padrão `'pending'`; `CHECK IN ('pending','accepted')` |
| `responded_at` | TIMESTAMP | sim | Quando foi aceita |
| `created_at`, `updated_at` | TIMESTAMP | sim | |

**Constraints:** `CHECK (user_one_id < user_two_id)`; `CHECK (requested_by_id IN (user_one_id, user_two_id))`; **`UNIQUE(user_one_id, user_two_id)`**.
**Índices:** `UNIQUE(user_one_id, user_two_id)`, `INDEX(user_two_id, status)`.
**Observações:** a ordenação do par garante **uma única relação** entre dois usuários, independentemente de quem solicitou (RN040). Recusar/cancelar/desfazer = **apagar** a linha (DP08). `CASCADE` aqui é seguro porque amizade não é histórico financeiro.

#### `conversations`
**Finalidade:** conversa privada entre dois usuários. **Model:** `Conversation`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `user_one_id` | ID | não | **FK** → `users.id` `CASCADE`; menor ID |
| `user_two_id` | ID | não | **FK** → `users.id` `CASCADE`; maior ID |
| `last_message_at` | TIMESTAMP | sim | Atualizado a cada mensagem |
| `created_at`, `updated_at` | TIMESTAMP | sim | |

**Constraints:** `CHECK (user_one_id < user_two_id)`; `UNIQUE(user_one_id, user_two_id)`.
**Índices:** `UNIQUE(user_one_id, user_two_id)`, `INDEX(user_one_id, last_message_at)`, `INDEX(user_two_id, last_message_at)`.

#### `messages`
**Model:** `Message`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `conversation_id` | ID | não | **FK** → `conversations.id` `CASCADE` |
| `sender_id` | ID | não | **FK** → `users.id` `RESTRICT`; deve ser um dos dois participantes (validado na aplicação) |
| `body` | TEXT | não | Limite de tamanho na validação (ex.: 2000 caracteres) |
| `read_at` | TIMESTAMP | sim | Leitura pelo destinatário (basta uma coluna: conversa de 2 pessoas) |
| `created_at` | TIMESTAMP | não | Imutável |

**Índices:** `INDEX(conversation_id, id)` (histórico paginado), `INDEX(conversation_id, sender_id, read_at)` (contagem de não lidas).

#### `trades`
**Finalidade:** troca de cartas entre dois usuários, com estado. **Model:** `Trade`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `proposer_id` | ID | não | **FK** → `users.id` `RESTRICT` |
| `recipient_id` | ID | não | **FK** → `users.id` `RESTRICT` |
| `status` | VARCHAR(10) | não | Padrão `'pending'`; `CHECK IN ('pending','accepted','declined','cancelled','expired')` |
| `message` | VARCHAR(255) | sim | Mensagem da proposta |
| `expires_at` | TIMESTAMP | sim | Preenchido se DP10 for aprovada |
| `responded_at` | TIMESTAMP | sim | Quando saiu de `pending` (aceita, recusada, cancelada ou expirada) |
| `created_at`, `updated_at` | TIMESTAMP | sim | |

**Constraints:** `CHECK (proposer_id <> recipient_id)`.
**Índices:** `INDEX(recipient_id, status)`, `INDEX(proposer_id, status)`, `INDEX(status, expires_at)` (expiração).
**Observação:** `accepted` significa **troca concluída** (aceite e transferência são atômicos); não há estado intermediário.

#### `trade_items`
**Finalidade:** cópias envolvidas na troca (os dois lados). **Model:** `TradeItem`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `trade_id` | ID | não | **FK** → `trades.id` `CASCADE` |
| `user_card_id` | ID | não | **FK** → `user_cards.id` `RESTRICT` |
| `from_user_id` | ID | não | **FK** → `users.id` `RESTRICT`; quem entrega a cópia (proponente ou destinatário); o receptor é o outro participante |
| `card_id` | ID | não | **FK** → `cards.id` `RESTRICT` (*snapshot*, evita junção) |

**Constraints:** `UNIQUE(trade_id, user_card_id)`.
**Índices:** `INDEX(user_card_id)`.
**Observações:** uma cópia só aparece em **uma troca pendente** por vez, garantido por `user_cards.reserved_trade_id` (e não por `UNIQUE` aqui, porque a mesma cópia pode constar em trocas antigas já encerradas). Quantidades por carta = `COUNT` agrupado por `card_id` e `from_user_id`.

### 3.3.7. Administração

#### `admin_audit_logs` *(Sugestão — RF048; pode ficar para a fase 5)*
**Finalidade:** rastrear ações administrativas sensíveis. **Model:** `AdminAuditLog`.

| Coluna | Tipo | Null | Restrições / observações |
|---|---|---|---|
| `id` | ID | não | PK |
| `admin_id` | ID | não | **FK** → `users.id` `RESTRICT` |
| `action` | VARCHAR(60) | não | Ex.: `card.sale_value_updated`, `booster.rates_updated`, `setting.updated`, `user.suspended`, `wallet.adjusted` |
| `subject_type` | VARCHAR(40) | sim | Tipo do alvo (`card`, `booster`, `setting`, `user`…) |
| `subject_id` | ID | sim | ID do alvo (sem FK) |
| `old_values` | JSON | sim | Valores antes |
| `new_values` | JSON | sim | Valores depois |
| `ip_address` | VARCHAR(45) | sim | |
| `created_at` | TIMESTAMP | não | Imutável |

**Índices:** `INDEX(admin_id, created_at)`, `INDEX(subject_type, subject_id)`.
**Observação:** JSON justificado: o formato de "antes/depois" varia conforme o alvo e nunca é consultado relacionalmente.

---

## 3.4. Relacionamentos

### 3.4.1. Lista de relacionamentos

**Um para um (1:1)**

| Relação | Cardinalidade | Finalidade |
|---|---|---|
| `users` — `user_profiles` | 1 : 1 | Dados de perfil separados da autenticação |
| `users` — `wallets` | 1 : 1 | Cada usuário tem uma carteira |
| `booster_purchases` — `booster_openings` | 1 : 0..1 | Uma compra é aberta no máximo uma vez |
| `booster_opening_cards` — `user_cards` | 1 : 1 | Cada carta entregue vira uma cópia identificável |
| `card_sale_items` — `user_cards` | 0..1 : 1 | Cada cópia é vendida no máximo uma vez |

**Um para muitos (1:N)**

| Relação | Cardinalidade | Finalidade |
|---|---|---|
| `franchises` → `cards` | 1 : N | Cada carta pertence a uma franquia |
| `franchises` → `boosters` | 1 : N | Cada booster pertence a uma franquia |
| `rarities` → `cards` | 1 : N | Raridade de cada carta |
| `users` → `user_cards` | 1 : N | Cópias do usuário |
| `cards` → `user_cards` | 1 : N | Cópias de uma mesma carta, com vários donos |
| `users` → `booster_purchases` | 1 : N | Compras do usuário |
| `boosters` → `booster_purchases` | 1 : N | Compras de um booster |
| `booster_openings` → `booster_opening_cards` | 1 : 7 (máx. 7 por `UNIQUE`) | Cartas entregues |
| `wallets` → `wallet_transactions` | 1 : N | Extrato |
| `users` → `card_sales` | 1 : N | Vendas do usuário |
| `card_sales` → `card_sale_items` | 1 : N | Cópias de cada venda |
| `user_cards` → `card_movements` | 1 : N | Histórico de propriedade de cada cópia |
| `conversations` → `messages` | 1 : N | Mensagens |
| `users` → `messages` (sender) | 1 : N | Autor |
| `trades` → `trade_items` | 1 : N | Itens da troca |
| `trades` → `user_cards` (`reserved_trade_id`) | 1 : N | Cópias reservadas pela troca pendente |
| `users` → `trades` (`proposer_id`, `recipient_id`) | 1 : N (duas FKs) | Participantes |
| `users` → `admin_audit_logs` | 1 : N | Ações de administradores |

**Muitos para muitos (N:N)**

| Relação | Tabela de junção | Finalidade |
|---|---|---|
| `boosters` ⇄ `cards` | `booster_cards` | Cartas possíveis em cada booster |
| `boosters` ⇄ `rarities` | `booster_rarity_rates` (com `weight`) | Probabilidade por raridade e booster |
| `users` ⇄ `users` | `friendships` | Amizades (auto-relacionamento, par ordenado) |
| `users` ⇄ `users` | `conversations` | Conversas entre dois usuários (par ordenado) |
| `trades` ⇄ `user_cards` | `trade_items` | Cópias envolvidas nas trocas |

### 3.4.2. Diagramas ER (Mermaid)

#### Diagrama 1 — Usuários, perfil, configurações e administração

```mermaid
erDiagram
    users ||--|| user_profiles : "has"
    users ||--|| wallets : "owns"
    users ||--o{ sessions : "has"
    users ||--o{ admin_audit_logs : "performs (admin)"
    users ||--o{ settings : "updates"

    users {
        bigint id PK
        string name
        string username UK
        string email UK
        string password
        string role
        timestamp suspended_at
    }
    user_profiles {
        bigint id PK
        bigint user_id FK
        string avatar_path
        string bio
        string collection_visibility
    }
    settings {
        bigint id PK
        string name UK
        string value
        string value_type
    }
    admin_audit_logs {
        bigint id PK
        bigint admin_id FK
        string action
        string subject_type
        bigint subject_id
        json old_values
        json new_values
    }
```

#### Diagrama 2 — Catálogo e boosters (conteúdo)

```mermaid
erDiagram
    franchises ||--o{ cards : "has"
    franchises ||--o{ boosters : "has"
    rarities ||--o{ cards : "classifies"
    boosters ||--o{ booster_cards : "includes"
    cards ||--o{ booster_cards : "appears in"
    boosters ||--o{ booster_rarity_rates : "configures"
    rarities ||--o{ booster_rarity_rates : "weighted by"

    franchises {
        bigint id PK
        string name UK
        string slug UK
        boolean is_active
        timestamp deleted_at
    }
    rarities {
        bigint id PK
        string name UK
        smallint sort_order
    }
    cards {
        bigint id PK
        bigint franchise_id FK
        bigint rarity_id FK
        string name
        string image_path
        decimal sale_value
        json extra_attributes
        timestamp deleted_at
    }
    boosters {
        bigint id PK
        bigint franchise_id FK
        string name
        decimal price
        boolean is_active
        timestamp deleted_at
    }
    booster_cards {
        bigint booster_id PK
        bigint card_id PK
    }
    booster_rarity_rates {
        bigint booster_id PK
        bigint rarity_id PK
        int weight
    }
```

#### Diagrama 3 — Compra, abertura, coleção e economia

```mermaid
erDiagram
    users ||--|| wallets : "owns"
    wallets ||--o{ wallet_transactions : "records"
    users ||--o{ booster_purchases : "buys"
    boosters ||--o{ booster_purchases : "sold as"
    booster_purchases ||--o| booster_openings : "opened as"
    booster_openings ||--o{ booster_opening_cards : "delivers (max 7)"
    cards ||--o{ booster_opening_cards : "drawn as"
    booster_opening_cards ||--|| user_cards : "creates"
    users ||--o{ user_cards : "owns"
    cards ||--o{ user_cards : "copy of"
    user_cards ||--o{ card_movements : "history"
    users ||--o{ card_sales : "sells"
    card_sales ||--o{ card_sale_items : "contains"
    user_cards ||--o| card_sale_items : "sold in"
    cards ||--o{ card_sale_items : "sold card"

    wallets {
        bigint id PK
        bigint user_id FK
        decimal balance
    }
    wallet_transactions {
        bigint id PK
        bigint wallet_id FK
        string type
        decimal amount
        decimal balance_before
        decimal balance_after
        string reference_type
        bigint reference_id
    }
    booster_purchases {
        bigint id PK
        bigint user_id FK
        bigint booster_id FK
        decimal price_paid
        char idempotency_key
    }
    booster_openings {
        bigint id PK
        bigint booster_purchase_id FK
        json rates_snapshot
        timestamp opened_at
    }
    booster_opening_cards {
        bigint id PK
        bigint booster_opening_id FK
        tinyint position
        bigint card_id FK
        bigint rarity_id FK
        bigint user_card_id FK
    }
    user_cards {
        bigint id PK
        bigint user_id FK
        bigint card_id FK
        string status
        bigint reserved_trade_id FK
    }
    card_movements {
        bigint id PK
        bigint user_card_id FK
        string type
        bigint from_user_id FK
        bigint to_user_id FK
    }
    card_sales {
        bigint id PK
        bigint user_id FK
        decimal total_amount
    }
    card_sale_items {
        bigint id PK
        bigint card_sale_id FK
        bigint user_card_id FK
        decimal unit_price
    }
```

*(Referências de `wallet_transactions` para `booster_purchases`, `card_sales` e `users` são polimórficas, sem FK; por isso não aparecem como linhas no diagrama.)*

#### Diagrama 4 — Recursos sociais e trocas

```mermaid
erDiagram
    users ||--o{ friendships : "user_one / user_two"
    users ||--o{ conversations : "user_one / user_two"
    conversations ||--o{ messages : "has"
    users ||--o{ messages : "sends"
    users ||--o{ trades : "proposer / recipient"
    trades ||--o{ trade_items : "has"
    user_cards ||--o{ trade_items : "offered in"
    trades ||--o{ user_cards : "reserves"
    trades ||--o{ card_movements : "generates"

    friendships {
        bigint id PK
        bigint user_one_id FK
        bigint user_two_id FK
        bigint requested_by_id FK
        string status
    }
    conversations {
        bigint id PK
        bigint user_one_id FK
        bigint user_two_id FK
        timestamp last_message_at
    }
    messages {
        bigint id PK
        bigint conversation_id FK
        bigint sender_id FK
        text body
        timestamp read_at
    }
    trades {
        bigint id PK
        bigint proposer_id FK
        bigint recipient_id FK
        string status
        timestamp expires_at
    }
    trade_items {
        bigint id PK
        bigint trade_id FK
        bigint user_card_id FK
        bigint from_user_id FK
        bigint card_id FK
    }
    user_cards {
        bigint id PK
        bigint user_id FK
        bigint reserved_trade_id FK
    }
```

---

## 3.5. Integridade e regras críticas

### 3.5.1. Divisão de responsabilidades

| Garantia | Banco de dados | Aplicação (Laravel) |
|---|---|---|
| Saldo nunca negativo | `CHECK balance >= 0` | Valida antes de debitar, com a carteira bloqueada, para dar mensagem amigável |
| Extrato consistente | `CHECK balance_after = balance_before + amount`; `UNIQUE(type, reference_type, reference_id)` | `WalletService` é o único ponto que altera saldo e insere a transação, na mesma transação de banco |
| Sem duplicidade de operações | `UNIQUE(user_id, idempotency_key)` em compras e vendas; `UNIQUE` em `booster_openings.booster_purchase_id` e `card_sale_items.user_card_id` | Gera a chave por formulário; trata violação de `UNIQUE` como "já processado" |
| Abertura com 7 cartas | `UNIQUE(opening, position)` + `CHECK position BETWEEN 1 AND 7` (máximo 7) | Cria exatamente 7 linhas em uma transação; qualquer falha reverte |
| Atomicidade | Transações InnoDB, bloqueio de linha | `DB::transaction()` em compra, abertura, venda e troca |
| Propriedade verificável | FKs, `user_cards.user_id`, `card_movements` imutável | Sempre filtra por `user_id` autenticado |
| Não vender cópia inexistente/vendida | `UNIQUE(card_sale_items.user_card_id)`; `status` | Seleciona cópias `owned` e livres do próprio usuário com `FOR UPDATE` |
| Troca segura | `reserved_trade_id` + `CHECK`; `UNIQUE(trade_id, user_card_id)`; `CHECK proposer <> recipient` | Reserva na proposta, troca atômica no aceite, liberação em recusa/cancelamento/expiração |
| Valores configuráveis | tabela `settings` | Lê com cache; não usa números fixos no código |
| Autorização | `role` | Gates/Policies/middleware |
| Probabilidade respeitada | pesos em `booster_rarity_rates` | Algoritmo de sorteio e testes estatísticos |
| Booster/carta consistentes (mesma franquia, raridades com cartas) | — (não expressável sem redundância) | Validação no cadastro/ativação |

### 3.5.2. Abertura de boosters

A economia e a abertura são **duas transações**: **compra** (debita e cria o booster fechado) e **abertura** (entrega as cartas). A interface pode oferecer "comprar e abrir", executando as duas dentro de **uma** `DB::transaction` (DP05).

**Compra** (`BoosterService::purchase`):

1. Iniciar transação.
2. Ler o `booster` (ativo, não excluído) e o preço atual.
3. **Bloquear** a carteira: `SELECT … FROM wallets WHERE user_id = ? FOR UPDATE`.
4. Se `balance < price`: abortar com "saldo insuficiente".
5. Inserir em `booster_purchases` (`price_paid = price`, `idempotency_key`). Se violar `UNIQUE(user_id, idempotency_key)`: operação já processada, retornar a compra existente.
6. `wallets.balance = balance − price`.
7. Inserir em `wallet_transactions` (`type = booster_purchase`, `amount = −price`, `balance_before/after`, `reference = booster_purchase:{id}`).
8. Confirmar.

**Abertura** (`BoosterService::open`):

1. Iniciar transação.
2. Bloquear a compra: `SELECT … FROM booster_purchases WHERE id = ? AND user_id = ? FOR UPDATE`.
3. Se já existir `booster_openings` para ela: abortar (a `UNIQUE` é a última barreira).
4. Ler dentro da transação os pesos (`booster_rarity_rates`) e o conjunto de cartas elegíveis (`booster_cards`, cartas ativas não excluídas). Se a configuração for inválida (ex.: raridade com peso > 0 sem cartas), abortar com erro (o usuário **não perde** a compra; ela segue fechada).
5. Para cada posição 1..7: sortear raridade ponderada (ver 3.5.6) e depois uma carta daquela raridade.
6. Inserir `booster_openings` (`rates_snapshot`, `opened_at`).
7. Para cada posição: inserir `user_cards` (`status = owned`, `acquired_at`), `booster_opening_cards` (`position`, `card_id`, `rarity_id`, `user_card_id`) e `card_movements` (`type = booster_opening`, `to_user_id`).
8. Confirmar. **Qualquer exceção** desfaz tudo: nenhuma cópia, abertura ou movimentação; a compra permanece fechada.

> Se o booster ou cartas mudarem entre a compra e a abertura, vale a configuração **no momento da abertura** (decisão simples; o usuário já pagou o preço vigente na compra).

### 3.5.3. Economia

- **Único caminho** para alterar saldo: `WalletService::credit/debit($user, $amount, $type, $reference, …)`: bloqueia a carteira, valida, atualiza `balance` e insere `wallet_transactions`. Nenhum controller faz `balance += x`.
- **Rastreabilidade:** `type` + `reference_type/id` + `description` + `created_by`.
- **Duplicidade:** `UNIQUE(type, reference_type, reference_id)` + chaves de idempotência.
- **Auditoria de consistência (comando Artisan opcional):** `SUM(amount)` por carteira deve igualar `wallets.balance`, e o `balance_after` da última transação também.
- **Concorrência:** com a carteira bloqueada, duas compras simultâneas são serializadas; a segunda lê o saldo já reduzido.

### 3.5.4. Coleções e venda

Venda (`CardSaleService::sell($user, $card, $quantity)`):

1. Iniciar transação e **bloquear a carteira** (mesma ordem de bloqueio sempre: carteira → cópias, evitando *deadlock*).
2. `SELECT … FROM user_cards WHERE user_id=? AND card_id=? AND status='owned' AND reserved_trade_id IS NULL ORDER BY id LIMIT :n FOR UPDATE`.
3. Se vierem menos de `n` linhas: abortar ("quantidade insuficiente").
4. Ler `cards.sale_value` atual; `total = n × valor`.
5. Inserir `card_sales` (`total_amount`, `idempotency_key`) e os `card_sale_items` (`unit_price`).
6. Atualizar as cópias: `status='sold'`, `sold_at=now()`.
7. Inserir `card_movements` (`type=sale`, `from_user_id`).
8. Creditar via `WalletService` (`type=card_sale`, referência `card_sale:{id}`).
9. Confirmar.

Garantias: não vende cópia inexistente (passo 3), de outro usuário (filtro de `user_id`), já vendida (`status` + `UNIQUE(card_sale_items.user_card_id)`) ou reservada (filtro).

### 3.5.5. Trocas

**Proposta** (`TradeService::propose`):

1. Transação. Validar participantes (e amizade, se DP09 for aprovada).
2. Inserir `trades` (`pending`, `expires_at` opcional).
3. Bloquear (`FOR UPDATE`, ordenado por `id`) as cópias informadas.
4. Para cada cópia: pertence a quem a oferece, `status='owned'` e `reserved_trade_id IS NULL`; senão, abortar.
5. `UPDATE user_cards SET reserved_trade_id = :trade WHERE id IN (...)` (conferir linhas afetadas = quantidade).
6. Inserir `trade_items`.

**Aceite** (`TradeService::accept`):

1. Transação. **Bloquear a troca** e exigir `status='pending'` e `recipient_id = usuário`.
2. Bloquear as cópias dos itens (ordenadas por `id`) e conferir para cada uma: `user_id = from_user_id`, `status='owned'`, `reserved_trade_id = trade.id`.
3. Trocar o dono: `user_id = destinatário do item`, `reserved_trade_id = NULL`, `acquired_at = now()`.
4. Inserir `card_movements` (`type=trade`, `from_user_id`, `to_user_id`, `trade_id`) por cópia.
5. `trades.status='accepted'`, `responded_at = now()`.
6. Confirmar. Qualquer falha desfaz tudo: **nenhuma** parte recebe nem entrega cartas isoladamente.

**Recusa/cancelamento/expiração:** bloquear a troca, exigir `pending`, `UPDATE user_cards SET reserved_trade_id = NULL WHERE reserved_trade_id = :trade`, e marcar o estado. Uma mesma cópia nunca está em duas trocas pendentes (a reserva é exclusiva e atualizada com condição `reserved_trade_id IS NULL`).

### 3.5.6. Aleatoriedade

Algoritmo (por posição, 7 vezes):

1. **Pesos efetivos:** de `booster_rarity_rates`, considerando só raridades com `weight > 0` **e** com ≥ 1 carta elegível no booster. Se a soma for 0: erro de configuração.
2. **Sortear raridade:** `r = random_int(1, soma)`; percorrer as raridades acumulando pesos até `acumulado >= r`.
3. **Sortear carta:** uniforme entre as cartas elegíveis daquela raridade (`random_int(0, n-1)`).
4. Usar `random_int` (CSPRNG), nunca `rand()`/`mt_rand()`.
5. Gravar `rates_snapshot` e, por posição, `card_id`/`rarity_id`.

O banco registra **quais cartas** foram entregues (`booster_opening_cards`) e **com quais pesos** (`rates_snapshot`), permitindo auditar e validar estatisticamente o sorteio.

### 3.5.7. Atenção a *deadlocks* e reexecução

- **Ordem de bloqueio padrão:** (1) troca ou compra, (2) carteira, (3) cópias ordenadas por `id`.
- Usar `DB::transaction($callback, attempts: 3)` para repetir automaticamente em caso de *deadlock*.
- Nível de isolamento padrão do InnoDB (`REPEATABLE READ`) é suficiente porque os pontos críticos usam **leituras bloqueantes** (`lockForUpdate`).

---

## 3.6. Índices e desempenho

Além das PKs e `UNIQUE` já descritas, os índices abaixo existem **por uma consulta frequente específica**:

| Consulta (RF) | Índice | Justificativa |
|---|---|---|
| Cartas por franquia + filtro de raridade (catálogo, RF014/015) | `cards (franchise_id, rarity_id)` | Filtro mais comum; cobre "só franquia" e "franquia + raridade" |
| Cartas por raridade | `cards (rarity_id)` | Filtro isolado por raridade |
| Busca por nome (prefixo `LIKE 'abc%'`) | `cards (name)` | Aproveita B-tree para prefixo (busca "contém" faria varredura; aceitável no tamanho esperado) |
| Coleção do usuário e contagem por carta (RF025/026) | `user_cards (user_id, status, card_id)` | Filtra dono + `owned` e agrupa por carta no próprio índice |
| Cópias de uma carta (ex.: "quem tem?") | `user_cards (card_id)` | Consulta reversa/administrativa |
| Cópias reservadas por troca | `user_cards (reserved_trade_id)` | Liberar reservas na recusa/cancelamento |
| Saldo (RF030) | `wallets (user_id)` `UNIQUE` | Busca direta |
| Extrato paginado (RF032) | `wallet_transactions (wallet_id, created_at, id)` | Ordenação por data sem *filesort* |
| Histórico de compras/aberturas (RF024) | `booster_purchases (user_id, created_at)` | Lista por usuário em ordem cronológica |
| Boosters fechados | `booster_openings (booster_purchase_id)` `UNIQUE` | `NOT EXISTS` eficiente para achar compras sem abertura |
| Boosters disponíveis na loja (RF020) | `boosters (franchise_id, is_active)` | Filtro por franquia e ativos |
| Histórico de aquisições/vendas (RF029) | `card_movements (to_user_id, created_at)`, `(from_user_id, created_at)` | Movimentações recebidas e entregues por usuário |
| Vendas por usuário | `card_sales (user_id, created_at)` | Histórico de vendas |
| Mensagens de uma conversa (RF040) | `messages (conversation_id, id)` | Paginação por conversa |
| Não lidas | `messages (conversation_id, sender_id, read_at)` | Contador por conversa |
| Lista de conversas | `conversations (user_one_id, last_message_at)`, `(user_two_id, last_message_at)` | Ordenar por última mensagem para qualquer lado do par |
| Amizades (RF038) | `UNIQUE(user_one_id, user_two_id)`, `friendships (user_two_id, status)` | Cobre buscar por qualquer um dos lados |
| Trocas pendentes (RF044) | `trades (recipient_id, status)`, `(proposer_id, status)` | Caixa de entrada/saída por estado |
| Expiração de trocas | `trades (status, expires_at)` | Comando agendado que busca pendentes vencidas |
| Auditoria administrativa | `admin_audit_logs (admin_id, created_at)`, `(subject_type, subject_id)` | Consultas por autor e por alvo |

**Notas de desempenho:**
- Contagem de cópias por carta usa `COUNT(*) GROUP BY card_id` sobre o índice `(user_id, status, card_id)`; com dezenas de milhares de cópias é instantâneo. Não é necessário cache de quantidade.
- Usar *eager loading* (`with('card.franchise', 'card.rarity')`) e paginação em catálogo, coleção e extrato (RNF019/020).
- Não criar índices extras "por precaução": cada índice custa em escritas (e aberturas inserem 7+ linhas).

---

## 3.7. Compatibilidade com Laravel

### 3.7.1. Models e relacionamentos Eloquent

| Tabela | Model | Observação |
|---|---|---|
| `users` | `User` | Autenticável; `role` com cast para Enum |
| `user_profiles` | `UserProfile` | |
| `settings` | `Setting` | Com serviço de leitura em cache |
| `franchises` | `Franchise` | `SoftDeletes` |
| `rarities` | `Rarity` | |
| `cards` | `Card` | `SoftDeletes`; cast `extra_attributes => array`; `sale_value` como string/decimal (`decimal:2`) |
| `boosters` | `Booster` | `SoftDeletes` |
| `booster_cards` | *(sem model)* | Pivô de `belongsToMany` |
| `booster_rarity_rates` | `BoosterRarityRate` (ou pivô com `withPivot('weight')`) | |
| `booster_purchases` | `BoosterPurchase` | Somente `created_at` |
| `booster_openings` | `BoosterOpening` | Cast `rates_snapshot => array` |
| `booster_opening_cards` | `BoosterOpeningCard` | `$timestamps = false` |
| `user_cards` | `UserCard` | |
| `card_movements` | `CardMovement` | Somente `created_at` |
| `wallets` | `Wallet` | |
| `wallet_transactions` | `WalletTransaction` | Somente `created_at`; sem update/delete |
| `card_sales` | `CardSale` | Somente `created_at` |
| `card_sale_items` | `CardSaleItem` | `$timestamps = false` |
| `friendships` | `Friendship` | |
| `conversations` | `Conversation` | |
| `messages` | `Message` | Somente `created_at` |
| `trades` | `Trade` | |
| `trade_items` | `TradeItem` | `$timestamps = false` |
| `admin_audit_logs` | `AdminAuditLog` | Somente `created_at` |

Para tabelas "somente `created_at`": `const UPDATED_AT = null;` no model e `$table->timestamp('created_at')->useCurrent()` na migration.

**Relacionamentos principais:**

```
User
  hasOne(UserProfile), hasOne(Wallet)
  hasMany(UserCard), hasMany(BoosterPurchase), hasMany(CardSale)
  hasMany(Message, 'sender_id'), hasMany(AdminAuditLog, 'admin_id')
  hasMany(Trade, 'proposer_id') as tradesProposed
  hasMany(Trade, 'recipient_id') as tradesReceived
  (friendships / conversations: métodos auxiliares que consultam as duas colunas do par)

Franchise   hasMany(Card), hasMany(Booster)
Rarity      hasMany(Card), hasMany(BoosterRarityRate)
Card        belongsTo(Franchise), belongsTo(Rarity), hasMany(UserCard),
            belongsToMany(Booster, 'booster_cards')
Booster     belongsTo(Franchise), belongsToMany(Card, 'booster_cards'),
            hasMany(BoosterRarityRate), hasMany(BoosterPurchase)

BoosterPurchase  belongsTo(User), belongsTo(Booster), hasOne(BoosterOpening)
BoosterOpening   belongsTo(BoosterPurchase), hasMany(BoosterOpeningCard)
BoosterOpeningCard belongsTo(BoosterOpening), belongsTo(Card), belongsTo(Rarity), belongsTo(UserCard)

UserCard    belongsTo(User), belongsTo(Card), belongsTo(Trade, 'reserved_trade_id'),
            hasMany(CardMovement), hasOne(CardSaleItem)
CardMovement belongsTo(UserCard), belongsTo(User, 'from_user_id'), belongsTo(User, 'to_user_id'),
             belongsTo(BoosterOpening|CardSale|Trade) (FKs opcionais)

Wallet            belongsTo(User), hasMany(WalletTransaction)
WalletTransaction belongsTo(Wallet), belongsTo(User, 'created_by');
                  referência polimórfica manual via reference_type/reference_id
                  (Relation::enforceMorphMap para 'booster_purchase', 'card_sale', 'user')
CardSale          belongsTo(User), hasMany(CardSaleItem)
CardSaleItem      belongsTo(CardSale), belongsTo(UserCard), belongsTo(Card)

Friendship    belongsTo(User, 'user_one_id'), belongsTo(User, 'user_two_id'), belongsTo(User, 'requested_by_id')
Conversation  belongsTo(User, 'user_one_id'), belongsTo(User, 'user_two_id'), hasMany(Message)
Message       belongsTo(Conversation), belongsTo(User, 'sender_id')
Trade         belongsTo(User, 'proposer_id'), belongsTo(User, 'recipient_id'),
              hasMany(TradeItem), hasMany(UserCard, 'reserved_trade_id')
TradeItem     belongsTo(Trade), belongsTo(UserCard), belongsTo(User, 'from_user_id'), belongsTo(Card)
```

**Enums PHP sugeridos** (cast nos models): `UserRole`, `CollectionVisibility`, `UserCardStatus`, `WalletTransactionType`, `CardMovementType`, `FriendshipStatus`, `TradeStatus`.

### 3.7.2. Ordem sugerida das migrations

Respeitando dependências de FK:

1. `users`, `password_reset_tokens`, `sessions`, `cache`, `jobs` (padrão Laravel; ajustar `users`)
2. `user_profiles`, `settings`
3. `franchises`, `rarities`
4. `cards`
5. `boosters`, `booster_cards`, `booster_rarity_rates`
6. `wallets`, `wallet_transactions`
7. `trades` *(antes de `user_cards`, por causa de `reserved_trade_id`)*
8. `user_cards`
9. `booster_purchases`, `booster_openings`, `booster_opening_cards`
10. `card_sales`, `card_sale_items`
11. `card_movements`
12. `friendships`, `conversations`, `messages`
13. `trade_items`
14. `admin_audit_logs`
15. *(migration final)* constraints `CHECK` com `DB::statement` onde preferir agrupar

### 3.7.3. *Seeders* iniciais

- `RaritySeeder`: Comum, Incomum, Rara, Épica, Lendária (editáveis no painel).
- `SettingSeeder`: `wallet.initial_balance = 300.00`, `booster.default_price = 10.00`.
- `AdminUserSeeder`: um administrador inicial (credenciais via `.env`).
- `FranchiseSeeder` e cartas de exemplo (somente em ambiente local).

### 3.7.4. Camada de serviços (sugerida)

`WalletService`, `BoosterService` (compra, abertura, sorteio), `CardSaleService`, `TradeService`, `FriendshipService`, `SettingService`. Controllers finos; regras críticas testáveis isoladamente (RNF028/032).

### 3.7.5. Autorização

- Coluna `users.role` + `Gate::define('admin', fn (User $u) => $u->role === UserRole::Admin)`.
- *Middleware* `can:admin` em todo o grupo `/admin`.
- *Policies* para recursos do usuário: `UserCardPolicy`, `TradePolicy`, `ConversationPolicy`, `CollectionPolicy` (visibilidade).
- Middleware extra bloqueia sessões de usuários com `suspended_at` preenchido.

---

## 3.8. Rastreabilidade requisitos → tabelas

| Requisitos | Tabelas principais |
|---|---|
| RF001–RF009 (usuários, autenticação, perfil, visibilidade) | `users`, `user_profiles`, `password_reset_tokens`, `sessions` |
| RF010–RF013 (franquias, raridades, cartas, valores) | `franchises`, `rarities`, `cards` |
| RF014–RF016 (catálogo) | `cards`, `franchises`, `rarities`, `user_cards` (indicador "possuo") |
| RF017–RF019 (boosters, cartas e probabilidades) | `boosters`, `booster_cards`, `booster_rarity_rates` |
| RF020–RF022 (loja, compra, abertura) | `booster_purchases`, `booster_openings`, `booster_opening_cards`, `user_cards`, `wallets`, `wallet_transactions`, `card_movements` |
| RF023 (sorteio ponderado) | `booster_rarity_rates`, `booster_cards`, `booster_openings.rates_snapshot` |
| RF024 (histórico de aberturas) | `booster_purchases`, `booster_openings`, `booster_opening_cards` |
| RF025–RF029 (coleção e histórico) | `user_cards`, `card_movements`, `user_profiles.collection_visibility` |
| RF030–RF034 (carteira, extrato, configurações, ajustes) | `wallets`, `wallet_transactions`, `settings` |
| RF035 (venda) | `card_sales`, `card_sale_items`, `user_cards`, `wallet_transactions`, `card_movements` |
| RF036–RF038 (amizades) | `friendships` |
| RF039–RF040 (mensagens) | `conversations`, `messages` |
| RF041–RF044 (trocas) | `trades`, `trade_items`, `user_cards.reserved_trade_id`, `card_movements` |
| RF045–RF048 (administração) | `users.role`, `users.suspended_at`, `settings`, `admin_audit_logs` |

| Regra crítica | Onde é garantida |
|---|---|
| RN003/RN016/RN032 (valores configuráveis) | `settings`, `boosters.price` |
| RN013 (carta ≠ cópia) | `cards` × `user_cards` |
| RN026 (7 cartas) | `booster_opening_cards` + transação |
| RN031 (sem saldo negativo) | `CHECK` em `wallets`, `wallet_transactions` + bloqueio de carteira |
| RN033 (toda movimentação registrada) | `wallet_transactions` via `WalletService` |
| RN036/RN039 (venda) | `card_sales`, `card_sale_items`, `UNIQUE(user_card_id)` |
| RN043/RN045 (reserva e troca atômica) | `user_cards.reserved_trade_id`, `trade_items`, transação |
| RN048 (acesso administrativo) | `users.role` + Gate/middleware |

*(Fim do documento.)*
