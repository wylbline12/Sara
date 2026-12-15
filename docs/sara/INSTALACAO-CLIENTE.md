# Instalar um cliente novo (VPS)

Um cliente = um sistema próprio: pasta, banco MySQL e domínio só dele.

## Uma vez no servidor
- Ubuntu com nginx, PHP 8.4 (fpm, mysql, intl, gd, mbstring, sodium, zip), MySQL, `unzip`, `certbot` e Node 20+.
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

## Não testado
O comando foi testado só com comandos simulados. A primeira instalação real num servidor ainda não foi feita.
