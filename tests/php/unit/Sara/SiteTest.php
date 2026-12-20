<?php

declare(strict_types=1);

use ChurchCRM\Sara\Site\Aparencia;
use ChurchCRM\Sara\Site\Blocos;
use ChurchCRM\Sara\Site\CacheDoSite;
use ChurchCRM\Sara\Site\ConteudoDoSite;
use ChurchCRM\Sara\Site\FormularioService;
use ChurchCRM\Sara\Site\MidiaService;
use ChurchCRM\Sara\Site\Paleta;
use ChurchCRM\Sara\Site\SiteService;
use ChurchCRM\Sara\Site\Video;
use ChurchCRM\Sara\Site\VersoesDaPagina;
use ChurchCRM\model\ChurchCRM\Pagina;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

// Blocos: tipo desconhecido some, campos desconhecidos somem, os que faltam vêm vazios.
$blocos = Blocos::normalizar([
    ['tipo' => 'texto', 'titulo' => "  Quem\n somos ", 'texto' => "Um\r\n\r\nDois", 'extra' => 'x'],
    ['tipo' => 'script', 'html' => '<script>'],
    'lixo',
    ['tipo' => 'destaque', 'titulo' => 'Oi'],
]);
Assert::same([
    ['tipo' => 'texto', 'titulo' => 'Quem somos', 'texto' => "Um\n\nDois"],
    ['tipo' => 'destaque', 'titulo' => 'Oi', 'subtitulo' => '', 'imagem' => '', 'botaoTexto' => '', 'botaoLink' => ''],
], $blocos);
Assert::same([], Blocos::normalizar('não é lista'));
Assert::count(Blocos::MAX_BLOCOS, Blocos::normalizar(array_fill(0, 80, ['tipo' => 'texto'])));

// Textos longos são cortados no tamanho do campo.
Assert::same(150, mb_strlen(Blocos::normalizar([['tipo' => 'texto', 'titulo' => str_repeat('á', 400)]])[0]['titulo']));

// Endereços: só http(s), mailto, tel e caminhos do próprio site.
Assert::same('https://exemplo.com/a.jpg', Blocos::url(' https://exemplo.com/a.jpg '));
Assert::same('/visite', Blocos::url('/visite'));
Assert::same('#formulario-celula', Blocos::url('#formulario-celula'));
Assert::same('', Blocos::url('#"><script>'));
Assert::same('mailto:a@b.com', Blocos::url('mailto:a@b.com'));
Assert::same('tel:+5511999999999', Blocos::url('tel:+5511999999999'));
Assert::same('', Blocos::url('javascript:alert(1)'));
Assert::same('', Blocos::url('JaVaScRiPt:alert(1)'));
Assert::same('', Blocos::url('//outro.com/x'));
Assert::same('', Blocos::url('data:text/html,oi'));
Assert::same('', Blocos::url(['https://a.com']));

// Horários: linhas vazias somem, no máximo 20.
$horarios = Blocos::normalizar([['tipo' => 'horarios', 'titulo' => 'Cultos', 'itens' => [
    ['dia' => 'Domingo', 'hora' => '19h', 'descricao' => 'Culto'],
    ['dia' => '', 'hora' => '', 'descricao' => ''],
    'x',
]]])[0]['itens'];
Assert::same([['dia' => 'Domingo', 'hora' => '19h', 'descricao' => 'Culto']], $horarios);

// Interruptor aceita os formatos que o formulário manda.
Assert::true(Blocos::normalizar([['tipo' => 'contato', 'mapa' => '1']])[0]['mapa']);
Assert::false(Blocos::normalizar([['tipo' => 'contato', 'mapa' => 'false']])[0]['mapa']);

// Endereço de página: minúsculas, sem acento, com hífens.
Assert::same('sobre-nos', SiteService::slug('  Sobre Nós! '));
Assert::same('acao-social-2025', SiteService::slug('Ação social — 2025'));
Assert::same('', SiteService::slug('!!!'));

// Domínio: sem protocolo, porta, caminho ou www.
Assert::same('igreja.com.br', SiteService::normalizarDominio('https://www.Igreja.com.br:8080/inicio'));
Assert::same('igreja.com.br', SiteService::normalizarDominio('igreja.com.br.'));
Assert::same('', SiteService::normalizarDominio(''));

// Endereços reservados: a lista fixa e qualquer pasta ou arquivo da raiz da instalação.
$raiz = sys_get_temp_dir() . '/sara-site-' . getmypid();
@mkdir($raiz . '/people', 0777, true);
touch($raiz . '/PersonEditor.php');
Assert::true(SiteService::reservado('painel', $raiz));
Assert::true(SiteService::reservado('people', $raiz));
Assert::true(SiteService::reservado('personeditor', $raiz));
Assert::false(SiteService::reservado('sobre-nos', $raiz));
unlink($raiz . '/PersonEditor.php');
rmdir($raiz . '/people');
rmdir($raiz);

// Paleta: cores claras escurecem até o texto branco ter contraste AA; as escuras ficam como estão.
foreach (['#f59f00', '#74b816', '#17a2b8', '#ae3ec9', '#066fd1'] as $cor) {
    $paleta = Paleta::da($cor);
    Assert::true(Paleta::contraste($paleta['forte'], '#ffffff') >= 4.5, $cor);
    Assert::true(Paleta::contraste($paleta['clara'], Paleta::FUNDO_ESCURO) >= 4.5, $cor);
}
Assert::same('#066fd1', Paleta::da('#066FD1')['forte']);
Assert::same('#000000', Paleta::da('nada')['cor']);

// Mídia: as versões nunca ampliam a imagem e sempre incluem uma no tamanho original quando ele é menor que o maior padrão.
Assert::same([480, 960, 1600, 2400], MidiaService::larguraDasVersoes(4000));
Assert::same([480, 960, 1200], MidiaService::larguraDasVersoes(1200));
Assert::same([480], MidiaService::larguraDasVersoes(480));
Assert::same([300], MidiaService::larguraDasVersoes(300));

// srcset só vale para imagens da biblioteca; endereços de fora ficam sem.
Assert::same('', MidiaService::srcset('https://exemplo.com/foto.jpg'));
Assert::same('', MidiaService::srcset('/Images/Site/1/naoexiste00000000-960.webp'));

// Campo de imagem passa pelo mesmo filtro de endereços.
Assert::same('', Blocos::normalizar([['tipo' => 'imagem', 'imagem' => 'javascript:alert(1)']])[0]['imagem']);
Assert::same('/Images/Site/1/abcdef0123456789-960.webp', Blocos::normalizar([['tipo' => 'imagem', 'imagem' => '/Images/Site/1/abcdef0123456789-960.webp']])[0]['imagem']);

// Aparência: estilo desconhecido volta ao padrão.
Assert::same('classico', Aparencia::tema('classico'));
Assert::same(Aparencia::TEMA_PADRAO, Aparencia::tema('<script>'));
Assert::same(Aparencia::TEMA_PADRAO, Aparencia::tema(null));

// Redes: @perfil vira link, WhatsApp ganha o 55, e o que não é endereço seguro é descartado.
Assert::same([
    'instagram' => 'https://www.instagram.com/igreja.viva',
    'youtube' => 'https://www.youtube.com/@igreja',
    'tiktok' => 'https://www.tiktok.com/@igreja_viva',
    'whatsapp' => 'https://wa.me/5511912345678',
], Aparencia::redes([
    'whatsapp' => '(11) 91234-5678',
    'instagram' => '@igreja.viva',
    'youtube' => 'https://www.youtube.com/@igreja',
    'tiktok' => 'igreja_viva',
    'facebook' => 'javascript:alert(1)',
    'spotify' => 'open.spotify.com/show/x',
    'outra' => 'https://exemplo.com',
]));
Assert::same([], Aparencia::redes('nada'));
Assert::same([], Aparencia::redes(['whatsapp' => '123']));
Assert::same(['whatsapp' => 'https://wa.me/5511912345678'], Aparencia::redes(['whatsapp' => 'https://wa.me/5511912345678']));

// Eventos: o dia da semana vem por extenso, a hora sem ":00", e eventos de vários dias mostram o intervalo.
$d = static fn (string $s): \DateTimeImmutable => new \DateTimeImmutable($s);
Assert::same('domingo, 10h às 12h30', ConteudoDoSite::quando($d('2026-12-13 10:00'), $d('2026-12-13 12:30')));
Assert::same('quinta, 19h', ConteudoDoSite::quando($d('2026-12-24 19:00'), $d('2026-12-24 19:00')));
Assert::same('de 15 a 17 de jan', ConteudoDoSite::quando($d('2027-01-15 18:00'), $d('2027-01-17 16:00')));
Assert::same('de 30 de dez a 2 de jan', ConteudoDoSite::quando($d('2026-12-30 18:00'), $d('2027-01-02 12:00')));
Assert::same('', ConteudoDoSite::quando(null, null));

// Os blocos dinâmicos passam pelo mesmo filtro: só título, texto e botão ficam guardados.
Assert::same(['tipo' => 'eventos', 'titulo' => 'Agenda', 'texto' => ''], Blocos::normalizar([['tipo' => 'eventos', 'titulo' => 'Agenda', 'eventos' => [['titulo' => 'injetado']]]])[0]);

// Data dos posts por extenso, em português.
Assert::same('8 de dezembro de 2026', ConteudoDoSite::dataPorExtenso(new \DateTimeImmutable('2026-12-08')));
Assert::same('1 de março de 2027', ConteudoDoSite::dataPorExtenso(new \DateTimeImmutable('2027-03-01')));

// O bloco "Últimos posts" guarda só título e texto; a lista vem do banco na hora de montar.
Assert::same(['tipo' => 'posts', 'titulo' => '', 'texto' => ''], Blocos::normalizar([['tipo' => 'posts', 'posts' => [['titulo' => 'x']]]])[0]);

// Vídeos do YouTube e do Vimeo viram player; o YouTube sem cookies e com miniatura.
Assert::same(
    ['player' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0', 'miniatura' => 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg'],
    Video::player('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=30s')
);
Assert::same('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0', Video::player('https://youtu.be/dQw4w9WgXcQ')['player']);
Assert::same('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0', Video::player('https://www.youtube.com/live/dQw4w9WgXcQ?si=x')['player']);
Assert::same('https://player.vimeo.com/video/76979871', Video::player('https://vimeo.com/76979871')['player']);
Assert::null(Video::player('https://exemplo.com/video.mp4'));
Assert::null(Video::player('javascript:alert(1)'));

// Ao vivo: o link do canal mostra a transmissão do momento; um vídeo vale como está; @perfil não tem player.
Assert::same(
    'https://www.youtube-nocookie.com/embed/live_stream?channel=UCabcdefghijklmnopqrstuv',
    Video::aoVivo('https://www.youtube.com/channel/UCabcdefghijklmnopqrstuv')
);
Assert::same('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0', Video::aoVivo('https://youtu.be/dQw4w9WgXcQ'));
Assert::null(Video::aoVivo('https://www.youtube.com/@igreja'));

// Áudio: episódio do Spotify vira player, arquivo de áudio toca na página, outro link fica como link.
Assert::same(
    ['tipo' => 'spotify', 'url' => 'https://open.spotify.com/embed/episode/4rOoJ6Egrf8K2IrywzwOMk'],
    Video::audio('https://open.spotify.com/episode/4rOoJ6Egrf8K2IrywzwOMk?si=abc')
);
Assert::same(['tipo' => 'arquivo', 'url' => 'https://exemplo.com/culto.mp3'], Video::audio('https://exemplo.com/culto.mp3'));
Assert::same(['tipo' => 'link', 'url' => 'https://anchor.fm/igreja'], Video::audio('https://anchor.fm/igreja'));
Assert::null(Video::audio('javascript:alert(1)'));
Assert::null(Video::audio(''));

// Formulários: o token assinado barra envio rápido demais, vencido ou adulterado, e o campo isca barra robôs.
$agora = 1_800_000_000;
$token = FormularioService::token($agora - 60);
Assert::false(FormularioService::pareceRobo(['token' => $token], $agora));
Assert::true(FormularioService::pareceRobo(['token' => FormularioService::token($agora - 1)], $agora));
Assert::true(FormularioService::pareceRobo(['token' => FormularioService::token($agora - 90_000)], $agora));
Assert::true(FormularioService::pareceRobo(['token' => ($agora - 60) . '.adulterado'], $agora));
Assert::true(FormularioService::pareceRobo(['token' => $token, 'site' => 'http://spam.example'], $agora));
Assert::true(FormularioService::pareceRobo([], $agora));

// Cada formulário pede o que precisa para a igreja responder, e sempre a autorização LGPD.
$visitante = ['nome' => '  Ana   Souza ', 'telefone' => '(11) 91234-5678', 'consentimento' => '1', 'comoConheceu' => 'Instagram'];
Assert::same(
    ['tipo' => 'visitante', 'nome' => 'Ana Souza', 'email' => '', 'telefone' => '(11) 91234-5678', 'mensagem' => '', 'dados' => ['comoConheceu' => 'Instagram']],
    FormularioService::validar('visitante', $visitante)
);
Assert::exception(fn () => FormularioService::validar('visitante', ['nome' => 'Ana', 'consentimento' => '1']), InvalidArgumentException::class, 'Deixe um telefone ou e-mail para a gente responder.');
Assert::exception(fn () => FormularioService::validar('visitante', ['nome' => 'Ana', 'email' => 'ana@exemplo.com']), InvalidArgumentException::class, 'Para enviar, marque que concorda com o uso dos seus dados.');
Assert::exception(fn () => FormularioService::validar('contato', ['nome' => 'Ana', 'email' => 'ana@', 'mensagem' => 'Oi', 'consentimento' => '1']), InvalidArgumentException::class, 'Confira o e-mail: ele parece incompleto.');
Assert::exception(fn () => FormularioService::validar('contato', ['nome' => 'Ana', 'telefone' => '123', 'mensagem' => 'Oi', 'consentimento' => '1']), InvalidArgumentException::class, 'Confira o telefone, com DDD.');
Assert::exception(fn () => FormularioService::validar('outro', []), InvalidArgumentException::class, 'Formulário desconhecido.');

// O pedido de oração pode ser anônimo e sem contato; "só o pastor" fica guardado.
Assert::same(
    ['tipo' => 'oracao', 'nome' => '', 'email' => '', 'telefone' => '', 'mensagem' => "Pela saúde da minha mãe.\n\nObrigada.", 'dados' => ['privado' => true]],
    FormularioService::validar('oracao', ['mensagem' => "Pela saúde da minha mãe.\r\n\r\n\r\n\r\nObrigada.", 'privado' => '1', 'consentimento' => 'on'])
);
Assert::exception(fn () => FormularioService::validar('oracao', ['consentimento' => '1']), InvalidArgumentException::class, 'Escreva o seu pedido de oração.');

// "Quero servir" só aceita ministério ativo da própria igreja; HTML enviado vira texto.
Assert::same(['ministerio' => 7], FormularioService::validar('ministerio', ['nome' => 'Rui', 'email' => 'rui@exemplo.com', 'ministerio' => '7', 'consentimento' => '1'], [3, 7])['dados']);
Assert::exception(fn () => FormularioService::validar('ministerio', ['nome' => 'Rui', 'email' => 'rui@exemplo.com', 'ministerio' => '9', 'consentimento' => '1'], [3, 7]), InvalidArgumentException::class, 'Escolha um ministério.');
Assert::same('Oi alert(1)', FormularioService::validar('contato', ['nome' => 'Ana', 'email' => 'a@b.co', 'mensagem' => 'Oi <script>alert(1)</script>', 'consentimento' => '1'])['mensagem']);

Assert::same(['Maria', 'da Silva Santos'], FormularioService::partesDoNome(' Maria da Silva Santos '));
Assert::same(['Maria', ''], FormularioService::partesDoNome('Maria'));

// A versão guarda o que o editor restaura: textos, situação e os blocos já decodificados.
$pagina = (new Pagina())->setTitulo('Sobre nós')->setSlug('sobre')->setStatus('publicada')->setBlocos('[{"tipo":"texto","titulo":"Oi","texto":""}]');
Assert::same(
    ['titulo' => 'Sobre nós', 'slug' => 'sobre', 'status' => 'publicada', 'seoTitulo' => '', 'seoDescricao' => '', 'resumo' => '', 'capa' => '', 'blocos' => [['tipo' => 'texto', 'titulo' => 'Oi', 'texto' => '']]],
    VersoesDaPagina::conteudo($pagina)
);

Assert::same(CacheDoSite::chave('/blog', ['p' => '2']), CacheDoSite::chave('/blog', ['utm_source' => 'x', 'p' => '2']));
Assert::notSame(CacheDoSite::chave('/blog', []), CacheDoSite::chave('/blog', ['p' => '2']));
Assert::notSame(CacheDoSite::chave('/pregacoes', ['serie' => 'a']), CacheDoSite::chave('/pregacoes', ['serie' => 'b']));

$querCelula = ['nome' => 'Ana', 'telefone' => '(11) 98888-7777', 'consentimento' => '1'];
Assert::same(['celula' => 4, 'bairro' => 'Centro'], FormularioService::validar('celula', $querCelula + ['celula' => '4', 'bairro' => 'Centro'], [], [4, 9])['dados']);
Assert::same([], FormularioService::validar('celula', $querCelula + ['celula' => '0'], [], [4])['dados'], 'quem pede ajuda para escolher não leva célula');
Assert::exception(fn () => FormularioService::validar('celula', $querCelula + ['celula' => '7'], [], [4]), InvalidArgumentException::class, 'Escolha uma célula da lista.');

// Opções de todo bloco: o nome no menu gera o identificador, que vira um id seguro; só o preenchido fica guardado.
Assert::same(
    ['tipo' => 'chamada', 'titulo' => '', 'texto' => '', 'botaoTexto' => '', 'botaoLink' => '', 'menu' => 'Quem somos', 'ancora' => 'quem-somos', 'oculto' => true],
    Blocos::normalizar([['tipo' => 'chamada', 'menu' => ' Quem somos ', 'oculto' => '1']])[0]
);
Assert::same('contato', Blocos::normalizar([['tipo' => 'texto', 'ancora' => '#Contato', 'menu' => 'Fale conosco']])[0]['ancora']);
Assert::same('script', Blocos::ancora('"><script>'), 'só letras, números e hífens sobram');
Assert::same('', Blocos::ancora('123'));
Assert::same('a-b', Blocos::ancora('A  b!'));

// Listas: cada item só com os campos do tipo, endereços seguros e itens vazios fora.
Assert::same(
    [['imagem' => '/Images/Site/1/a.webp', 'alt' => 'Culto']],
    Blocos::normalizar([['tipo' => 'galeria', 'fotos' => [
        ['imagem' => '/Images/Site/1/a.webp', 'alt' => 'Culto', 'extra' => 'x'],
        ['imagem' => 'javascript:alert(1)', 'alt' => ''],
        'lixo',
    ]]])[0]['fotos']
);
Assert::same(
    [['pergunta' => 'Tem estacionamento?', 'resposta' => "Sim.\n\nGratuito."]],
    Blocos::normalizar([['tipo' => 'perguntas', 'perguntas' => [['pergunta' => 'Tem estacionamento?', 'resposta' => "Sim.\r\n\r\nGratuito."]]]])[0]['perguntas']
);
Assert::same('', Blocos::normalizar([['tipo' => 'cartoes', 'cartoes' => [['titulo' => 'Visão', 'link' => 'javascript:x']]]])[0]['cartoes'][0]['link']);

// Opção fora da lista volta para a primeira.
Assert::same('esquerda', Blocos::normalizar([['tipo' => 'texto-imagem', 'lado' => 'esquerda']])[0]['lado']);
Assert::same('direita', Blocos::normalizar([['tipo' => 'texto-imagem', 'lado' => 'cima']])[0]['lado']);

// Todo bloco do catálogo tem um modelo para o site.
foreach (array_keys(Blocos::catalogo()) as $tipo) {
    Assert::true(is_file(dirname(__DIR__, 4) . '/src/ChurchCRM/Sara/Site/templates/blocos/' . $tipo . '.html.twig'), $tipo);
}
