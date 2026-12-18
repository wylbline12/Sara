# Instalar um cliente novo (VPS)

Um cliente = um sistema próprio: pasta, banco MySQL e domínio só dele.

## Uma vez no servidor
- Ubuntu com nginx, PHP 8.4 (fpm, mysql, intl, gd, mbstring, sodium, zip), MySQL, `unzip`, `certbot` e Node 20+.
- Na `Config.php` do cliente deixe `$bEmauzFornecedor = false` (o padrão). Só a instalação do vendedor liga `true`, para mostrar a tela de licenças e o site de divulgação.
- Copiar `scripts/venda/provisionar.js` e `scripts/venda/licenca.js` para a mesma pasta do servidor.
- Baixar o pacote `Emauz-X.Y.Z.N.zip` da última versão publicada.
- A chave privada de licenças fica **no seu computador**: emita a licença lá (`licenca.js emitir`) e passe o texto em `--licenca`. Só deixe a chave no servidor se for inevitável.

## Por cliente
```bash
node provisionar.js --simular --cliente "Igreja X" --slug igrejax --dominio igrejax.emauz.com.br \
  --pacote Emauz-7.9.0.42.zip --plano completo --ate 2027-12-31 --licenca "TEXTO_DA_LICENCA"
```
Conferido o plano, repita sem `--simular`. No fim ele imprime a senha do administrador (uma vez) e o que falta: ligar o site no nginx, `certbot`, o cron e o DNS.

Se qualquer passo falhar, o banco, o usuário e a pasta criados são removidos.

## Atualizar todos os clientes
```bash
node atualizar-clientes.js --simular --pacote Emauz-7.9.0.45.zip
node atualizar-clientes.js --pacote Emauz-7.9.0.45.zip            # todos
node atualizar-clientes.js --pacote Emauz-7.9.0.45.zip --so igrejax   # só um (bom para testar primeiro)
```
Para cada cliente, na ordem: backup do banco e dos arquivos (em `backups/` da pasta dele), troca do código (sem tocar em `Config.php`, fotos, logos, arquivos do site e logs) e abertura do site até o sistema terminar as mudanças do banco. Se um cliente falhar, o lote **para** ali, nenhum dos seguintes é tocado, e o comando diz onde está o backup. Copie também `scripts/deploy/backup-servidor.php` para o servidor (ou use `--backup-script`).

Boa prática: atualize primeiro uma igreja de teste (`--so`), confira no navegador e só então rode para todas.

## Não testado
Os dois comandos foram testados só com comandos simulados. Nenhuma instalação nem atualização real foi feita num servidor ainda, e a volta para trás (restaurar o backup de um cliente) é manual.
