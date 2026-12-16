const test = require('node:test');
const assert = require('node:assert');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { listarClientes, dominioDoCliente, argumentosRsync, esperarBanco, atualizarTodos } = require('../../scripts/venda/atualizar-clientes');

function montar(slugs) {
    const base = fs.mkdtempSync(path.join(os.tmpdir(), 'cli-'));
    for (const slug of slugs) {
        fs.mkdirSync(path.join(base, slug, 'public_html', 'Include'), { recursive: true });
        fs.writeFileSync(path.join(base, slug, 'public_html', 'Include', 'Config.php'), `<?php\n$URL[0] = 'https://${slug}.emauz.com.br/';\n`);
    }
    fs.mkdirSync(path.join(base, 'lixo'), { recursive: true });
    return base;
}

test('lista só as pastas que são clientes instalados, em ordem', () => {
    const base = montar(['bravo', 'alfa']);
    assert.deepStrictEqual(listarClientes(base), ['alfa', 'bravo']);
    assert.deepStrictEqual(listarClientes(base, 'bravo'), ['bravo']);
    assert.deepStrictEqual(listarClientes('/nao/existe'), []);
    assert.strictEqual(dominioDoCliente(path.join(base, 'alfa', 'public_html')), 'https://alfa.emauz.com.br/');
});

test('o rsync nunca troca o que é da instalação do cliente', () => {
    const args = argumentosRsync('/o', '/d').join(' ');
    for (const p of ['/Include/Config.php', '/Images/Person/', '/Images/Site/', '/logs/', '/Images/church-logo.png']) {
        assert.ok(args.includes(`--exclude=${p}`), p);
    }
    assert.ok(!args.includes('--delete'));
});

test('esperarBanco insiste enquanto o sistema aplica as mudanças e para ao responder bem', () => {
    const respostas = [503, 503, 200];
    let chamadas = 0;
    const codigo = esperarBanco('http://x', { abrir: () => respostas[chamadas++], dormir: () => {} });
    assert.strictEqual(codigo, 200);
    assert.strictEqual(chamadas, 3);
    assert.strictEqual(esperarBanco('http://x', { abrir: () => 500, tentativas: 3, dormir: () => {} }), 500);
});

test('o lote para no primeiro cliente que falha e não toca nos seguintes', () => {
    const base = montar(['alfa', 'bravo', 'charlie']);
    const pacote = path.join(base, 'p.zip');
    fs.writeFileSync(pacote, 'x');
    const comandos = [];
    const abrir = (url) => (url.includes('bravo') ? 500 : 200);
    const r = atualizarTodos({ base, pacote, backupScript: 'b.php' }, { rodar: (c, a) => comandos.push([c, ...a]), abrir, dormir: () => {} });
    assert.deepStrictEqual(r.feitos, ['alfa']);
    assert.strictEqual(r.falhou.slug, 'bravo');
    assert.deepStrictEqual(r.pendentes, ['charlie']);
    assert.ok(!comandos.some((c) => c.join(' ').includes('charlie')));
    assert.match(r.falhou.mensagem, /backups/);
    assert.strictEqual(comandos.find((c) => c[0] === 'php')[0], 'php', 'o backup vem antes de trocar o código');
    assert.ok(comandos.findIndex((c) => c[0] === 'php') < comandos.findIndex((c) => c[0] === 'rsync'));
});
