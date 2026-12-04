# PósObra Hub — Arquitetura do Sistema

> **Projeto fictício de portfólio.** A empresa, os dados, os clientes e os empreendimentos são inventados. O cenário foi inspirado em construtoras de grande porte, sem nenhuma ligação com empresa real.

**Autor:** Rennifer Amilton Teixeira · [GitHub](https://github.com/renniferdev) · [LinkedIn](https://linkedin.com/in/rennifer-amilton-teixeira-08983219a)

Este documento descreve o **estado atual** do sistema. O que ainda não existe está marcado como "planejado".

---

## 1. Empresa fictícia (o "cliente")

**Prumo Habitar Engenharia S.A.** (fictícia): construtora e incorporadora com sede em Belo Horizonte/MG, com empreendimentos em vários estados (números inventados).

### O problema

Depois da entrega, milhares de solicitações chegam por canais diferentes, e os dados vivem em planilhas.

- Chamados urgentes (infiltração, vazamento, curto-circuito) esperam na mesma fila dos simples.
- Ninguém enxerga rápido quais empreendimentos têm defeitos repetidos.
- O SLA é controlado à mão.

### O que o sistema entrega hoje

| Valor para a empresa | Como o sistema entrega | Estado |
|---|---|---|
| Atendimento no prazo | SLA por categoria e prioridade, com indicação de vencendo e vencido | Pronto |
| Prioridade correta | Sugestão de categoria e prioridade a partir do texto, por palavras-chave | Pronto (v1 por regras) |
| Visão gerencial | Painel com indicadores e gráficos por status, semana, categoria e empreendimento, filtros de período e empreendimento, cartões e gráficos que abrem a lista filtrada tabela de vencidos, comparação com o período anterior, % de cumprimento do SLA, atendimento por categoria e carga por equipe | Pronto |
| Acesso por perfil | Gestor, atendente e técnico, com Policy | Pronto |
| Agenda de vistorias | Tabela `vistorias` e exibição no detalhe | Parcial (sem tela de agendamento) |
| Importação de planilhas e IA | Serviço Python | `POST /classificar` pronto; importação de planilhas planejada |

---

## 2. Visão geral

```
 [Gestor / Atendente / Técnico]
              │ navegador
              ▼
┌──────────────────────────────────────────┐
│ web: Laravel 13 + Livewire 4 + Tailwind 4│
│  Livewire (telas) → Policies → Services  │
│  → Models (Eloquent)                     │
└───────────────┬──────────────────────────┘
                │ SQL (driver sqlsrv)
                ▼
        ┌───────────────┐        ┌──────────────────────────┐
        │ db: SQL Server│        │ servico-python (FastAPI) │
        │ 2022, Docker  │        │ hoje: GET /saude         │
        └───────────────┘        └──────────────────────────┘
```

O classificador do Laravel fica atrás de uma interface (seção 7). Com `CLASSIFICADOR=python` a web chama o serviço Python (`ClassificadorHttp`, tempo limite de 2 s) e, se ele estiver fora ou dormindo, usa o classificador em PHP. Por padrão (`CLASSIFICADOR=palavras`) só o PHP é usado.

**Princípios**
- **Regras de negócio em services e models**, nunca nas views.
- **Acesso por perfil** por Policy (`ChamadoPolicy`) e middleware `perfil:`, nunca com `if` solto na view.
- **Tudo em Docker Compose:** `docker compose up -d --build` sobe os três serviços.

---

## 3. Tecnologias e responsabilidades

| Camada | Tecnologia | Responsabilidade |
|---|---|---|
| Web | Laravel 13 (PHP 8.3, Apache) | Rotas, models, services, policies, validação |
| Interface | Livewire 4, Tailwind 4 (Vite), Alpine.js, Chart.js | Telas reativas, busca e filtros no servidor, gráficos |
| Banco local | SQL Server 2022 Developer (Docker) | Dados transacionais, esquema por migrations |
| Dados e IA | Python + FastAPI | `GET /saude` e `POST /classificar` (mesma regra de palavras-chave), com pytest |
| Testes | Pest 4 | 347 testes (feature e unit) |
| Formatação | Laravel Pint | PSR-12 |
| Infra | Docker Compose | `web`, `db`, `servico-python` |

---

## 4. Telas e rotas

| Rota | Tela | Quem acessa |
|---|---|---|
| `/login` | Login (com atalhos de demonstração se `DEMO_MODE=true`) | Visitante |
| `/` | Redireciona para `/painel` | Logado |
| `/painel` | Painel gerencial. Filtros na URL: `periodo` (7, 30, 90, personalizado), `de`, `ate`, `empreendimento` | Todos (o técnico vê só a própria equipe) |
| `/chamados` | Lista com busca, filtros e paginação | Todos (técnico: só a própria equipe) |
| `/chamados/novo` | Abertura de chamado | Gestor e atendente |
| `/chamados/{id}` | Detalhe, histórico, status, equipe, vistorias | Conforme a Policy |
| `/empreendimentos` | Lista, com busca e filtro "Mostrar desativados" | Gestor e atendente |
| `/empreendimentos/novo` e `/empreendimentos/{id}/editar` | Formulário de empreendimento | Só o gestor (atendente: 403) |
| `/empreendimentos/{id}` | Detalhe com as unidades, o cliente dono de cada uma e o cadastro de unidades | Gestor e atendente (só o gestor altera) |
| `/usuarios`, `/usuarios/novo`, `/usuarios/{id}/editar` | Gestão de usuários: lista com filtros, formulário, redefinição de senha e desativação com motivo | Só o gestor (403 para os demais) |
| `/usuarios/auditoria` | Log de auditoria (quem, o quê, em quem, quando) | Só o gestor |
| `/trocar-senha` | Troca de senha (obrigatória com senha provisória) | Qualquer usuário logado |
| `/clientes` | Lista, com busca e filtro "Mostrar desativados" | Gestor e atendente |
| `/clientes/novo` e `/clientes/{id}/editar` | Formulário de cliente | Gestor e atendente |
| `POST /logout` | Encerra a sessão | Logado |

---

## 5. Modelo de dados

```
empreendimentos   (id, nome, cidade, uf, data_entrega, ativo)
unidades          (id, empreendimento_id, bloco, numero, cliente_id, ativo)   -- bloco + número único por empreendimento
clientes          (id, nome, cpf, email, telefone, ativo)                     -- cpf e email únicos
equipes           (id, nome, regional)
users             (id, name, email, password, perfil, equipe_id, ativo, deve_trocar_senha,
                   criado_por, desativado_por, desativado_em, motivo_desativacao)
auditoria_usuarios (id, ator_id, alvo_id, acao, detalhes, created_at)   -- só se grava, nunca se edita
categorias        (id, nome, prazo_sla_horas)
chamados          (id, unidade_id, categoria_id, prioridade, status, descricao,
                   aberto_em, prazo_sla_em, concluido_em, equipe_id)
vistorias         (id, chamado_id, equipe_id, data_hora, resultado)
historico_chamado (id, chamado_id, usuario_id, acao, observacao, criado_em)
```

Relacionamentos: `empreendimento 1—N unidade`, `unidade 1—N chamado`, `chamado 1—N vistoria`, `chamado 1—N historico_chamado`, `equipe 1—N users`.

Observações:
- O Laravel usa a tabela padrão `users`, com a coluna `perfil` (enum `Perfil`).
- `status` e `prioridade` têm enums (`StatusChamado`, `PrioridadeChamado`) com rótulo e cores.
- **Desativação em vez de exclusão:** `empreendimentos`, `unidades` e `clientes` têm a coluna `ativo`. Nada é apagado, então os chamados antigos continuam ligados a eles. As listas padrão mostram só os ativos (há o filtro "Mostrar desativados"), e as opções de novo chamado usam o escopo `Unidade::disponiveisParaChamado()`: unidade ativa, empreendimento ativo e cliente dono (se houver) ativo. O servidor também recusa uma unidade fora desse escopo.
- **CPF e telefone** são gravados só com dígitos (mutators do model `Cliente`), e a máscara é só de exibição. A regra `App\Rules\Cpf` confere os dígitos verificadores. O e-mail é gravado em minúsculas.
- **Gestão de usuários:** o usuário nunca é excluído (`ativo`, com `desativado_por`, `desativado_em` e `motivo_desativacao`), então o nome continua no histórico dos chamados. Senhas só existem como hash; a senha definida pelo gestor (criação ou redefinição) vale direto e `deve_trocar_senha` fica falso; o mecanismo continua pronto (o middleware `senha.trocada` leva a `/trocar-senha` quando a coluna é verdadeira), mas nenhum fluxo o liga hoje. O middleware `usuario.ativo` derruba a sessão de quem foi desativado (e o `UsuarioService` também apaga as linhas dele na tabela `sessions` e renova o `remember_token`). As regras (não desativar a si mesmo, não rebaixar o próprio perfil, sempre ao menos um gestor ativo, limites da demo) ficam no `UsuarioService`, que grava a mudança e a auditoria na mesma transação.
- **Modo demo (`DEMO_MODE=true`, `config/demo.php`):** os 3 usuários de demonstração ficam protegidos contra edição, redefinição de senha e desativação, e a criação de usuários pela tela tem limite (`DEMO_LIMITE_USUARIOS`, padrão 20). `php artisan demo:resetar` recria o banco com os dados fictícios e se recusa a rodar com `APP_DEMO=false`.
- O SQL Server devolve números como texto. Por isso os models fazem cast de inteiro nas chaves estrangeiras.
- Dados de demonstração (seeders, tudo Faker): 5 empreendimentos, 200 unidades, 150 clientes, 3 equipes, 7 categorias, 5 usuários e 300 chamados nas últimas 8 semanas.

---

## 6. Regras de SLA

Classe `App\Services\Sla\CalculadoraSla`.

**Prazo** = horas da categoria × multiplicador da prioridade, arredondado para cima, em horas corridas, somado à data de abertura.

| Prioridade | Multiplicador |
|---|---|
| Urgente | 0,5 |
| Alta | 0,75 |
| Média | 1 |
| Baixa | 1,5 |

Horas por categoria: Hidráulica 24, Elétrica 24, Impermeabilização 48, Esquadrias 72, Fissuras e trincas 72, Revestimento e piso 96, Pintura 120. Exemplo: Hidráulica urgente = 24 × 0,5 = 12 h.

**Situação** de cada chamado:

| Situação | Quando |
|---|---|
| No prazo | Em andamento e faltam mais de 24 h |
| Vencendo | Em andamento e faltam 24 h ou menos |
| Vencido | Em andamento e o prazo passou |
| Concluído no prazo | Concluído antes do prazo (nunca volta a ficar vencido) |
| Concluído com atraso | Concluído depois do prazo |
| Sem SLA | Cancelado |

---

## 7. Serviços (`web/app/Services/`)

| Serviço | O que faz |
|---|---|
| `Sla/CalculadoraSla` | Horas, prazo e situação do SLA |
| `Chamados/ChamadoService` | Abrir chamado, mudar status, alterar prioridade (recalcula o prazo), atribuir equipe, registrar observação. Cada ação grava no histórico, em transação |
| `Classificacao/ClassificadorDeChamados` | Interface: recebe o texto e devolve categoria, prioridade e palavras encontradas |
| `Classificacao/ClassificadorPorPalavrasChave` | Implementação v1, por regras. Registrada no `AppServiceProvider` |
| `Painel/Indicadores` | Consultas do painel: contagens e `GROUP BY` no banco, SQL padrão. Agrupamento por semana feito em PHP, porque a função de semana muda de banco para banco. Aceita um `FiltroPainel`. O tempo entre duas datas é calculado no banco com uma expressão por driver (`DATEDIFF` no SQL Server, `EXTRACT(EPOCH ...)` no PostgreSQL) |
| `Painel/Comparacao` | Compara um indicador com o do período anterior: variação em % (ou em pontos percentuais, no SLA), tendência (melhora, piora, estável, sem base) e cor. Trata divisão por zero |
| `Painel/FiltroPainel` | Período de abertura (7/30/90 dias ou datas) e empreendimento, validados no servidor (valor inválido vira "sem filtro"). Gera os parâmetros da URL da lista de Chamados. `anterior()` devolve o período imediatamente anterior, com o mesmo número de dias (ou `null` sem período fechado) |

O `AppServiceProvider` escolhe a implementação pela variável `CLASSIFICADOR`: `palavras` (`ClassificadorPorPalavrasChave`) ou `python` (`ClassificadorHttp`, que recebe o de palavras-chave como plano B). As telas não mudam. O seeder usa sempre o classificador em PHP, para não depender de rede.

---

## 8. Fluxo de um chamado

1. O atendente (ou gestor) escolhe o empreendimento e a unidade e descreve o problema.
2. O classificador sugere categoria e prioridade, e a tela mostra as palavras encontradas. O usuário pode alterar.
3. A tela mostra o prazo do SLA antes de salvar.
4. `ChamadoService::abrir` grava o chamado (status "Aberto") e o primeiro registro do histórico.
5. O atendente atribui a equipe. O técnico da equipe passa a ver o chamado.
6. Gestor, atendente ou técnico da equipe mudam o status e registram observações. Cada ação vira uma linha no histórico.
7. Se a urgência mudar, qualquer um deles pode trocar a prioridade na mesma tela. O prazo do SLA é recalculado a partir da abertura, a observação é obrigatória (mínimo de 3 caracteres) e o histórico guarda a mudança ("Prioridade alterada: média → urgente"), o prazo antigo e o novo, a observação, o usuário e a data.
8. Ao concluir, `concluido_em` é preenchido e o chamado entra nos indicadores de concluídos e tempo médio.

---

## 9. Permissões por perfil

| Ação | Gestor | Atendente | Técnico |
|---|---|---|---|
| Ver painel | Sim | Sim | Sim (só a equipe) |
| Ver lista e detalhe de chamados | Todos | Todos | Só da própria equipe |
| Abrir chamado | Sim | Sim | Não (403) |
| Mudar status e registrar observação | Sim | Sim | Só da própria equipe |
| Mudar a prioridade (recalcula o SLA) | Sim | Sim | Só da própria equipe |
| Mudar a prioridade de chamado concluído ou cancelado | Só ao reabrir | Não (403) | Não (403) |
| Atribuir equipe | Sim | Sim | Não (403) |
| Ver empreendimentos, unidades e clientes | Sim | Sim | Não (403) |
| Criar e editar empreendimentos e unidades | Sim | Não (403) | Não (403) |
| Desativar e reativar empreendimentos e unidades | Sim | Não (403) | Não (403) |
| Criar e editar clientes | Sim | Sim | Não (403) |
| Desativar e reativar clientes | Sim | Não (403) | Não (403) |
| Gestão de usuários (criar, editar, redefinir senha, desativar) e auditoria | Sim | Não (403) | Não (403) |

Implementação: `ChamadoPolicy` (view, create, atualizar, alterarPrioridade, atribuirEquipe), `ClientePolicy`, `EmpreendimentoPolicy`, `UnidadePolicy` e `UserPolicy` (viewAny, view, create, update, desativar), escopo `Chamado::visiveisPara($usuario)` nas consultas e middleware `perfil:` nas rotas de cadastros. Um técnico sem equipe não vê nenhum chamado.

---

## 10. Testes

347 testes Pest (1086 asserções), em `web/tests/`.

- `Unit/ClassificadorPorPalavrasChaveTest`: sugestão por palavras-chave.
- `Feature/Chamados/`: cálculo de SLA, serviço de chamados, acesso por perfil, abertura de chamado, mudança de prioridade e painel.
- `Feature/Auth/`: login, logout e acesso por perfil.
- `Feature/Cadastros/`: listagens e relações; permissões por perfil (incluindo 403 do técnico); cadastro de clientes (CPF, e-mail e telefone); empreendimentos e unidades; desativação sem quebrar o histórico, filtros e opções de novo chamado.
- `Feature/Usuarios/`: permissões (403) e menu; criação de cada perfil, equipe obrigatória para técnico, e-mail duplicado e regras de senha; senha definida pelo gestor vale no primeiro login (e o middleware de troca obrigatória, quando ligado); desativado não loga; não desativar a si mesmo; não remover o último gestor; auditoria; modo demo e limite de criação.
- `Feature/Demo/`: faixa do modo demo, senha dos usuários de demonstração bloqueada, rate limit de login por IP, `banco:preparar` (só semeia banco vazio e só na demo), `ClassificadorHttp` com plano B (serviço fora, erro, resposta inválida).
- `servico-python/tests` (pytest): regra de classificação e rotas `/saude` e `/classificar`.
- `Unit/CpfETextoTest`: dígitos verificadores do CPF e máscaras.
- `Feature/RodapeTest`: assinatura do autor no login e na área logada.
- `Feature/BancoDeTesteTest`: garante que os testes rodam no banco `posobra_hub_teste`.

`tests/TestCase.php` força o banco de teste e lança exceção se outro for usado. Isso existe porque variáveis de ambiente do Docker vencem o `phpunit.xml`, e os testes já apagaram o banco de desenvolvimento uma vez.

---

## 11. Estrutura do repositório

```
posobra-hub/
├── docker-compose.yml
├── README.md
├── docs/               ARQUITETURA, ROTEIRO_DE_TESTE, DEPLOY, img/
├── web/                Laravel + Livewire
│   ├── app/            Enums, Models, Policies, Services, Livewire
│   ├── database/       migrations, factories, seeders
│   ├── resources/      views, css, js
│   └── tests/          Feature e Unit (Pest)
└── servico-python/     FastAPI (esqueleto)
```

---

## 11b. Produção (demo online)

- **Imagens:** `web/Dockerfile.prod` (PHP 8.3 + Apache, só `pdo_pgsql`, `composer install --no-dev`, assets compilados em um estágio Node separado, OPcache sem checagem de arquivos, Apache na porta de `PORT`) e `servico-python/Dockerfile.prod` (usuário sem privilégios, `PORT`, healthcheck em `/saude`).
- **Entrada do container:** `docker/entrypoint.prod.sh` exige `APP_KEY`, roda `php artisan banco:preparar` (migrate e, **só com banco vazio e `DEMO_MODE=true`**, o seed, dentro de uma transação), gera os caches e sobe o Apache.
- **Atrás do proxy do Render:** `trustProxies` (`TRUSTED_PROXIES`, padrão `*`) para enxergar https e o IP real; `URL::forceScheme('https')` quando `APP_URL` começa com `https://`; cookies com `SESSION_SECURE_COOKIE=true`; sessões e cache no banco.
- **Banco:** `DB_CONNECTION=pgsql` com `DB_URL` (string do Neon) e `DB_SSLMODE=require`.
- **Modo demo:** faixa "Ambiente de demonstração com dados fictícios", usuários de demonstração protegidos (inclusive contra troca de senha), limite de usuários criados, rate limit por IP (`throttle:demo-escrita` na rota `/livewire/update`, onde passam todas as escritas, e limite de logins por IP). O sistema não tem rotas de exclusão (cadastros são desativados) e ainda não recebe uploads; o `php.ini` de produção limita qualquer envio a 2 MB.
- **Blueprint:** `render.yaml` na raiz, com segredos como `sync: false`. Passo a passo em [DEPLOY.md](DEPLOY.md).

## 12. Próximos passos

| Etapa | Entrega |
|---|---|
| Vistorias | Tela de agendamento, sem conflito de horário |
| Serviço Python | Importação de planilhas (a rota `/classificar` já existe, com pytest) |
| CI | GitHub Actions rodando os testes a cada push |
| Deploy | Tudo pronto para a demo online gratuita (Render + Neon/PostgreSQL); falta publicar, seguindo o [DEPLOY.md](DEPLOY.md) |

O Laravel suporta PostgreSQL trocando `DB_CONNECTION`, e as consultas do painel usam SQL padrão. A imagem de produção (`web/Dockerfile.prod`) tem só o driver do PostgreSQL; a imagem de desenvolvimento tem os dois, e a suíte de testes inteira passa nos dois bancos.
