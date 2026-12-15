const test = require('node:test');
const assert = require('node:assert');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { generateKeyPairSync } = require('node:crypto');
const { validar, planejar, executar, gerarConfig, sqlDoBanco, vhostNginx } = require('../../scripts/venda/provisionar');

const base = { cliente: 'Igreja X', slug: 'igrejax', dominio: 'igrejax.emauz.com.br', pacote: '/tmp/p.zip', plano: 'completo', ate: '2027-12-31', licenca: 'abc.def' };

test('validar aceita dados corretos e recusa os ruins', () => {
    assert.deepStrictEqual(validar(base), []);
    assert.ok(validar({ ...base, slug: 'Igreja X; DROP' }).length > 0);
    assert.ok(validar({ ...base, dominio: 'x' }).length > 0);
    assert.ok(validar({ ...base, plano: 'ouro' }).length > 0);
    assert.ok(validar({ ...base, ate: '31/12/2027' }).length > 0);
    assert.ok(validar({ ...base, licenca: undefined }).length > 0);
});

test('planejar lista os passos sem executar nada', () => {
    assert.strictEqual(planejar(base).length, 6);
});

test('gerarConfig preenche o modelo e protege aspas', () => {
    const modelo = "$sPASSWORD = '||DB_PASSWORD||';\n$sDATABASE = '||DB_NAME||';\n$URL[0] = '||URL||';\n// ||WIZARD_INSTALL||\n// ||SETUP_LOCALE||\n";
    const saida = gerarConfig(modelo, { senhaBanco: "a'b\\c", slug: 'igrejax', dominio: 'igrejax.emauz.com.br' });
    assert.match(saida, /\$sPASSWORD = 'a\\'b\\\\c';/);
    assert.match(saida, /\$sDATABASE = 'emz_igrejax';/);
    assert.match(saida, /https:\/\/igrejax\.emauz\.com\.br\//);
    assert.match(saida, /\$installedByWizard = true;/);
    assert.doesNotMatch(saida, /\|\|/);
});

test('o banco de cada cliente é separado', () => {
    const sql = sqlDoBanco({ slug: 'igrejax', senhaBanco: 'seg' });
    assert.match(sql, /emz_igrejax/);
    assert.match(vhostNginx({ slug: 'igrejax', dominio: 'd.com.br', pasta: '/p' }), /server_name d\.com\.br/);
});

test('executar desfaz tudo quando um passo falha e não repete cliente existente', () => {
    const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'prov-'));
    const pacote = path.join(dir, 'p.zip');
    fs.writeFileSync(pacote, 'x');
    const chamadas = [];
    const falha = (cmd) => {
        chamadas.push(cmd);
        if (cmd === 'unzip') throw new Error('zip ruim');
    };
    assert.throws(() => executar({ ...base, pacote, base: dir }, { rodar: falha }), /zip ruim/);
    assert.ok(!fs.existsSync(path.join(dir, 'igrejax')));
    assert.deepStrictEqual(chamadas.filter((c) => c === 'mysql').length, 2);

    fs.mkdirSync(path.join(dir, 'igrejax'));
    assert.throws(() => executar({ ...base, pacote, base: dir }, { rodar: () => {} }), /já foi instalado/);
});

test('executar completo com um pacote simulado grava Config, vhost e cron', () => {
    const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'prov-'));
    const pacote = path.join(dir, 'p.zip');
    fs.writeFileSync(pacote, 'x');
    const { privateKey } = generateKeyPairSync('ed25519');
    const chave = path.join(dir, 'k.pem');
    fs.writeFileSync(chave, privateKey.export({ type: 'pkcs8', format: 'pem' }));
    const rodar = (cmd, args) => {
        if (cmd === 'unzip') {
            const pasta = args[args.indexOf('-d') + 1];
            fs.mkdirSync(path.join(pasta, 'Include'), { recursive: true });
            fs.writeFileSync(path.join(pasta, 'Include', 'Config.php.example'), "$sDATABASE = '||DB_NAME||';\n");
        }
    };
    const r = executar({ ...base, licenca: undefined, chave, pacote, base: dir }, { rodar });
    assert.match(fs.readFileSync(path.join(r.pasta, 'Include', 'Config.php'), 'utf8'), /emz_igrejax/);
    assert.ok(fs.existsSync(path.join(r.raiz, 'nginx.conf')));
    assert.match(fs.readFileSync(path.join(r.raiz, 'cron.txt'), 'utf8'), /timerjobs\.php/);
    assert.ok(!fs.existsSync(path.join(r.pasta, 'sara-configurar.php')));
    assert.strictEqual(r.senhaAdmin.length, 16);
});
