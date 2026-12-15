#!/usr/bin/env node
/**
 * Emite licenças do Emauz (uso do vendedor, no computador dele; nunca vai para o servidor do cliente).
 *
 *   node scripts/venda/licenca.js nova-chave > chave-privada.pem   (uma vez; imprime a chave pública no stderr)
 *   node scripts/venda/licenca.js emitir --chave chave-privada.pem --cliente "Igreja X" --plano completo --ate 2027-12-31
 *
 * Planos: essencial, completo, rede. A chave pública vai em src/ChurchCRM/Sara/Venda/Licenca.php.
 */
const crypto = require('node:crypto');
const fs = require('node:fs');

const PLANOS = ['essencial', 'completo', 'rede'];

function base64Url(buffer) {
    return Buffer.from(buffer).toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

function argumento(args, nome) {
    const i = args.indexOf(`--${nome}`);
    return i >= 0 ? args[i + 1] : undefined;
}

function emitir({ chavePrivada, cliente, plano, ate }) {
    if (!cliente) throw new Error('Informe --cliente');
    if (!PLANOS.includes(plano)) throw new Error(`--plano deve ser um de: ${PLANOS.join(', ')}`);
    if (!/^\d{4}-\d{2}-\d{2}$/.test(ate ?? '') || Number.isNaN(Date.parse(ate))) throw new Error('--ate deve ser uma data AAAA-MM-DD');
    const json = JSON.stringify({ v: 1, cliente, plano, expira: ate });
    const assinatura = crypto.sign(null, Buffer.from(json), crypto.createPrivateKey(chavePrivada));
    return `${base64Url(json)}.${base64Url(assinatura)}`;
}

function novaChave() {
    const { publicKey, privateKey } = crypto.generateKeyPairSync('ed25519');
    return {
        privada: privateKey.export({ format: 'pem', type: 'pkcs8' }),
        publica: publicKey.export({ format: 'der', type: 'spki' }).subarray(-32).toString('base64'),
    };
}

module.exports = { emitir, novaChave };

if (require.main === module) {
    const [comando, ...args] = process.argv.slice(2);
    try {
        if (comando === 'nova-chave') {
            const { privada, publica } = novaChave();
            process.stdout.write(privada);
            process.stderr.write(`Chave pública (cole em Licenca.php): ${publica}\n`);
        } else if (comando === 'emitir') {
            const arquivo = argumento(args, 'chave');
            if (!arquivo) throw new Error('Informe --chave com o arquivo da chave privada');
            console.log(emitir({ chavePrivada: fs.readFileSync(arquivo), cliente: argumento(args, 'cliente'), plano: argumento(args, 'plano'), ate: argumento(args, 'ate') }));
        } else {
            console.error('Uso: licenca.js nova-chave | emitir --chave arq.pem --cliente "Nome" --plano completo --ate AAAA-MM-DD');
            process.exit(2);
        }
    } catch (e) {
        console.error(e.message);
        process.exit(1);
    }
}
