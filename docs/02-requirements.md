# CardVault — Documento de Requisitos

> **Documento 2 de 3.** Complementa [`01-visao-e-escopo.md`](01-visao-e-escopo.md) e é suportado por [`03-modelagem-banco-de-dados.md`](03-modelagem-banco-de-dados.md).
> O projeto está em estágio inicial: tudo aqui é **comportamento desejado**, nada está implementado.

## Como ler este documento

- **Decisões estabelecidas** vêm do enunciado do projeto. **Sugestões** são propostas minhas e dependem de aprovação; elas estão marcadas com **(Sugestão)** e detalhadas na seção 7.
- Identificadores: `RF` (requisito funcional), `RNF` (não funcional), `RN` (regra de negócio), `CA` (critério de aceitação transversal), `DP` (decisão pendente).
- Prioridade: **M** = Must (núcleo), **S** = Should, **C** = Could.
- Os nomes de entidades seguem o documento 3 (ex.: `Carta`, `Cópia de carta`, `Booster`, `Compra de booster`, `Abertura`, `Carteira`, `Transação financeira`).

## Sumário

1. [Requisitos funcionais](#1-requisitos-funcionais)
2. [Requisitos não funcionais](#2-requisitos-não-funcionais)
3. [Regras de negócio](#3-regras-de-negócio)
4. [Situações excepcionais](#4-situações-excepcionais)
5. [Critérios de aceitação transversais](#5-critérios-de-aceitação-transversais)
6. [Rastreabilidade com a visão do produto](#6-rastreabilidade-com-a-visão-do-produto)
7. [Decisões pendentes e sugestões](#7-decisões-pendentes-e-sugestões)

---

## 1. Requisitos funcionais

### 1.1. Usuários e autenticação

#### RF001 — Cadastro de usuário · M
**Descrição:** visitante cria uma conta informando nome, nome de usuário, e-mail e senha.
**Regras:** RN001, RN002, RN003, RN004.
**Critérios de aceitação:**
- Cadastro válido cria o usuário com papel `user`, perfil, carteira e saldo inicial em uma única transação.
- E-mail ou nome de usuário já existentes são recusados com mensagem de validação.
- Senha é armazenada somente com hash.

#### RF002 — Login · M
**Descrição:** usuário autentica com e-mail (ou nome de usuário — Sugestão) e senha, usando sessão do Laravel.
**Regras:** RN005, RN006.
**Critérios:**
- Credenciais corretas iniciam sessão; incorretas exibem erro genérico (sem indicar qual campo falhou).
- Usuário suspenso não consegue entrar.
- Tentativas repetidas falhas são limitadas (*rate limiting*).

#### RF003 — Logout · M
**Descrição:** usuário encerra a sessão atual.
**Critérios:** após logout, páginas autenticadas redirecionam ao login; a sessão é invalidada e o token CSRF regenerado.

#### RF004 — Gerenciamento de sessões · S
**Descrição:** usuário vê suas sessões ativas (dispositivo/IP/última atividade) e pode encerrar as outras.
**Critérios:** encerrar uma sessão a invalida imediatamente; é exigida a senha para encerrar todas as outras. *(Depende de `SESSION_DRIVER=database`, ver doc. 3.)*

#### RF005 — Recuperação de senha · M
**Descrição:** usuário solicita link de redefinição por e-mail e define nova senha.
**Regras:** RN007.
**Critérios:** o link expira (padrão Laravel: 60 min) e só funciona uma vez; a resposta ao pedido não revela se o e-mail existe; após redefinir, as demais sessões são encerradas.

#### RF006 — Edição de dados da conta · M
**Descrição:** usuário altera nome, nome de usuário, e-mail e senha.
**Critérios:** alterar senha exige a senha atual; alterar e-mail respeita unicidade; mudanças são validadas.

#### RF007 — Avatar e biografia · S
**Descrição:** usuário define avatar (imagem enviada) e biografia curta.
**Regras:** RN008.
**Critérios:** apenas imagens permitidas (tipo e tamanho limitados); biografia tem tamanho máximo e é exibida escapada (sem HTML).

#### RF008 — Visibilidade da coleção · M
**Descrição:** usuário escolhe quem pode ver sua coleção: `public`, `friends` ou `private`.
**Regras:** RN009.
**Critérios:** coleção `private` não é acessível a outros usuários nem por URL direta; `friends` só a amigos aceitos; o dono sempre vê a própria coleção.

#### RF009 — Perfil público · S
**Descrição:** qualquer usuário autenticado pode ver o perfil de outro (nome de usuário, avatar, biografia, data de entrada e, conforme visibilidade, coleção).
**Critérios:** nunca exibe e-mail, saldo ou dados de sessão.

### 1.2. Franquias, raridades e cartas

#### RF010 — Gerenciamento de franquias · M
**Descrição:** administrador cria, visualiza, edita e exclui franquias.
**Regras:** RN010, RN011.
**Critérios:** nome e identificador amigável (*slug*) únicos; excluir franquia com cartas/boosters é tratado como exclusão lógica (soft delete) e a franquia some do catálogo e da loja, sem apagar histórico.

#### RF011 — Gerenciamento de raridades · M
**Descrição:** administrador cria, visualiza, edita e exclui raridades (nome, ordem de exibição, cor opcional).
**Regras:** RN012.
**Critérios:** raridade em uso por cartas ou probabilidades não pode ser excluída (apenas desativada — Sugestão); nomes únicos.

#### RF012 — Gerenciamento de cartas · M
**Descrição:** administrador cria, visualiza, edita e exclui cartas: nome, descrição, imagem, franquia, raridade, valor virtual de venda e informações adicionais.
**Regras:** RN010, RN013, RN014.
**Critérios:** valor de venda maior ou igual a zero com 2 casas decimais; exclusão é lógica; carta excluída continua nas coleções existentes e no histórico, mas deixa de aparecer no catálogo e de ser sorteada.

#### RF013 — Definição e atualização de valor das cartas · M
**Descrição:** administrador define e atualiza manualmente o valor virtual de venda de cada carta.
**Regras:** RN014, RN015.
**Critérios:** a alteração vale para vendas futuras; vendas já feitas preservam o valor usado (registrado na venda); a alteração é registrada na auditoria (Sugestão).

### 1.3. Catálogo

#### RF014 — Listagem do catálogo · M
**Descrição:** usuário vê todas as cartas ativas cadastradas, com imagem, nome, franquia, raridade e valor, com paginação.
**Critérios:** mostra cartas que o usuário não possui; não mostra cartas excluídas ou inativas.

#### RF015 — Filtros e busca no catálogo · M
**Descrição:** filtrar por franquia e raridade e buscar por nome; ordenar por nome, valor ou raridade. (Opcional — Sugestão: filtro "tenho / não tenho".)
**Critérios:** filtros combináveis; resultado paginado; filtros preservados na URL.

#### RF016 — Detalhe da carta · S
**Descrição:** página com todas as informações da carta e, se autenticado, quantas cópias o usuário possui.
**Critérios:** carta inexistente ou excluída retorna 404 no catálogo.

### 1.4. Boosters

#### RF017 — Gerenciamento de boosters · M
**Descrição:** administrador cria, visualiza, edita, ativa/desativa e exclui boosters (nome, descrição, imagem, franquia, preço).
**Regras:** RN016, RN017, RN018.
**Critérios:** o preço padrão de novo booster vem da configuração `booster.default_price`; booster só pode ser colocado à venda se estiver válido (RF018 e RF019); exclusão é lógica.

#### RF018 — Definição das cartas de um booster · M
**Descrição:** administrador define quais cartas da franquia podem aparecer em cada booster.
**Regras:** RN019.
**Critérios:** apenas cartas da mesma franquia do booster podem ser associadas; o booster precisa de ao menos uma carta em cada raridade com probabilidade maior que zero.

#### RF019 — Configuração de probabilidades de raridade · M
**Descrição:** administrador define o peso (probabilidade relativa) de cada raridade em cada booster.
**Regras:** RN020, RN021.
**Critérios:** a interface exibe também a porcentagem efetiva (peso ÷ soma dos pesos); não é possível ativar o booster com soma zero; alterações não afetam aberturas já realizadas.

#### RF020 — Loja de boosters · M
**Descrição:** usuário vê os boosters ativos (por franquia), com preço e franquia.
**Critérios:** boosters inativos ou excluídos não aparecem; mostra o saldo atual.

#### RF021 — Compra de booster · M
**Descrição:** usuário compra um booster pagando com saldo.
**Regras:** RN016, RN022, RN023, RN024, RN025.
**Critérios:**
- Com saldo suficiente, debita o preço, cria a Compra de booster e registra a transação financeira, atomicamente.
- Com saldo insuficiente, nada é alterado e o usuário é informado.
- Reenvio do mesmo formulário (duplo clique/recarregar) não gera compra duplicada.
- O preço cobrado fica registrado na compra (preço pago), mesmo que o preço do booster mude depois.

#### RF022 — Abertura de booster · M
**Descrição:** usuário abre um booster comprado e recebe exatamente 7 cartas.
**Regras:** RN026, RN027, RN028, RN029.
**Critérios:**
- A abertura cria 7 cópias de carta para o usuário, 7 registros de cartas da abertura (posições 1 a 7) e a movimentação de propriedade correspondente, tudo em uma transação.
- Uma compra só pode ser aberta uma vez (reabertura é rejeitada).
- Se qualquer etapa falhar, nada é gravado e o booster continua fechado.
- A tela de resultado mostra as 7 cartas recebidas.
*(A opção "comprar e abrir" em um clique é uma Sugestão — DP05.)*

#### RF023 — Sorteio ponderado · M
**Descrição:** para cada uma das 7 posições, sorteia-se primeiro a raridade conforme os pesos configurados e depois uma carta daquela raridade dentre as do booster.
**Regras:** RN020, RN021, RN028, RN030.
**Critérios:**
- Usa gerador criptograficamente seguro (`random_int`), não `rand()`.
- Em teste estatístico com grande número de sorteios simulados, as frequências por raridade se aproximam dos pesos configurados.
- Raridade com peso zero nunca é sorteada.
- Os pesos efetivamente usados ficam registrados na abertura (auditoria).

#### RF024 — Histórico de aberturas · M
**Descrição:** usuário consulta suas aberturas (data, booster, cartas recebidas).
**Critérios:** lista paginada, mais recente primeiro; só o próprio usuário vê o seu histórico (e administradores).

### 1.5. Coleção pessoal

#### RF025 — Visualização da coleção · M
**Descrição:** usuário vê todas as cartas que possui, agrupadas por carta, com quantidade de cópias.
**Critérios:** mostra franquia, raridade, imagem e valor virtual; permite filtrar por franquia e raridade (reutiliza RF015); cópias vendidas não aparecem.

#### RF026 — Quantidade por carta · M
**Descrição:** exibe quantas cópias de cada carta o usuário possui (e quantas estão reservadas em trocas pendentes).
**Critérios:** quantidade = cópias `owned` do usuário; cópias reservadas são indicadas.

#### RF027 — Detalhes da carta na coleção · S
**Descrição:** abre a carta mostrando informações, cópias possuídas e quando/como cada cópia foi obtida.
**Critérios:** a origem de cada cópia (abertura, troca) vem do histórico de movimentações.

#### RF028 — Coleção de outros usuários · S
**Descrição:** visualizar a coleção de outro usuário conforme a visibilidade (RF008).
**Critérios:** acesso negado (403/404) quando a visibilidade não permite.

#### RF029 — Histórico de aquisições e vendas · M
**Descrição:** o usuário consulta o histórico das movimentações de suas cartas: obtidas em aberturas, recebidas/entregues em trocas e vendidas.
**Critérios:** cada linha mostra data, carta, tipo de movimentação e referência da operação; filtro por tipo e período.

### 1.6. Carteira e economia

#### RF030 — Carteira virtual · M
**Descrição:** cada usuário possui uma carteira com saldo atual, visível em destaque.
**Regras:** RN004, RN022, RN031.
**Critérios:** o saldo é sempre ≥ 0; o saldo exibido corresponde ao saldo posterior da última transação financeira.

#### RF031 — Saldo inicial · M
**Descrição:** ao cadastrar-se, o usuário recebe o saldo inicial (planejado: $300), valor lido da configuração `wallet.initial_balance`.
**Regras:** RN003, RN032.
**Critérios:** cria exatamente uma transação `signup_bonus` por usuário; alterar a configuração afeta apenas cadastros futuros.

#### RF032 — Histórico financeiro · M
**Descrição:** usuário consulta o extrato de sua carteira.
**Regras:** RN033, RN034.
**Critérios:** cada linha mostra data/hora, tipo, valor (com sinal), saldo anterior, saldo posterior e descrição/referência; paginado; imutável (sem editar/excluir).

#### RF033 — Configurações econômicas · M
**Descrição:** administrador altera `wallet.initial_balance` e `booster.default_price` (e outros parâmetros) sem mexer no código.
**Regras:** RN035.
**Critérios:** valores validados (≥ 0, 2 casas decimais); alteração registrada na auditoria (Sugestão); não altera retroativamente saldos nem compras.

#### RF034 — Ajuste administrativo de saldo · C *(Sugestão)*
**Descrição:** administrador pode creditar/debitar saldo de um usuário com justificativa obrigatória (ex.: correção de erro).
**Regras:** RN033, RN031.
**Critérios:** gera transação `admin_adjustment` identificando o administrador; nunca deixa o saldo negativo.

### 1.7. Venda de cartas

#### RF035 — Venda de cartas · M
**Descrição:** usuário seleciona uma carta da coleção e uma quantidade, e vende para receber o valor virtual vigente.
**Regras:** RN036, RN037, RN038, RN039.
**Critérios:**
- Verifica que o usuário possui a carta e quantidade suficiente de cópias **livres** (não reservadas em troca pendente).
- Marca as cópias como vendidas, credita o saldo, registra a transação financeira, a venda e as movimentações, tudo em uma transação.
- O valor creditado é o valor da carta no instante da venda, gravado na venda.
- Tentar vender cópia já vendida, de outro usuário ou reservada falha sem efeitos.
- Reenvio duplicado do formulário não vende duas vezes.

### 1.8. Recursos sociais

#### RF036 — Enviar solicitação de amizade · S
**Descrição:** usuário envia solicitação a outro usuário.
**Regras:** RN040.
**Critérios:** não é possível enviar a si mesmo, nem duplicar solicitação/amizade existente (incluindo a recíproca).

#### RF037 — Responder solicitação de amizade · S
**Descrição:** o destinatário aceita ou recusa; o remetente pode cancelar enquanto pendente.
**Critérios:** aceitar torna a amizade mútua; recusar/cancelar remove a solicitação (DP08).

#### RF038 — Lista e remoção de amigos · S
**Descrição:** listar amigos e solicitações pendentes (enviadas e recebidas) e desfazer amizade.
**Critérios:** desfazer amizade não afeta cartas; trocas pendentes entre os dois são canceladas (RN046).

#### RF039 — Enviar mensagem privada · S
**Descrição:** usuário envia mensagem de texto a outro usuário, dentro de uma conversa de dois participantes.
**Regras:** RN041.
**Critérios:** a conversa é criada na primeira mensagem; apenas os dois participantes leem a conversa; texto escapado na exibição; tamanho máximo.

#### RF040 — Conversas e leitura · S
**Descrição:** listar conversas (ordenadas pela última mensagem), abrir uma conversa e marcar mensagens como lidas.
**Critérios:** contador de não lidas coerente; paginação de mensagens.

#### RF041 — Propor troca · S
**Descrição:** usuário propõe a outro uma troca informando as cópias que oferece e as que pede.
**Regras:** RN042, RN043, RN044.
**Critérios:**
- Cada cópia envolvida pertence a quem a oferece, está livre e é reservada ao criar a proposta.
- Cópia reservada não pode ser vendida nem incluída em outra troca.
- Cada lado deve conter pelo menos uma carta (DP06: sem moeda).

#### RF042 — Responder troca · S
**Descrição:** o destinatário aceita ou recusa a proposta.
**Regras:** RN045, RN046, RN047.
**Critérios:**
- Aceitar executa a troca atomicamente: todas as cópias trocam de dono, reservas são liberadas, movimentações registradas e a troca fica `accepted`.
- Recusar libera as reservas e marca `declined`.
- Se alguma cópia deixou de ser válida, a troca não é concluída e o usuário é informado.

#### RF043 — Cancelar troca · S
**Descrição:** o proponente cancela uma troca pendente.
**Critérios:** libera reservas e marca `cancelled`; troca já concluída/recusada não pode ser cancelada.

#### RF044 — Listagem e histórico de trocas · S
**Descrição:** listar trocas enviadas/recebidas, pendentes e encerradas, com cartas, participantes, estado e datas.
**Critérios:** apenas os dois participantes (e administradores) acessam a troca.

### 1.9. Painel administrativo

#### RF045 — Acesso ao painel · M
**Descrição:** área `/admin` acessível apenas a administradores.
**Regras:** RN048, RN049.
**Critérios:** usuário comum recebe 403 em qualquer rota administrativa (inclusive acessando diretamente a URL ou via formulário); visitante é redirecionado ao login.

#### RF046 — Gerenciamento de usuários · M
**Descrição:** administrador lista/busca usuários, vê dados da conta (sem senha), suspende/reativa e promove/rebaixa papel.
**Regras:** RN050.
**Critérios:** suspender encerra as sessões do usuário e impede novo login; não é possível remover o último administrador nem rebaixar/suspender a si mesmo.

#### RF047 — Consulta administrativa de operações · C *(Sugestão)*
**Descrição:** administrador consulta extrato, aberturas, vendas e trocas de um usuário (somente leitura) para suporte e auditoria.

#### RF048 — Auditoria de ações administrativas · C *(Sugestão)*
**Descrição:** alterações sensíveis feitas por administradores (valor de carta, probabilidades, configurações, ajustes de saldo, suspensão) são registradas com autor, data e valores antes/depois.

> Os itens do enunciado "criar/visualizar/editar/excluir franquias, cartas, boosters; gerenciar raridades; definir valores; configurar probabilidades; gerenciar usuários" correspondem a RF010–RF013, RF017–RF019 e RF046.

---

## 2. Requisitos não funcionais

### Segurança
- **RNF001** — Senhas com hash (`bcrypt`/`argon2` via `Hash` do Laravel); nunca em texto claro nem em logs.
- **RNF002** — Proteção CSRF em todos os formulários; proteção contra XSS (escape padrão do Blade; sem `{!! !!}` com dados de usuário); proteção contra SQL injection (Eloquent/Query Builder com *bindings*).
- **RNF003** — Sessões com cookies `HttpOnly`, `SameSite=Lax` e `Secure` em produção; regeneração do ID de sessão no login.
- **RNF004** — *Rate limiting* em login, recuperação de senha, compra, abertura, venda, mensagens e propostas de troca.
- **RNF005** — Upload de imagens com validação de tipo MIME, extensão e tamanho; arquivos fora do diretório de execução; nomes gerados pelo sistema.
- **RNF006** — Proteção contra IDOR: toda consulta de recurso do usuário (coleção, extrato, troca, conversa) filtra pelo dono/participante.
- **RNF007** — Dados mínimos: e-mail e saldo nunca expostos em perfis públicos.

### Controle de acesso
- **RNF008** — Autorização centralizada com **Gates/Policies** do Laravel e *middleware* de administrador; sem sistema de permissões complexo (papel simples `user`/`admin`).
- **RNF009** — Rotas administrativas agrupadas sob prefixo e middleware próprios; verificação feita no servidor (nunca só ocultando botões).

### Integridade dos dados e consistência transacional
- **RNF010** — Compra, abertura, venda e conclusão de troca executam em **transações de banco** (`DB::transaction`), tudo-ou-nada.
- **RNF011** — Operações que alteram saldo ou propriedade usam **bloqueio de linha** (`lockForUpdate`) para evitar condições de corrida (duas abas, duplo clique).
- **RNF012** — Integridade referencial com chaves estrangeiras e restrições `UNIQUE`/`CHECK` no banco, além da validação na aplicação.
- **RNF013** — Operações idempotentes: chave de idempotência por envio de formulário e restrições únicas impedem duplicação.
- **RNF014** — Transações financeiras e movimentações de cartas são **imutáveis** (apenas inserção).
- **RNF015** — Valores monetários em `DECIMAL`, nunca `FLOAT`; aritmética sem perda de precisão.

### Confiabilidade
- **RNF016** — Falhas durante uma operação crítica não deixam estado parcial (rollback) e retornam erro compreensível ao usuário.
- **RNF017** — Erros inesperados são registrados em log (sem dados sensíveis) para diagnóstico.
- **RNF018** — Rotinas de *backup* do banco de dados recomendadas (simples, p.ex. dump periódico) — adequadas a projeto pessoal.

### Desempenho e escalabilidade razoável
- **RNF019** — Páginas comuns (catálogo, coleção, extrato) respondem em tempo razoável (meta: < 500 ms no servidor com milhares de cartas e dezenas de milhares de cópias) usando paginação e índices (doc. 3, seção 3.6).
- **RNF020** — Evitar consultas N+1 (*eager loading*).
- **RNF021** — Configurações lidas com cache simples, invalidado ao alterar.
- **RNF022** — A modelagem suporta crescimento (mais franquias/cartas/usuários) sem mudança estrutural. Não há exigência de alta disponibilidade ou escala horizontal.

### Usabilidade
- **RNF023** — Interface responsiva (Tailwind), usável em celular.
- **RNF024** — Mensagens de erro e confirmação claras; confirmação antes de ações irreversíveis (vender, aceitar troca).
- **RNF025** — Saldo sempre visível quando o usuário está autenticado; listagens com paginação e filtros.
- **RNF026** — Acessibilidade básica: textos alternativos em imagens de cartas, contraste adequado, navegação por teclado.
- **RNF027** — Interface em português do Brasil (Sugestão; DP13).

### Manutenibilidade
- **RNF028** — Arquitetura MVC com lógica de negócio crítica concentrada em **classes de serviço** (ex.: `BoosterService`, `WalletService`, `TradeService`, `CardSaleService`), mantendo controllers finos.
- **RNF029** — Nomenclatura em inglês nas tabelas/colunas/código, seguindo convenções do Laravel; textos da interface em português.
- **RNF030** — Parâmetros econômicos em configuração (tabela `settings`), nunca *hard-coded*.
- **RNF031** — *Migrations*, *seeders* e *factories* versionados; *seeders* para raridades, franquias e administrador inicial.
- **RNF032** — Testes automatizados (PHPUnit/Pest) para as regras críticas: abertura de boosters, saldo, venda e troca.
- **RNF033** — Documentação em `docs/` mantida junto ao código.

### Compatibilidade
- **RNF034** — PHP ≥ 8.2, Laravel 12, MariaDB (versão com suporte a `CHECK`, ≥ 10.2; recomendado ≥ 10.6), Blade e Tailwind CSS.
- **RNF035** — Sem dependência de serviços externos obrigatórios (exceto envio de e-mail para recuperação de senha, que pode usar SMTP simples ou *log* em desenvolvimento).
- **RNF036** — Autenticação por sessão; **sem Laravel Sanctum**.

---

## 3. Regras de negócio

### Usuários e contas
| ID | Regra | Origem |
|---|---|---|
| RN001 | E-mail e nome de usuário são únicos. | Sugestão (padrão) |
| RN002 | Um usuário possui exatamente um perfil e uma carteira, criados no cadastro. | Estabelecida (carteira) |
| RN003 | Todo novo usuário recebe o saldo inicial configurado (planejado: **$300**). | **Estabelecida** |
| RN004 | A moeda `$` é exclusivamente virtual e **não possui valor monetário real**; não há compra de moeda, saque ou conversão. | **Estabelecida** |
| RN005 | Usuário suspenso não pode autenticar nem manter sessão ativa. | Sugestão |
| RN006 | A autenticação é feita por sessão convencional do Laravel. | **Estabelecida** |
| RN007 | Tokens de recuperação de senha expiram e são de uso único. | Padrão Laravel |
| RN008 | Avatar e biografia são opcionais e de responsabilidade do próprio usuário. | **Estabelecida** |
| RN009 | A visibilidade da coleção é `public`, `friends` ou `private`; o dono sempre vê a própria coleção. Valor padrão proposto: `friends` (DP07). | Estabelecida (existência) / Sugestão (valores) |

### Catálogo e conteúdo
| ID | Regra | Origem |
|---|---|---|
| RN010 | Toda carta e todo booster pertence a exatamente uma franquia. | **Estabelecida** |
| RN011 | Novas franquias são cadastradas por administradores sem alteração estrutural. | **Estabelecida** |
| RN012 | Toda carta possui exatamente uma raridade. Raridades são gerenciadas por administradores. | **Estabelecida** |
| RN013 | Uma carta do catálogo pode existir em várias cópias, pertencentes a usuários diferentes; **carta (catálogo) ≠ cópia (propriedade)**. | **Estabelecida** |
| RN014 | O valor virtual de venda de cada carta é definido **manualmente** por administradores; não há integração com preços externos. | **Estabelecida** |
| RN015 | Alterar o valor de uma carta não altera vendas passadas (o valor vendido fica gravado na venda). | Sugestão |

### Boosters
| ID | Regra | Origem |
|---|---|---|
| RN016 | O preço inicial planejado de um booster é **$10** e é configurável (padrão em `booster.default_price`; cada booster guarda o próprio preço). | **Estabelecida** |
| RN017 | Um booster pertence a uma franquia e só contém cartas dessa franquia. | Estabelecida/Sugestão |
| RN018 | Booster só é vendido se estiver ativo e válido. | Sugestão |
| RN019 | O administrador define quais cartas podem aparecer em cada booster. | **Estabelecida** |
| RN020 | A probabilidade de cada raridade em cada booster é **configurável** por administradores (não fica no código). | **Estabelecida** |
| RN021 | A probabilidade é expressa como **peso relativo** por raridade; a chance efetiva é peso ÷ soma dos pesos. | Sugestão |
| RN022 | O usuário não pode gastar mais saldo do que possui. | **Estabelecida** |
| RN023 | Comprar um booster debita o preço vigente e registra a **compra** com o preço pago. | **Estabelecida** (débito) |
| RN024 | Cada envio de formulário de compra é processado no máximo uma vez (idempotência). | Sugestão |
| RN025 | Cada compra gera exatamente uma transação financeira do tipo `booster_purchase`. | Sugestão |
| RN026 | **Um booster contém exatamente 7 cartas**; a abertura entrega exatamente 7 cartas. | **Estabelecida** |
| RN027 | Cada compra pode ser aberta uma única vez. | Sugestão |
| RN028 | As 7 posições são sorteadas de forma independente (com reposição); duplicatas dentro do mesmo booster são permitidas (DP04). | Sugestão |
| RN029 | A abertura registra as 7 cartas entregues e os pesos usados. | **Estabelecida** (registro) |
| RN030 | Se uma raridade sorteada não tiver cartas no booster, a configuração é inválida e o booster não pode estar ativo. | Sugestão |

### Economia
| ID | Regra | Origem |
|---|---|---|
| RN031 | O saldo nunca pode ser negativo (garantido na aplicação e por restrição no banco). | **Estabelecida** |
| RN032 | O saldo inicial e o preço de booster são valores iniciais planejados, **não definitivos**, e ficam em configuração. | **Estabelecida** |
| RN033 | **Toda movimentação de saldo gera uma transação financeira** com usuário, tipo, valor, saldo anterior, saldo posterior, data/hora, referência à origem e informações de auditoria. | **Estabelecida** |
| RN034 | Transações financeiras são imutáveis; correções são feitas por novas transações (estorno/ajuste). | Sugestão |
| RN035 | Alterações de configuração econômica valem apenas para operações futuras. | Sugestão |

### Venda de cartas
| ID | Regra | Origem |
|---|---|---|
| RN036 | O usuário só pode vender cartas que possui, na quantidade que possui. | **Estabelecida** |
| RN037 | O valor de venda é o valor virtual vigente da carta no momento da venda. | **Estabelecida** |
| RN038 | Cópias reservadas em troca pendente não podem ser vendidas. | Sugestão |
| RN039 | A venda é transacional: remove as cópias, credita o saldo, registra a transação financeira e o histórico de venda. | **Estabelecida** |

### Social e trocas
| ID | Regra | Origem |
|---|---|---|
| RN040 | Entre dois usuários existe no máximo uma relação de amizade/solicitação; ninguém é amigo de si mesmo. | Sugestão |
| RN041 | Mensagens privadas existem em conversas de exatamente dois usuários. Enviar mensagens apenas a amigos é proposto (DP09). | Estabelecida (mensagens) / Sugestão (restrição) |
| RN042 | Uma troca tem exatamente dois participantes e estados: `pending`, `accepted`, `declined`, `cancelled` (e `expired`, DP10). | Estabelecida (estados) |
| RN043 | Cópias envolvidas em troca pendente ficam **reservadas**; uma cópia só pode estar em uma troca pendente por vez. | **Estabelecida** (proteção) |
| RN044 | Só se pode oferecer cópia que se possui e que esteja livre. | **Estabelecida** |
| RN045 | Aceitar troca transfere todas as cópias de ambos os lados em uma única transação; **ou tudo ou nada**. | **Estabelecida** |
| RN046 | Ao desfazer amizade ou suspender um usuário, trocas pendentes envolvendo-o são canceladas e reservas liberadas. | Sugestão |
| RN047 | Somente o destinatário aceita/recusa; somente o proponente cancela; troca encerrada não muda mais de estado. | Sugestão |

### Acesso administrativo
| ID | Regra | Origem |
|---|---|---|
| RN048 | Um usuário comum **não pode** acessar funcionalidades administrativas. | **Estabelecida** |
| RN049 | A distinção é feita por papel simples (`user`/`admin`) verificado no servidor. | **Estabelecida** (simplicidade) |
| RN050 | Não é possível remover o último administrador. | Sugestão |

---

## 4. Situações excepcionais

| Situação | Tratamento esperado |
|---|---|
| **Falha no meio da abertura** (exceção, queda de conexão, erro no sorteio) | Transação sofre *rollback*: nenhuma cópia criada, compra continua "não aberta". O usuário pode tentar de novo sem perder nada. |
| **Falha após debitar a compra** | Compra e débito estão na mesma transação; se falhar, nada é debitado. Se a compra existe, o débito existe. |
| **Clique duplo / recarregar página / duas abas** | Chave de idempotência e `UNIQUE` impedem segunda compra/venda; abertura exige bloqueio da compra e verifica se já foi aberta. |
| **Compras simultâneas com saldo no limite** | Carteira bloqueada com `lockForUpdate`: a segunda tentativa vê o saldo já atualizado e falha por saldo insuficiente. |
| **Saldo inconsistente** (saldo ≠ último saldo posterior) | Rotina/comando de verificação recalcula o saldo pelo extrato e reporta divergências (Sugestão); `CHECK` impede saldo negativo. |
| **Venda de carta já vendida/transferida** | Operação rejeitada: a cópia não está mais `owned` para esse usuário; nada é creditado. |
| **Conflito em troca** (cópia vendida ou reservada em outra troca) | Reserva ocorre na proposta (RN043), impedindo o conflito; se mesmo assim a validação na aceitação falhar, a troca não é concluída. |
| **Aceite simultâneo e cancelamento da mesma troca** | Troca bloqueada (`lockForUpdate`) e estado verificado: só a primeira transição vale. |
| **Administrador exclui carta/booster/franquia em uso** | Exclusão lógica; coleções e histórico permanecem; item sai do catálogo/loja/sorteio. Booster que perde cartas necessárias é desativado. |
| **Administrador altera probabilidades durante uma abertura** | A abertura usa os pesos lidos dentro da própria transação e os grava como *snapshot*; mudanças futuras não afetam o histórico. |
| **Usuário suspenso com sessão ativa** | Middleware verifica a suspensão; sessões são encerradas. |
| **Usuário tenta acessar recurso de outro** | 403/404 (RNF006). |

---

## 5. Critérios de aceitação transversais

Cenários objetivos e testáveis (devem virar testes automatizados — RNF032).

**Boosters e economia**
- **CA01** — *Dado* usuário com $300 e booster de $10, *quando* compra e abre, *então* saldo = $290, existe 1 compra, 1 abertura, 7 registros de cartas da abertura (posições 1–7), 7 cópias novas do usuário, 1 transação `booster_purchase` (anterior 300, posterior 290) e 7 movimentações `booster_opening`.
- **CA02** — *Dado* usuário com $5, *quando* tenta comprar booster de $10, *então* falha, saldo continua $5 e não existem novas linhas em compras/transações.
- **CA03** — *Dado* falha forçada ao gravar a 5ª carta, *quando* abre o booster, *então* não há nenhuma cópia nova, a compra continua não aberta e o saldo não muda além do débito da compra.
- **CA04** — *Dado* a mesma requisição de compra enviada duas vezes (mesma chave de idempotência), *então* existe apenas 1 compra e 1 débito.
- **CA05** — *Dado* uma compra já aberta, *quando* tenta abrir de novo, *então* é recusado e não cria novas cópias.
- **CA06** — *Dado* pesos configurados (ex.: Comum 70 / Rara 25 / Épica 5) e 100.000 sorteios simulados, *então* a frequência observada de cada raridade difere do esperado em no máximo uma tolerância estatística definida no teste.
- **CA07** — *Dado* peso 0 para uma raridade, *então* nunca é sorteada.
- **CA08** — *Para qualquer* operação de saldo, *então* existe transação com `balance_after = balance_before + amount` e `balance_after ≥ 0`; o saldo da carteira = `balance_after` da última transação.
- **CA09** — *Dado* novo cadastro, *então* existe exatamente 1 carteira com o saldo inicial configurado e 1 transação `signup_bonus`.
- **CA10** — *Dado* alteração de `wallet.initial_balance`, *então* usuários existentes mantêm seus saldos e apenas novos cadastros recebem o novo valor.

**Venda**
- **CA11** — *Dado* usuário com 3 cópias de uma carta de valor $4, *quando* vende 2, *então* restam 1 cópia `owned`, saldo +$8, 1 transação `card_sale`, 1 venda com 2 itens (valor unitário $4) e 2 movimentações `sale`.
- **CA12** — *Dado* usuário com 1 cópia, *quando* tenta vender 2, *então* falha sem efeitos.
- **CA13** — *Dado* cópia reservada em troca pendente, *quando* tenta vender, *então* falha.

**Trocas**
- **CA14** — *Dado* troca pendente A↔B, *quando* B aceita, *então* todas as cópias mudam de dono, reservas são zeradas, as movimentações `trade` são registradas e a troca fica `accepted` — ou nada disso ocorre.
- **CA15** — *Dado* cópia já reservada em troca pendente, *quando* se tenta incluí-la em outra troca, *então* é recusado.
- **CA16** — *Dado* troca recusada ou cancelada, *então* as cópias voltam a estar livres.
- **CA17** — *Dado* aceite e cancelamento simultâneos, *então* apenas um estado final é aplicado.

**Acesso**
- **CA18** — *Dado* usuário comum, *quando* acessa qualquer rota `/admin/*`, *então* recebe 403.
- **CA19** — *Dado* coleção `private`, *quando* outro usuário a acessa por URL, *então* acesso é negado.
- **CA20** — *Dado* usuário A, *quando* tenta ver troca, conversa ou extrato de B, *então* recebe 403/404.

**Catálogo e administração**
- **CA21** — *Dado* catálogo com cartas de várias franquias e raridades, *quando* filtra por franquia e raridade, *então* retorna apenas as cartas que atendem a ambos os filtros, inclusive as que o usuário não possui.
- **CA22** — *Dado* alteração do valor de uma carta, *então* vendas anteriores mantêm o valor gravado.
- **CA23** — *Dado* booster com raridade de peso > 0 sem cartas, *quando* tenta ativar, *então* é recusado.

---

## 6. Rastreabilidade com a visão do produto

| Funcionalidade (Doc. 1, seção 7) | Requisitos |
|---|---|
| Contas e perfis | RF001–RF009 |
| Franquias, raridades e cartas | RF010–RF013 |
| Catálogo público | RF014–RF016 |
| Boosters (cadastro, compra, abertura, sorteio, histórico) | RF017–RF024 |
| Coleção pessoal | RF025–RF029 |
| Economia virtual e carteira | RF030–RF034 |
| Venda de cartas | RF035 |
| Recursos sociais (amizades, mensagens, trocas) | RF036–RF044 |
| Painel administrativo | RF010–RF013, RF017–RF019, RF033, RF045–RF048 |

---

## 7. Decisões pendentes e sugestões

> Itens **não definidos** no enunciado. A "Sugestão" é uma proposta técnica/funcional que **depende da sua aprovação**; até lá, o restante do documento a trata como proposta, não como decisão.

**DP01 — Verificação de e-mail no cadastro**
- **Questão:** exigir confirmação do e-mail antes de usar a plataforma?
- **Sugestão:** não exigir na primeira versão (a coluna `email_verified_at` já existe no modelo para ativar depois).
- **Justificativa:** reduz atrito e infraestrutura de e-mail; é projeto pessoal.
- **Impacto:** sem verificação, é possível cadastrar e-mails de terceiros; recuperação de senha depende de e-mail válido.

**DP02 — Representação da moeda**
- **Questão:** valores com centavos ou apenas inteiros?
- **Sugestão:** `DECIMAL(12,2)`.
- **Justificativa:** permite valores como $0,50 em cartas comuns e preços flexíveis; evita erros de ponto flutuante.
- **Impacto:** afeta tipos de todas as colunas monetárias (doc. 3) e a formatação. Alternativa: inteiro (mais simples, sem fracionados).

**DP03 — Raridades globais ou por franquia**
- **Questão:** o conjunto de raridades é compartilhado ou cada franquia tem as suas?
- **Sugestão:** tabela única e **global** de raridades (Comum, Incomum, Rara, Épica, Lendária — editáveis), com possibilidade de cada franquia/booster usar só algumas via pesos.
- **Justificativa:** simplicidade; as probabilidades já são configuradas por booster, o que permite nuances.
- **Impacto:** se cada franquia exigir raridades próprias (ex.: nomes oficiais), seria necessário `franchise_id` em `rarities`. A migração futura é simples, mas vale decidir cedo.

**DP04 — Regras de sorteio no booster**
- **Questão:** duplicatas no mesmo booster? Slot de raridade garantida? Pesos individuais por carta dentro da raridade?
- **Sugestão:** sorteio com reposição (duplicatas permitidas), sem slots garantidos, carta uniforme dentro da raridade.
- **Justificativa:** é o modelo mais simples e fácil de verificar estatisticamente.
- **Impacto:** slots garantidos ou pesos por carta exigiriam colunas/regras extras (`booster_cards.weight`, `position_rules`).

**DP05 — Comprar e abrir: um passo ou dois**
- **Questão:** o usuário compra o booster e abre depois (inventário), ou a compra já abre?
- **Sugestão:** a **compra** gera um booster fechado (registro em `booster_purchases`); a abertura é uma segunda operação; a interface pode oferecer "comprar e abrir" que executa ambas em uma única transação.
- **Justificativa:** atende "compra" e "abertura" como funcionalidades distintas, permite inventário e mantém integridade.
- **Impacto:** define as tabelas `booster_purchases` e `booster_openings` (doc. 3). Se for sempre imediato, as duas poderiam ser unificadas.

**DP06 — Trocas com moeda**
- **Questão:** uma troca pode incluir moeda virtual?
- **Sugestão:** **não** na primeira versão: apenas cartas por cartas.
- **Justificativa:** reduz complexidade (reserva de saldo, estornos).
- **Impacto:** se aprovado depois, `trades` ganharia valores oferecidos/pedidos e novo tipo de transação financeira.

**DP07 — Visibilidade padrão da coleção**
- **Questão:** qual valor padrão para novos usuários?
- **Sugestão:** `friends`.
- **Justificativa:** equilíbrio entre privacidade e o caráter social.
- **Impacto:** valor padrão no cadastro; pode ser mudado a qualquer momento pelo usuário.

**DP08 — Recusa/cancelamento de amizade e bloqueio**
- **Questão:** o que acontece com solicitações recusadas e existe bloqueio de usuários?
- **Sugestão:** recusar/cancelar/desfazer **remove** a relação; **sem bloqueio** na primeira versão.
- **Justificativa:** simplicidade.
- **Impacto:** sem bloqueio, um usuário insistente pode reenviar solicitações (mitigado por *rate limiting*). Bloqueio exigiria estado `blocked` em `friendships`.

**DP09 — Quem pode enviar mensagens e propor trocas**
- **Questão:** qualquer usuário ou apenas amigos?
- **Sugestão:** **somente amigos** para mensagens e trocas.
- **Justificativa:** reduz abuso/spam e propostas indesejadas.
- **Impacto:** o fluxo social depende do sistema de amizade; relaxar a regra é trivial depois.

**DP10 — Expiração de trocas pendentes**
- **Questão:** trocas pendentes expiram?
- **Sugestão:** expirar em 7 dias (estado `expired`, via comando agendado que libera reservas); valor configurável.
- **Justificativa:** evita cartas presas indefinidamente em reserva.
- **Impacto:** exige *scheduler* do Laravel e coluna `expires_at` (já prevista no doc. 3).

**DP11 — Equilíbrio da economia (risco de "dinheiro infinito")**
- **Questão:** se o valor esperado das 7 cartas de um booster for maior que o preço, vender cartas gera moeda infinita; se for muito menor, a economia trava.
- **Sugestão:** definir valores de cartas e pesos para que o valor esperado do booster fique **próximo ou ligeiramente abaixo** do preço; incluir no painel uma estimativa do valor esperado do booster (somatório peso × valor médio por raridade × 7).
- **Justificativa:** manter a economia saudável sem mecanismos complexos.
- **Impacto:** é uma questão de **conteúdo/configuração**, não de estrutura; a modelagem já suporta ajustes.

**DP12 — Armazenamento de imagens**
- **Questão:** imagens de cartas/avatares ficam no servidor, em disco externo ou como URLs?
- **Sugestão:** disco `public` do Laravel (`storage/app/public`), guardando o **caminho relativo** no banco.
- **Justificativa:** sem serviços externos; trocar para S3 depois não muda o banco.
- **Impacto:** colunas `image_path`/`avatar_path` (doc. 3); necessário `storage:link`.

**DP13 — Idioma da interface**
- **Questão:** português, inglês ou ambos?
- **Sugestão:** português do Brasil, textos em arquivos de tradução do Laravel para facilitar futura internacionalização.
- **Impacto:** apenas camada de interface; banco permanece em inglês.

**DP14 — Exclusão de conta**
- **Questão:** o usuário pode excluir a própria conta? O que ocorre com cartas, histórico e mensagens?
- **Sugestão:** fora do escopo inicial; no futuro, **anonimizar** a conta (mantendo histórico) em vez de apagar.
- **Justificativa:** preservar a integridade do histórico financeiro e de trocas.
- **Impacto:** evita `ON DELETE CASCADE` em dados históricos; usuários não são apagados fisicamente (apenas suspensos/anonimizados).

**DP15 — Venda por 100% do valor**
- **Questão:** o usuário recebe o valor integral da carta ou uma fração (ex.: 80%)?
- **Sugestão:** valor integral (como estabelecido: "valor determinado pelo valor virtual da carta"), com ajuste de equilíbrio via DP11.
- **Impacto:** se mudar, basta um percentual configurável em `settings` (ex.: `sale.payout_percent`).

**DP16 — Papéis administrativos**
- **Questão:** apenas `user` e `admin`, ou mais papéis?
- **Sugestão:** apenas dois papéis (coluna `role`).
- **Justificativa:** suficiente para o projeto; Gate/Policy simples.
- **Impacto:** se surgirem moderadores, evoluir para tabela de permissões.
