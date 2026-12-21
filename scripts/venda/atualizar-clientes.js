#!/usr/bin/env node
/**
 * Atualiza todos os clientes do servidor (VPS) para uma nova versão, um de cada vez.
 *
 *   node atualizar-clientes.js --pacote /caminho/Emauz-7.9.0.45.zip [--so igrejax] [--simular]
 *
 * Para cada cliente: backup do banco e dos arquivos → troca o código (Config.php, fotos, logos,
 * arquivos do site e logs não são tocados) → abre o site até o próprio sistema aplicar as mudanças
 * do banco. Se um cliente falhar, o lote PARA ali (os próximos não são tocados) e o backup dele fica
 * na pasta backups do cliente.
 */
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { execFileSync } = require('node:child_process');

const BASE_PADRAO = '/var/www/clientes';
const NAO_TROCAR = [
    '/Include/Config.php',
    '/Include/SystemID.php',
    '/Include/cache/',
    '/Images/Family/',
    '/Images/Person/',
    '/Images/church-logo.png',
    '/Images/church-logo-escuro.png',
    '/Images/TaxSignatures/',
    '/Images/Site/',
    '/logs/',
    '/.user.ini',
    '/.well-known/',
];

function argumento(args, nome) {
    const i = args.indexOf(`--${nome}`);
    return i >= 0 ? args[i + 1] : undefined;
}

/** Clientes instalados: pastas com public_html/Include/Config.php. */
function listarClientes(base, so) {
    if (!fs.existsSync(base)) return [];
    return fs
        .readdirSync(base)
        .filter((slug) => /^[a-z][a-z0-9]{1,23}$/.test(slug))
        .filter((slug) => fs.existsSync(path.join(base, slug, 'public_html', 'Include', 'Config.php')))
        .filter((slug) => !so || slug === so)
        .sort();
}

function dominioDoCliente(pasta) {
    const config = fs.readFileSync(path.join(pasta, 'Include', 'Config.php'), 'utf8');
    const m = config.match(/^\$URL\[0\]\s*=\s*'((?:[^'\\]|\\.)*)'/m);
    return m ? m[1].replace(/\\(.)/g, '$1') : null;
}

function argumentosRsync(origem, destino) {
    return ['-rlp', '--chmod=D755,F644', ...NAO_TROCAR.map((p) => `--exclude=${p}`), `${origem}/`, `${destino}/`];
}

function respostaOk(codigo) {
    return codigo >= 200 && codigo < 400;
}

/**
 * Abre o site até ele responder sem erro: a cada acesso o sistema aplica um passo das mudanças do banco.
 * @returns {number} o último código de resposta
 */
function esperarBanco(url, { abrir, tentativas = 40, pausaMs = 1500, dormir = (ms) => Atomics.wait(new Int32Array(new SharedArrayBuffer(4)), 0, 0, ms) }) {
    let codigo = 0;
    for (let i = 0; i < tentativas; i++) {
        codigo = abrir(url);
        if (respostaOk(codigo)) return codigo;
        dormir(pausaMs);
    }
    return codigo;
}

function atualizarUm(slug, o, { rodar, abrir, dormir }) {
    const raiz = path.join(o.base, slug);
    const pasta = path.join(raiz, 'public_html');
    const url = dominioDoCliente(pasta);
    if (!url) throw new Error(`${slug}: não achei o endereço no Config.php.`);

    rodar('php', [o.backupScript, pasta, path.join(raiz, 'backups')]);

    const temp = fs.mkdtempSync(path.join(os.tmpdir(), `emauz-${slug}-`));
    try {
        rodar('unzip', ['-q', o.pacote, '-d', temp]);
        rodar('rsync', argumentosRsync(temp, pasta));
        rodar('chown', ['-R', 'www-data:www-data', pasta]);
    } finally {
        fs.rmSync(temp, { recursive: true, force: true });
    }

    const codigo = esperarBanco(url, { abrir, dormir });
    if (!respostaOk(codigo)) {
        throw new Error(`${slug}: o site respondeu ${codigo} depois da atualização. O backup está em ${path.join(raiz, 'backups')}.`);
    }
}

function atualizarTodos(o, deps) {
    const clientes = listarClientes(o.base, o.so);
    const resultado = { feitos: [], falhou: null, pendentes: [] };
    for (let i = 0; i < clientes.length; i++) {
        try {
            atualizarUm(clientes[i], o, deps);
            resultado.feitos.push(clientes[i]);
        } catch (erro) {
            resultado.falhou = { slug: clientes[i], mensagem: erro.message };
            resultado.pendentes = clientes.slice(i + 1);
            break;
        }
    }

    return resultado;
}

function abrirComCurl(url) {
    try {
        const saida = execFileSync('curl', ['-s', '-o', '/dev/null', '-w', '%{http_code}', '--max-time', '60', url], { encoding: 'utf8' });
        return Number.parseInt(saida, 10) || 0;
    } catch {
        return 0;
    }
}

function lerOpcoes(args) {
    return {
        pacote: argumento(args, 'pacote'),
        so: argumento(args, 'so'),
        base: argumento(args, 'base') ?? BASE_PADRAO,
        backupScript: argumento(args, 'backup-script') ?? path.join(__dirname, '..', 'deploy', 'backup-servidor.php'),
        simular: args.includes('--simular'),
    };
}

if (require.main === module) {
    const o = lerOpcoes(process.argv.slice(2));
    if (!o.pacote || !fs.existsSync(o.pacote)) {
        console.error('Informe --pacote com o arquivo Emauz-X.zip (que exista).');
        process.exit(2);
    }
    const clientes = listarClientes(o.base, o.so);
    if (clientes.length === 0) {
        console.error(`Nenhum cliente instalado em ${o.base}.`);
        process.exit(2);
    }
    if (o.simular) {
        console.log(`Atualizaria ${clientes.length} cliente(s), nesta ordem:`);
        clientes.forEach((c, i) => console.log(`${i + 1}. ${c}  (${dominioDoCliente(path.join(o.base, c, 'public_html'))})`));
        process.exit(0);
    }
    const r = atualizarTodos(o, { rodar: (cmd, args) => execFileSync(cmd, args, { stdio: 'inherit' }), abrir: abrirComCurl });
    console.log(`\nAtualizados: ${r.feitos.join(', ') || 'nenhum'}`);
    if (r.falhou) {
        console.error(`FALHOU: ${r.falhou.mensagem}\nNão foram tocados: ${r.pendentes.join(', ') || 'nenhum'}`);
        process.exit(1);
    }
}

module.exports = { listarClientes, dominioDoCliente, argumentosRsync, esperarBanco, atualizarUm, atualizarTodos, NAO_TROCAR };
