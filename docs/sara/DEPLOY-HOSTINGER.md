# Deploy automático na Hostinger

A cada merge na `main`, o workflow **Deploy Hostinger** (`.github/workflows/deploy-hostinger.yml`) faz o seguinte:

1. Espera o **CI** da `main` terminar. Se o CI falhar (build, lint ou testes), nada é enviado.
2. Baixa o pacote `SARA-x.zip` que o próprio CI montou (com `vendor/` do Composer e o CSS/JS compilados).
3. Envia o pacote por SSH (`scp`) para a pasta pessoal da conta e o extrai **por cima** da pasta do site com o PHP do servidor.
4. Se a variável `SARA_URL` existir, abre o site e falha se ele não responder com 2xx.

É o mesmo que a atualização manual de `INSTALACAO-HOSTINGER.md`: `Include/Config.php`, fotos, logos e `Images/Site/` não vêm no pacote e ficam como estão. As mudanças de banco são aplicadas no primeiro acesso depois do deploy.

Enquanto os secrets não existirem, o workflow só mostra um aviso e termina sem erro.

Para reenviar a versão atual da `main` (por exemplo, depois de restaurar um backup), abra *Actions → Deploy Hostinger → Run workflow*.

## 1. Liberar o SSH na Hostinger

hPanel → *Avançado → Acesso SSH*:

1. Ative o acesso SSH (o seu plano precisa ter SSH; os planos de entrada às vezes não têm).
2. Anote o **IP/host**, a **porta** (na compartilhada é `65002`) e o **usuário** (algo como `u123456789`).

## 2. Criar a chave do deploy

No seu computador, crie uma chave só para o GitHub, sem senha:

```bash
ssh-keygen -t ed25519 -C "deploy-sara" -f sara-deploy -N ""
```

Isso gera dois arquivos:

- `sara-deploy.pub` (pública): no hPanel, *Acesso SSH → Chaves SSH → Adicionar chave SSH*, cole o conteúdo.
- `sara-deploy` (privada): vai para o secret `HOSTINGER_SSH_KEY`. Depois de cadastrar, apague o arquivo do computador.

Pegue também a chave do servidor, para o GitHub conferir que está falando com a Hostinger certa:

```bash
ssh-keyscan -p 65002 SEU_HOST
```

E descubra o caminho da pasta do site entrando uma vez por SSH (`ssh -p 65002 USUARIO@HOST`) e rodando `cd domains/SEU_DOMINIO/public_html && pwd`.

## 3. Cadastrar os secrets no GitHub

Repositório → *Settings → Secrets and variables → Actions → New repository secret*:

| Secret | Obrigatório | Exemplo |
|---|---|---|
| `HOSTINGER_SSH_HOST` | sim | `185.123.45.67` |
| `HOSTINGER_SSH_PORT` | não (padrão `65002`) | `65002` |
| `HOSTINGER_SSH_USER` | sim | `u123456789` |
| `HOSTINGER_SSH_KEY` | sim | conteúdo inteiro de `sara-deploy`, de `-----BEGIN` a `-----END ...-----` |
| `HOSTINGER_SSH_KNOWN_HOSTS` | recomendado | a saída do `ssh-keyscan` acima |
| `HOSTINGER_DEPLOY_PATH` | sim | `/home/u123456789/domains/igreja.com.br/public_html` |

Na aba *Variables* (não é secret), opcional:

| Variável | Exemplo |
|---|---|
| `SARA_URL` | `https://igreja.com.br/` |

Sem `HOSTINGER_SSH_KNOWN_HOSTS`, o workflow lê a chave do servidor na hora e mostra um aviso. Funciona, mas cadastrar o secret evita que o deploy aceite um servidor falso.

`HOSTINGER_DEPLOY_PATH` precisa ser um caminho absoluto e a pasta já precisa existir. O deploy nunca cria a pasta, para um erro de digitação não espalhar arquivos em outro lugar.

## 4. Primeira instalação

Se a pasta do site estiver vazia, o primeiro deploy só copia os arquivos. Abra o domínio e siga o assistente de instalação (`INSTALACAO-HOSTINGER.md`, passo 4).

## Aprovação antes de publicar (opcional)

O job usa o ambiente **producao** do GitHub. Em *Settings → Environments → producao* você pode exigir que alguém aprove cada deploy (*Required reviewers*), ou mover os secrets para dentro do ambiente.

## Antes de cada merge

O deploy extrai os arquivos em cima do site no ar: durante alguns segundos o site pode misturar arquivos das duas versões. A Hostinger faz backup diário, mas para mudanças grandes de banco de dados faça um backup em *Admin → Backup* antes do merge.

## Quando falhar

- `Secrets ausentes`: falta um dos secrets da tabela.
- `Permission denied (publickey)`: a chave pública não foi adicionada no hPanel, ou o `HOSTINGER_SSH_KEY` não tem a chave privada inteira.
- `Host key verification failed`: o `HOSTINGER_SSH_KNOWN_HOSTS` não bate com o servidor. Rode o `ssh-keyscan` de novo.
- `A pasta do site não existe`: confira o `HOSTINGER_DEPLOY_PATH`.
- `O site respondeu 500`: os arquivos já foram trocados. Veja o log de erros do PHP no hPanel; para voltar, reverta o merge na `main` (o CI e o deploy rodam de novo com a versão anterior) ou restaure o backup.
