const { describe, it, afterEach } = require('node:test');
const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { readConfig, findPackage, shellQuote, REMOTE_ZIP } = require('../../scripts/deploy/deploy-hostinger');

const repo = path.join(__dirname, '..', '..');
const script = path.join(repo, 'scripts', 'deploy', 'deploy-hostinger.js');
const workflow = fs.readFileSync(path.join(repo, '.github', 'workflows', 'deploy-hostinger.yml'), 'utf8');
const hasPhpZip = spawnSync('php', ['-r', 'exit(class_exists("ZipArchive") ? 0 : 1);']).status === 0;
const skip = (process.platform === 'win32' && 'fake ssh binaries need a POSIX shell') || (!hasPhpZip && 'needs php with the zip extension');
const trees = [];

const secrets = {
    HOSTINGER_SSH_HOST: 'srv.example.net',
    HOSTINGER_SSH_USER: 'u123',
    HOSTINGER_SSH_KEY: '-----BEGIN OPENSSH PRIVATE KEY-----\r\nabc\r\n-----END OPENSSH PRIVATE KEY-----',
    HOSTINGER_DEPLOY_PATH: '/home/u123/domains/igreja.com.br/public_html/',
};

function tree() {
    const root = fs.mkdtempSync(path.join(os.tmpdir(), 'sara-deploy-test-'));
    trees.push(root);
    for (const dir of ['bin', 'home', 'site', 'pacote']) {
        fs.mkdirSync(path.join(root, dir));
    }
    return root;
}

function fakeBin(root, name, body) {
    const file = path.join(root, 'bin', name);
    fs.writeFileSync(file, `#!/bin/sh\necho "${name} $*" >> "$LOG"\n${body}\n`);
    fs.chmodSync(file, 0o755);
}

function fakeServer(root) {
    fakeBin(root, 'scp', 'for a; do last2="$last"; last="$a"; done\ncp "$last2" "$HOME_DIR/${last#*:}"');
    fakeBin(root, 'ssh', 'for a; do cmd="$a"; done\ncd "$HOME_DIR" && PATH="$REAL_PATH" sh -c "$cmd"');
    fakeBin(root, 'ssh-keyscan', 'echo "srv.example.net ssh-ed25519 AAAAscanned"');
}

function makeZip(file, entries) {
    const php = `$z = new ZipArchive(); $z->open($argv[1], ZipArchive::CREATE);
foreach (json_decode($argv[2], true) as $n => $c) { $z->addFromString($n, $c); } $z->close();`;
    const result = spawnSync('php', ['-r', php, file, JSON.stringify(entries)], { encoding: 'utf8' });
    assert.equal(result.status, 0, result.stderr);
}

function deploy(root, env) {
    const result = spawnSync(process.execPath, [script, path.join(root, 'pacote')], {
        encoding: 'utf8',
        env: {
            PATH: `${path.join(root, 'bin')}:${process.env.PATH}`,
            REAL_PATH: process.env.PATH,
            HOME_DIR: path.join(root, 'home'),
            LOG: path.join(root, 'log'),
            ...env,
        },
    });
    const log = fs.existsSync(path.join(root, 'log')) ? fs.readFileSync(path.join(root, 'log'), 'utf8') : '';
    return { ...result, log };
}

afterEach(() => {
    for (const root of trees.splice(0)) {
        fs.rmSync(root, { recursive: true, force: true });
    }
});

describe('readConfig', () => {
    it('names every missing secret', () => {
        assert.throws(() => readConfig({}), /HOSTINGER_SSH_HOST, HOSTINGER_SSH_USER, HOSTINGER_SSH_KEY, HOSTINGER_DEPLOY_PATH/);
    });

    it('defaults the port to Hostinger SSH and trims the trailing slash', () => {
        const config = readConfig(secrets);
        assert.equal(config.port, '65002');
        assert.equal(config.target, '/home/u123/domains/igreja.com.br/public_html');
    });

    it('refuses a relative, root-level or non-numeric target', () => {
        assert.throws(() => readConfig({ ...secrets, HOSTINGER_DEPLOY_PATH: 'public_html' }), /caminho absoluto/);
        assert.throws(() => readConfig({ ...secrets, HOSTINGER_DEPLOY_PATH: '/' }), /HOSTINGER_DEPLOY_PATH/);
        assert.throws(() => readConfig({ ...secrets, HOSTINGER_DEPLOY_PATH: '/home' }), /caminho absoluto/);
        assert.throws(() => readConfig({ ...secrets, HOSTINGER_SSH_PORT: '22; rm -rf ~' }), /PORT/);
    });
});

describe('helpers', () => {
    it('quotes a remote path for the shell', () => {
        assert.equal(shellQuote("/home/u/it's"), `'/home/u/it'\\''s'`);
    });

    it('needs exactly one package in the folder', () => {
        const root = tree();
        assert.throws(() => findPackage(path.join(root, 'pacote')), /nenhum/);
        fs.writeFileSync(path.join(root, 'pacote', 'SARA-7.9.0.1.zip'), '');
        assert.equal(findPackage(path.join(root, 'pacote')), path.join(root, 'pacote', 'SARA-7.9.0.1.zip'));
        fs.writeFileSync(path.join(root, 'pacote', 'SARA-7.9.0.2.zip'), '');
        assert.throws(() => findPackage(path.join(root, 'pacote')), /SARA-7\.9\.0\.1\.zip, SARA-7\.9\.0\.2\.zip/);
    });
});

describe('deploy-hostinger.js', { skip }, () => {
    it('uploads the package and extracts it over the site, keeping files the package does not carry', () => {
        const root = tree();
        fakeServer(root);
        makeZip(path.join(root, 'pacote', 'SARA-7.9.0.1.zip'), { 'index.php': 'novo', 'Include/Functions.php': 'f' });
        fs.mkdirSync(path.join(root, 'site', 'Include'));
        fs.writeFileSync(path.join(root, 'site', 'index.php'), 'antigo');
        fs.writeFileSync(path.join(root, 'site', 'Include', 'Config.php'), 'config');

        const result = deploy(root, { ...secrets, HOSTINGER_DEPLOY_PATH: path.join(root, 'site'), HOSTINGER_SSH_KNOWN_HOSTS: 'srv.example.net ssh-ed25519 AAAA' });

        assert.equal(result.status, 0, result.stderr);
        assert.equal(fs.readFileSync(path.join(root, 'site', 'index.php'), 'utf8'), 'novo');
        assert.equal(fs.readFileSync(path.join(root, 'site', 'Include', 'Config.php'), 'utf8'), 'config');
        assert.equal(fs.existsSync(path.join(root, 'home', REMOTE_ZIP)), false);
        assert.match(result.log, /^scp -P 65002 .*StrictHostKeyChecking=yes.* u123@srv\.example\.net:\.sara-deploy\.zip$/m);
        assert.doesNotMatch(result.log, /ssh-keyscan/);
    });

    it('scans the host key with a warning when none is pinned', () => {
        const root = tree();
        fakeServer(root);
        makeZip(path.join(root, 'pacote', 'SARA-7.9.0.1.zip'), { 'index.php': 'novo' });

        const result = deploy(root, { ...secrets, HOSTINGER_DEPLOY_PATH: path.join(root, 'site') });

        assert.equal(result.status, 0, result.stderr);
        assert.match(result.log, /ssh-keyscan -p 65002 srv\.example\.net/);
        assert.match(result.stdout, /::warning::HOSTINGER_SSH_KNOWN_HOSTS/);
    });

    it('fails without touching the site when the target folder does not exist', () => {
        const root = tree();
        fakeServer(root);
        makeZip(path.join(root, 'pacote', 'SARA-7.9.0.1.zip'), { 'index.php': 'novo' });

        const result = deploy(root, { ...secrets, HOSTINGER_DEPLOY_PATH: path.join(root, 'nao-existe'), HOSTINGER_SSH_KNOWN_HOSTS: 'k' });

        assert.equal(result.status, 1);
        assert.match(result.stderr, /não existe/);
        assert.equal(fs.existsSync(path.join(root, 'nao-existe')), false);
    });

    it('rejects a package with a path that leaves the site folder', () => {
        const root = tree();
        fakeServer(root);
        makeZip(path.join(root, 'pacote', 'SARA-7.9.0.1.zip'), { 'index.php': 'novo', '../fora.php': 'x' });

        const result = deploy(root, { ...secrets, HOSTINGER_DEPLOY_PATH: path.join(root, 'site'), HOSTINGER_SSH_KNOWN_HOSTS: 'k' });

        assert.equal(result.status, 1);
        assert.match(result.stderr, /Caminho inválido/);
        assert.equal(fs.existsSync(path.join(root, 'site', 'index.php')), false);
        assert.equal(fs.existsSync(path.join(root, 'fora.php')), false);
    });

    it('stops when the upload fails', () => {
        const root = tree();
        fakeServer(root);
        fakeBin(root, 'scp', 'exit 1');
        makeZip(path.join(root, 'pacote', 'SARA-7.9.0.1.zip'), { 'index.php': 'novo' });

        const result = deploy(root, { ...secrets, HOSTINGER_DEPLOY_PATH: path.join(root, 'site'), HOSTINGER_SSH_KNOWN_HOSTS: 'k' });

        assert.equal(result.status, 1);
        assert.match(result.stderr, /scp terminou com código 1/);
        assert.doesNotMatch(result.log, /^ssh /m);
    });
});

describe('deploy-hostinger.yml', () => {
    it('runs after a successful CI push to main and on demand', () => {
        assert.match(workflow, /workflow_run:\n\s+workflows: \[CI\]\n\s+types: \[completed\]\n\s+branches: \[main\]/);
        assert.match(workflow, /workflow_dispatch:/);
        assert.match(workflow, /github\.event\.workflow_run\.conclusion == 'success' && github\.event\.workflow_run\.event == 'push'/);
    });

    it('never cancels a deploy in progress', () => {
        assert.match(workflow, /concurrency:\n\s+group: deploy-hostinger\n\s+cancel-in-progress: false/);
    });

    it('deploys the package built by that CI run', () => {
        assert.match(workflow, /RUN_ID: \$\{\{ github\.event\.workflow_run\.id \}\}/);
        assert.match(workflow, /name: sara-pacote\n\s+path: pacote\n\s+run-id: \$\{\{ steps\.ci\.outputs\.run_id \}\}/);
        assert.match(workflow, /run: node scripts\/deploy\/deploy-hostinger\.js pacote/);
    });

    it('passes secrets through env, never into the script text', () => {
        for (const line of workflow.split('\n').filter((l) => /secrets\./.test(l))) {
            assert.match(line, /^\s+HOSTINGER_[A-Z_]+: \$\{\{ secrets\.HOSTINGER_[A-Z_]+ \}\}$/);
        }
    });
});
