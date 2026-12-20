const fs = require('fs');
const path = require('path');
const archiver = require('archiver');
const { execFileSync } = require('child_process');

// A versão do pacote é a da tag publicada (v7.9.1.6 → 7.9.1.6). src/composer.json guarda a versão
// do banco, que só muda com migração, e por isso não serve para nomear o pacote.
const tag = process.env.GITHUB_REF_TYPE === 'tag' ? (process.env.GITHUB_REF_NAME || '') : '';
const version = /^v\d/.test(tag) ? tag.slice(1) : require('../../src/composer.json').version || 'unknown';

const outDir = path.join(__dirname, '..', '..', 'temp');
if (!fs.existsSync(outDir)) {
  fs.mkdirSync(outDir, { recursive: true });
}

const outPath = path.join(outDir, `Emauz-${version}.zip`);
const output = fs.createWriteStream(outPath);
const archive = archiver('zip', { zlib: { level: 9 } });

output.on('close', () => {
  const bytes = archive.pointer();
  const kb = (bytes / 1024).toFixed(2);
  const mb = (bytes / 1024 / 1024).toFixed(2);
  console.log(`Created ${path.basename(outPath)} (${mb} MB / ${kb} KB / ${bytes} bytes)`);
});

output.on('error', (err) => {
  console.error('Output stream error:', err);
  process.exit(1);
});

archive.on('warning', function (err) {
  if (err.code === 'ENOENT') {
    console.warn('Archive warning', err);
  } else {
    throw err;
  }
});

archive.on('error', function (err) {
  console.error('Archive error', err);
  process.exit(1);
});

archive.pipe(output);

// Mirror the exclusions used by Grunt's projectFiles (negated patterns)
const ignore = [
  '**/.gitignore',
  '**/.git/**',
  '**/.github/**',
  'locale/textdomain/**/*.po',
  'vendor/**/example/**',
  'vendor/**/tests/**',
  'vendor/**/_test/**',
  'vendor/**/docs/**',
  'Images/Family/**/*.jpg',
  'Images/Family/**/*.jpeg',
  'Images/Family/**/*.png',
  'Images/Person/**/*.jpg',
  'Images/Person/**/*.jpeg',
  'Images/Person/**/*.png',
  'Images/church-logo.png',
  'Images/church-logo-escuro.png',
  'Images/TaxSignatures/*.png',
  'Images/Site/*/**',
  'composer.lock',
  'Include/Config.php',
  'Include/SystemID.php',
  'Include/TelemetryMilestones.php',
  'Include/cache/**',
  'vendor/mpdf/mpdf/tmp/**',
  'integrityCheck.json',
  'logs/*.log',
  'vendor/endroid/qr-code/assets/fonts/noto_sans.otf',
  ...unusedReportFonts(),
];

/** mPDF font files no shipped locale names (ReportFonts); their license notes still ship. */
function unusedReportFonts() {
  const srcDir = path.join(__dirname, '..', '..', 'src');
  const shipped = new Set(JSON.parse(execFileSync('php', ['-r', 'require "vendor/autoload.php"; echo json_encode(ChurchCRM\\Service\\ReportFonts::files());'], { cwd: srcDir, encoding: 'utf8' })));
  const fontDir = 'vendor/mpdf/mpdf/ttfonts';
  return fs.readdirSync(path.join(srcDir, fontDir))
    .filter((file) => /\.(ttf|otf|ttc)$/i.test(file) && !shipped.has(file))
    .map((file) => `${fontDir}/${file}`);
}

archive.glob('**', {
  cwd: path.join(__dirname, '..', '..', 'src'),
  dot: true,
  ignore: ignore,
});

archive.finalize();
