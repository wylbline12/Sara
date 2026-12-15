#!/usr/bin/env node
/**
 * Instala o Emauz para um cliente novo, com um comando, no servidor (VPS) do vendedor.
 *
 *   node provisionar.js --cliente "Igreja X" --slug igrejax --dominio igrejax.emauz.com.br \
 *        --pacote /caminho/Emauz-7.9.0.42.zip --plano completo --ate 2027-12-31 --chave chave-privada.pem
 *   (acrescente --simular para só ver o que seria feito)
 *
 * Passos: banco e usuário MySQL próprios → arquivos do pacote → Include/Config.php →
 * instalação do banco e do administrador → nome da igreja e licença → site do nginx e cron.
 * O MySQL é acessado pelo usuário root do servidor (socket); a senha do banco e a do
 * administrador são geradas aqui e impressas uma vez no final.
 */
const crypto = require('node:crypto');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { emitir } = require('./licenca');

const BASE_PADRAO = '/var/www/clientes';

function argumento(args, nome) {
    const i = args.indexOf(`--${nome}`);
    return i >= 0 ? args[i + 1] : undefined;
}

function validar(o) {
    const erros = [];
    if (!o.cliente || o.cliente.trim().length < 2) erros.push('Informe --cliente (nome da igreja).');
    if (!/^[a-z][a-z0-9]{1,23}$/.test(o.slug ?? '')) erros.push('--slug deve ter 2 a 24 letras minúsculas ou números, começando por letra.');
    if (!/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/.test(o.dominio ?? '')) erros.push('--dominio inválido (ex.: igrejax.emauz.com.br).');
    if (!o.pacote) erros.push('Informe --pacote (arquivo Emauz-X.zip).');
    if (!['essencial', 'completo', 'rede'].includes(o.plano)) erros.push('--plano deve ser essencial, completo ou rede.');
    if (!/^\d{4}-\d{2}-\d{2}$/.test(o.ate ?? '') || Number.isNaN(Date.parse(o.ate))) erros.push('--ate deve ser uma data AAAA-MM-DD.');
    if (!o.chave && !o.licenca) erros.push('Informe --chave (chave privada) ou --licenca (texto já emitido).');
    return erros;
}

function nomes(slug) {
    return { banco: `emz_${slug}`, usuario: `emz_${slug}` };
}

function escaparPhp(valor) {
    return String(valor).replace(/\\/g, '\\\\').replace(/'/g, "\\'");
}

function gerarConfig(modelo, { senhaBanco, slug, dominio }) {
    const { banco, usuario } = nomes(slug);
    const valores = {
        '||DB_SERVER_NAME||': 'localhost',
        '||DB_SERVER_PORT||': '3306',
        '||DB_NAME||': banco,
        '||DB_USER||': usuario,
        '||DB_PASSWORD||': senhaBanco,
        '||ROOT_PATH||': '',
        '||URL||': `https://${dominio}/`,
        '// ||WIZARD_INSTALL||': '$installedByWizard = true;',
        '// ||SETUP_LOCALE||': "$setupLocale = 'pt_BR';",
    };
    return modelo.replace(/\|\|[A-Z_]+\|\||\/\/ \|\|[A-Z_]+\|\|/g, (m) => (m in valores ? (m.startsWith('//') ? valores[m] : escaparPhp(valores[m])) : m));
}

function sqlDoBanco({ slug, senhaBanco }) {
    const { banco, usuario } = nomes(slug);
    return [
        `CREATE DATABASE \`${banco}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`,
        `CREATE USER '${usuario}'@'localhost' IDENTIFIED BY '${senhaBanco}';`,
        `GRANT ALL PRIVILEGES ON \`${banco}\`.* TO '${usuario}'@'localhost';`,
        'FLUSH PRIVILEGES;',
    ].join('\n');
}

function scriptDeConfiguracao({ cliente, licenca }) {
    return `<?php
require __DIR__ . '/Include/Config.php';
use ChurchCRM\\dto\\SystemConfig;
use ChurchCRM\\model\\ChurchCRM\\IgrejaQuery;
SystemConfig::setValue('sChurchName', '${escaparPhp(cliente)}');
SystemConfig::setValue('sLicenca', '${escaparPhp(licenca)}');
$igreja = IgrejaQuery::create()->orderById()->findOne();
if ($igreja !== null) {
    $igreja->setNome('${escaparPhp(cliente)}');
    $igreja->save();
}
echo "ok\\n";
`;
}

function vhostNginx({ slug, dominio, pasta }) {
    return `server {
    listen 80;
    server_name ${dominio};
    root ${pasta};
    index index.php;
    client_max_body_size 64m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    location ~ \\.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }
    location ~ /\\.(?!well-known) { deny all; }
    access_log /var/log/nginx/${slug}.access.log;
    error_log /var/log/nginx/${slug}.error.log;
}
`;
}

function linhaDeCron({ pasta }) {
    return `*/5 * * * * www-data /usr/bin/php ${pasta}/cli/timerjobs.php >/dev/null 2>&1`;
}

function senhaAleatoria(bytes) {
    return crypto.randomBytes(bytes).toString('hex');
}

function planejar(o) {
    const base = o.base ?? BASE_PADRAO;
    const pasta = path.join(base, o.slug, 'public_html');
    return [
        `criar o banco ${nomes(o.slug).banco} e o usuário de mesmo nome`,
        `descompactar ${o.pacote} em ${pasta}`,
        `gravar ${pasta}/Include/Config.php`,
        'instalar o banco e o administrador (primeira execução)',
        `gravar o nome "${o.cliente}" e a licença do plano ${o.plano} até ${o.ate}`,
        `gravar o site do nginx em ${path.join(base, o.slug)}/nginx.conf e a linha do cron em ${path.join(base, o.slug)}/cron.txt`,
    ];
}

function executar(o, { rodar = (cmd, args, opcoes) => execFileSync(cmd, args, { stdio: ['pipe', 'inherit', 'inherit'], ...opcoes }) } = {}) {
    const base = o.base ?? BASE_PADRAO;
    const raiz = path.join(base, o.slug);
    const pasta = path.join(raiz, 'public_html');
    if (fs.existsSync(raiz)) throw new Error(`${raiz} já existe: este cliente já foi instalado.`);
    if (!fs.existsSync(o.pacote)) throw new Error(`Pacote não encontrado: ${o.pacote}`);
    const licenca = o.licenca ?? emitir({ chavePrivada: fs.readFileSync(o.chave), cliente: o.cliente, plano: o.plano, ate: o.ate });
    const senhaBanco = senhaAleatoria(16);
    const senhaAdmin = senhaAleatoria(8);

    const desfazer = [];
    try {
        rodar('mysql', ['-u', 'root'], { input: sqlDoBanco({ slug: o.slug, senhaBanco }) });
        desfazer.push(() => rodar('mysql', ['-u', 'root', '-e', `DROP DATABASE IF EXISTS \`${nomes(o.slug).banco}\`; DROP USER IF EXISTS '${nomes(o.slug).usuario}'@'localhost';`]));

        fs.mkdirSync(pasta, { recursive: true });
        desfazer.push(() => fs.rmSync(raiz, { recursive: true, force: true }));
        rodar('unzip', ['-q', o.pacote, '-d', pasta]);

        const modelo = fs.readFileSync(path.join(pasta, 'Include', 'Config.php.example'), 'utf8');
        fs.writeFileSync(path.join(pasta, 'Include', 'Config.php'), gerarConfig(modelo, { senhaBanco, slug: o.slug, dominio: o.dominio }), { mode: 0o640 });

        const ambiente = { ...process.env, CHURCHCRM_ADMIN_PASSWORD: senhaAdmin };
        const configurar = path.join(pasta, 'sara-configurar.php');
        fs.writeFileSync(configurar, scriptDeConfiguracao({ cliente: o.cliente, licenca }), { mode: 0o600 });
        try {
            rodar('php', [configurar], { env: ambiente, cwd: pasta });
        } finally {
            fs.rmSync(configurar, { force: true });
        }

        fs.writeFileSync(path.join(raiz, 'nginx.conf'), vhostNginx({ slug: o.slug, dominio: o.dominio, pasta }));
        fs.writeFileSync(path.join(raiz, 'cron.txt'), `${linhaDeCron({ pasta })}\n`);
        rodar('chown', ['-R', 'www-data:www-data', raiz]);
    } catch (erro) {
        for (const passo of desfazer.reverse()) {
            try {
                passo();
            } catch {
                // melhor esforço: o erro original é o que importa
            }
        }
        throw erro;
    }

    return { raiz, pasta, usuario: 'Admin', senhaAdmin, banco: nomes(o.slug).banco };
}

function lerOpcoes(args) {
    const o = {};
    for (const n of ['cliente', 'slug', 'dominio', 'pacote', 'plano', 'ate', 'chave', 'licenca', 'base']) o[n] = argumento(args, n);
    o.simular = args.includes('--simular');
    return o;
}

if (require.main === module) {
    const o = lerOpcoes(process.argv.slice(2));
    const erros = validar(o);
    if (erros.length > 0) {
        console.error(erros.join('\n'));
        process.exit(2);
    }
    if (o.simular) {
        console.log(`Simulação para ${o.cliente} (${o.dominio}):`);
        planejar(o).forEach((p, i) => console.log(`${i + 1}. ${p}`));
        process.exit(0);
    }
    try {
        const r = executar(o);
        console.log(`\nPronto: ${o.cliente}\nPasta: ${r.pasta}\nEndereço: https://${o.dominio}/\nUsuário: ${r.usuario}\nSenha do administrador (anote, aparece só agora): ${r.senhaAdmin}`);
        console.log(`\nFalta:\n1. ln -s ${r.raiz}/nginx.conf /etc/nginx/conf.d/${o.slug}.conf && nginx -t && systemctl reload nginx\n2. certbot --nginx -d ${o.dominio}\n3. copiar ${r.raiz}/cron.txt para /etc/cron.d/emauz-${o.slug}\n4. apontar o DNS de ${o.dominio} para este servidor`);
    } catch (e) {
        console.error(`Falhou e foi desfeito: ${e.message}`);
        process.exit(1);
    }
}

module.exports = { validar, planejar, executar, gerarConfig, sqlDoBanco, vhostNginx, linhaDeCron, scriptDeConfiguracao };
