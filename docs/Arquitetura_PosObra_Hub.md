# PósObra Hub — Arquitetura do Sistema

> **Projeto fictício de portfólio.** A empresa, os dados, os clientes e os empreendimentos são inventados. O cenário foi inspirado em construtoras de grande porte, sem nenhuma ligação com empresa real.

**Autor:** Rennifer Amilton Teixeira · [GitHub](https://github.com/renniferdev) · [LinkedIn](https://linkedin.com/in/rennifer-amilton-teixeira-08983219a)

---

## 1. Empresa fictícia (o "cliente")

**Prumo Habitar Engenharia S.A.** (fictícia)
- Construtora e incorporadora com sede em Belo Horizonte/MG.
- 9 estados, cerca de 120 empreendimentos ativos e mais de 150 mil unidades entregues (números inventados).
- Os clientes pedem vistoria, entrega de chaves e assistência técnica por aplicativo.

### O problema

Depois da entrega, milhares de solicitações chegam por canais diferentes. Os dados vivem em planilhas, e cada regional trata do seu jeito. Resultado:

- Chamados urgentes (infiltração, vazamento, curto-circuito) esperam na mesma fila que os simples.
- Ninguém enxerga rápido quais empreendimentos têm defeitos repetidos.
- O prazo de garantia e o SLA são controlados à mão.
- O custo de garantia é difícil de medir e de reduzir.

### O que o PósObra Hub entrega

| Valor para a empresa | Como o sistema entrega |
|---|---|
| Atendimento no prazo | SLA por prioridade, com alerta de chamados vencendo e vencidos |
| Prioridade correta | Classificação automática (categoria e urgência) a partir do texto do cliente |
| Visão gerencial | Painel por empreendimento, categoria, equipe e tempo médio de atendimento |
| Menos retrabalho | Detecção de defeitos que se repetem por empreendimento ou fornecedor |
| Menos trabalho manual | Importação, limpeza e validação automática de planilhas legadas |

---

## 2. Visão geral da arquitetura

```
 [Atendente / Gestor / Cliente]
              │  navegador
              ▼
┌───────────────────────────────────┐
│  Aplicação Web (Laravel+Livewire) │
│  · Autenticação e perfis          │
│  · Chamados, vistorias, agenda    │
│  · SLA e painel gerencial         │
│  · Filas (jobs) e testes (Pest)   │
└───────┬───────────────────┬───────┘
        │ SQL (Eloquent)    │ HTTP / JSON
        ▼                   ▼
┌───────────────┐   ┌──────────────────────────┐
│ Banco de dados│◄──│ Serviço de Dados e IA    │
│ SQL Server    │   │ (Python / FastAPI)       │
│ (local)       │   │ · ETL: planilha → banco  │
│ PostgreSQL    │   │ · Validação (CPF, e-mail,│
│ (demo online) │   │   duplicados)            │
└───────────────┘   │ · Classificação de       │
                    │   chamados (IA ou regras)│
                    └──────────────────────────┘
```

**Princípios**
- **Duas apps pequenas, um banco:** a web cuida de pessoas e processos, o Python cuida de dados e IA.
- **Tudo em Docker Compose:** quem clonar o repositório sobe o sistema com um comando.
- **Banco intercambiável:** o Laravel suporta SQL Server, PostgreSQL e MySQL. A única mudança é a variável `DB_CONNECTION` no `.env`.

---

## 3. Tecnologias e responsabilidades

| Camada | Tecnologia | Responsabilidade |
|---|---|---|
| Web e regras de negócio | **Laravel** (PHP) | Rotas, models, validação, autenticação, políticas de acesso, jobs |
| Interface reativa | **Livewire** + Tailwind | Tabelas com filtro/busca/paginação em tempo real, formulários, painel |
| Banco principal (local) | **SQL Server** (Docker, edição Developer) | Dados transacionais |
| Banco da demo online | **PostgreSQL** | Mesmo esquema via migrations |
| Dados e IA | **Python** + FastAPI + Pandas | Importação, limpeza e classificação |
| Testes | **Pest/PHPUnit** (web) e **pytest** (Python) | Regras de SLA, validações e importação |
| Infra local | **Docker Compose** | 3 containers: `app`, `db`, `servico-python` |
| CI | **GitHub Actions** | Rodar testes a cada push |

---

## 4. Módulos do sistema

1. **Cadastros:** empreendimentos, unidades, clientes e equipes.
2. **Chamados:** abertura, categoria, prioridade, status, anexos e histórico.
3. **Vistorias e agenda:** agendamento por equipe, sem conflito de horário.
4. **SLA:** prazo por prioridade e destaque do que está vencendo.
5. **Painel gerencial:** indicadores por empreendimento, categoria e equipe.
6. **Importação de dados (Python):** planilhas legadas validadas e gravadas no banco.
7. **Classificação inteligente:** sugere categoria e urgência do chamado.

### Perfis de acesso
- **Gestor:** vê o painel, todas as regionais e relatórios.
- **Atendente:** abre e acompanha chamados, agenda vistorias.
- **Técnico:** vê só os chamados da sua equipe e registra o atendimento.

---

## 5. Modelo de dados (principais tabelas)

```
empreendimentos (id, nome, cidade, uf, data_entrega)
unidades        (id, empreendimento_id, bloco, numero, cliente_id)
clientes        (id, nome, cpf, email, telefone)
equipes         (id, nome, regional)
usuarios        (id, nome, email, senha, perfil, equipe_id)
categorias      (id, nome, prazo_sla_horas)        -- hidráulica, elétrica, esquadria, pintura...
chamados        (id, unidade_id, categoria_id, prioridade, status, descricao,
                 aberto_em, prazo_sla_em, concluido_em, equipe_id)
vistorias       (id, chamado_id, equipe_id, data_hora, resultado)
historico_chamado (id, chamado_id, usuario_id, acao, observacao, criado_em)
```

Relacionamentos principais: `empreendimento 1—N unidade`, `unidade 1—N chamado`, `chamado 1—N vistoria`, `chamado 1—N historico_chamado`.

---

## 6. Fluxo de um chamado

1. O atendente (ou o cliente) abre o chamado com uma descrição em texto.
2. A web envia o texto ao serviço Python, que devolve **categoria sugerida** e **urgência**.
3. O sistema calcula o **prazo do SLA** e coloca o chamado na fila da equipe certa.
4. A equipe agenda a vistoria, e o sistema impede conflito de horário.
5. O técnico registra o atendimento, e o status vai até "concluído".
6. O painel atualiza os indicadores, e os chamados vencendo ganham destaque.

---

## 7. Serviço Python

| Rota | O que faz |
|---|---|
| `POST /importar` | Recebe planilha, valida CPF e e-mail, remove duplicados e grava no banco |
| `POST /classificar` | Recebe o texto do chamado e devolve `{categoria, urgencia}` |
| `GET /saude` | Verificação de funcionamento |

**Classificação:** versão 1 com regras por palavras-chave (gratuita, previsível). A versão 2 pode trocar por uma API de modelo de linguagem, mantendo o mesmo contrato da rota.

---

## 8. Como colocar online de graça (demo para recrutadores)

O SQL Server precisa de bastante memória e não cabe em plano gratuito. Por isso:

- **Local (repositório):** Docker Compose com SQL Server.
- **Online (demo):** o mesmo código com `DB_CONNECTION=pgsql`.

| Peça | Opção gratuita sugerida | Observações |
|---|---|---|
| Aplicação Laravel | **Render**, serviço Web com Docker (plano free) | Dorme após cerca de 15 min sem acesso, e a primeira visita demora cerca de 1 min |
| Serviço Python | **Render**, segundo serviço free | Mesmo comportamento de "dormir" |
| Banco PostgreSQL | **Neon** ou **Supabase** (plano free) | O banco gratuito do próprio Render expira em 30 dias, por isso use um externo |
| Código e testes | **GitHub** + GitHub Actions | Gratuito |

> Os planos gratuitos mudam com frequência. **Confira os limites atuais no site de cada provedor antes de publicar.**

**Boas práticas da demo**
- Avise no README: "a primeira abertura pode levar cerca de 1 minuto (plano gratuito)".
- Use apenas **dados fictícios** gerados com a biblioteca Faker.
- Crie usuários de demonstração (`gestor@demo`, `atendente@demo`) e informe no README.
- Nunca suba senhas, chaves de API ou `.env` para o GitHub.
- Se o serviço Python incomodar na hospedagem, a demo pode usar a classificação por regras dentro do próprio Laravel e deixar o Python no repositório rodando via Docker.

---

## 9. Estrutura do repositório

```
posobra-hub/
├── docker-compose.yml
├── README.md
├── docs/               (este arquivo, diagramas, prints)
├── web/                (Laravel + Livewire)
│   ├── app/ database/migrations/ tests/
├── servico-python/     (FastAPI + Pandas)
│   ├── app/ tests/ requirements.txt
└── .github/workflows/  (testes automáticos)
```

---

## 10. Plano de construção (resumo)

| Semana | Entrega |
|---|---|
| 1 | Docker Compose, Laravel com SQL Server, login, perfis e cadastros |
| 2 | Chamados com Livewire (lista, filtros, paginação, histórico) |
| 3 | Vistorias, agenda e SLA, mais testes Pest |
| 4 | Serviço Python (importação e classificação) integrado ao Laravel |
| 5 | Painel gerencial, README, prints, vídeo curto e GitHub Actions |
| 6 | Deploy da demo online (Render + banco PostgreSQL gratuito) |

---

## 11. O que este projeto demonstra

- Laravel e Livewire em uma aplicação completa, com autenticação e perfis.
- Modelagem relacional e uso de SQL Server (e PostgreSQL via migrations).
- Python para ETL, validação de dados e IA aplicada.
- Docker, testes automatizados e CI.
- Raciocínio de consultoria: entender o negócio, medir valor e entregar um sistema que o cliente consegue usar.
