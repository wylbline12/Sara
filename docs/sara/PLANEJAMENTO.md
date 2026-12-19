# Planejamento — SARA: Sistema de Gestão para Igrejas (baseado no ChurchCRM)

> Status: **aprovado** em 07/12/2026. Nome “SARA” é provisório (repositório), até a marca ser definida.
> Base: ChurchCRM 7.9.0 — commit de origem registrado em [UPSTREAM.md](UPSTREAM.md).

## 0. Decisões tomadas

| # | Decisão | Consequência no projeto |
|---|---|---|
| 1 | **Licenças, uma igreja por instalação** (revisado em 18/12/2026) | Cada venda é uma instalação nova, com banco próprio. Multi‑igreja foi descartado: a instalação tem uma igreja só. Dados de outras igrejas que existam no banco ficam ocultos, não são unidos. Ver seção 2.1 |
| 2 | **Pesquisa = busca + questionários** | Os dois entram na Fase 4 |
| 3 | **Marca ainda não definida** | Nome provisório “SARA”; nome, logo e cores ficam em configuração (troca sem mexer no código) |
| 4 | **Hostinger, hospedagem compartilhada** | Ver seção 2.2 — sem Docker/Node/filas no servidor; tarefas por cron; deploy de pacote pronto |
| 5 | **Ordem Design → Escalas → Site → Pesquisa** | Mantida; extras encaixados na seção 8 |
| 6 | **Repositório** | `wylbline12/sara` (privado) |
| 7 | **Ordem das funcionalidades extras** | Definida na seção 8 |
| 8 | **Equipes G12 sem meta, com visibilidade por função** (19/12/2026) | O sistema não mostra meta de 12 discípulos por líder. O líder vê o seu ramo e, se tiver outra função (ex.: coordena um ministério), vê também tudo o que está ligado a ela. Ver seção 7b |
| 9 | **Produto Emauz** (18/12/2026) | Nome comercial do produto. Revisão de Vidas, gerenciador de licenças e site de divulgação entram no plano. Ver seções 7c e 7d |

---

## 1. Diagnóstico do ChurchCRM atual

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

## 2. Decisão de arquitetura (recomendação)

### Opção recomendada — Fork evolutivo
- Fazer fork do ChurchCRM com **nova marca** (o nome/logo “ChurchCRM” não pode ser usado; a licença MIT exige manter o aviso de copyright original).
- Manter o backend PHP/Slim/Perpl e o banco MySQL.
- Todo código novo em **módulos isolados** (`src/ChurchCRM/<Modulo>`, rotas Slim próprias, tabelas com prefixo próprio) para continuar conseguindo trazer correções do upstream.
- Telas legadas são migradas aos poucos para o novo design system, priorizando as mais usadas.
- Roda em hospedagem compartilhada comum no Brasil (PHP + MySQL) — custo baixo para igrejas.

### Alternativa descartada — Reescrita total (ex.: Laravel/Next.js)
Ganha liberdade técnica, mas joga fora 75 tabelas, finanças, quiosque, portal, permissões e traduções prontas; multiplica o prazo várias vezes. Como o sistema não será vendido como SaaS, não compensa.

### 2.1 Licenças e uma igreja por instalação (decisão 1, revisada)
- **Uma instalação, uma igreja, um banco de dados.** Cada venda é uma instalação independente. A coluna `igr_ID` que o ChurchCRM já tinha fica, mas a igreja ativa é sempre a primeira igreja da instalação (`IgrejaContexto::id()`). Não há seletor de igreja.
- **Equipes no lugar de congregações.** A rede de discipulado (modelo dos 12) define o que cada um vê: o líder vê o seu ramo; pastor, secretaria, tesouraria e Master veem a igreja toda (`EscopoDeRede`).
- **Gerenciador de licenças (só na instalação do vendedor):** `$bEmauzFornecedor = true` em `Config.php` liga a tela "Licenças dos clientes" (mensalidade pelo Mercado Pago, licença manual para PIX/boleto, renovação, bloqueio, resumo de vencimentos) e o site de divulgação do produto. A igreja que compra nunca vê essas telas.
- **Site de divulgação do produto:** responde no endereço configurado em `sVendaDominioDoProduto` (só na instalação do vendedor). Os pedidos de contato aparecem na mesma tela de licenças.
- Testes: `IgrejaContextoTest`, `RedeTest`, `LicencaTest`, `AssinaturaTest`, `SiteDoProdutoTest`, `RevisaoDeVidasTest`, `TabelasPorIgrejaTest` (trava para que `igr_ID` continue filtrado).

### 2.2 Restrições da Hostinger compartilhada (decisão 4)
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

### Visão de componentes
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

## 3. Design moderno (Design System)

- **Base:** Tabler/Bootstrap 5 (já no projeto), com camada própria de tokens (cores, tipografia, espaçamentos, raios, sombras) configuráveis por igreja: logo, cor primária, cor secundária.
- **Tema claro/escuro** automático.
- **Layout novo:** barra lateral recolhível agrupada por área (Pessoas, Ministérios & Escalas, Site, Comunicação, Finanças, Relatórios, Configurações), cabeçalho com **busca global (Ctrl+K)**, notificações e atalhos.
- **Dashboard personalizável** por papel (pastor, líder de ministério, secretaria, tesouraria), com cartões arrastáveis.
- **Mobile‑first**: todas as telas novas responsivas; telas de escala pensadas para uso no celular.
- **Componentes padrão:** tabelas com filtros salvos, formulários em etapas, estados vazios ilustrados, toasts, modais de confirmação, skeleton loading.
- **Acessibilidade** (contraste AA, navegação por teclado) e **pt‑BR como idioma padrão** (datas, moeda R$, máscaras de CPF, telefone e CEP com busca de endereço).
- Entregável inicial: protótipo navegável das telas principais para validar antes de codificar.

---

## 4. Escalas de ministérios interligadas com detecção de conflitos

### 4.1 Conceito
Todas as escalas de todos os ministérios passam a compartilhar **uma única linha do tempo por pessoa**. Antes de salvar qualquer escala (manual, automática ou troca), um **Motor de Conflitos** avalia a pessoa em todos os ministérios.

### 4.2 Tipos de conflito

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

### 4.3 Funcionalidades de escala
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

### 4.4 Implementação técnica
- Novo serviço `ConflictDetector` com regras plugáveis (`ConflictRuleInterface`: `evaluate(pessoa, janela, contexto) → lista de conflitos`).
- Normalização de horário de cada ocorrência: início − antecedência da posição → fim + margem, usando o método já existente `resolveOccurrenceWindow()`.
- Novas tabelas (prefixo `vol_`/`sch_`): indisponibilidades, regras de conflito, exclusividades entre ministérios, limites por pessoa/ministério, liberações (overrides) com auditoria.
- Endpoint `POST /api/escalas/verificar` usado pelo painel em tempo real enquanto o líder monta a escala.
- Índices em (pessoa, data) para checagem rápida mesmo com milhares de escalas.
- Testes automatizados cobrindo cada regra.

---

## 5. Site da igreja administrado pelo painel (CMS)

### 5.1 Funcionalidades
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

### 5.2 Implementação técnica
- Novo módulo `Cms` com tabelas: páginas, blocos (JSON), posts, categorias, sermões, séries, menus, mídias, formulários, respostas, configurações de tema, redirecionamentos.
- Renderização no servidor com Twig (já existe no projeto) para SEO; site público na raiz do domínio e painel movido para `/painel`.
- Editor visual no painel (blocos com formulário lateral + pré‑visualização ao vivo).

---

## 6. Pesquisa

> “Pesquisa” pode significar **busca** ou **questionário**. O plano cobre os dois — confirme a prioridade.

### 6.1 Busca global inteligente
- Barra **Ctrl+K** (paleta de comandos) em todo o painel: pessoas, famílias, grupos, ministérios, escalas, eventos, páginas e posts do site, sermões, doações (conforme permissão).
- Busca **sem acento e tolerante a erros** (“joao” acha “João”), por telefone, e‑mail, CPF.
- Ações rápidas pelo resultado (“escalar”, “enviar WhatsApp”, “abrir ficha”).
- **Filtros avançados e salvos** (ex.: “jovens 18–25, sem ministério, frequentes nos últimos 3 meses”) usáveis em listas de envio.
- Busca pública no site (posts, sermões, eventos).
- Técnica: índices FULLTEXT do MySQL + novos provedores no sistema de busca existente.

### 6.2 Pesquisas e formulários (questionários)
- Construtor de formulários: múltipla escolha, caixas, escala 1–5, NPS, texto, data, upload, lógica condicional.
- Público: membros logados, link/QR Code público ou **anônimo**.
- Usos: censo de membros, avaliação pós‑evento, interesse em ministérios, satisfação, pesquisa de dons.
- Resultados com gráficos, filtros por perfil, exportação CSV/Excel.
- Respostas podem **atualizar a ficha da pessoa** (ex.: dons → sugestão de ministério).

---

## 7. Funcionalidades adicionais sugeridas (análise)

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
| — | ~~Multi‑igreja (sede + congregações/filiais)~~ | Descartado em 18/12/2026: uma igreja por instalação (decisão 1) |
| A | **Revisão de Vidas**: funil do líder até a inscrição no encontro, ficha, PIX, logística e pós‑encontro | Pedido do dono, seção 7c |
| C | **Assistente com IA**: sugerir escala, resumir sermão para o site/blog, legendas para redes sociais | Produtividade |
| — | ~~SaaS com cobrança~~ | Descartado (decisão 1) |

---

## 7b. Rede de discipulado (pastor, 12, 144…)

Decidido com o usuário: muitas igrejas funcionam em equipes de discipulado em árvore. O pastor tem seus discípulos, cada discípulo tem os seus, e assim por diante.

- **Uma pessoa pode ter mais de um discipulador.** O ramo de um líder é ele mais todos os que estão abaixo dele, em qualquer nível. O sistema não aceita círculos.
- **Cada líder vê a sua equipe (o seu ramo):** pessoas e fichas, células e relatórios, visitantes e consolidação, escalas, trilhas e pedidos de oração. Finanças e Cantina continuam por papel.
- **Sem meta de 12.** O modelo continua sendo o dos 12, mas o sistema não mostra meta nem cobra número de discípulos. A árvore mostra só quantos discípulos diretos cada um tem.
- **Outra função soma visibilidade.** Se o líder tiver outra função, ele vê também tudo o que está ligado a ela (`FuncoesDoUsuario`):
  - coordena um ministério (é coordenador dele em Ministérios): as equipes de escala do ministério, o grupo do ministério e os seus membros, quem está qualificado nas posições, os eventos do ministério e todas as escalas;
  - lidera uma equipe de escala: as pessoas qualificadas nas posições da equipe, a turma ligada a ela e as escalas da equipe;
  - lidera uma célula: os membros da célula, mesmo os que não estão no seu ramo.
  A função soma pessoas, grupos, eventos e escalas. Consolidação, Revisão de Vidas, trilhas e pedidos de oração continuam só pelo ramo.
- **Cantina:** o dia da cantina passa a ter um líder responsável (o responsável da equipe cadastrada). O líder acompanha o histórico das cantinas que a sua equipe realizou. Pastor, financeiro e Master veem todas.
- Quem tem um papel amplo (Pastor, Secretaria, Tesouraria) continua vendo a igreja toda; o filtro por ramo vale para quem é líder.

Ordem de entrega:
1. Base: tabela da rede, tela "Rede de discipulado" (árvore, ligar e remover), regras contra círculos. **Feita.**
2. Pessoas e fichas filtradas pelo ramo. **Feita.**
3. Células e relatórios; visitantes e consolidação. **Feita.**
4. Escalas, trilhas e pedidos de oração. **Feita.**
5. Cantina: dia ligado ao líder e histórico por ramo. **Feita.**
6. Grupos e eventos por ramo (o evento da igreja toda continua de todos), árvore com gerações, líder traz para a equipe quem ainda está fora da rede. **Feita.**
7. Tirar a meta de 12 da tela e somar ao ramo o que pertence às outras funções do líder. **Feita.**

## 7c. Revisão de Vidas

Encontro de 3 dias num sítio, periódico. Cada pessoa tem um líder que a acompanha por um funil de consolidação até a inscrição, com lembretes e tarefas automáticas.

- Base, funil e tarefas (tabelas `revisao_*`, telas em `/v2/revisao`). **Feita.**
- Visão da equipe: funil por líder, resumo por líder, aba "Da minha equipe" nas tarefas. **Feita.**
- Ficha de inscrição pelo link (emergência, saúde, LGPD); pagamento por PIX com inscrição automática; botão de WhatsApp com a mensagem da etapa; logística (quartos, servos, transporte, check‑in por QR); pós‑encontro para célula e trilha; indicadores; indicação pelo app do membro (cai no funil do discipulador de quem indicou). **Feita.**

## 7d. Licenças e site de divulgação (só na instalação do vendedor)

- Gerenciador de licenças em `/v2/assinaturas`: responsável, telefone, data de ativação, filtros por situação, busca e edição. Não existe um segundo módulo de licenças. **Feita.**
- Site de divulgação do Emauz com página de privacidade; a chave `bVendaSiteNoAr` tira o site do ar e há uma prévia em `/v2/assinaturas/site`. **Feita.**
- Deploy na Hostinger por GitHub Actions. **Feita.**

## 8. Roadmap por fases (ordem definida)

Estimativas em **sprints de 2 semanas** (1 desenvolvedor full‑stack + IA), aproximadas.
Critério da ordem: primeiro o que **mexe em tudo** (fundação, design), depois o que **mais pesa no dia a dia** (escalas), depois o que **depende dos anteriores** (site lê eventos e ministérios; WhatsApp e app servem às escalas).

| Fase | Entregas | Sprints |
|---|---|---|
| **0. Fundação** | Nova base, CI próprio, pacote de deploy para Hostinger, cron de tarefas, pt‑BR padrão, máscaras BR (CPF/CEP/telefone), **uma igreja por instalação e modelo de equipes (G12)**, LGPD básico (consentimento, política) | 2 |
| **1. Design System** | Protótipo navegável → tokens, layout novo, dashboard por papel, tema escuro; migração das 10 telas mais usadas | 3 |
| **2. Escalas + Conflitos** | Motor de conflitos (entre ministérios **e entre igrejas**), indisponibilidade, matriz, gerador automático, confirmações, painel do líder | 4 |
| **3. Site/CMS** | Um site por igreja (domínio próprio), páginas por blocos, temas, menus, mídia, blog, sermões, ao vivo, formulários públicos, SEO | 4 |
| **4. Pesquisa** | Busca Ctrl+K sem acento + filtros salvos; construtor de pesquisas/questionários com resultados | 2 |
| **5. App do membro (PWA) + WhatsApp** | Escalas, confirmação, troca e indisponibilidade pelo celular; lembretes via WhatsApp/e‑mail/push | 3 |
| **6. Visitantes + Células** | Funil de consolidação de visitantes (alimentado pelo formulário do site), células com relatório semanal e mapa | 3 |
| **7. Contribuições e eventos** | PIX/contribuição online, recibos, eventos com inscrição e pagamento, check‑in por QR | 3 |
| **8. Operação da igreja** | Check‑in infantil seguro, repertório do louvor ligado à escala, reserva de salas/patrimônio (usa o motor de conflitos) | 3 |
| **9. Cuidado e gestão** | Trilhas de discipulado, pedidos de oração, gabinete pastoral, financeiro ampliado, indicadores consolidados da rede, LGPD completo | 4 |
| **10. Futuro** | Assistente com IA | — |

Cada fase termina com: testes automatizados (PHP unit + Cypress), revisão de segurança, documentação e versão para validação.

---

## 9. Riscos e cuidados
- **Divergência do upstream:** manter código novo em módulos separados e sincronizar correções do ChurchCRM periodicamente.
- **Marca e licença:** usar nome próprio; manter `LICENSE` MIT e créditos ao ChurchCRM.
- **Telas legadas:** migração gradual; nem tudo ganha o novo visual na primeira versão.
- **Dados sensíveis:** criptografia de backups, permissões finas, auditoria (LGPD).
- **WhatsApp/PIX:** dependem de contas e custos de terceiros (Meta, gateway de pagamento).

---

## 10. Pendências
- **Marca:** nome, logo e cores definitivos (a troca é por configuração).
- **Contas de terceiros** quando chegar a fase correspondente: WhatsApp (Meta ou provedor), gateway PIX, conta Hostinger com SSH.
