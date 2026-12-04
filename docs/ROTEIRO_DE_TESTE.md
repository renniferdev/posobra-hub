# Roteiro de teste manual

Passo a passo para testar o PósObra Hub por perfil, com o resultado esperado em cada passo. Os dados são fictícios.

**Endereço:** `http://localhost:8080` (local) ou o link da demo, quando existir. Na demo online, o primeiro acesso pode levar cerca de 1 minuto.

| Perfil | E-mail | Senha |
|---|---|---|
| Gestor | `gestor@demo.test` | `demo1234` |
| Atendente | `atendente@demo.test` | `demo1234` |
| Técnico (Equipe Horizonte) | `tecnico@demo.test` | `demo1234` |

Os nomes de chamados, clientes e datas mudam a cada `migrate:fresh --seed`. Os resultados esperados abaixo não dependem deles.

---

## 1. Login

| # | Passo | Resultado esperado |
|---|---|---|
| 1.1 | Abra `/login` | Tela dividida, com o formulário e os botões "Gestor", "Atendente" e "Técnico" |
| 1.2 | Clique em "Gestor" | E-mail e senha são preenchidos |
| 1.3 | Clique no ícone do olho no campo Senha | A senha aparece em texto. Outro clique oculta de novo |
| 1.3b | Veja a caixa "Manter conectado" | Vem desmarcada. Marcada, a sessão é lembrada pelo navegador |
| 1.3c | Olhe o topo da página (com `DEMO_MODE=true`) | Faixa amarela: "Ambiente de demonstração com dados fictícios" |
| 1.4 | Digite uma senha errada e clique em "Entrar" | Mensagem de erro de credenciais. Você continua no login |
| 1.5 | Entre com a senha correta | Redireciona para `/painel`. O cabeçalho mostra o nome e o perfil |
| 1.6 | Logado, abra `/login` | Redireciona para `/painel` |

## 2. Gestor (`gestor@demo.test`)

| # | Passo | Resultado esperado |
|---|---|---|
| 2.1 | Abra o **Painel** | Filtros (período e empreendimento), quatro indicadores (abertos, vencidos, concluídos nos últimos 30 dias, tempo médio), a tabela de chamados vencidos (mais atrasados primeiro, com atraso e equipe), quatro gráficos (status, semana, categoria, empreendimento) e a lista "vencendo nas próximas 24 h" |
| 2.1a | No painel, escolha **Últimos 30 dias** e depois um empreendimento | Números, gráficos e a tabela de vencidos mudam. A URL guarda `periodo` e `empreendimento`. "Limpar filtros" volta ao normal |
| 2.1b | Escolha **Personalizado** e informe as datas | Aparecem os campos De/Até. O texto abaixo mostra o período considerado. O gráfico semanal continua com as últimas 8 semanas |
| 2.1c | Clique no cartão **Vencidos no SLA** | Abre a lista de Chamados com "Somente vencidos" marcado, com o mesmo período e empreendimento. A contagem da lista é a do cartão |
| 2.1d | Volte e clique em uma fatia do gráfico de status, em uma barra de categoria e em uma de empreendimento | O cursor vira mãozinha; a lista abre filtrada por aquele status, categoria ou empreendimento |
| 2.1e | Na lista, clique no × do selo "Abertos a partir de..." | Só o período é removido; os outros filtros ficam |
| 2.1f | Com **Todo o período**, observe os cartões | Sem seta de comparação (não há período anterior comparável). O texto dos filtros não menciona comparação |
| 2.1g | Escolha **Últimos 30 dias** | Cada cartão ganha uma linha como "+444% contra o período anterior". Seta ▲/▼ pela direção do número; **verde** se melhorou, **vermelha** se piorou (em andamento, vencidos e tempo médio: subir é ruim; concluídos e SLA: subir é bom). O texto dos filtros mostra o período anterior |
| 2.1h | Escolha **Personalizado** com só a data inicial | A comparação some e o texto avisa "Sem período anterior comparável". Com as duas datas, ela volta |
| 2.1i | Veja o cartão **Cumprimento do SLA** | % de concluídos dentro do prazo, com "X de Y concluídos dentro do prazo" e barra de progresso. Sem concluídos mostra "—" |
| 2.1j | Role até **Atendimento por categoria** e **Carga por equipe** | Tabela com concluídos, tempo médio e % no prazo por categoria (mais demorada primeiro). Equipes com chamados em andamento e vencidos; a que passa de 25% acima da média ganha o selo "Sobrecarregada". Trocar o período não muda a carga; trocar o empreendimento muda |
| 2.1k | Entre como **técnico** e abra o painel | Na carga aparece só a Equipe Horizonte (sem "Sem equipe" nem outras equipes) |
| 2.2 | Clique em **Chamados** | Lista paginada com selos de status e prioridade e a indicação de SLA em cada linha |
| 2.3 | Digite uma palavra (por exemplo `infiltração`) na busca | A lista filtra enquanto você digita, e a URL guarda o filtro |
| 2.4 | Escolha uma categoria e um empreendimento nos filtros | A lista mostra só os chamados que atendem aos dois |
| 2.5 | Marque "Somente vencidos no SLA" e escolha a prioridade "Urgente" | Só chamados vencidos e urgentes. Sem resultado, aparece "Nenhum chamado encontrado" |
| 2.6 | Troque de página na paginação | Texto em português ("Mostrando ... de ...") |
| 2.7 | Abra um chamado | Detalhe com selos, prazo do SLA, histórico, formulário de status e observação, atribuição de equipe e vistorias |
| 2.8 | Abra **Empreendimentos** e **Clientes** | Listas com busca e paginação, o botão "Novo ..." e, em cada linha, Editar e Desativar |
| 2.9 | Em **Clientes**, clique em **Novo cliente**. Digite `52998224726` no CPF e `31912345678` no telefone | Os campos ganham máscara enquanto você digita: `529.982.247-26` e `(31) 91234-5678` |
| 2.10 | Preencha nome e e-mail e clique em "Cadastrar cliente" | Erro "Informe um CPF válido." no CPF (o último dígito está errado). Nada é gravado |
| 2.11 | Corrija o CPF para `52998224725` e salve | Volta para a lista com o aviso "Cliente cadastrado com sucesso." |
| 2.12 | Cadastre outro cliente com o mesmo CPF (com ou sem máscara) ou com o mesmo e-mail | Erro "Já existe um cliente com este CPF." ou "Já existe um cliente com este e-mail." |
| 2.13 | Tente um telefone sem DDD (`912345678`) | Erro pedindo o telefone com DDD |
| 2.14 | Na lista, busque o cliente criado e clique em **Desativar** | O navegador pede confirmação. Ao confirmar, ele some da lista e aparece o aviso de desativação |
| 2.15 | Marque "Mostrar desativados" | O cliente volta à lista com o selo "Desativado" e o botão "Reativar" |
| 2.16 | Clique em **Reativar** e desmarque o filtro | O cliente volta à lista padrão |
| 2.17 | Em **Empreendimentos**, clique em **Novo empreendimento** e salve vazio | Erros "Preencha este campo." em nome, cidade, UF e data de entrega |
| 2.18 | Preencha os dados, escolha uma UF e salve | Abre o detalhe do empreendimento com o aviso "Empreendimento cadastrado. Agora cadastre as unidades." |
| 2.19 | No detalhe, clique em **Nova unidade**, informe bloco `A`, número `101` e escolha um cliente dono | Aviso "Unidade cadastrada com sucesso." e a unidade aparece na lista com o nome do cliente |
| 2.20 | Cadastre de novo bloco `A`, número `101` | Erro "Já existe uma unidade com este bloco e número neste empreendimento." |
| 2.21 | Clique em **Editar** na unidade e troque o cliente dono | A unidade passa a mostrar o novo cliente |
| 2.22 | Desative uma unidade que tenha chamados e abra **Novo chamado** | A unidade não aparece nas opções. O chamado antigo continua abrindo normalmente em **Chamados** |
| 2.23 | Desative um empreendimento e abra **Novo chamado** | O empreendimento não aparece na lista. O filtro de empreendimento em **Chamados** ainda o mostra (histórico) |

### Gestão de usuários (gestor)

| # | Passo | Resultado esperado |
|---|---|---|
| 2.24 | No menu, abra **Administração > Usuários** | Lista com busca por nome ou e-mail, filtros de perfil, equipe e situação, e paginação. Seu nome aparece com "(você)" e sem o botão Desativar |
| 2.25 | Filtre por perfil "Técnico" e por situação "Somente desativados" | A lista acompanha os filtros |
| 2.26 | Clique em **Novo usuário**, escolha o perfil "Técnico" e salve sem equipe | Erro "Escolha a equipe do técnico." |
| 2.27 | Preencha nome, e-mail e equipe e clique em **Gerar senha** | Os dois campos de senha são preenchidos e ficam visíveis para você copiar. O olho mostra ou oculta |
| 2.28 | Digite uma senha como `abc` e salve | Erros em português: mínimo de 8 caracteres, letras e números, e confirmação igual |
| 2.29 | Salve o usuário | Aviso de sucesso e volta para a lista. A senha nunca mais é exibida |
| 2.30 | Tente criar outro usuário com o mesmo e-mail | Erro "Já existe um usuário com este e-mail." |
| 2.31 | Abra **Editar** no novo usuário, troque o perfil e salve | Atualizado. A mudança de perfil aparece na **Auditoria** |
| 2.32 | Em **Editar**, use **Redefinir senha** | A senha é trocada, o usuário será obrigado a trocá-la no próximo login e as sessões dele são encerradas |
| 2.33 | Clique em **Desativar** no novo usuário | A janela pede o **motivo**. Sem motivo, não salva |
| 2.34 | Marque "Somente desativados" | O usuário aparece com data, quem desativou e o motivo. **Reativar** o devolve à lista |
| 2.35 | Abra **Auditoria** | Registros com data, quem fez, o quê e em quem (criação, perfil, senha, desativação, reativação) |
| 2.36 | Tente editar o seu próprio perfil | O campo Perfil vem bloqueado. Forçando pelo serviço, recebe "Você não pode alterar o seu próprio perfil" |
| 2.37 | Com a demo ligada (`DEMO_MODE=true`), olhe os 3 usuários de demonstração | Sem botões de editar ou desativar: aparece "Usuário de demonstração" |

### Primeiro acesso do usuário criado

| # | Passo | Resultado esperado |
|---|---|---|
| 2.38 | Em outro navegador (ou janela anônima), entre com o usuário recém-criado e a senha que o gestor definiu | Entra direto no painel, sem pedir troca de senha |
| 2.39 | Abra `/trocar-senha`, informe a senha atual, uma nova igual à atual e salve | Erro: a nova senha precisa ser diferente |
| 2.40 | Informe uma nova senha válida e confirmada | A senha é trocada (troca voluntária) |
| 2.41 | Volte ao gestor e desative esse usuário. Na outra janela, atualize a página | A sessão cai e você volta para o login. Tentar entrar mostra "Este usuário está desativado" |

## 3. Atendente (`atendente@demo.test`)

| # | Passo | Resultado esperado |
|---|---|---|
| 3.1 | Clique em **Novo chamado** | Formulário com empreendimento, unidade e descrição |
| 3.2 | Escolha um empreendimento | A lista de unidades é carregada. Ao escolher uma unidade, aparecem os dados do cliente |
| 3.3 | Descreva `vazamento na pia` | Aparece a sugestão automática: categoria **Hidráulica**, prioridade **Urgente**, com as palavras encontradas |
| 3.4 | Veja o prazo abaixo dos campos | "Prazo do SLA: 12 horas", com a data de vencimento (24 h da categoria × 0,5) |
| 3.5 | Mude a prioridade para "Baixa" | O prazo passa a 36 horas (24 × 1,5) |
| 3.6 | Clique em **Abrir chamado** | Abre o detalhe do novo chamado, com aviso de sucesso e um registro no histórico |
| 3.7 | No detalhe, escolha o status "Em atendimento", escreva uma observação e clique em "Salvar atualização" | Aviso de sucesso. O histórico ganha uma linha com a mudança de status e a observação |
| 3.8 | Em "Atribuir equipe", escolha **Equipe Horizonte** e salve | Aviso de sucesso e novo registro no histórico |
| 3.9 | Em um chamado em andamento, mude só a **prioridade** (por exemplo, para "Urgente") | Aparece o aviso amarelo: "Prazo do SLA: de ... para ...". O prazo novo é contado a partir da abertura do chamado |
| 3.10 | Clique em "Salvar atualização" sem escrever observação | Erro: "Explique o motivo da mudança de prioridade (mínimo de 3 caracteres)". Nada é gravado |
| 3.11 | Escreva uma observação (3 caracteres ou mais) e salve | Aviso: "Prioridade alterada para Urgente. Prazo recalculado: de ... para ...". O selo e o prazo do SLA mudam |
| 3.12 | Veja o histórico | Item "Prioridade alterada: média → urgente" com o prazo antigo e o novo, a observação em um bloco destacado, o usuário e a data |
| 3.13 | Tente salvar a atualização sem mudar o status e sem observação | Erro de validação pedindo uma observação |
| 3.14 | Abra **Clientes** | O atendente vê "Novo cliente" e "Editar", mas **não** vê "Desativar" |
| 3.15 | Edite um cliente (altere o nome) e salve | Aviso de sucesso. A lista mostra o novo nome |
| 3.16 | Abra **Empreendimentos** | Só a lista e o link "Unidades". Não há "Novo empreendimento", "Editar" nem "Desativar" |
| 3.17 | Abra um empreendimento | Vê as unidades e os clientes donos, sem os botões "Nova unidade", "Editar" e "Desativar" |
| 3.18 | Abra `/empreendimentos/novo` na barra de endereço | **403** |

## 4. Técnico (`tecnico@demo.test`, Equipe Horizonte)

| # | Passo | Resultado esperado |
|---|---|---|
| 4.1 | Abra o **Painel** | Indicadores e gráficos só com os chamados da Equipe Horizonte |
| 4.2 | Abra **Chamados** | Só chamados da Equipe Horizonte. Nenhum chamado sem equipe ou de outra equipe |
| 4.3 | Procure na busca o texto de um chamado de outra equipe | Não aparece. A busca também respeita a equipe |
| 4.4 | Abra um chamado da lista | Detalhe com o formulário "Atualizar atendimento". Não há o bloco "Atribuir equipe" |
| 4.5 | Mude o status e registre uma observação | Salva com aviso de sucesso e entra no histórico |
| 4.5b | Mude a prioridade com uma observação | Também permitido para o chamado da própria equipe, com recálculo do SLA e registro no histórico |
| 4.6 | Abra `/clientes` e `/clientes/novo` | **403** (proibido) |
| 4.7 | Abra `/empreendimentos` e `/empreendimentos/novo` | **403** |
| 4.8 | Abra `/chamados/novo` | **403** |
| 4.9 | Abra `/chamados/{id}` de um chamado de outra equipe (troque o número na URL) | **403** |

## 5. Chamados concluídos ou cancelados (prioridade)

| # | Passo | Resultado esperado |
|---|---|---|
| 5.1 | Como atendente ou técnico, abra um chamado **Concluído** (filtre por status) | O select de Prioridade está desabilitado, com o aviso "a prioridade só pode ser alterada pelo gestor ao reabri-lo" |
| 5.2 | Como gestor, abra o mesmo chamado | O select de Prioridade também está desabilitado |
| 5.3 | Como gestor, mude o Status para "Aberto" | O select de Prioridade é habilitado (reabertura) |
| 5.4 | Mude a prioridade, escreva uma observação e salve | O chamado volta a "Aberto", a prioridade muda e o prazo é recalculado. O histórico mostra as duas mudanças |

## 6. Sessão e visitante

| # | Passo | Resultado esperado |
|---|---|---|
| 6.1 | Clique em **Sair** | Volta para `/login` |
| 6.2 | Sem estar logado, abra `/painel` ou `/chamados` | Redireciona para `/login` |

## 7. Tela pequena

| # | Passo | Resultado esperado |
|---|---|---|
| 7.1 | Reduza a largura da janela (ou use o modo dispositivo, F12) | O menu lateral some e aparece o botão de menu |
| 7.2 | Toque no botão de menu | O menu abre como gaveta e fecha ao tocar fora |
| 7.3 | Abra **Chamados** | A lista vira cartões, sem rolagem horizontal |

---

## Testes automatizados

```powershell
docker compose exec web ./vendor/bin/pest
```

Resultado esperado: 347 testes passando. Eles usam o banco `posobra_hub_teste` e não mexem nos dados de demonstração.
