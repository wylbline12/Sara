const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { spawnSync } = require('node:child_process');

const REMOTE_ZIP = '.sara-deploy.zip';

function readConfig(env) {
    const config = {
        host: (env.HOSTINGER_SSH_HOST || '').trim(),
        port: (env.HOSTINGER_SSH_PORT || '65002').trim(),
        user: (env.HOSTINGER_SSH_USER || '').trim(),
        key: env.HOSTINGER_SSH_KEY || '',
        knownHosts: env.HOSTINGER_SSH_KNOWN_HOSTS || '',
        target: (env.HOSTINGER_DEPLOY_PATH || '').trim().replace(/\/+$/, ''),
    };
    const missing = [
        ['HOSTINGER_SSH_HOST', config.host],
        ['HOSTINGER_SSH_USER', config.user],
        ['HOSTINGER_SSH_KEY', config.key.trim()],
        ['HOSTINGER_DEPLOY_PATH', config.target],
    ]
        .filter(([, value]) => !value)
        .map(([name]) => name);
    if (missing.length) {
        throw new Error(`Secrets ausentes: ${missing.join(', ')}`);
    }
    if (!/^\d+$/.test(config.port)) {
        throw new Error(`HOSTINGER_SSH_PORT inválido: ${config.port}`);
    }
    if (!config.target.startsWith('/') || config.target.split('/').filter(Boolean).length < 2) {
        throw new Error(`HOSTINGER_DEPLOY_PATH precisa ser um caminho absoluto dentro da conta, como /home/u123/domains/igreja.com.br/public_html (recebido: ${config.target || 'vazio'})`);
    }
    return config;
}

function findPackage(location) {
    if (fs.statSync(location).isFile()) {
        return location;
    }
    const zips = fs.readdirSync(location).filter((name) => /^SARA-.+\.zip$/.test(name));
    if (zips.length !== 1) {
        throw new Error(`Esperado um SARA-*.zip em ${location}, encontrado: ${zips.length ? zips.join(', ') : 'nenhum'}`);
    }
    return path.join(location, zips[0]);
}

function shellQuote(value) {
    return `'${String(value).replace(/'/g, `'\\''`)}'`;
}

function sshOptions(keyFile, knownHostsFile) {
    return ['-i', keyFile, '-o', `UserKnownHostsFile=${knownHostsFile}`, '-o', 'StrictHostKeyChecking=yes', '-o', 'BatchMode=yes', '-o', 'ConnectTimeout=30'];
}

function run(command, args, options = {}) {
    const result = spawnSync(command, args, { encoding: 'utf8', stdio: ['pipe', 'inherit', 'inherit'], ...options });
    if (result.error) {
        throw new Error(`${command} não pôde ser executado: ${result.error.message}`);
    }
    if (result.status !== 0) {
        throw new Error(`${command} terminou com código ${result.status}`);
    }
    return result;
}

function deploy(config, zipFile) {
    const work = fs.mkdtempSync(path.join(os.tmpdir(), 'sara-deploy-'));
    try {
        const keyFile = path.join(work, 'id');
        fs.writeFileSync(keyFile, `${config.key.replace(/\r\n/g, '\n').trim()}\n`, { mode: 0o600 });

        const knownHostsFile = path.join(work, 'known_hosts');
        let knownHosts = config.knownHosts.trim();
        if (!knownHosts) {
            console.log('::warning::HOSTINGER_SSH_KNOWN_HOSTS não foi definido; a chave do servidor foi lida agora com ssh-keyscan. Cadastre o secret para fixá-la.');
            knownHosts = run('ssh-keyscan', ['-p', config.port, config.host], { stdio: ['ignore', 'pipe', 'inherit'] }).stdout.trim();
            if (!knownHosts) {
                throw new Error(`ssh-keyscan não retornou a chave de ${config.host}:${config.port}`);
            }
        }
        fs.writeFileSync(knownHostsFile, `${knownHosts}\n`, { mode: 0o600 });

        const options = sshOptions(keyFile, knownHostsFile);
        const remote = `${config.user}@${config.host}`;

        console.log(`Enviando ${path.basename(zipFile)} para ${config.host}...`);
        run('scp', ['-P', config.port, ...options, zipFile, `${remote}:${REMOTE_ZIP}`]);

        console.log(`Extraindo em ${config.target}...`);
        run('ssh', ['-p', config.port, ...options, remote, `php -- ${shellQuote(REMOTE_ZIP)} ${shellQuote(config.target)}`], {
            input: fs.readFileSync(path.join(__dirname, 'hostinger-extract.php'), 'utf8'),
        });
    } finally {
        fs.rmSync(work, { recursive: true, force: true });
    }
}

if (require.main === module) {
    try {
        const location = process.argv[2];
        if (!location) {
            throw new Error('uso: node scripts/deploy/deploy-hostinger.js <SARA-x.zip | pasta com o zip>');
        }
        deploy(readConfig(process.env), findPackage(location));
        console.log('Deploy concluído.');
    } catch (error) {
        console.error(`::error::${error.message}`);
        process.exit(1);
    }
}

module.exports = { readConfig, findPackage, shellQuote, deploy, REMOTE_ZIP };
