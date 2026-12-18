<?php

declare(strict_types=1);

use ChurchCRM\Sara\Revisao\ConversaDaRevisao;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same('https://wa.me/5511987654321?text=Ol%C3%A1%20Jo%C3%A3o', ConversaDaRevisao::linkDoWhatsApp('(11) 98765-4321', 'Olá João'), 'ganha o 55');
Assert::same('https://wa.me/5511987654321?text=oi', ConversaDaRevisao::linkDoWhatsApp('+55 11 98765-4321', 'oi'), 'já com 55');
Assert::same('https://wa.me/?text=oi', ConversaDaRevisao::linkDoWhatsApp('', 'oi'), 'sem telefone, o WhatsApp pergunta');
Assert::same('https://wa.me/?text=oi', ConversaDaRevisao::linkDoWhatsApp('1234', 'oi'));

$link = 'https://igreja.org/revisao/ficha/abc';
Assert::contains('Aqui é Pedro', ConversaDaRevisao::mensagemDaEtapa('indicado', 'Ana', 'Pedro', 'Revisão de março', 'de 10/03 a 12/03', ''));
Assert::notContains('Aqui é', ConversaDaRevisao::mensagemDaEtapa('indicado', 'Ana', '', 'Revisão de março', 'de 10/03 a 12/03', ''), 'sem nome do líder');
Assert::contains('de 10/03 a 12/03', ConversaDaRevisao::mensagemDaEtapa('contato', 'Ana', 'Pedro', 'Revisão de março', 'de 10/03 a 12/03', ''));
Assert::true(str_ends_with(ConversaDaRevisao::mensagemDaEtapa('decidiu', 'Ana', 'Pedro', 'Revisão de março', '', $link), ' ' . $link), 'link da ficha no fim');
Assert::notContains('http', ConversaDaRevisao::mensagemDaEtapa('decidiu', 'Ana', 'Pedro', 'Revisão de março', '', ''), 'sem link, não fala de link');
Assert::contains($link, ConversaDaRevisao::mensagemDaEtapa('ficha', 'Ana', 'Pedro', 'Revisão de março', '', $link));
Assert::notContains($link, ConversaDaRevisao::mensagemDaEtapa('convidado', 'Ana', 'Pedro', 'Revisão de março', '', $link), 'link só nas etapas da ficha');
Assert::same('Oi, Ana! Tudo bem?', ConversaDaRevisao::mensagemDaEtapa('desconhecida', 'Ana', 'Pedro', 'Revisão de março', '', ''));
