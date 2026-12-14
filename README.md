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

`vg` e `af` (alunos), `kr` e `ml` (instrutores), `gp` e `ak` (alunos com mensalidade vencida: login bloqueado).
Hash de senha nova: `php scripts/hash-password.php minhasenha`.

## Regras principais

- O login devolve um token JWT; o app envia `Authorization: Bearer ...` e o servidor descobre o usuário pelo token.
- Pagamento: até 30 dias = pago, 31 a 60 = pendente, mais de 60 = vencido (aluno vencido não entra). Instrutores nunca são bloqueados.
- Respostas: `{success:true,data:...}` ou `{success:false,message,errors?}`.

## Teste

`tests/setup_sqlite.php` cria um banco de teste descartável e `tests/smoke.php` roda 42 verificações contra o servidor local.
