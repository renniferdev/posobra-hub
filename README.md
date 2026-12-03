# PósObra Hub

**Central de assistência técnica e vistorias pós-entrega, com SLA, painel gerencial e classificação automática de chamados.**

> **Projeto fictício de portfólio.** A empresa (Prumo Habitar Engenharia), os clientes, os empreendimentos e todos os dados são inventados (gerados com Faker). O cenário foi inspirado em construtoras de grande porte, sem nenhuma ligação com empresa real.
>
> **Autor:** Rennifer Amilton Teixeira · [GitHub](https://github.com/renniferdev) · [LinkedIn](https://linkedin.com/in/rennifer-amilton-teixeira-08983219a)

![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Livewire 4](https://img.shields.io/badge/Livewire-4-FB70A9)
![Tailwind 4](https://img.shields.io/badge/Tailwind-4-06B6D4?logo=tailwindcss&logoColor=white)
![SQL Server](https://img.shields.io/badge/SQL%20Server-2022-CC2927?logo=microsoftsqlserver&logoColor=white)
![Python / FastAPI](https://img.shields.io/badge/Python-FastAPI-009688?logo=fastapi&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Pest](https://img.shields.io/badge/Pest-215%20testes-F28D1A)

## Demo

**[LINK DA DEMO: em breve]**

| Perfil | E-mail | Senha |
|---|---|---|
| Gestor | `gestor@demo.test` | `demo1234` |
| Atendente | `atendente@demo.test` | `demo1234` |
| Técnico (Equipe Horizonte) | `tecnico@demo.test` | `demo1234` |

São contas de demonstração com dados fictícios. Na tela de login há botões que preenchem o formulário.

> No plano gratuito de hospedagem, o primeiro acesso pode levar cerca de 1 minuto para o sistema acordar.

Sem a demo online ainda? Rode localmente em poucos comandos: veja [Como rodar localmente](#como-rodar-localmente-no-windows).

## Prints

| | |
|---|---|
| ![Painel gerencial](docs/img/painel.png)<br>**Painel:** indicadores, gráficos e chamados vencendo em 24 h. | ![Lista de chamados](docs/img/lista-chamados.png)<br>**Lista de chamados:** busca, filtros e SLA por linha. |
| ![Novo chamado](docs/img/novo-chamado.png)<br>**Novo chamado:** sugestão automática de categoria e prioridade, com prazo calculado. | ![Detalhe do chamado](docs/img/detalhe-chamado.png)<br>**Detalhe:** histórico, mudança de status, equipe e vistorias. |
| ![Login](docs/img/login.png)<br>**Login** com acesso de demonstração. | |

## O problema e a solução

Depois da entrega das obras, milhares de solicitações chegam por canais diferentes e vivem em planilhas. Chamados urgentes (infiltração, vazamento, curto-circuito) esperam na mesma fila dos simples. Os prazos de atendimento são controlados à mão e ninguém enxerga rápido quais empreendimentos repetem defeitos.

O PósObra Hub centraliza os chamados em um só lugar. Cada chamado ganha um prazo (SLA) calculado pela categoria e pela urgência. O texto do cliente gera uma sugestão de categoria e prioridade. O gestor acompanha o que está vencido ou vencendo em um painel, e cada técnico enxerga só os chamados da sua equipe.

## O que o sistema faz

**Gestor**
- Painel com chamados abertos, vencidos, concluídos nos últimos 30 dias e tempo médio de atendimento.
- Gráficos por status, semana, categoria e empreendimento, e lista dos chamados que vencem nas próximas 24 h.
- Vê, filtra e atualiza todos os chamados.
- Cadastra, edita e desativa empreendimentos, unidades (com o cliente dono de cada uma) e clientes.

**Atendente**
- Abre chamados escolhendo o empreendimento e a unidade, com sugestão automática de categoria e prioridade.
- Acompanha todos os chamados, muda o status e a prioridade, registra observações e atribui a equipe.
- Cadastra e edita clientes. Consulta empreendimentos e unidades, sem alterar. Não desativa nada.

**Técnico**
- Vê só os chamados da própria equipe (lista, painel e detalhe).
- Atualiza o status e a prioridade e registra observações do atendimento. Não abre chamados nem atribui equipe.

## Roteiro de teste de 3 minutos

1. Abra o sistema e entre como **gestor** (`gestor@demo.test`). Veja o painel: indicadores, gráficos e a lista "vencendo em 24 h".
2. Vá em **Chamados**, marque "Somente vencidos no SLA" e combine com a prioridade "Urgente".
3. Saia e entre como **atendente** (`atendente@demo.test`). Clique em **Novo chamado**, escolha um empreendimento e uma unidade e digite `vazamento na pia`. Veja a sugestão (Hidráulica, Urgente) e o prazo calculado. Abra o chamado.
4. No detalhe, mude o status para "Em atendimento", escreva uma observação e salve. O histórico registra a ação.
5. Ainda no detalhe, mude a **prioridade**: a tela mostra o prazo antigo e o novo antes de salvar e exige uma observação. Depois de salvar, o histórico mostra "Prioridade alterada: ... → ..." com a observação em destaque.
6. Volte a entrar como gestor, abra **Clientes** e cadastre um cliente: o CPF e o telefone ganham máscara enquanto você digita, e um CPF inválido é recusado. Desative o cliente (a tela pede confirmação), marque "Mostrar desativados" e reative. Em **Empreendimentos**, abra um empreendimento e cadastre uma unidade, escolhendo o cliente dono.
7. Saia e entre como **técnico** (`tecnico@demo.test`). A lista mostra só a Equipe Horizonte. Tente acessar `/clientes`: o sistema responde **403**.

O roteiro completo, com o resultado esperado em cada passo, está em [docs/ROTEIRO_DE_TESTE.md](docs/ROTEIRO_DE_TESTE.md).

## Destaques técnicos

- **SLA com multiplicador por prioridade:** prazo = horas da categoria × fator (urgente 0,5; alta 0,75; média 1; baixa 1,5), arredondado para cima. Fica na classe `CalculadoraSla`, que também classifica cada chamado em no prazo, vencendo, vencido ou concluído (no prazo ou com atraso).
- **Mudança de prioridade com recálculo do SLA:** o prazo é refeito a partir da data de abertura pela mesma `CalculadoraSla`. A observação é obrigatória, e a mudança vai para o histórico com o prazo antigo e o novo. Chamado concluído ou cancelado bloqueia a alteração (regra na Policy, validada no servidor), exceto quando o gestor reabre o chamado na mesma ação.
- **Cadastros com desativação, sem exclusão:** empreendimentos, unidades e clientes têm a coluna `ativo`. Desativar tira o item das listas padrão (há o filtro "Mostrar desativados") e das opções de novo chamado, mas os chamados antigos continuam ligados a ele. A abertura de chamado também recusa, no servidor, uma unidade desativada.
- **Validação de dados brasileiros:** a regra `App\Rules\Cpf` confere os dígitos verificadores, o CPF e o e-mail são únicos (mesmo com máscara diferente), o telefone exige DDD e a UF é validada contra as 27 siglas. CPF e telefone ficam no banco só com dígitos, e a máscara é só de exibição.
- **Controle de acesso por perfil:** `ChamadoPolicy` define quem vê, abre, atualiza e atribui equipe. O escopo `Chamado::visiveisPara($usuario)` filtra as consultas, então o técnico nunca recebe dados de outra equipe (nem na lista, nem na busca, nem no painel). Rotas de cadastros usam o middleware `perfil:`.
- **Classificador atrás de uma interface:** `ClassificadorDeChamados` tem hoje uma implementação por palavras-chave. Trocar por um serviço de IA (o esqueleto FastAPI já está no Compose) é mudar uma linha no `AppServiceProvider`.
- **Painel agregado no banco:** contagens e `GROUP BY` com `JOIN` rodam no SQL, sem carregar centenas de linhas no PHP. As consultas usam SQL padrão.
- **N+1 evitado:** a lista carrega unidade, empreendimento, cliente, categoria e equipe com eager loading (`with`).
- **Regras em services, não nas telas:** `ChamadoService` abre o chamado, muda o status, atribui equipe e registra observação, sempre gravando o histórico dentro de uma transação.
- **215 testes Pest** cobrindo SLA, acesso por perfil (incluindo 403), abertura de chamado, mudança de prioridade, cadastros (CPF, e-mail, desativação), painel, classificador, login e logout.
- **Banco de teste isolado por código:** `tests/TestCase.php` força o banco `posobra_hub_teste` e se recusa a rodar em outro. Isso evita apagar o banco de desenvolvimento por acidente.
- **Docker Compose** com três serviços (`web`, `db`, `servico-python`) e login feito à mão com Livewire, sem pacote de autenticação pronto.

## Arquitetura

```
 [Gestor / Atendente / Técnico]
              │ navegador
              ▼
┌─────────────────────────────────────┐
│ web: Laravel 13 + Livewire 4        │
│  · Login e perfis (Policy)          │
│  · Chamados, SLA, painel            │──┐ interface ClassificadorDeChamados
│  · Classificador por palavras-chave │  │ (troca futura pelo serviço Python)
└───────────────┬─────────────────────┘  ▼
                │ SQL            ┌──────────────────────────┐
                ▼                │ servico-python (FastAPI) │
        ┌───────────────┐        │  hoje: só GET /saude     │
        │ db: SQL Server│        └──────────────────────────┘
        │ 2022 (Docker) │
        └───────────────┘
```

| Camada | Tecnologia | Responsabilidade |
|---|---|---|
| Web | Laravel 13 (PHP 8.3) | Rotas, models, services, policies, validação |
| Interface | Livewire 4, Tailwind 4, Chart.js | Telas reativas, busca e filtros no servidor, gráficos |
| Banco | SQL Server 2022 (Docker) | Dados transacionais, via migrations |
| Dados e IA | Python + FastAPI | Esqueleto com rota de saúde; importação e classificação planejadas |
| Testes | Pest 4 | Testes de feature e unitários |
| Infra | Docker Compose | `web`, `db`, `servico-python` |

Detalhes em [docs/ARQUITETURA.md](docs/ARQUITETURA.md).

## Como rodar localmente no Windows

**Pré-requisito:** [Docker Desktop](https://www.docker.com/products/docker-desktop/) em execução. Use o PowerShell na pasta do projeto.

```powershell
# 1. Crie o .env da raiz e defina a senha do SQL Server (SA) no arquivo
Copy-Item .env.example .env
notepad .env   # troque MSSQL_SA_PASSWORD (mínimo 8 caracteres, com maiúscula, minúscula, número e símbolo)

# 2. Suba os containers (na 1ª vez, o web roda composer install sozinho e leva alguns minutos)
docker compose up -d --build

# 3. Crie os bancos de desenvolvimento e de teste (só na 1ª vez)
docker compose exec db sh -c '/opt/mssql-tools18/bin/sqlcmd -C -S localhost -U sa -P "$MSSQL_SA_PASSWORD" -Q "CREATE DATABASE posobra_hub"'
docker compose exec db sh -c '/opt/mssql-tools18/bin/sqlcmd -C -S localhost -U sa -P "$MSSQL_SA_PASSWORD" -Q "CREATE DATABASE posobra_hub_teste"'

# 4. Prepare o app do Laravel (só na 1ª vez)
Copy-Item web\.env.example web\.env
docker compose exec web php artisan key:generate
docker compose exec web npm install
docker compose exec web npm run build

# 5. Crie as tabelas e os dados fictícios (~300 chamados)
docker compose exec web php artisan migrate:fresh --seed
```

Abra **http://localhost:8080** e entre com um dos usuários da tabela de demonstração. O serviço Python responde em `http://localhost:8000/saude`.

**Testes:**

```powershell
docker compose exec web ./vendor/bin/pest
```

Os testes usam o banco `posobra_hub_teste`. Para formatar o código: `docker compose exec web ./vendor/bin/pint`.

## Estrutura de pastas

```
posobra-hub/
├── docker-compose.yml
├── docs/                   arquitetura, roteiro de teste, prints
├── servico-python/         FastAPI (esqueleto)
└── web/                    Laravel + Livewire
    ├── app/
    │   ├── Enums/          Perfil, StatusChamado, PrioridadeChamado, SlaSituacao
    │   ├── Models/         Eloquent
    │   ├── Policies/       ChamadoPolicy
    │   ├── Services/       Sla, Chamados, Classificacao, Painel
    │   └── Livewire/       uma classe por tela
    ├── database/           migrations, factories, seeders
    ├── resources/views/    telas e componentes (components/ui)
    └── tests/              Feature e Unit (Pest)
```

## Decisões de projeto

- **SLA em horas corridas:** o prazo vem da categoria e é ajustado pela prioridade. "Vencendo" significa faltar 24 h ou menos. Simples de explicar e de testar; horário comercial ficaria para uma evolução.
- **Tabela `users` do Laravel:** em vez de uma tabela própria de usuários, usei a padrão do framework, com a coluna `perfil` (enum) e `equipe_id`.
- **Login feito à mão:** escrevi o login com Livewire e `Auth::attempt` para entender o fluxo (sessão, CSRF, logout), sem Breeze ou Jetstream.
- **`DB_TRUST_SERVER_CERTIFICATE=true` só em desenvolvimento:** o container do SQL Server usa certificado autoassinado, e o driver ODBC 18 exige criptografia. Em produção, o certificado seria válido.
- **SQL Server local, PostgreSQL planejado para a demo:** o SQL Server não cabe em planos gratuitos. As consultas usam SQL padrão para facilitar a troca. A imagem Docker ainda não inclui o driver do PostgreSQL, e isso entra na etapa de publicação.
- **Classificação por regras primeiro:** palavras-chave são gratuitas e previsíveis. A interface permite trocar por IA depois sem mexer nas telas.

## Roadmap

- [x] Docker Compose com web, SQL Server e serviço Python
- [x] Login com perfis (gestor, atendente, técnico) e 403 por perfil
- [x] Cadastros fictícios (Faker): empreendimentos, unidades, clientes e equipes
- [x] Cadastro completo (criar, editar, desativar) de empreendimentos, unidades e clientes, com permissões por perfil
- [x] Chamados: lista com filtros e paginação, abertura, detalhe e histórico
- [x] SLA por categoria e prioridade, com chamados vencidos e vencendo
- [x] Painel gerencial com indicadores e gráficos
- [x] Sugestão de categoria e prioridade por palavras-chave
- [x] 215 testes Pest
- [ ] Agenda de vistorias (as vistorias já existem no banco e aparecem no detalhe; falta a tela de agendamento)
- [ ] Serviço Python: classificação e importação de planilhas, com testes pytest
- [ ] Integração do Laravel com o serviço Python
- [ ] GitHub Actions rodando os testes a cada push
- [ ] Publicação da demo online (PostgreSQL) — ver [docs/DEPLOY.md](docs/DEPLOY.md)

## Sobre o autor

Sou Rennifer Amilton Teixeira, desenvolvedor em início de carreira com base em Node/TypeScript, Python e SQL. Construí este projeto para praticar Laravel, Livewire e SQL Server em um cenário de negócio completo, com testes e Docker.

[GitHub](https://github.com/renniferdev) · [LinkedIn](https://linkedin.com/in/rennifer-amilton-teixeira-08983219a)
