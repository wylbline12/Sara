# Planejamento — SARA: Sistema de Gestão para Igrejas (baseado no ChurchCRM)

> Status: plano **redesenhado** em 14/12/2026 (venda a outras igrejas, cantina, construtor de questionários, gestão completa). As fases 0 a 9 do plano de 07/12/2026 estão prontas ([Anexo A](#anexo-a--especificação-original-das-fases-0-a-9-concluídas)). O plano de 11/12/2026 foi mantido no [Anexo B](#anexo-b--plano-anterior-11122026).
> Nome “SARA” é provisório (repositório), até a marca ser definida.
> Base: ChurchCRM 7.9.0 — commit de origem registrado em [UPSTREAM.md](UPSTREAM.md).

## 0. Decisões tomadas

| # | Decisão | Consequência no projeto |
|---|---|---|
| 1 | **Produto para vender a outras igrejas** (14/12/2026) | Cada igreja cliente tem a sua instalação e os seus dados; a venda é assinatura (seção 4) |
| 2 | **Três níveis de acesso** (14/12/2026): **Master** (você), **Pastor** (tudo da sua igreja) e **usuários abaixo do pastor** com permissões menores | Cada usuário vê só a sua igreja; o Pastor cria usuários da própria igreja, sem passar das próprias permissões. Um usuário pode **acumular papéis** (etapa 3) |
| 3 | **Hostinger compartilhada hoje; VPS só na venda** | Sem Node/Docker/processo contínuo na Hostinger; tarefas por cron |
| 4 | **Novo módulo: Cantina** com escala por dia (e dias extras), pedidos com comanda impressa e entrega, fiado e cobrança por WhatsApp | Etapa 4 |
| 5 | **WhatsApp por botão com mensagem pronta** (sem QR code, sem API) | Abre o WhatsApp do operador com o texto preenchido; sem servidor extra e sem risco de bloqueio (seção 3) |
| 6 | **Questionários robustos, montados arrastando blocos** | Etapa 5 |
| 7 | **Marca ainda não definida** | Nome, logo e identidade ficam em configuração |
| 8 | **Repositório** | `wylbline12/sara` (privado) |
| 9 | **Deploy automático fica para depois** | Atualização manual por pacote `.zip` até lá |

---

## 1. Situação atual

Pronto (fases 0 a 9): multi‑igreja, padrões brasileiros, LGPD, design system, escalas com motor de conflitos, site/CMS, busca e questionários simples, app do membro (PWA) com push e WhatsApp por API, consolidação e células, contribuições e eventos com pagamento, check‑in infantil, louvor, reservas, discipulado, oração, gabinete pastoral, financeiro ampliado e indicadores da rede.

Falta para o uso real e para a venda:

| Problema | Exemplo |
|---|---|
| Não está no ar | Versão beta não instalada/validada |
| Funções difíceis de achar | Não há menu “Escalas”; sem assistente de primeiro uso |
| Acesso tudo ou nada | Sem administrador só da igreja; sem papéis prontos |
| Visual pela metade | Cores soltas (rosa) fora da identidade; identidade não muda tudo |
| Sem cantina | Venda, fiado e cobrança são feitos fora do sistema |
| Questionário limitado | Poucos tipos de campo, sem reordenar, sem lógica |
| Configurações globais | E‑mail, WhatsApp e push valem para a instalação toda |
| Testes de navegador fora do CI | Cypress não roda no CI |

---

## 2. Plano redesenhado

### Etapa 1 — No ar, versão manual (poucos dias)
Instalar o pacote beta na Hostinger e restaurar um backup de teste. Sem deploy automático por enquanto.

### Etapa 2 — Primeiro uso sem tropeço (≈ 2 semanas)
- Assistente de configuração: dados da igreja, logo, congregações, usuários, primeiros ministérios, importação de membros por planilha.
- Telas vazias que orientam (“crie o primeiro…”), item **Escalas** no menu, dados de exemplo opcionais.

### Etapa 3 — Níveis de acesso e isolamento por igreja (≈ 2 semanas)
- **Master (você):** cadastra as igrejas, vê todas, cria o primeiro usuário de cada uma (o Pastor), ativa e suspende acessos, liga módulos por igreja.
- **Pastor:** vê e altera **tudo da própria igreja** e **adiciona usuários abaixo dele** com permissões menores. Nunca concede mais do que ele mesmo tem e nunca alcança outra igreja.
- **Papéis acumuláveis:** **qualquer combinação de papéis** é permitida, sem restrição (por exemplo, líder de célula, secretaria e líder de equipe ao mesmo tempo); as permissões se somam. O Pastor só atribui papéis dentro das permissões que ele mesmo tem.
- **Papéis prontos:** Pastor, Secretaria, Tesouraria, Líder de ministério, **Líder de equipe** (novo: gerencia a escala e os membros da própria equipe), Líder de célula e **Cantina**. Cada papel pode ser ajustado pelo Pastor.
- **Tela “Igrejas e acessos”:** o Master vê todas as igrejas; o Pastor vê só os usuários da sua. Mostra papéis, ativar/suspender e último acesso.
- **Testes automáticos de isolamento** em todas as áreas (nem por URL nem por API).
- **Configurações por igreja:** remetente de e‑mail, WhatsApp, push, identidade, módulos ligados.

#### Painel do Master: atualizar versão e backup
Área exclusiva do Master (ninguém mais vê), reaproveitando o serviço de atualização que o sistema já tem.
- **Atualizar versão enviando o arquivo:** o Master sobe o pacote `.zip` da versão (o mesmo gerado na publicação); o sistema confere a **assinatura** do pacote, mostra a versão atual e a nova, e só então aplica.
- **Sem apagar dados:** antes de aplicar, faz **backup automático** (banco e arquivos enviados); troca só o código; **preserva** configuração (`Config.php`), imagens, anexos e logs; roda as **migrações do banco** da nova versão em ordem, sem apagar tabelas.
- **Se algo falhar:** volta sozinho ao backup anterior e mostra o motivo; o sistema fica em “manutenção” durante a troca.
- **Histórico:** quem atualizou, quando, de qual versão para qual, e o resultado.
- **Backup:** botão **“Fazer backup agora”** (banco + arquivos), lista de backups com data e tamanho, **baixar**, **restaurar** (com confirmação dupla) e **apagar**; backup automático agendado por cron (diário ou semanal), com retenção configurável e, depois, criptografia.
- **Limite da hospedagem:** em hospedagem compartilhada o envio do arquivo depende do tamanho máximo de upload do PHP e do tempo de execução; o pacote deve caber nesses limites (ajustável no hPanel). Se não couber, o envio por FTP continua valendo.
- Como é o único jeito de atualizar sem SSH, isto **substitui o deploy automático** enquanto ele estiver pausado.

### Etapa 4 — Módulo Cantina (≈ 3 semanas)
A cantina funciona em dias fixos da semana, cada dia com uma equipe responsável.

**4a. Cadastro e venda**
- **Equipes e dias**: cada dia da semana tem uma equipe e um responsável (usa as escalas/ministérios existentes); calendário da cantina.
- **Produtos**: nome, categoria, preço, foto, ativo/inativo, estoque opcional.
- **Cardápio do dia**: o que será vendido naquele dia (copiado do dia anterior, ajustável).
- **Abertura e fechamento do dia**: caixa inicial, vendas, sangria, total por forma de pagamento, diferença do caixa.
- **Tela de venda rápida (PDV)** pensada para celular: toque nos produtos, quantidade, cliente (membro ou nome e telefone), forma de pagamento.
- **Formas de pagamento**: dinheiro, PIX, cartão e **fiado**.

**4b. Fiado**
- Conta do cliente: lista de compras em aberto, valor, data, equipe que vendeu.
- Baixa total ou parcial (com forma de pagamento), histórico, limite de fiado por pessoa (opcional).
- **Fechamento do ciclo** (por exemplo mensal): data configurável, que entra no texto da cobrança.

**4c. Cobrança por WhatsApp com botão e mensagem pronta** (seção 3)
- Em vez de QR code, cada devedor tem um botão **“Cobrar no WhatsApp”**: abre o WhatsApp do operador já com o texto preenchido; a pessoa só toca em enviar. A lista “a cobrar hoje” mostra quem já foi avisado.
- **Modelo padrão editável** com variáveis. Exemplo:
  > Olá {nome}! Aqui é a *{cantina}* 🙏. Em {data_cantina} (equipe {equipe}) ficou registrado no seu nome: {produtos}, total R$ {valor}. O fechamento é em {data_fechamento}. Pode acertar pelo PIX {chave_pix} ou na próxima cantina. Obrigado! Responda SAIR para não receber mais avisos.
- Variáveis: `{nome}`, `{cantina}` (ex.: “Cantina Parceiro de Deus”), `{equipe}`, `{data_cantina}`, `{produtos}`, `{valor}`, `{total_em_aberto}`, `{data_fechamento}`, `{chave_pix}`.
- **Regras de envio**: lembrete X dias depois da compra, aviso antes do fechamento, aviso no fechamento; máximo de tentativas; horário permitido; pausa por pessoa; só para quem aceitou receber (LGPD); resposta **SAIR** encerra.
- **Fila de mensagens** com status (pendente, enviada, falhou), pré‑visualização antes de disparar e botão “enviar agora”.
- Pagou? Ao dar baixa, a cobrança pendente é cancelada.

**4d. Pedidos estilo iFood, impressão e entrega**
- **Cardápio digital** por igreja com fotos, categorias, adicionais e observações; link para o público pedir (opcional).
- **Pedido numerado** com cliente, itens, total, forma de pagamento e observações.
- **Comanda impressa**: cupom para impressora térmica (58 mm ou 80 mm), via de cozinha e via do cliente, com número do pedido, itens e observações, impressão pelo navegador (sem programa extra).
- **Entrega opcional**: endereço, taxa de entrega, entregador e status (recebido → preparando → pronto → saiu para entrega → entregue); aviso ao cliente pelo botão de WhatsApp em cada mudança.
- **Painel da cozinha**: fila de pedidos por status, em tela de computador ou tablet.
- **Retirada no balcão** ou entrega, escolhida no pedido.

**4e. Dias da cantina**: além dos dias fixos de cada equipe, a igreja pode **abrir a cantina em outros dias** (cultos especiais, eventos, retiros), escolhendo equipe e cardápio, com o mesmo caixa, fiado e relatórios.

**4f. Relatórios**: vendas por dia, por equipe e por produto; fiado em aberto por pessoa; caixa por dia; produtos mais vendidos; lucro simples (se custo informado). Exportação em planilha e PDF.

### Etapa 5 — Construtor de questionários e formulários (≈ 3 semanas)
Evolui a pesquisa que já existe para um construtor completo.
- **Blocos arrastáveis**: você monta o formulário arrastando e reordenando. Cada bloco é um módulo que pode ser inserido, duplicado, movido e removido.
- **Blocos disponíveis**: nome, telefone, e‑mail, CPF, data de nascimento, endereço com CEP, texto curto, parágrafo, número, data, hora, escolha única, múltipla escolha, lista suspensa, escala 1 a 5, nota 0 a 10 (NPS), sim/não, upload de arquivo, assinatura, aceite LGPD, título, texto explicativo, imagem, divisor, quebra de página.
- **Configuração de cada bloco**: obrigatório, título e ajuda, texto de exemplo, valor padrão, máscara e validação (telefone, CPF, e‑mail), opções com pontuação, largura (inteira ou meia linha).
- **Lógica condicional**: “mostrar este bloco se a resposta de X for Y”; pular para outra página.
- **Várias páginas** com barra de progresso.
- **Configuração do formulário**: abre e fecha em data/hora, limite de respostas, uma resposta por pessoa, anônimo ou identificado, exigir login, mensagem de agradecimento ou redirecionamento, aviso por e‑mail a cada resposta, tema e cores (identidade da igreja).
- **Ligação ao cadastro**: campos nome/telefone/e‑mail podem criar ou atualizar a pessoa (com aceite LGPD) e inscrever em evento, grupo ou ministério.
- **Pagamento** no formulário (reaproveita o de eventos).
- **Modelos prontos**: cadastro de visitante, inscrição em evento, inscrição em ministério, pedido de oração, pesquisa de satisfação, cadastro de membro.
- **Resultados**: resumo com gráficos, respostas individuais, filtros, exportação CSV, pré‑visualização em computador e celular, duplicar formulário, versões.
- Técnica: formulário guardado como esquema JSON versionado; arrastar com biblioteca de ordenação em um entry do webpack.

### Etapa 6 — Design consistente e identidade escolhível (≈ 3 semanas)
Casca nova para o sistema inteiro, identidades prontas (Clássica, Moderna, Sóbria, Vibrante) e própria a partir do logo, aplicadas em tudo (painel, portal, site, e‑mails, PDFs, etiquetas), fim das cores soltas com verificação no `npm run lint`, claro/escuro, responsivo. Migração das 10 telas mais usadas.

### Etapa 7 — Confiabilidade (em paralelo)
Cypress no CI, backup criptografado, alerta por e‑mail em erro, monitoramento, teste de restauração.

### Etapa 8 — Venda (após ≈ 3 meses de uso real)
Seção 4.

### Etapa 9 — Gestão completa da igreja (módulos sugeridos)
Seção 5, em ordem de prioridade, sempre depois de uso real.

### Etapa 10 — Inteligência artificial (depois)
Sugerir escalas, resumir relatórios de células, redigir avisos e textos do site.

### Deploy automático
Retomado quando você quiser (PR 59 quase pronto, ≈ 1 dia).

### Ordem e prazo

| Ordem | Etapa | Tempo |
|---|---|---|
| 1 | No ar (manual) | poucos dias |
| 2 | Primeiro uso | ≈ 2 semanas |
| 3 | Níveis Master/Pastor, papéis acumuláveis, Líder de equipe, isolamento, **painel do Master (atualizar e backup)** | ≈ 3 semanas |
| 4 | **Cantina** (pedidos, comanda impressa, entrega, fiado, cobrança por botão) | ≈ 4 semanas |
| 5 | **Construtor de questionários** | ≈ 3 semanas |
| 6 | Design e identidade | ≈ 3 semanas |
| 7 | Confiabilidade | em paralelo |
| 8 | Venda | após ≈ 3 meses de uso |
| 9 | Módulos de gestão completa | depois |
| 10 | IA | depois |

Cada etapa termina com testes automatizados, revisão de segurança, documentação e versão para validação.

---

## 3. WhatsApp: botão com mensagem pronta

Decisão de 14/12/2026: **sem QR code e sem conector**. O sistema monta a mensagem e gera um link `wa.me` com o texto; ao tocar, abre o WhatsApp da pessoa que está operando.

| Ponto | Situação |
|---|---|
| Servidor | Nenhum extra; funciona na Hostinger compartilhada |
| Risco de bloqueio | Nenhum: o envio é feito pela própria pessoa, no aplicativo oficial |
| Custo | Zero |
| Limite | Não é automático: alguém toca “enviar” para cada pessoa. A lista “a cobrar hoje” facilita |
| Onde usa | Cobrança de fiado, aviso de pedido pronto ou saiu para entrega, confirmação de escala, aniversário |
| Futuro | Se um dia quiser envio 100% automático, entra a API oficial (Meta ou provedor), por igreja e opcional |

Todas as mensagens usam o **modelo padrão editável** com as variáveis da etapa 4c e respeitam o aceite LGPD (quem pediu para sair não aparece na lista).

---

## 4. Venda do sistema

Forma escolhida: **assinatura, uma instalação por cliente**.

| Item | Como fica |
|---|---|
| Isolamento | Cada igreja cliente tem sistema e banco próprios; dentro dela, sede e congregações com cada usuário vendo só a sua |
| Servidor | VPS gerenciada com backups por cliente |
| Provisionamento | Um comando cria a instalação (banco, pasta, domínio, primeiro administrador) |
| Atualização | Deploy automático em lote, com backup antes de cada instalação |
| Planos | Essencial, Completo e Rede; **módulos ligados por plano** (Cantina, Questionários avançados, WhatsApp etc.) |
| Cobrança | Assinatura recorrente (Mercado Pago ou Asaas), suspensão por falta de pagamento, limites por plano |
| Marca | Nome, logo e identidade visual por cliente |
| LGPD | O vendedor passa a **operador** dos dados; contrato de tratamento e termos de uso |
| Pré‑requisitos | Etapas 3 (isolamento e configurações por igreja) e 7 (confiabilidade) |

Licença: o ChurchCRM é MIT; manter `LICENSE` e créditos.

---

## 5. Para a gestão completa da igreja (sugestões)

| Prioridade | Módulo | O que entrega |
|---|---|---|
| Alta | **Secretaria** | Carta de membro e de transferência, certificados (batismo, casamento, apresentação de criança), atas e reuniões, aniversariantes |
| Alta | **Comunicação** | Central de mensagens (WhatsApp, e‑mail, push) com segmentação (ministério, célula, aniversariantes), mural de avisos |
| Alta | **Financeiro avançado** | Contas a pagar e receber, orçamento por ministério, centros de custo, conciliação bancária, prestação de contas à assembleia, **comprovante anual de contribuição** |
| Alta | **Visitantes e novos convertidos** | Funil de acompanhamento com tarefas e lembretes para quem visita |
| Média | **Escola Bíblica / formação** | Turmas, trilhas, frequência, certificados |
| Média | **Ação social** | Beneficiários, cestas básicas, atendimentos, entradas e saídas de doações |
| Média | **Patrimônio e estoque** | Bens, manutenção, empréstimos, responsáveis |
| Média | **Eventos grandes** | Inscrição com ingresso por QR code, lista de espera, retiros e congressos |
| Média | **Mídia e sermões** | Biblioteca de pregações e séries no site e no app |
| Baixa | Missões e projetos | Missionários, sustento, relatórios |
| Baixa | Integrações | Agenda Google, contabilidade, transmissão ao vivo |
| Contínua | Painéis e auditoria | Painel do pastor, trilha de auditoria, direitos do titular (LGPD) |

---

## 6. Riscos e cuidados
- **WhatsApp manual:** depende de alguém tocar em enviar; envio automático só com API oficial (paga).
- **Cobrança de fiado:** só com consentimento e opção de saída (LGPD); mensagem sem constrangimento.
- **Divergência do upstream:** código novo em módulos separados; sincronizar com o ChurchCRM periodicamente.
- **Venda cedo demais:** esperar ≈ 3 meses de uso real para não multiplicar suporte.
- **Escopo:** nenhum módulo da seção 5 começa antes das etapas 1 a 5 estarem em uso.

## 7. Pendências (decisões do responsável)
- **Marca** definitiva (antes da venda).
- **Impressora térmica** (58 ou 80 mm) para a comanda da cantina, se a igreja já tiver.
- **Chave PIX** e nome oficial da cantina (“Cantina Parceiro de Deus”).
- **Ciclo de fechamento do fiado** (semanal, quinzenal ou mensal) e limite por pessoa.
- **Contas de terceiros**: gateway de cobrança da venda; PIX.
- **Menu de suporte e notícias do ChurchCRM:** manter, trocar ou remover.

---

## Anexo B — Plano anterior (11/12/2026)

Mantido como referência. Onde houver divergência, vale a seção 2 acima.

### B.1 Plano revisado

#### Etapa 1 — Colocar no ar (≈ 1 semana)
- Integrar o idioma da página e o deploy automático para a Hostinger.
- Publicar a versão beta no GitHub.
- Instalar na Hostinger, ligar o deploy automático ([DEPLOY-AUTOMATICO.md](DEPLOY-AUTOMATICO.md)).
- Restaurar um backup de teste para provar que a recuperação funciona.

#### Etapa 2 — Primeiro uso sem tropeço (≈ 2 semanas)
- **Assistente de configuração inicial**, na primeira entrada do administrador:
  1. dados da igreja, logo e identidade visual;
  2. congregações;
  3. usuários e papéis;
  4. primeiros ministérios (Louvor, Recepção, Mídia, Infantil), com a escala de cada um;
  5. importação de membros por planilha.
- **Telas vazias que orientam:** em vez de uma lista em branco, “crie o primeiro…” com o botão certo.
- **Menu por tarefa:** item **Escalas** visível no menu, levando aos ministérios; aviso para criar o primeiro ministério quando não houver nenhum.
- Dados de exemplo opcionais, para testar sem medo e apagar depois.

Descartado: resolver só com o guia de instalação (ninguém lê guia; o problema continua).

#### Etapa 3 — Papéis e acesso por igreja (≈ 2 semanas)
- **Administrador local da igreja:** cria e edita usuários só da própria igreja, dá a eles apenas permissões que ele mesmo tem e altera as configurações da própria igreja; não vê as outras igrejas nem as configurações da rede.
- **Papéis prontos:** Pastor, Secretaria, Tesouraria, Líder de ministério, Líder de célula. Cada pessoa recebe um papel em vez de marcar permissão por permissão.
- Testes automáticos de que um administrador local não alcança outra igreja.

Descartado: continuar só com o administrador da rede criando usuários (vira gargalo com muitas igrejas).

#### Etapa 4 — Design consistente e identidade escolhível (≈ 3 semanas)
- **Casca nova** para o sistema inteiro de uma vez: menu lateral, topo, busca, tema claro/escuro, responsivo em computador, tablet e celular.
- **Identidade visual escolhível que muda tudo.** Hoje só a cor de destaque é escolhida, e ela não chega a todas as telas. Passa a existir:
  - **Identidades prontas** (por exemplo: Clássica, Moderna, Sóbria, Vibrante), cada uma com paleta completa (destaque, secundária, fundos, bordas, sucesso/alerta/erro), fontes, cantos e sombras, validadas para contraste (AA) no claro e no escuro.
  - **Identidade própria:** a igreja escolhe cores a partir do logo, com pré‑visualização antes de aplicar.
  - **Aplicação em tudo:** painel, telas antigas do ChurchCRM, portal e app do membro, site, e‑mails, recibos e relatórios em PDF, etiquetas do check‑in e quiosque.
  - **Fim das cores soltas:** cores fixas no código (como rosa, roxo e vermelho de telas antigas, gráficos e etiquetas) passam a vir dos tokens da identidade; uma verificação no `npm run lint` impede cor fixa nova.
  - Quem escolhe: a identidade é da **rede** (padrão) e pode ser ajustada por **igreja**; o usuário mantém só claro/escuro (a escolha de cor pessoal sai, para a marca ficar uniforme).
- Migração das **10 telas mais usadas**; as telas raras migram aos poucos.

Descartado: migrar todas as telas antigas antes de seguir (meses de trabalho, atrasa o uso real).

#### Etapa 5 — Confiabilidade (em paralelo às etapas 2 a 4)
- Testes Cypress rodando no CI.
- Testes de isolamento entre igrejas em todas as áreas.
- Backup criptografado; alerta por e‑mail quando houver erro no servidor.
- **Configurações por igreja:** remetente de e‑mail, WhatsApp e push (hoje valem para a instalação inteira). Necessário para a rede e para a venda.

#### Etapa 6 — Venda do sistema (após ≈ 3 meses de uso real)
Ver seção 3.

#### Etapa 7 — Inteligência artificial (depois)
Só com uso real para medir o que ajuda. Candidatos: sugerir quem escalar, resumir relatórios de células, redigir avisos e textos do site.

### Ordem e prazo

| Ordem | Etapa | Tempo |
|---|---|---|
| 1 | Colocar no ar | ≈ 1 semana |
| 2 | Primeiro uso (assistente, menu, Escalas visível) | ≈ 2 semanas |
| 3 | Administrador local e papéis prontos | ≈ 2 semanas |
| 4 | Casca, identidade escolhível e telas principais | ≈ 3 semanas |
| 5 | Confiabilidade | em paralelo |
| 6 | Venda (instância por cliente) | após ≈ 3 meses de uso |
| 7 | IA | depois |

Cada etapa termina com testes automatizados, revisão de segurança, documentação e versão para validação.

---

### B.2 Venda do sistema

| Forma | Como funciona | Prós | Contras |
|---|---|---|---|
| Licença por instalação | A igreja compra e instala na própria hospedagem | Simples; sem custo de servidor | A igreja precisa de alguém técnico; suporte difícil |
| **Assinatura com uma instalação por cliente (escolhida)** | Um servidor VPS gerenciado; cada igreja cliente tem sistema e banco próprios e paga mensalidade | Isolamento total entre clientes; reaproveita o deploy automático; sem reescrita | Custo do VPS (≈ R$ 50–150/mês para dezenas de clientes); mais instalações para atualizar (automatizado) |
| Assinatura com todos numa instalação só | Um sistema só com todas as igrejas clientes | Escala para centenas de clientes | Exige reescrever o isolamento; um erro expõe dados de um cliente a outro. Só com muitos clientes |

O que a forma escolhida exige:
- **Provisionamento:** criar a instalação de um cliente novo (banco, pasta, domínio ou subdomínio, primeiro administrador) com um comando.
- **Atualização em lote:** o deploy automático passa a atualizar todas as instalações, com backup antes de cada uma.
- **Cadastro e cobrança:** página de vendas, assinatura recorrente (Mercado Pago ou Asaas), suspensão por falta de pagamento, limites por plano.
- **Marca configurável** por cliente (nome, logo, identidade visual da etapa 4).
- **Hospedagem:** VPS com backups por cliente e monitoramento.
- **LGPD:** o vendedor passa a ser **operador** dos dados das igrejas clientes (contrato de tratamento de dados); termos de uso.
- Pré‑requisitos: administrador local da igreja (etapa 3) e configurações por igreja (etapa 5).

Licença do código: o ChurchCRM é MIT, então a venda é permitida, mantendo o arquivo `LICENSE` e os créditos.

---

### B.3 Riscos e cuidados
- **Divergência do upstream:** código novo em módulos separados; sincronizar correções do ChurchCRM periodicamente ([UPSTREAM.md](UPSTREAM.md)).
- **Marca e licença:** nome próprio; manter `LICENSE` MIT e créditos ao ChurchCRM.
- **Telas legadas:** migração gradual; a casca e a identidade cobrem todas, o redesenho completo só as mais usadas.
- **Dados sensíveis:** backups criptografados, permissões finas, auditoria (LGPD).
- **WhatsApp/PIX:** dependem de contas e custos de terceiros (Meta, gateway de pagamento).
- **Venda cedo demais:** vender antes de uso real multiplica o suporte; por isso a venda espera ≈ 3 meses de uso.

---

### B.4 Pendências
- **Marca:** nome, logo e identidade definitivos (necessários antes da venda).
- **Contas de terceiros** quando chegar a etapa correspondente: WhatsApp (Meta ou provedor), gateway PIX, conta Hostinger com SSH, VPS para a venda.
- **Menu de suporte e notícias do ChurchCRM:** manter, trocar pelo suporte do SARA ou remover.

---


## Anexo A — Especificação original das fases 0 a 9 (concluídas)

Mantida como referência do que foi construído. As decisões novas estão nas seções 0 a 5.

### 1. Diagnóstico do ChurchCRM atual

| Aspecto | Situação encontrada |
|---|---|
| Backend | PHP 8.4, Slim (rotas em `src/api`, `src/v2`, `src/ministries`), ORM Perpl/Propel (`orm/schema.xml`, **75 tabelas**), MySQL/MariaDB |
| Frontend | Tabler 1.8 + Bootstrap 5, jQuery, DataTables, FullCalendar 7, ApexCharts, Quill, Leaflet, Webpack |
| Módulos existentes | Pessoas e famílias, grupos, eventos e calendários, presença, finanças (doações, promessas, depósitos), arrecadação/leilão, quiosque de check‑in, portal do membro, papéis e permissões, 2FA e passkeys, backup, e‑mail/Mailchimp, plugins (Vonage SMS, OpenLP, Gravatar…), i18n (inclui pt‑BR) |
| Escalas (Volunteer) | Já existe um módulo grande (~12 mil linhas): ministérios, equipes, posições, qualificações, agendas recorrentes, ocorrências, convites/respostas, trocas, notificações |
| Conflito de escala | **Só detecta a mesma pessoa em duas posições da MESMA ocorrência**, e apenas avisa (`conflictingPositions()` — “never used to filter or block”). **Não detecta** sobreposição de horário entre ministérios diferentes, indisponibilidade, excesso de escalas nem regras entre ministérios |
| Busca | Busca global por provedores (pessoas, famílias, grupos, endereços, eventos, finanças). Não cobre escalas, ministérios nem conteúdo de site; sem tolerância a acentos/erros |
| Site público | **Não existe.** Não há CMS, páginas, blog, sermões nem formulários públicos |
| Pesquisas/formulários | **Não existe** construtor de pesquisas ou formulários |
| Pontos fracos | Muitas telas legadas em PHP puro (`PersonEditor.php`, `FamilyEditor.php`…), UX heterogênea entre telas antigas e novas, pouco foco no contexto brasileiro (PIX, LGPD, WhatsApp, CPF/CEP) |

**Conclusão:** a base é sólida e moderna o bastante (PHP 8.4, Tabler, Slim, sistema de plugins, licença MIT) para ser **estendida**, e não reescrita.

---

### 2. Decisão de arquitetura (recomendação)

#### Opção recomendada — Fork evolutivo
- Fazer fork do ChurchCRM com **nova marca** (o nome/logo “ChurchCRM” não pode ser usado; a licença MIT exige manter o aviso de copyright original).
- Manter o backend PHP/Slim/Perpl e o banco MySQL.
- Todo código novo em **módulos isolados** (`src/ChurchCRM/<Modulo>`, rotas Slim próprias, tabelas com prefixo próprio) para continuar conseguindo trazer correções do upstream.
- Telas legadas são migradas aos poucos para o novo design system, priorizando as mais usadas.
- Roda em hospedagem compartilhada comum no Brasil (PHP + MySQL) — custo baixo para igrejas.

#### Alternativa descartada — Reescrita total (ex.: Laravel/Next.js)
Ganha liberdade técnica, mas joga fora 75 tabelas, finanças, quiosque, portal, permissões e traduções prontas; multiplica o prazo várias vezes. Como o sistema não será vendido como SaaS, não compensa.

#### 2.1 Multi‑igreja (decisão 1)
- **Uma instalação, um banco de dados.** Cada registro principal (pessoas, famílias, grupos, eventos, ministérios, escalas, páginas do site, finanças) ganha a coluna `igreja_id`.
- Entidade **Igreja**: nome, tipo (sede/congregação/filial), endereço, horários de culto, logo/cores próprias, domínio ou subpasta do site.
- **Pessoa pertence a uma igreja**, mas pode servir em outra. Como tudo está no mesmo banco, o **motor de conflitos enxerga escalas em todas as igrejas** (ex.: músico que toca na sede de manhã e na congregação à noite).
- **Usuários e permissões por igreja:** secretário da congregação vê só a sua igreja; administrador da rede vê todas e tem relatórios consolidados.
- **Seletor de igreja** no topo do painel para quem tem acesso a mais de uma.
- Implementação: filtro automático por `igreja_id` na camada de consultas (ORM) + verificação nas rotas da API; testes garantindo que dados de uma igreja não vazem para outra.
- Feito **na Fase 0**, antes dos módulos novos, porque mexe em tudo; os módulos novos já nascem com `igreja_id`.

#### 2.2 Restrições da Hostinger compartilhada (decisão 4)
| Restrição | Solução |
|---|---|
| Sem Node.js/Composer no servidor para build | GitHub Actions gera um **pacote .zip pronto** (vendor + JS/CSS compilados); deploy por upload/SSH/Git |
| Sem Docker no servidor | Docker só no desenvolvimento local |
| Sem processos em segundo plano/filas | Tabela de tarefas no MySQL processada por **cron do hPanel** a cada minuto (lembretes, WhatsApp, e‑mails) |
| Limites de memória/tempo do PHP | Processamento em lotes pequenos; relatórios pesados gerados de forma assíncrona via cron |
| Sem WebSocket | Atualizações “ao vivo” por consulta periódica leve (polling) |
| Versão do PHP | Selecionar **PHP 8.4** no hPanel; extensões exigidas (gd, intl, mbstring, zip, bcmath, gettext…) verificadas na instalação |
| E‑mail | SMTP da própria Hostinger (com limite diário) ou provedor externo |
| Vários sites/igrejas | Cada igreja pode ter domínio próprio apontando para a mesma instalação (domínio adicional/alias no hPanel) |

#### Visão de componentes
```
┌──────────── Site público (tema + CMS) ───────────┐   domínio.com.br
│ páginas · blog · sermões · agenda · formulários  │
└───────────────────────┬──────────────────────────┘
                        │ lê dados (eventos, ministérios, células)
┌───────────────────────▼──────────────────────────┐   domínio.com.br/painel
│ Painel administrativo (novo design system)       │
│ Pessoas · Escalas · Site · Pesquisas · Finanças  │
└───────────────────────┬──────────────────────────┘
┌───────────────────────▼──────────────────────────┐
│ API REST (Slim) + Serviços + Motor de conflitos  │
│ Jobs agendados (lembretes, notificações)         │
└───────────────────────┬──────────────────────────┘
                     MySQL / MariaDB
┌──────────────────────────────────────────────────┐
│ App do membro (PWA): escalas, confirmações,      │
│ trocas, inscrições, contribuições, carteirinha   │
└──────────────────────────────────────────────────┘
```

---

### 3. Design moderno (Design System)

- **Base:** Tabler/Bootstrap 5 (já no projeto), com camada própria de tokens (cores, tipografia, espaçamentos, raios, sombras) configuráveis por igreja: logo, cor primária, cor secundária.
- **Tema claro/escuro** automático.
- **Layout novo:** barra lateral recolhível agrupada por área (Pessoas, Ministérios & Escalas, Site, Comunicação, Finanças, Relatórios, Configurações), cabeçalho com **busca global (Ctrl+K)**, notificações e atalhos.
- **Dashboard personalizável** por papel (pastor, líder de ministério, secretaria, tesouraria), com cartões arrastáveis.
- **Mobile‑first**: todas as telas novas responsivas; telas de escala pensadas para uso no celular.
- **Componentes padrão:** tabelas com filtros salvos, formulários em etapas, estados vazios ilustrados, toasts, modais de confirmação, skeleton loading.
- **Acessibilidade** (contraste AA, navegação por teclado) e **pt‑BR como idioma padrão** (datas, moeda R$, máscaras de CPF, telefone e CEP com busca de endereço).
- Entregável inicial: protótipo navegável das telas principais para validar antes de codificar.

---

### 4. Escalas de ministérios interligadas com detecção de conflitos

#### 4.1 Conceito
Todas as escalas de todos os ministérios passam a compartilhar **uma única linha do tempo por pessoa**. Antes de salvar qualquer escala (manual, automática ou troca), um **Motor de Conflitos** avalia a pessoa em todos os ministérios.

#### 4.2 Tipos de conflito

| Regra | Exemplo | Severidade padrão |
|---|---|---|
| Sobreposição de horário entre ministérios | Maria no Louvor 18h–20h e no Infantil 19h–21h | **Bloqueio** |
| Antecedência/preparo da posição | Louvor exige chegada 1h antes (ensaio) → janela real começa 17h | Bloqueio |
| Intervalo mínimo entre serviços | Menos de 30 min entre culto da manhã e serviço seguinte | Alerta |
| Indisponibilidade declarada | Férias, viagem, “não sirvo no 1º domingo”, bloqueios recorrentes | Bloqueio |
| Limite de frequência | Máx. 4 escalas/mês (global) ou 2/mês no ministério X | Alerta |
| Escalas consecutivas | Servindo há 4 domingos seguidos (risco de esgotamento) | Alerta |
| Exclusividade entre ministérios | “Mídia” e “Louvor” não podem no mesmo culto | Configurável |
| Qualificação ausente/vencida | Sem treinamento de proteção infantil para o Infantil | Bloqueio |
| Família | Casal com filhos pequenos escalado no mesmo horário sem cuidador; ou preferência “servir junto com cônjuge” | Alerta |
| Mesma posição duplicada | Já existe (ChurchCRM) — mantida | Alerta |

- Cada regra é **configurável**: ligada/desligada, severidade (bloqueio ou alerta), valores (limites, intervalos) e escopo (global ou por ministério).
- **Bloqueio pode ser liberado** por quem tem permissão, com justificativa obrigatória e registro em auditoria.

#### 4.3 Funcionalidades de escala
1. **Visão matriz** pessoa × data com todos os ministérios, conflitos destacados em vermelho/amarelo.
2. **Visão por culto/evento:** quem serve em cada ministério naquele culto.
3. **Gerador automático de escala** por período, respeitando todas as regras, com **rodízio justo** (distribui pelo histórico de quem serviu menos) e preferências.
4. **Simulação antes de publicar:** mostra conflitos e lacunas; só depois publica.
5. **Confirmação pelo voluntário** (link por e‑mail/WhatsApp/app), lembretes automáticos (D‑3, D‑1).
6. **Trocas e substituições** (já existe base): o substituto sugerido já vem filtrado pelo Motor de Conflitos.
7. **Indisponibilidade pelo próprio voluntário** no app.
8. **Calendário pessoal** exportável (iCal/Google Calendar).
9. **Painel do líder:** posições sem preenchimento, recusas, taxa de confirmação, carga por voluntário.
10. **Integração com repertório** (para o Louvor): setlist do culto ligado à escala.
11. **Salas e equipamentos** usam o mesmo motor (reserva de sala/equipamento sem choque de horário).

#### 4.4 Implementação técnica
- Novo serviço `ConflictDetector` com regras plugáveis (`ConflictRuleInterface`: `evaluate(pessoa, janela, contexto) → lista de conflitos`).
- Normalização de horário de cada ocorrência: início − antecedência da posição → fim + margem, usando o método já existente `resolveOccurrenceWindow()`.
- Novas tabelas (prefixo `vol_`/`sch_`): indisponibilidades, regras de conflito, exclusividades entre ministérios, limites por pessoa/ministério, liberações (overrides) com auditoria.
- Endpoint `POST /api/escalas/verificar` usado pelo painel em tempo real enquanto o líder monta a escala.
- Índices em (pessoa, data) para checagem rápida mesmo com milhares de escalas.
- Testes automatizados cobrindo cada regra.

---

### 5. Site da igreja administrado pelo painel (CMS)

#### 5.1 Funcionalidades
- **Construtor de páginas por blocos** (sem código): banner/hero, texto, imagem, galeria, vídeo, chamada para ação, cards de ministérios, agenda, mapa, contato, depoimentos, contador, FAQ, doação/PIX.
- **Blocos dinâmicos ligados ao sistema:** próximos eventos (do calendário), ministérios e líderes, células com mapa, horários de culto, últimas pregações, avisos.
- **Blog/Notícias** com categorias, agendamento de publicação e rascunho.
- **Pregações/Sermões:** série, pregador, data, vídeo (YouTube), áudio (Spotify/arquivo), esboço em PDF, busca.
- **Transmissão ao vivo:** página com o player do YouTube que fica “ao vivo” automaticamente.
- **Formulários públicos** que alimentam o CRM: “Sou visitante” (cria pessoa como visitante e tarefa de consolidação), pedido de oração, contato, inscrição em evento (com pagamento), interesse em ministério.
- **Menus** editáveis (arrastar e soltar), rodapé, redes sociais.
- **Aparência:** temas prontos + cores/fontes/logo da igreja, pré‑visualização antes de publicar.
- **Biblioteca de mídia** com redimensionamento automático e WebP.
- **SEO:** URLs amigáveis, título/descrição por página, Open Graph (compartilhamento no WhatsApp), sitemap.xml, robots, dados estruturados (Church/Event).
- **Desempenho:** cache de página, imagens otimizadas, nota alta no Lighthouse.
- **Permissões:** editor de site separado de quem administra pessoas/finanças; histórico de versões das páginas.
- **LGPD:** aviso de cookies e política de privacidade editáveis.

#### 5.2 Implementação técnica
- Novo módulo `Cms` com tabelas: páginas, blocos (JSON), posts, categorias, sermões, séries, menus, mídias, formulários, respostas, configurações de tema, redirecionamentos.
- Renderização no servidor com Twig (já existe no projeto) para SEO; site público na raiz do domínio e painel movido para `/painel`.
- Editor visual no painel (blocos com formulário lateral + pré‑visualização ao vivo).

---

### 6. Pesquisa

> “Pesquisa” pode significar **busca** ou **questionário**. O plano cobre os dois — confirme a prioridade.

#### 6.1 Busca global inteligente
- Barra **Ctrl+K** (paleta de comandos) em todo o painel: pessoas, famílias, grupos, ministérios, escalas, eventos, páginas e posts do site, sermões, doações (conforme permissão).
- Busca **sem acento e tolerante a erros** (“joao” acha “João”), por telefone, e‑mail, CPF.
- Ações rápidas pelo resultado (“escalar”, “enviar WhatsApp”, “abrir ficha”).
- **Filtros avançados e salvos** (ex.: “jovens 18–25, sem ministério, frequentes nos últimos 3 meses”) usáveis em listas de envio.
- Busca pública no site (posts, sermões, eventos).
- Técnica: índices FULLTEXT do MySQL + novos provedores no sistema de busca existente.

#### 6.2 Pesquisas e formulários (questionários)
- Construtor de formulários: múltipla escolha, caixas, escala 1–5, NPS, texto, data, upload, lógica condicional.
- Público: membros logados, link/QR Code público ou **anônimo**.
- Usos: censo de membros, avaliação pós‑evento, interesse em ministérios, satisfação, pesquisa de dons.
- Resultados com gráficos, filtros por perfil, exportação CSV/Excel.
- Respostas podem **atualizar a ficha da pessoa** (ex.: dons → sugestão de ministério).

---

### 7. Funcionalidades adicionais sugeridas (análise)

Prioridade: **A** = alto impacto para igrejas brasileiras; **B** = importante; **C** = futuro.

| Pri. | Funcionalidade | Por quê |
|---|---|---|
| A | **App do membro (PWA)** — escalas, confirmações, trocas, indisponibilidade, inscrições, contribuições, carteirinha digital com QR | Voluntário resolve tudo pelo celular sem instalar loja |
| A | **WhatsApp** (API oficial ou provedores) para lembretes de escala, avisos e aniversários | Principal canal de comunicação no Brasil |
| A | **PIX e contribuição online** (QR dinâmico, Mercado Pago/Asaas), recibos e relatório anual de contribuição | Dízimo/oferta digital |
| A | **LGPD**: consentimento, base legal, exportação/exclusão de dados, log de acesso a dados sensíveis | Obrigação legal (dados religiosos são sensíveis) |
| A | **Consolidação de visitantes**: funil visitante → contato → integração → membro, com tarefas e responsáveis | Retenção de novos |
| A | **Células/pequenos grupos**: relatório semanal do líder, presença, visitantes, mapa, multiplicação | Modelo muito comum |
| B | **Trilhas de discipulado** (novo convertido, batismo, membresia, liderança) com etapas e certificados | Acompanhar crescimento espiritual |
| B | **Check‑in infantil seguro** com etiqueta, código de retirada, alergias (estende o quiosque existente) | Segurança das crianças |
| B | **Eventos com inscrição e pagamento**: lotes, cupons, check‑in por QR | Retiros, conferências |
| B | **Ministério de Louvor**: repertório, cifras, tom por ministro, setlist por culto ligado à escala | Uso diário dos músicos |
| B | **Reserva de salas e patrimônio** (inventário, empréstimos, manutenção) usando o motor de conflitos | Evita choque de espaço |
| B | **Financeiro ampliado**: contas a pagar/receber, centros de custo, orçamento por ministério, conciliação, relatório para contador | Transparência |
| B | **Pedidos de oração** com equipe de intercessão e níveis de privacidade | Cuidado pastoral |
| B | **Gabinete pastoral**: agenda de aconselhamento, anotações confidenciais com permissão restrita | Sigilo |
| B | **Indicadores (BI)**: crescimento, frequência, retenção, % de membros servindo, carga/esgotamento de voluntários | Decisão baseada em dados |
| A | **Multi‑igreja** (sede + congregações/filiais) com consolidação de relatórios | **Confirmado** — entra na Fase 0 |
| C | **Assistente com IA**: sugerir escala, resumir sermão para o site/blog, legendas para redes sociais | Produtividade |
| C | **Venda do sistema** para outras igrejas (licença por instalação e, depois, assinatura) | Receita; ver seção 3 do plano |

---

### 8. Roadmap original das fases 0 a 9

Estimativas em **sprints de 2 semanas** (1 desenvolvedor full‑stack + IA), aproximadas.
Critério da ordem: primeiro o que **mexe em tudo** (multi‑igreja, design), depois o que **mais pesa no dia a dia** (escalas), depois o que **depende dos anteriores** (site lê eventos e ministérios; WhatsApp e app servem às escalas).

| Fase | Entregas | Sprints |
|---|---|---|
| **0. Fundação** | Nova base, CI próprio, pacote de deploy para Hostinger, cron de tarefas, pt‑BR padrão, máscaras BR (CPF/CEP/telefone), **multi‑igreja (`igreja_id`, seletor, permissões por igreja)**, LGPD básico (consentimento, política) | 2 |
| **1. Design System** | Protótipo navegável → tokens, layout novo, dashboard por papel, tema escuro; migração das 10 telas mais usadas | 3 |
| **2. Escalas + Conflitos** | Motor de conflitos (entre ministérios **e entre igrejas**), indisponibilidade, matriz, gerador automático, confirmações, painel do líder | 4 |
| **3. Site/CMS** | Um site por igreja (domínio próprio), páginas por blocos, temas, menus, mídia, blog, sermões, ao vivo, formulários públicos, SEO | 4 |
| **4. Pesquisa** | Busca Ctrl+K sem acento + filtros salvos; construtor de pesquisas/questionários com resultados | 2 |
| **5. App do membro (PWA) + WhatsApp** | Escalas, confirmação, troca e indisponibilidade pelo celular; lembretes via WhatsApp/e‑mail/push | 3 |
| **6. Visitantes + Células** | Funil de consolidação de visitantes (alimentado pelo formulário do site), células com relatório semanal e mapa | 3 |
| **7. Contribuições e eventos** | PIX/contribuição online, recibos, eventos com inscrição e pagamento, check‑in por QR | 3 |
| **8. Operação da igreja** | Check‑in infantil seguro, repertório do louvor ligado à escala, reserva de salas/patrimônio (usa o motor de conflitos) | 3 |
| **9. Cuidado e gestão** | Trilhas de discipulado, pedidos de oração, gabinete pastoral, financeiro ampliado, indicadores consolidados da rede, LGPD completo | 4 |
