# FitVale API (PHP + MySQL)

Backend do app FitVale. API REST em JSON, PHP 8.3, pronta para rodar no **Render** (Docker) com banco MySQL em nuvem.

## Estrutura

```
public/        index.php (entrada), .htaccess, img/ (fotos de perfil padrão)
routes/api.php todas as rotas
src/Core/      Router, Request, Response, Jwt, Auth, Database, Validator, Env
src/Services/  Pagamento, Imagem, Url, UsuarioPresenter
src/Repositories/ acesso ao banco (um por tabela)
src/Controllers/  um por área (Auth, Treino, Chat, ...)
database/fitvale.sql  banco completo + dados de exemplo
Dockerfile, render.yaml, docker/
tests/         teste de fumaça (smoke.php)
```

## 1) Banco de dados na nuvem (grátis)

Recomendado: **TiDB Cloud Starter** (compatível com MySQL, plano grátis).
O Aiven aposentou o MySQL grátis e o Postgres grátis do Render expira em 30 dias.

1. Crie conta em tidbcloud.com e um cluster **Starter**.
2. Em *Connect*, copie host, porta (4000), usuário e senha. Crie o banco `fitvale` (ou use o `test` e ajuste o nome na URL).
3. Execute o arquivo `database/fitvale.sql` nesse banco (HeidiSQL > *Executar arquivo SQL*, ou o SQL Editor do TiDB).
   Atenção: o arquivo começa com `DROP TABLE` e apaga os dados existentes.
4. Monte a URL: `mysql://USUARIO:SENHA@HOST:4000/fitvale`

## 2) Subir no GitHub

Crie um repositório novo e envie **o conteúdo desta pasta** (o `.env` nunca vai, já está no `.gitignore`).

## 3) Render

**Opção A (Blueprint):** *New > Blueprint*, escolha o repositório e preencha `DATABASE_URL`.
**Opção B (manual):** *New > Web Service*, repositório, *Language: Docker*, plano *Free*, *Health Check Path*: `/api/health`.

| Variável | Valor |
|---|---|
| `APP_ENV` | `production` |
| `APP_SECRET` | texto longo aleatório (mín. 16 caracteres) |
| `DATABASE_URL` | a URL do passo 1 |
| `DB_SSL` | `true` |
| `APP_DEBUG` | (opcional) `true` só para depurar |

Depois do deploy, abra `https://SEU-SERVICO.onrender.com/api/health` (deve responder `success: true`) e copie esse link para `mobile/src/Services/apiConfig.js` (`URL_NUVEM`).

Plano grátis:
- Após 15 min sem uso o serviço "dorme"; o primeiro acesso demora cerca de 1 minuto (um ping periódico em `/api/health` evita isso).
- O disco é temporário, por isso as fotos de treino enviadas ficam **no banco** (limite de 2 MB cada).

## Rodando no seu PC

1. XAMPP com MySQL ligado; importe `database/fitvale.sql` em um banco chamado `fitvale`.
2. Copie `.env.example` para `.env` (já vem configurado para o XAMPP).
3. `php -S 0.0.0.0:8080 -t public`
4. No app: `MODO = 'local'` e `IP_LOCAL` com o IP do PC (mesmo Wi-Fi do celular).

## Logins de exemplo (senha `1234`)

| Login | Tipo | Observação |
|---|---|---|
| `vg`, `af` | aluno | `af` tem um pedido de treino aberto (para testar o instrutor) |
| `kr`, `ml` | instrutor | |
| `admin` | administração | confirma pagamentos, responde o chat "FitVale", vê feedbacks |
| `gp`, `ak` | aluno | mensalidade vencida: entram, mas o app só mostra a aba Mensalidade (com o código do dia) até o admin confirmar o pagamento |

Hash de senha nova: `php scripts/hash-password.php minhasenha`.

> **Atualizou do projeto antigo?** O esquema do banco mudou (novas tabelas e colunas). Rode o `database/fitvale.sql` de novo no banco da nuvem. Ele começa com `DROP TABLE`, então apaga os dados de teste que existirem.

## Fotos dos exercícios

O app mostra a foto do exercício quando ela existe e, senão, um ícone colorido do grupo muscular.
Basta colocar o arquivo em **`public/img/exercicios/`** com o nome do exercício (ex.: `agachamento-livre.png`). Não precisa mexer no banco nem no código. A lista com o nome exato de cada arquivo dos 38 exercícios está em `public/img/exercicios/LEIA-ME.txt` (aceita png, jpg, jpeg, webp e gif). Depois é só subir o backend de novo.

## Vídeos dos exercícios

Cada exercício tem um botão de vídeo. Sem link cadastrado, ele abre uma busca no YouTube pelo exercício (já funciona). Para colocar o vídeo que você escolheu, edite e rode o `database/videos.sql` (um `UPDATE` por exercício, com o link entre aspas) no banco da nuvem.

## Principais rotas

| Quem | Rota | O que faz |
|---|---|---|
| todos | `POST /api/auth/login` | login (devolve o token) |
| todos | `GET/POST /api/me`, `POST /api/me/senha`, `POST /api/me/foto` | perfil, senha e foto |
| todos | `GET /api/exercicios`, `GET /api/exercicios/{id}` | catálogo e detalhes (passo a passo, dicas, vídeo, foto) |
| todos | `GET /api/modelos`, `GET /api/modelos/{id}` | treinos pré-montados |
| todos | `GET /api/feedbacks/publicos` | comentários autorizados (nomes fictícios) para a tela inicial |
| todos | `GET /api/chat/conversas`, `GET/POST /api/chat/conversas/{id}/mensagens` | chat (guardado no servidor) |
| aluno, instrutor | `GET/POST /api/treinos`, `GET/POST(PUT)/DELETE /api/treinos/{id}` | criar, ver, editar e excluir treinos |
| aluno, instrutor | `POST /api/modelos/{id}/adotar` | copia um treino pronto para a conta |
| aluno | `POST /api/fichas-tecnicas`, `GET /api/fichas-tecnicas/minha` | pedir treino e acompanhar |
| aluno | `GET /api/pagamentos/status`, `POST /api/feedback` | mensalidade e avaliação |
| instrutor | `GET /api/fichas-tecnicas`, `POST /api/fichas-tecnicas/{id}/assumir` | pedidos de treino |
| instrutor | `GET /api/alunos`, `GET /api/alunos/{id}/treinos` | alunos e seus treinos |
| admin | `GET /api/admin/resumo`, `GET /api/admin/alunos` | painel e lista de mensalidades |
| admin | `POST /api/admin/pagamentos/consultar` | mostra de quem é o código informado (`codigo`) |
| admin | `POST /api/admin/pagamentos` | dá o "ok" na mensalidade do dono do código (`codigo`) |
| admin | `GET /api/admin/feedbacks`, `POST /api/admin/feedbacks/{id}/visibilidade` | moderação |
| admin | `POST /api/admin/avisos` | aviso geral para todos |

## Regras principais

- O login devolve um token JWT; o app envia `Authorization: Bearer ...` e o servidor descobre o usuário pelo token.
- **Mensalidade:** o pagamento é feito na academia (o app não mexe com dinheiro). Cada aluno vê no app dele um **código de 6 números que muda todo dia** (aba Mensalidade). Ao pagar, ele informa o código; o administrador digita o código, confere o nome que aparece e confirma. O administrador **nunca vê** o código na lista: só o aluno. O servidor calcula o código a partir de um segredo (`APP_SECRET`) e da data, então ele não fica gravado no banco e dois alunos nunca têm o mesmo código no mesmo dia. A confirmação grava o pagamento e a data. Até 30 dias = pago, 31 a 60 = pendente, mais de 60 = vencido. Aluno vencido entra no app, mas só enxerga a aba Mensalidade e o Perfil até o pagamento ser confirmado. Instrutores e admin nunca são bloqueados.
- **Pedido de treino:** o aluno responde a ficha (pode preferir um instrutor) -> `aberta`. Um instrutor assume -> `em_atendimento` (o chat com o aluno abre sozinho). Ao emitir um treino para o aluno -> `atendida`.
- **Edição de treinos:** qualquer instrutor edita qualquer treino. O aluno edita e exclui os treinos que montou; nos treinos de instrutor ele só muda o nome.
- **Chat:** aluno x instrutor e instrutor x instrutor. Cada usuário também tem o canal "FitVale" com a administração (reclamações, dúvidas e avisos gerais).
- **Feedback:** o aluno marca se autoriza mostrar o comentário. Na tela inicial ele aparece com nome fictício e o admin pode esconder.
- Respostas: `{success:true,data:...}` ou `{success:false,message,errors?}`.

## Teste

`tests/setup_sqlite.php` cria um banco de teste descartável e `tests/smoke.php` roda 108 verificações contra o servidor local:

```
php tests/setup_sqlite.php /tmp/teste.sqlite
DB_DRIVER=sqlite DB_SQLITE_PATH=/tmp/teste.sqlite APP_ENV=local APP_SECRET=teste-teste-teste-123 php -S 127.0.0.1:8099 -t public &
php tests/smoke.php http://127.0.0.1:8099
```
