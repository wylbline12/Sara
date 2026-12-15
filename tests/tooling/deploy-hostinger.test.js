const test = require('node:test');
const assert = require('node:assert');
const fs = require('node:fs');
const path = require('node:path');
const YAML = require('yaml');

const ci = YAML.parse(fs.readFileSync(path.join(__dirname, '..', '..', '.github', 'workflows', 'ci.yml'), 'utf8'));
const deploy = ci.jobs.deploy;
const runs = deploy.steps.filter((step) => step.run).map((step) => step.run);
const stepIndex = (name) => deploy.steps.findIndex((step) => step.name === name);

test('deploy runs only after the release, on a tag, when switched on', () => {
    assert.strictEqual(deploy.needs, 'release');
    assert.match(deploy.if, /startsWith\(github\.ref, 'refs\/tags\/v'\)/);
    assert.match(deploy.if, /vars\.HOSTINGER_DEPLOY == 'sim'/);
    assert.strictEqual(deploy.concurrency['cancel-in-progress'], false);
});

test('the server backup runs before any file is sent', () => {
    const backup = stepIndex('Backup do banco e dos arquivos no servidor');
    const send = stepIndex('Enviar a nova versão');
    assert.ok(backup > -1 && send > backup);
});

test('rsync never deletes and never touches what belongs to the install', () => {
    const rsync = runs.find((run) => run.includes('rsync'));
    assert.doesNotMatch(rsync, /--delete/);
    for (const kept of ['/Include/Config.php', '/Images/Person/', '/Images/Family/', '/Images/church-logo.png', '/Images/Site/', '/logs/']) {
        assert.ok(rsync.includes(`--exclude=${kept}`), kept);
    }
});

test('ssh trusts only the saved host key', () => {
    const key = runs.find((run) => run.includes('id_deploy'));
    assert.match(key, /StrictHostKeyChecking yes/);
    assert.doesNotMatch(runs.join('\n'), /ssh-keyscan|StrictHostKeyChecking no/);
});

test('secrets reach run scripts only through env', () => {
    for (const run of runs) {
        assert.doesNotMatch(run, /\$\{\{\s*secrets\./);
    }
});

test('release job attaches the package to a release created by hand', () => {
    const release = ci.jobs.release.steps.find((step) => step.name === 'Criar release com o pacote').run;
    assert.match(release, /gh release view "\$TAG"/);
    assert.match(release, /gh release upload "\$TAG" temp\/Emauz-\*\.zip .*--clobber/);
});

test('no job passes the package as an Actions artifact', () => {
    const text = fs.readFileSync(path.join(__dirname, '..', '..', '.github', 'workflows', 'ci.yml'), 'utf8');
    assert.doesNotMatch(text, /upload-artifact|download-artifact/);
    assert.ok(runs.some((run) => run.includes('gh release download "$TAG"')));
});
