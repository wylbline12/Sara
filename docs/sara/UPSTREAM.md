# Sincronização com o ChurchCRM (upstream)

O SARA começou como cópia do ChurchCRM 7.9.0 (licença MIT), sem o histórico do projeto original.

- Repositório de origem: https://github.com/ChurchCRM/CRM
- Último commit sincronizado: `eb6f03fbe826a515df81222ea4c6215bfe1d2b0a` (ChurchCRM 7.9.1, 18/12/2026)
- Commit de origem da cópia: `6c81a8a03ccd0a2bbd2f30451c0c1b48b730c5fc`

## Trazer correções do ChurchCRM

1. Buscar o upstream sem baixar todo o histórico:
   `git remote add upstream https://github.com/ChurchCRM/CRM.git`
   `git fetch --filter=blob:none upstream master`
2. Fazer o merge de 3 vias com o último commit sincronizado como base, sem levar o histórico do upstream para o SARA.
   O enxerto (`git replace`) fica só no clone local e é removido no fim:
   `git replace --graft $(git rev-list --max-parents=0 HEAD) <último commit sincronizado>`
   `git merge --squash --no-commit upstream/master`
   `git replace -d $(git rev-list --max-parents=0 HEAD)`
   Na próxima sincronização, use como base o commit sincronizado acima (enxerte a raiz do SARA nele).
3. Devolver ao estado do SARA o que é processo do ChurchCRM e não vem para cá: `.agents`, `.claude`, `.github`, `.githooks`,
   `docker`, `docs` (fora `docs/sara`), `playwright`, `changelog`, `README.md`, `CLAUDE.md`, `AGENTS.md`, `CONTRIBUTING.md`,
   `DEVELOPING.md`, `ONBOARDING.md`. Arquivos que o SARA apagou continuam apagados.
4. Resolver os conflitos, rodar build, lint e testes e atualizar o commit sincronizado neste arquivo.

## Versão do banco

O SARA numera as próprias mudanças de banco como `<versão do ChurchCRM>.<n>` (7.9.0.1 … 7.9.0.46).
Ao subir a versão do ChurchCRM, o passo `current` de `src/mysql/upgrade.json` parte da última versão do SARA
(por exemplo `7.9.0.46` → `7.9.1`) e roda os scripts do upstream que o SARA ainda não tinha, inclusive os que o
ChurchCRM acrescentou à própria versão anterior depois da cópia. As próximas mudanças do SARA seguem como `7.9.1.1`, `7.9.1.2`…

Código próprio do SARA fica em módulos separados (ver `docs/sara/PLANEJAMENTO.md`, seção 2) para reduzir conflitos.
