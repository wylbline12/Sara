# Instalação na Hostinger (hospedagem compartilhada)

## 1. Pegar o pacote

O pacote pronto é gerado pelo CI do GitHub; o servidor não precisa de Node nem de Composer.

- **Versão publicada:** em *Releases* do repositório, baixe `SARA-<versão>.zip`.
- **Versão de teste:** em *Actions* → execução do CI → artefato `sara-pacote`.

## 2. Preparar a hospedagem (hPanel)

1. **PHP:** *Avançado → Configuração do PHP* → versão **8.4**. Na aba *Extensões do PHP*, confirme: `bcmath`, `curl`, `fileinfo`, `gd`, `gettext`, `iconv`, `intl`, `mbstring`, `pdo_mysql`, `zip`.
2. **Opções do PHP:** `memory_limit` 256M ou mais, `upload_max_filesize` e `post_max_size` 64M, `max_execution_time` 120.
3. **Banco de dados:** *Bancos de dados → MySQL* → crie banco, usuário e senha. Anote os três e o servidor (normalmente `localhost`).
4. **SSL:** ative o certificado gratuito do domínio.

## 3. Enviar os arquivos

1. *Arquivos → Gerenciador de arquivos* → abra `public_html` (ou a pasta do domínio/subdomínio).
2. Envie o `SARA-<versão>.zip` e use **Extrair** ali mesmo. O `index.php` deve ficar direto na pasta do domínio.
3. Apague o `.zip` depois de extrair.

Para usar numa subpasta (ex.: `seudominio.com.br/painel`), extraia dentro dela.

## 4. Assistente de instalação

Abra o domínio no navegador. O assistente pede os dados do banco do passo 2, cria as tabelas e o primeiro administrador.
Idioma, fuso horário (America/Sao_Paulo), moeda (R$) e formatos de data já vêm no padrão brasileiro.

Depois de entrar, cadastre as igrejas da rede em **Admin → Igrejas** (ou no seletor de igreja no topo → *Gerenciar igrejas*).

## 5. Tarefas agendadas (cron)

Lembretes de escala, e-mails de aniversário e outras rotinas rodam pelo agendador.

hPanel → *Avançado → Cron Jobs* → **Personalizado**:

- Comando: `/usr/bin/php /home/SEU_USUARIO/domains/SEU_DOMINIO/public_html/cli/timerjobs.php`
- Frequência: a cada 5 minutos (`*/5 * * * *`)

Troque `SEU_USUARIO` e `SEU_DOMINIO` pelo caminho mostrado no Gerenciador de arquivos.
Sem o cron, as rotinas ainda rodam quando alguém usa o sistema, mas sem horário garantido.

## 6. E-mail

*Admin → Configurações → E-mail*: use a conta de e-mail da própria Hostinger (servidor `smtp.hostinger.com`, porta 465, SSL) ou um provedor externo. A Hostinger limita a quantidade de envios por dia.

## 7. Privacidade (LGPD)

Em **Admin → Pessoas → Privacidade (LGPD)**:

- preencha o **Encarregado dos dados** (nome e e-mail ou telefone de quem atende pedidos sobre dados pessoais);
- revise a **Política de Privacidade**. Vazia, vale o modelo do SARA. Linhas que começam com `# ` viram títulos, e `{igreja}` e `{encarregado}` são trocados pelos dados cadastrados;
- deixe ligado **Exigir consentimento no autocadastro**.

A política fica pública em `/portal/privacidade`. No cadastro de cada pessoa, a secretaria marca a autorização dada em papel ou de viva voz, e o sistema guarda a data.

## Atualizar para uma versão nova

1. Faça um backup pelo próprio sistema (*Admin → Backup*) e baixe-o.
2. Extraia o pacote novo **por cima** da pasta atual. `Include/Config.php`, fotos e logos ficam preservados porque não vêm no pacote.
3. Entre no sistema: as mudanças de banco de dados são aplicadas automaticamente no primeiro acesso.

## Site público e vários domínios

O site de cada igreja é montado em **Site da igreja**, no menu lateral. Quem não é administrador precisa da permissão *Editar o site* (Admin → Usuários → editar → permissões individuais), e edita o site da igreja ativa no seletor do topo.

- Enquanto o site não está marcado como **publicado**, nada muda: quem abre o endereço principal vai para a tela de entrada.
- Publicado, o endereço principal mostra a página inicial do site da **sede** para quem não entrou no sistema. A equipe que já entrou continua indo para o painel, e a entrada fica no link *Entrar* do rodapé (ou em `/session/`).
- Cada página tem um endereço próprio (`/visite`, `/sobre-nos`). Endereços que o sistema já usa (`/people`, `/admin`, `/api`...) não podem ser escolhidos.
- Para uma congregação ter o próprio site, aponte um domínio adicional para a **mesma pasta** da instalação (*hPanel → Domínios → Domínio adicional*) e informe esse domínio em *Site da igreja → Domínio próprio*, com a congregação ativa no seletor. O `www.` é aceito automaticamente.

### Fotos do site

As fotos ficam em *Site da igreja → Biblioteca de mídia*. Cada foto enviada é convertida para WebP em até quatro larguras (480, 960, 1600 e 2400 pixels, sem ampliar), e o site entrega a menor que preenche a tela de quem visita. O arquivo original não é guardado.

- Os arquivos ficam em `Images/Site/<número da igreja>/`. O pacote de atualização não traz essa pasta, então as fotos ficam preservadas ao atualizar. Inclua a pasta no seu backup de arquivos.
- O limite por foto é 15 MB, ou menos se `upload_max_filesize` e `post_max_size` do PHP forem menores. A tela mostra o limite em vigor.
- A conversão usa a extensão GD do PHP com suporte a WebP, que a Hostinger já traz ligada.
- Uma foto que ainda aparece em alguma página não pode ser excluída: a tela diz em quais páginas ela está.
