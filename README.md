# SARA — Sistema de Gestão para Igrejas

> Nome provisório. Sistema multi‑igreja (sede, congregações e filiais) para uso próprio.

Funcionalidades planejadas além da base:

- **Escalas de ministérios interligadas** com detecção de conflitos entre ministérios e entre igrejas
- **Site de cada igreja administrado pelo painel** (páginas por blocos, blog, pregações, formulários)
- **Busca global** sem acento e **pesquisas/questionários**
- **Design moderno**, tema escuro, mobile‑first
- App do membro (PWA), WhatsApp, PIX, células, consolidação de visitantes, LGPD

Planejamento completo e ordem das fases: [docs/sara/PLANEJAMENTO.md](docs/sara/PLANEJAMENTO.md).

## Hospedagem

Alvo: **Hostinger, hospedagem compartilhada** (PHP 8.4 + MySQL/MariaDB). O pacote de instalação é gerado pelo CI; no servidor não é preciso Node nem Composer.

## Desenvolvimento

Ambiente local com Docker — ver [DEVELOPING.md](DEVELOPING.md) e [docker/README.md](docker/README.md).

## Créditos e licença

Baseado no [ChurchCRM](https://github.com/ChurchCRM/CRM), licença MIT (ver [LICENSE](LICENSE)).
Sincronização com o projeto original: [docs/sara/UPSTREAM.md](docs/sara/UPSTREAM.md).
