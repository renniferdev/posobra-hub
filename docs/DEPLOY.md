# Publicar a demo online (grátis)

Passo a passo para colocar o PósObra Hub no ar usando só planos gratuitos:

| Peça | Onde roda | Para quê |
|---|---|---|
| Banco PostgreSQL | **Neon** | Guarda os dados fictícios |
| Sistema (Laravel) | **Render**, serviço web em Docker | O site que o recrutador abre |
| Serviço Python (FastAPI) | **Render**, serviço web em Docker | Sugere categoria e prioridade do chamado |

> Todos os dados são **fictícios** (Faker). Esta demo nunca deve receber dados reais.
> Os nomes de botões e menus do Neon e do Render podem mudar com o tempo; se algo não bater, procure o item equivalente.

## Como as peças se encaixam

```
Navegador ──https──▶ Render: posobra-hub (Laravel + Apache) ──SSL──▶ Neon: PostgreSQL
                              │
                              └──http, tempo limite de 2 s──▶ Render: posobra-python (FastAPI)
                                   (se o Python estiver dormindo ou fora, o Laravel usa o classificador em PHP)
```

O arquivo [render.yaml](../render.yaml) na raiz do repositório descreve os dois serviços do Render. Ele **não contém segredos**: as variáveis marcadas com `sync: false` você digita no painel.

---

## Antes de começar

- O código precisa estar no GitHub (`main`), com estes arquivos já enviados: `render.yaml`, `web/Dockerfile.prod`, `web/docker/entrypoint.prod.sh`, `web/docker/php.prod.ini` e `servico-python/Dockerfile.prod`.
- Contas gratuitas em [neon.tech](https://neon.tech) e [render.com](https://render.com) (dá para entrar com o GitHub).
- Docker Desktop ligado, para gerar a `APP_KEY`.

---

## Passo 1: gerar a APP_KEY

A `APP_KEY` é a chave que o Laravel usa para criptografar sessões e cookies. Gere uma **só para a demo** (não reaproveite a do seu `.env` local).

Com o projeto rodando no Docker (`docker compose up -d`), no PowerShell, na raiz do repositório:

```powershell
docker compose exec web php artisan key:generate --show
```

Sai uma linha parecida com `base64:AbCdEf...=`. Copie e guarde: você vai colar no Render (passo 3). Esse comando **só mostra** a chave, não altera seu `.env`.

---

## Passo 2: criar o banco no Neon

1. Entre em [console.neon.tech](https://console.neon.tech) e clique em **Create project** (ou **New project**).
2. **Name:** `posobra-hub`. **Postgres version:** a mais recente oferecida.
3. **Region:** escolha uma perto da região do Render. O Render grátis usa **Oregon (EUA)** por padrão, então escolha **AWS US West 2 (Oregon)**. Região perto = menos latência.
4. Clique em **Create**.
5. Na tela do projeto, clique em **Connect**. Em *Connection string*:
   - **desligue** a opção *Connection pooling* (queremos a conexão direta; o `migrate` do Laravel funciona melhor assim);
   - escolha o banco `neondb` e o usuário padrão;
   - copie a string. O formato é:

   ```
   postgresql://USUARIO:SENHA@HOST.neon.tech/neondb?sslmode=require
   ```

6. Se a string tiver `&channel_binding=require` no final, **apague** esse trecho. Fica só `?sslmode=require`.

Essa string é um **segredo** (tem a senha do banco). Não cole em arquivos do repositório, em issues, nem em prints.

> O Neon exige SSL. O `sslmode=require` na string e a variável `DB_SSLMODE=require` (já definida no `render.yaml`) cuidam disso.

---

## Passo 3: criar os serviços no Render (Blueprint)

1. Envie o código para o GitHub (`git push`).
2. No [dashboard do Render](https://dashboard.render.com), clique em **New +** e depois em **Blueprint**.
3. Conecte sua conta do GitHub (se pedir) e escolha o repositório `posobra-hub`. Branch: `main`.
4. O Render lê o `render.yaml` e mostra os dois serviços: `posobra-hub` e `posobra-python`, ambos no plano **Free**.
5. Ele vai pedir os valores das variáveis `sync: false`. Preencha:

| Variável | Serviço | O que colocar | Exemplo (fictício) |
|---|---|---|---|
| `APP_KEY` | posobra-hub | A chave do passo 1 | `base64:AbCdEf1234...=` |
| `DB_URL` | posobra-hub | A string do Neon (passo 2) | `postgresql://usuario:senha@ep-exemplo-123.us-west-2.aws.neon.tech/neondb?sslmode=require` |
| `APP_URL` | posobra-hub | O endereço público do sistema, com `https://` e sem barra no final | `https://posobra-hub.onrender.com` |
| `SERVICO_PYTHON_URL` | posobra-hub | O endereço público do serviço Python | `https://posobra-python.onrender.com` |

6. Clique em **Apply** (ou **Create**). O Render começa a construir as duas imagens. O primeiro build leva alguns minutos.

**Sobre `APP_URL` e `SERVICO_PYTHON_URL`:** os endereços só são conhecidos depois que o Render cria os serviços. Se os nomes `posobra-hub` e `posobra-python` estiverem livres, os endereços serão os do exemplo. Se o Render acrescentar um sufixo (por exemplo `posobra-hub-x1y2.onrender.com`), abra o serviço, vá em **Environment**, corrija o valor e salve: o Render reinicia sozinho.

### O que acontece quando o sistema sobe

O script `web/docker/entrypoint.prod.sh` roda a cada início do container:

1. confere se a `APP_KEY` existe (se não, para com uma mensagem clara no log);
2. roda `php artisan migrate --force` (cria ou atualiza as tabelas);
3. **só se o banco estiver vazio** (e `DEMO_MODE=true`), roda o seeder com os dados fictícios e os 3 usuários de demonstração;
4. gera os caches de produção e sobe o Apache na porta que o Render enviou em `PORT`.

Se o banco já tem dados, nada é apagado nem duplicado, então reiniciar ou fazer novo deploy é seguro.

---

## Passo 4: conferir

Quando os dois serviços mostrarem **Live** (verde):

1. Abra `https://posobra-python.onrender.com/saude`. Deve aparecer `{"status":"ok"}`.
2. Abra `https://posobra-hub.onrender.com`. Deve aparecer a tela de login com a faixa amarela **"Ambiente de demonstração com dados fictícios"**.
3. Clique em um dos botões de usuário de demonstração e entre. Os usuários são `gestor@demo.test`, `atendente@demo.test` e `tecnico@demo.test` (senha `demo1234`, documentada no README).
4. Em **Novo chamado**, digite uma descrição (por exemplo, "vazamento na torneira da cozinha"). A sugestão de categoria e prioridade deve aparecer.

---

## Variáveis de ambiente (referência)

As que têm valor fixo já estão no `render.yaml`. A tabela mostra o nome, para que serve e um exemplo. **Nunca** coloque valores reais em arquivos do repositório.

| Variável | Para que serve | Exemplo |
|---|---|---|
| `APP_KEY` | Chave de criptografia (segredo) | `base64:...` |
| `APP_ENV` | Ambiente | `production` |
| `APP_DEBUG` | Mostra erros detalhados. **Sempre `false`** em produção | `false` |
| `APP_URL` | Endereço público; se começar com `https://`, todos os links saem em https | `https://posobra-hub.onrender.com` |
| `DB_CONNECTION` | Tipo de banco | `pgsql` |
| `DB_URL` | String de conexão do Neon (segredo). Substitui `DB_HOST`, `DB_USERNAME` etc. | `postgresql://usuario:senha@host/neondb?sslmode=require` |
| `DB_SSLMODE` | Modo SSL do PostgreSQL. O Neon exige | `require` |
| `SESSION_DRIVER` | Onde ficam as sessões | `database` |
| `SESSION_SECURE_COOKIE` | Cookies só viajam por https | `true` |
| `TRUSTED_PROXIES` | Quais proxies o Laravel aceita (o padrão `*` serve para o Render) | `*` |
| `LOG_CHANNEL` | Para onde vão os logs. `stderr` aparece na aba Logs do Render | `stderr` |
| `DEMO_MODE` | Liga o modo demo (faixa, usuários protegidos, limites) | `true` |
| `DEMO_LIMITE_USUARIOS` | Quantos usuários podem ser criados pela tela | `20` |
| `DEMO_LIMITE_REQUISICOES` | Rate limit por IP (requisições por minuto) nas ações do sistema | `120` |
| `DEMO_LIMITE_LOGINS_IP` | Tentativas de login por IP em 10 minutos | `20` |
| `CLASSIFICADOR` | `python` chama o serviço Python (com plano B em PHP); `palavras` usa só o PHP | `python` |
| `SERVICO_PYTHON_URL` | Endereço do serviço Python | `https://posobra-python.onrender.com` |
| `SERVICO_PYTHON_TIMEOUT` | Tempo limite, em segundos, da chamada ao Python | `2` |

---

## Ver os logs

1. No dashboard do Render, clique no serviço (`posobra-hub` ou `posobra-python`).
2. Abra a aba **Logs**.
   - Durante o deploy aparecem as mensagens do build e as linhas `[entrypoint]` (migrations, seed, porta).
   - Depois aparecem as requisições do Apache e os erros do Laravel (`LOG_CHANNEL=stderr`).
3. No Neon, a aba **Monitoring** mostra conexões e uso do banco.

**Problemas comuns**

| Sintoma nos logs | Causa provável | O que fazer |
|---|---|---|
| `ERRO: a variável APP_KEY não está definida` | Esqueceu a `APP_KEY` | Adicione em **Environment** e salve |
| `banco indisponível (tentativa N de 10)` | `DB_URL` errada, ou o Neon ainda acordando | Confira a string; as tentativas continuam sozinhas por cerca de 1 minuto |
| `could not translate host name` / `SSL` | `DB_URL` copiada incompleta ou sem `sslmode=require` | Copie de novo do Neon |
| Links em `http://` ou botões que não funcionam | `APP_URL` sem `https://` | Corrija `APP_URL` |
| Sugestão de categoria sem o Python | Serviço Python dormindo ou `SERVICO_PYTHON_URL` errada | Normal: o sistema usa o PHP como plano B. Confira a URL se quiser o Python sempre |

---

## Resetar a demo (quando ficar bagunçada)

O plano gratuito do Render **não tem terminal (Shell)**. Há dois caminhos.

### Opção A: pelo seu computador (comando `demo:resetar`)

O comando recria todas as tabelas e os dados fictícios. Ele **se recusa a rodar** se `DEMO_MODE` não estiver `true`. No PowerShell, na raiz do repositório, com o Docker ligado:

```powershell
# Cole a string do Neon só na sua sessão do PowerShell (não vai para arquivo nenhum)
$env:NEON_URL = Read-Host "Cole a string de conexao do Neon"

docker compose exec -e DB_CONNECTION=pgsql -e DB_URL=$env:NEON_URL -e DB_SSLMODE=require -e DEMO_MODE=true web php artisan demo:resetar

Remove-Item Env:NEON_URL
```

Confira que a string é a do **banco da demo**: o comando apaga tudo nele.

### Opção B: só clicando

1. No Neon, abra **SQL Editor**, escolha o banco da demo e rode:

   ```sql
   DROP SCHEMA public CASCADE;
   CREATE SCHEMA public;
   ```

2. No Render, abra o serviço `posobra-hub` e clique em **Manual Deploy > Restart service** (ou *Deploy latest commit*). Ao iniciar, o banco está vazio e o script de entrada recria as tabelas e os dados fictícios.

---

## O plano gratuito dorme

- O serviço do Render **dorme depois de cerca de 15 minutos sem acesso**. O primeiro acesso depois disso demora de **30 segundos a 1 minuto** para acordar. Isso vale para o Laravel e para o Python.
- O banco do Neon grátis também "suspende" depois de alguns minutos parado e acorda no primeiro acesso (um ou dois segundos a mais).
- Antes de mandar o link para um recrutador, abra o site uma vez para acordar tudo.
- Se o Python estiver dormindo, a sugestão de categoria **continua funcionando**: o Laravel espera no máximo 2 segundos e usa o classificador em PHP.
- As cotas gratuitas mudam com o tempo. Confira os limites atuais em render.com/pricing e neon.tech/pricing.

---

## Testar as imagens de produção no seu computador

Antes de publicar, dá para subir as duas imagens de produção com um PostgreSQL descartável (simula o Neon). Não usa o Render nem o Neon.

```powershell
# Gera uma APP_KEY de teste só para esta sessão
$env:APP_KEY = (docker compose exec web php artisan key:generate --show)

docker compose -f docker-compose.prod-teste.yml up --build
```

Abra `http://localhost:8081`. O Python fica em `http://localhost:8001/saude`. Para apagar tudo no fim:

```powershell
docker compose -f docker-compose.prod-teste.yml down -v
Remove-Item Env:APP_KEY
```

Para rodar a suíte Pest contra PostgreSQL, com o banco de teste e o container do `pg` no ar:

```powershell
docker compose -f docker-compose.prod-teste.yml up -d pg
docker compose -f docker-compose.prod-teste.yml exec pg psql -U postgres -c "CREATE DATABASE posobra_hub_teste"
docker compose exec -e DB_CONNECTION=pgsql -e DB_HOST=host.docker.internal -e DB_PORT=5433 -e DB_USERNAME=postgres -e DB_PASSWORD= -e DB_SSLMODE=disable web ./vendor/bin/pest
```

---

## Segurança: checklist

- [ ] Nenhum arquivo `.env` no Git: `git ls-files | Select-String '(^|/)\.env$'` não pode imprimir nada.
- [ ] `APP_KEY` e `DB_URL` só no painel do Render, nunca no repositório.
- [ ] `APP_DEBUG=false` e `APP_ENV=production`.
- [ ] `DEMO_MODE=true` **somente** nesta demo com dados fictícios. Num ambiente com dados reais, deixe `false` (os atalhos de login com senha conhecida desaparecem).
- [ ] O repositório e a demo não contêm dados reais de pessoas ou empresas.
