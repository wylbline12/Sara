# Deploy automático na Hostinger

Quando você publica uma versão nova do SARA no GitHub, o CI monta o pacote, faz um backup no servidor e envia os arquivos novos para o site. No primeiro acesso depois disso, o próprio SARA aplica as mudanças de banco de dados, como numa atualização manual.

Enquanto a configuração abaixo não estiver completa, o deploy fica desligado e nada é enviado.

## Como funciona

1. Você publica uma versão no GitHub (*Releases → Draft a new release*, com uma tag nova como `v7.9.0.29`).
2. O CI roda o build e os testes, e anexa o pacote `SARA-….zip` à versão.
3. O job **Deploy na Hostinger** entra no servidor por SSH:
   - grava um backup do banco e dos arquivos do site em `~/sara-backups` (fora do `public_html`, guarda os 5 mais recentes);
   - envia os arquivos novos. `Include/Config.php`, fotos de pessoas e famílias, logo da igreja, mídia do site e logs nunca são trocados nem apagados;
   - abre o endereço do site e falha se ele responder com erro.
4. Se o backup falhar, o envio não acontece e o site fica como estava.

Um merge na `main` sozinho não publica nada: só uma versão publicada vai para o ar. Cada push na `main` deixa o pacote como artefato `sara-pacote` na execução do CI (*Actions → CI → a execução → Artifacts*), guardado por 3 dias, para quem quer instalar à mão. Se a cota de artefatos do Actions estiver cheia, o upload falha sem derrubar o build.

## Configuração (uma vez só)

### 1. Ligar o SSH na Hostinger

No hPanel: **Sites → Gerenciar → Avançado → Acesso SSH**. Ative o SSH e anote:

- o **IP** do servidor;
- a **porta** (normalmente `65002`);
- o **usuário** (algo como `u123456789`).

O SSH está nos planos Premium, Business e superiores.

### 2. Criar uma chave só para o deploy

No seu computador (no Windows, use o PowerShell; no Mac, o Terminal):

```bash
ssh-keygen -t ed25519 -C deploy-sara -f sara-deploy -N ""
```

Isso cria dois arquivos:

- `sara-deploy.pub` (pública): no hPanel, em **Acesso SSH → Chaves SSH → Adicionar chave**, cole o conteúdo dele;
- `sara-deploy` (privada): vai para o GitHub no passo 4 e não deve ir para mais nenhum lugar.

### 3. Anotar a identidade do servidor

Ainda no seu computador, troque o IP:

```bash
ssh-keyscan -p 65002 123.45.67.89
```

Guarde as linhas que aparecerem (as que começam com `[123.45.67.89]:65002`). Elas garantem que o deploy só fala com o seu servidor. Use o mesmo IP do secret `HOSTINGER_HOST`. Se o deploy falhar com "não tem nenhuma chave do servidor", o log mostra as linhas que o servidor apresenta: confira a impressão digital no hPanel e salve-as no secret.

### 4. Cadastrar no GitHub

No repositório: **Settings → Secrets and variables → Actions**.

Na aba **Secrets** (ninguém consegue ler depois de salvo):

| Nome | Valor |
|------|-------|
| `HOSTINGER_HOST` | IP do servidor |
| `HOSTINGER_PORTA` | porta SSH (se não for 65002) |
| `HOSTINGER_USUARIO` | usuário SSH, ex. `u123456789` |
| `HOSTINGER_SSH_KEY` | conteúdo inteiro do arquivo `sara-deploy` (a chave privada) |
| `HOSTINGER_KNOWN_HOSTS` | as linhas do `ssh-keyscan` |

Na aba **Variables**:

| Nome | Valor |
|------|-------|
| `HOSTINGER_PASTA_SITE` | pasta do site a partir da pasta do usuário, ex. `domains/minhaigreja.com.br/public_html` |
| `HOSTINGER_URL` | endereço do site, ex. `https://minhaigreja.com.br/` (opcional, para a conferência no fim) |
| `HOSTINGER_DEPLOY` | `sim` (liga o deploy; apague ou troque para desligar) |

### 5. Aprovação antes de cada deploy (recomendado)

Em **Settings → Environments → producao → Required reviewers**, marque você mesmo. Cada deploy espera um clique seu em *Review deployments* antes de mexer no servidor.

O ambiente `producao` aparece ali depois do primeiro deploy, ou você pode criá-lo antes com esse nome.

## Se algo der errado

- **O job falhou antes de "Enviar a nova versão":** nada mudou no site. A mensagem de erro diz o que falta configurar.
- **O site ficou com erro depois do envio:** os backups estão em `sara-backups`, na pasta do usuário, pelo Gerenciador de arquivos do hPanel.
  - `banco-DATA.sql.gz`: importe pelo phpMyAdmin (*Bancos de dados → phpMyAdmin → Importar*).
  - `site-DATA.tar.gz`: extraia por cima da pasta do site.
- **Refazer um deploy:** na aba Actions, abra a execução da versão e use *Re-run jobs*.
- **"Connection reset by peer" / "kex_exchange_identification" no passo "Conectar ao servidor":** a Hostinger recusou a conexão SSH do GitHub antes de qualquer login (bloqueio temporário do firewall, não é a chave nem o known_hosts). O job tenta por uns 5 minutos e não envia nada se não conseguir. Espere alguns minutos e use *Re-run jobs*; se repetir por horas, peça ao suporte da Hostinger para liberar SSH dos IPs do GitHub Actions na porta 65002.
