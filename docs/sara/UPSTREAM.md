# Sincronização com o ChurchCRM (upstream)

O SARA começou como cópia do ChurchCRM 7.9.0 (licença MIT), sem o histórico do projeto original.

- Repositório de origem: https://github.com/ChurchCRM/CRM
- Commit de origem: `6c81a8a03ccd0a2bbd2f30451c0c1b48b730c5fc`

## Trazer correções do ChurchCRM

1. Buscar o upstream sem baixar todo o histórico:
   `git fetch --filter=blob:none upstream master`
2. Gerar o diff entre o commit de origem acima e o novo commit desejado e aplicar com 3 vias:
   `git diff <origem> <novo> -- src orm | git apply -3`
3. Resolver conflitos, rodar os testes e atualizar o commit de origem neste arquivo.

Código próprio do SARA fica em módulos separados (ver `docs/sara/PLANEJAMENTO.md`, seção 2) para reduzir conflitos.
