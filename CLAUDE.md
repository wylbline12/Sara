# SARA — guia de desenvolvimento

Projeto próprio derivado do ChurchCRM (`wylbline12/sara`). Plano e ordem das fases: `docs/sara/PLANEJAMENTO.md`.

## Regras do SARA (prevalecem sobre os cartões herdados do ChurchCRM)

- Branch principal: `main`. Trabalho em `feature/<curto>` ou `fix/<curto>`.
- Ignore nos cartões herdados tudo que é do processo do ChurchCRM: issues/rótulos/milestones em `ChurchCRM/CRM`, atribuir issues a revisores do upstream, PRs a partir de fork, CodeRabbit, pipeline de marketing (`playwright/`) e cdn.churchcrm.io.
- Textos de interface em pt‑BR por padrão, sempre dentro de `gettext()` / `i18next.t()`.
- Uma igreja por instalação, modelo de licenças: cada venda é uma instalação nova com banco próprio. Não há seletor de igreja nem multi‑igreja; `IgrejaContexto::id()` é a igreja da instalação.
- Equipes (G12): toda tela de pessoas, células, consolidação, Revisão de Vidas e cantina respeita `EscopoDeRede`. Cada líder vê o seu ramo; pastor, secretaria, tesouraria e Master veem a igreja toda.
- Recursos só do vendedor (gerenciador de licenças, site do produto) existem apenas quando `$bEmauzFornecedor = true` em `Config.php`, ligado só na instalação do vendedor.
- Alvo de produção: Hostinger compartilhada (PHP 8.4, MySQL). Nada que exija processo contínuo, Node ou Docker no servidor; tarefas em segundo plano rodam por cron.
- Identidade visual: fonte Sora (texto e títulos) em `src/skin/scss/_sara-identidade.scss`, o único arquivo que pode trocar a fonte do Tabler. Nome de exibição, logo e cores (primária, secundária, destaque) são da igreja, em Admin → Identidade visual (`IdentidadeVisual`), e valem no painel e no site. A primária do painel é a da conta do usuário (`data-bs-theme-primary`) ou, se ele não escolheu, a da igreja (CSS gerado em `Header.php`).
- Código novo do SARA em módulos próprios para facilitar a sincronização com o upstream (`docs/sara/UPSTREAM.md`).

## Padrões de código herdados (continuam valendo)

## Skills

Index: [`.agents/skills/churchcrm/SKILL.md`](.agents/skills/churchcrm/SKILL.md).
How to edit a skill: [`.agents/skills/churchcrm/skill-architecture.md`](.agents/skills/churchcrm/skill-architecture.md).
Load the card for the task. Do not load every skill.

| Task | Start |
|------|-------|
| Review a PR | `maintainer-review-gates.md` → `pr-review.md` |
| Address review comments | `.agents/skills/pr-review-fix.md` → `git-workflow.md` |
| Commit / PR | `git-workflow.md` |
| UI | `frontend-development.md` |
| i18n | `i18n-localization.md` |
| Security | `security-best-practices.md` → `authorization-security.md` |
| Plugin | `plugin-system.md` → `plugin-registry.md` |
| Tests, permission tests | `cypress-testing.md` |
| CI failure, seed or schema change | `ci-test-infrastructure.md` |
| API | `api-development.md` → `service-layer.md` |

Always-on:

@.agents/skills/churchcrm/code-standards.md

@.agents/skills/churchcrm/git-workflow.md

Keep these heading names (this file links them):
[Task approval covers commit and push](.agents/skills/churchcrm/git-workflow.md),
[Mandatory Pre-Push Biome Check](.agents/skills/churchcrm/git-workflow.md),
[Strict vs Loose Comparisons](.agents/skills/churchcrm/code-standards.md).

