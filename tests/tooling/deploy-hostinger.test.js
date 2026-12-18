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
    assert.doesNotMatch(runs.join('\n'), /StrictHostKeyChecking no/);
    for (const line of runs.join('\n').split('\n').filter((l) => l.includes('ssh-keyscan'))) {
        assert.doesNotMatch(line, /known_hosts/, 'a scanned key is only printed, never trusted');
    }
});

test('a saved host key without the port still matches the server', () => {
    const key = runs.find((run) => run.includes('id_deploy'));
    const awk = key.match(/awk -v h="\$HOST" -v p="\$PORTA" '([\s\S]*?)' >/)[1];
    const out = require('node:child_process').execFileSync('awk', ['-v', 'h=1.2.3.4', '-v', 'p=65002', awk], {
        input: '# 1.2.3.4:22 SSH-2.0\n1.2.3.4 ssh-ed25519 AAAA\n[1.2.3.4]:65002 ssh-rsa BBBB\nhost.example,1.2.3.4 ecdsa CCCC\n[5.6.7.8]:65002 ssh-rsa DDDD\n',
        encoding: 'utf8',
    });
    assert.strictEqual(out, '[1.2.3.4]:65002 ssh-ed25519 AAAA\n[1.2.3.4]:65002 ssh-rsa BBBB\n[1.2.3.4]:65002 ecdsa CCCC\n[5.6.7.8]:65002 ssh-rsa DDDD\n');
    assert.match(key, /ssh-keygen -F "\[\$HOST\]:\$PORTA"/);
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

test('release and deploy never pass the package as an Actions artifact', () => {
    for (const job of [ci.jobs.release, deploy]) {
        assert.doesNotMatch(JSON.stringify(job.steps), /upload-artifact|download-artifact/);
    }
    assert.ok(runs.some((run) => run.includes('gh release download "$TAG"')));
});

test('build keeps sara-pacote for main pushes only, without failing on a full quota', () => {
    const upload = ci.jobs.build.steps.find((step) => (step.uses || '').startsWith('actions/upload-artifact@'));
    assert.ok(upload);
    assert.strictEqual(upload.with.name, 'sara-pacote');
    assert.match(upload.if, /github\.event_name == 'push'/);
    assert.match(upload.if, /github\.ref == 'refs\/heads\/main'/);
    assert.strictEqual(upload['continue-on-error'], true);
    assert.ok(upload.with['retention-days'] <= 7);
});
