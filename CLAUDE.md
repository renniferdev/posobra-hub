# PósObra Hub — Regras do projeto

Projeto **fictício de portfólio** (empresa fictícia: Prumo Habitar Engenharia). A arquitetura completa está em `docs/ARQUITETURA.md`. Leia esse arquivo antes de mudar o modelo de dados ou criar módulos.

## Stack

| Camada | Tecnologia |
|---|---|
| Web | Laravel 13 (PHP 8.3) + Livewire 4 + Tailwind 4 + Chart.js, na pasta `web/` |
| Banco local | SQL Server, edição Developer, em Docker |
| Banco da demo online | PostgreSQL (muda só `DB_CONNECTION` no `.env`) |
| Dados e IA | Python + FastAPI (+ Pandas), na pasta `servico-python/` |
| Testes | Pest (web) e pytest (Python) |
| Infra | Docker Compose com 3 serviços: `web`, `db`, `servico-python` |

## Comandos

Todos rodam na raiz do repositório. Os serviços do Compose são `web`, `db` e `servico-python`.

```bash
# Subir tudo (na 1ª vez o container web roda "composer install" sozinho; leva alguns minutos)
docker compose up -d --build

# Ver logs / parar
docker compose logs -f web
docker compose down

# Criar o banco (só na 1ª vez; o SQL Server sobe sem o banco da aplicação)
docker compose exec db sh -c '/opt/mssql-tools18/bin/sqlcmd -C -S localhost -U sa -P "$MSSQL_SA_PASSWORD" -Q "CREATE DATABASE posobra_hub"'

# Banco de dados fictícios (apaga tudo e recria: ~300 chamados, 150 clientes, 200 unidades...)
docker compose exec web php artisan migrate:fresh --seed

# CSS e JavaScript (Tailwind + Chart.js). Rode depois de mudar classes ou JS
docker compose exec web npm install      # só na 1ª vez
docker compose exec web npm run build

# Testes (Pest). Usam o banco SEPARADO posobra_hub_teste, nunca o de desenvolvimento
docker compose exec db sh -c '/opt/mssql-tools18/bin/sqlcmd -C -S localhost -U sa -P "$MSSQL_SA_PASSWORD" -Q "CREATE DATABASE posobra_hub_teste"'   # só na 1ª vez
docker compose exec web ./vendor/bin/pest

# Formatar o código (Pint)
docker compose exec web ./vendor/bin/pint

# Serviço Python (testes a partir da semana 4)
curl http://localhost:8000/saude
docker compose exec servico-python pytest
```

Endereços: sistema em `http://localhost:8080`, serviço Python em `http://localhost:8000`.
Usuários de demonstração (`DEMO_MODE=true`): `gestor@demo.test`, `atendente@demo.test`, `tecnico@demo.test` (equipe Horizonte), senha `demo1234`.

## Organização do código (`web/app/`)

- `Enums/`: `Perfil`, `StatusChamado`, `PrioridadeChamado`, `SlaSituacao` (rótulos e cores ficam no enum).
- `Models/`: Eloquent. O nome da tabela é sempre definido em `$table` (português). Chaves estrangeiras têm cast `integer` (o driver do SQL Server devolve números como texto).
- `Services/Sla/CalculadoraSla`: prazo = horas da categoria × multiplicador da prioridade (urgente 0,5; alta 0,75; média 1; baixa 1,5), em horas corridas. "Vencendo" = faltam 24 h ou menos.
- `Services/Chamados/ChamadoService`: abrir, mudar status, atribuir equipe, registrar observação (sempre grava no histórico, em transação).
- `Services/Classificacao/`: `ClassificadorDeChamados` (interface) e `ClassificadorPorPalavrasChave` (v1). Para usar o serviço Python, criar outra implementação e trocar o `bind` no `AppServiceProvider`.
- `Services/Painel/Indicadores`: todas as consultas do painel (agrupamentos no banco, SQL padrão). `FiltroPainel` valida período e empreendimento (vindos da URL) e calcula o período anterior; `Comparacao` define seta, cor e divisão por zero dos cartões (para cada indicador está escrito se subir é bom ou ruim). Tempo entre datas usa expressão por driver (SQL Server e PostgreSQL). Os filtros da lista de Chamados e do painel ficam no escopo `Chamado::filtrar()`: não duplique essa lógica.
- `Policies/`: `ChamadoPolicy`, `ClientePolicy`, `EmpreendimentoPolicy`, `UnidadePolicy`. Cadastros nunca são apagados: usam a coluna `ativo` (desativar/reativar). CPF e telefone ficam só com dígitos no banco. `Rules/Cpf` valida o CPF.
- `Services/Usuarios/UsuarioService`: criar, editar, redefinir senha, desativar e reativar usuários (regras de segurança e auditoria na mesma transação). `UserPolicy` restringe ao gestor. Senha: `Support/RegrasDeSenha` (mínimo 8, letras e números); telas de senha usam `<x-ui.senha>` (com olho).
- Modo demo: `DEMO_MODE` (o antigo `APP_DEMO` ainda vale) + `config/demo.php` (usuários protegidos, limite de criação, rate limit por IP em `/livewire/update` e no login); faixa de aviso no layout; `php artisan demo:resetar`.
- Produção (demo online): `web/Dockerfile.prod` + `docker/entrypoint.prod.sh` (roda `banco:preparar`: migrate e, com banco vazio e DEMO_MODE, o seed), `servico-python/Dockerfile.prod`, `render.yaml`, `docs/DEPLOY.md`. Banco de produção: PostgreSQL (Neon, `DB_URL` + `DB_SSLMODE=require`). `CLASSIFICADOR=python` usa `ClassificadorHttp` (timeout curto) com plano B no `ClassificadorPorPalavrasChave`. O seed sempre usa o classificador PHP.
- `Policies/ChamadoPolicy` e escopo `Chamado::visiveisPara($usuario)`: regras por perfil. O técnico só vê chamados da sua equipe.
- `Livewire/`: uma classe por tela, com a view em `resources/views/livewire/`. Componentes visuais reutilizáveis em `resources/views/components/ui/`.

## Padrão de código

- **Idioma:** nomes de domínio em português, sem acento (`empreendimentos`, `unidades`, `clientes`, `chamados`). Comentários e mensagens ao usuário em português. Termos técnicos do framework ficam em inglês (`controller`, `migration`, `seeder`).
- **PHP/Laravel:** PSR-12, formatado com Laravel Pint. Validação nas regras do Livewire. Regras de negócio nos models e services, nunca nas views. Acesso por perfil via Policies ou middleware `perfil:`, nunca com `if` solto na view.
- **Banco:** toda mudança de esquema vira migration. Nunca altere o banco à mão. Tabelas e colunas em `snake_case`, no plural em português, conforme a seção 5 da arquitetura. No SQL Server não existe `ON DELETE RESTRICT` (use o padrão, `NO ACTION`).
- **Livewire:** um componente por tela, com busca, filtros e paginação do lado do servidor. Avisos de sucesso (`x-ui.alerta`) ficam dentro do componente.
- **Python:** tipagem, rotas finas e lógica em funções testáveis.
- **Testes:** toda regra nova (login, perfil, SLA, validação) tem teste Pest. `tests/TestCase.php` força o banco `posobra_hub_teste` e se recusa a rodar em outro: não remova essa trava.
- **Commits:** em português, Conventional Commits. **Nunca commitar nem dar push**: ao fim de cada etapa, entregar os comandos `git add`/`git commit` em blocos PowerShell para o autor rodar.

## Regras de segurança e dados

- **Dados sempre fictícios.** Use Faker (seeders e factories). Nunca use dados reais de pessoas ou empresas, nem marcas de empresas reais. CPFs, e-mails e telefones são gerados.
- **Nunca commitar `.env`, senhas ou chaves.** Só o `.env.example`, sem segredos. Confira o `.gitignore` antes de qualquer commit.
- Senhas de demonstração são fictícias e documentadas só no README. Em produção seriam outras. `DEMO_MODE` deve ficar `false` em ambiente com dados reais.
- O SQL Server só aceita senha forte para o `sa`. Ela vem do `.env`, nunca escrita no `docker-compose.yml`.
- `DB_TRUST_SERVER_CERTIFICATE=true` é só para desenvolvimento local (certificado autoassinado do container).

## Como trabalhar

- O autor é júnior e vai explicar o projeto em entrevistas. Explique o que cada arquivo faz e por quê.
- Valide de verdade (testes, requisições, prints) antes de dizer que algo funciona. Não instale pacotes além dos necessários.
