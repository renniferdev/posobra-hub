# PósObra Hub — Regras do projeto

Projeto **fictício de portfólio** (empresa fictícia: Prumo Habitar Engenharia). A arquitetura completa está em `docs/Arquitetura_PosObra_Hub.md`. Leia esse arquivo antes de mudar o modelo de dados ou criar módulos.

## Stack

| Camada | Tecnologia |
|---|---|
| Web | Laravel (PHP) + Livewire + Tailwind, na pasta `web/` |
| Banco local | SQL Server, edição Developer, em Docker |
| Banco da demo online | PostgreSQL (muda só `DB_CONNECTION` no `.env`) |
| Dados e IA | Python + FastAPI (+ Pandas), na pasta `servico-python/` |
| Testes | Pest (web) e pytest (Python) |
| Infra | Docker Compose com 3 serviços: `web`, `db`, `servico-python` |

## Comandos

Todos rodam na raiz do repositório. Os serviços do Compose são `web`, `db` e `servico-python`.

```bash
# Subir tudo
docker compose up -d --build

# Ver logs / parar
docker compose logs -f web
docker compose down

# Criar o banco (só na 1ª vez; o SQL Server sobe sem o banco da aplicação)
docker compose exec db sh -c '/opt/mssql-tools18/bin/sqlcmd -C -S localhost -U sa -P "$MSSQL_SA_PASSWORD" -Q "CREATE DATABASE posobra_hub"'

# Laravel (dentro do container web)
docker compose exec web php artisan migrate --seed
docker compose exec web php artisan migrate:fresh --seed   # recria o banco com dados fictícios

# Testes (Pest). Usam o banco SEPARADO posobra_hub_teste, nunca o de desenvolvimento
docker compose exec db sh -c '/opt/mssql-tools18/bin/sqlcmd -C -S localhost -U sa -P "$MSSQL_SA_PASSWORD" -Q "CREATE DATABASE posobra_hub_teste"'   # só na 1ª vez
docker compose exec web ./vendor/bin/pest

# Formatar o código (Pint)
docker compose exec web ./vendor/bin/pint
docker compose exec servico-python pytest       # a partir da semana 4

# Verificar o serviço Python
curl http://localhost:8000/saude
```

## Padrão de código

- **Idioma:** nomes de domínio em português, sem acento (`empreendimentos`, `unidades`, `clientes`, `chamados`). Comentários e mensagens ao usuário em português. Termos técnicos do framework ficam em inglês (`controller`, `migration`, `seeder`).
- **PHP/Laravel:** PSR-12, formatado com Laravel Pint. Validação em Form Requests ou nas regras do Livewire. Regras de negócio nos models e services, nunca nas views. Acesso por perfil via Gates/Policies ou middleware, nunca com `if` solto na view.
- **Banco:** toda mudança de esquema vira migration. Nunca altere o banco à mão. Tabelas e colunas em `snake_case`, no plural em português, conforme a seção 5 da arquitetura.
- **Livewire:** um componente por tela, com busca e paginação do lado do servidor.
- **Python:** tipagem, rotas finas e lógica em funções testáveis.
- **Testes:** toda regra nova (login, perfil, SLA, validação) tem teste Pest.
- **Commits:** em português, Conventional Commits (`feat:`, `fix:`, `docs:`, `test:`, `chore:`). Só commitar quando o autor pedir.

## Regras de segurança e dados

- **Dados sempre fictícios.** Use Faker (seeders e factories). Nunca use dados reais de pessoas ou empresas, nem marcas de empresas reais. CPFs, e-mails e telefones são gerados.
- **Nunca commitar `.env`, senhas ou chaves.** Só o `.env.example`, sem segredos. Confira o `.gitignore` antes de qualquer commit.
- Senhas de demonstração são fictícias e documentadas só no README. Em produção seriam outras.
- O SQL Server só aceita senha forte para o `sa`. Ela vem do `.env`, nunca escrita no `docker-compose.yml`.

## Como trabalhar

- O autor é júnior e vai explicar o projeto em entrevistas. Explique o que cada arquivo faz e por quê.
- Uma etapa por vez, validando antes de seguir. Não instale pacotes além dos necessários.
