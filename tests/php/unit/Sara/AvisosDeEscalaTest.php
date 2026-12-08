<?php

declare(strict_types=1);

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\VolunteerNotification;
use ChurchCRM\Sara\Aplicativo\AvisosDeEscala;
use ChurchCRM\Sara\Aplicativo\NotificacoesPush;
use ChurchCRM\Sara\Aplicativo\WhatsApp\AvisosPorWhatsApp;
use ChurchCRM\Volunteer\Email\VolunteerEmailContext;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

SystemURLs::init('', ['https://igreja.example'], APP_ROOT);

final class PushDeTeste extends NotificacoesPush
{
    /** @var list<array{int, string, string, string}> */
    public array $enviados = [];

    public function __construct(private readonly bool $comAparelho = true)
    {
    }

    public function temAparelho(int $pessoaId): bool
    {
        return $this->comAparelho;
    }

    public function enviar(int $pessoaId, string $titulo, string $corpo, string $url, string $marca = ''): int
    {
        $this->enviados[] = [$pessoaId, $titulo, $corpo, $marca];

        return 1;
    }
}

final class WhatsAppDeTeste extends AvisosPorWhatsApp
{
    /** @var list<array{int, string, string, string}> */
    public array $enviados = [];

    public function __construct(private readonly bool $aceitou = false, private readonly bool $quebra = false)
    {
    }

    public function aceitou(int $pessoaId): bool
    {
        return $this->aceitou;
    }

    public function enviar(int $pessoaId, string $titulo, string $corpo, string $url): bool
    {
        if ($this->quebra) {
            throw new RuntimeException('fora do ar');
        }
        $this->enviados[] = [$pessoaId, $titulo, $corpo, $url];

        return true;
    }
}

$contexto = new VolunteerEmailContext('Louvor', null, 'Teclado');

$escala = AvisosDeEscala::mensagem(VolunteerNotification::TYPE_ASSIGNMENT, $contexto);
Assert::same('Nova escala para você: Teclado · Louvor', $escala['titulo']);
Assert::same('https://igreja.example/portal/volunteer/schedule', $escala['url']);
Assert::same('Lembrete: você serve em Louvor', AvisosDeEscala::mensagem(VolunteerNotification::TYPE_REMINDER, $contexto)['titulo']);
Assert::same('Teclado', AvisosDeEscala::mensagem(VolunteerNotification::TYPE_REMINDER, $contexto)['corpo']);
Assert::null(AvisosDeEscala::mensagem('desconhecido', $contexto));
foreach (VolunteerNotification::allTypes() as $tipo) {
    Assert::type('array', AvisosDeEscala::mensagem($tipo, $contexto), $tipo);
}

$aviso = (new VolunteerNotification())->setId(7)->setType(VolunteerNotification::TYPE_REMINDER)->setPersonId(42);
$monta = static fn (): VolunteerEmailContext => $contexto;

$push = new PushDeTeste();
AvisosDeEscala::depoisDoEmail($aviso, 'sent', $monta, $push, new WhatsAppDeTeste());
Assert::same([[42, 'Lembrete: você serve em Louvor', 'Teclado', 'reminder-7']], $push->enviados);

// Sem e-mail cadastrado, o celular é o único caminho do aviso.
$push = new PushDeTeste();
AvisosDeEscala::depoisDoEmail((clone $aviso)->setLastError('recipient has no email address'), 'skipped', $monta, $push, new WhatsAppDeTeste());
Assert::count(1, $push->enviados);

// O servidor de e-mail fora do ar não segura o aviso no celular.
$push = new PushDeTeste();
AvisosDeEscala::depoisDoEmail($aviso, 'failed', $monta, $push, new WhatsAppDeTeste());
Assert::count(1, $push->enviados);

// Pulado por outro motivo (a data já passou, a pessoa voltou à vaga): nada no celular.
$push = new PushDeTeste();
AvisosDeEscala::depoisDoEmail((clone $aviso)->setLastError('the occurrence has already ended'), 'skipped', $monta, $push, new WhatsAppDeTeste());
Assert::same([], $push->enviados);

// Sem aparelho, o contexto nem é montado.
$montou = false;
AvisosDeEscala::depoisDoEmail($aviso, 'sent', static function () use (&$montou): ?VolunteerEmailContext {
    $montou = true;

    return null;
}, new PushDeTeste(false), new WhatsAppDeTeste());
Assert::false($montou);

// Quem aceitou o WhatsApp recebe por lá também, com o link completo da página.
$push = new PushDeTeste();
$whatsapp = new WhatsAppDeTeste(true);
AvisosDeEscala::depoisDoEmail($aviso, 'sent', $monta, $push, $whatsapp);
Assert::count(1, $push->enviados);
Assert::same([[42, 'Lembrete: você serve em Louvor', 'Teclado', 'https://igreja.example/portal/volunteer/schedule']], $whatsapp->enviados);

// Só WhatsApp, sem aparelho com notificação: o aviso vai assim mesmo.
$whatsapp = new WhatsAppDeTeste(true);
AvisosDeEscala::depoisDoEmail($aviso, 'sent', $monta, new PushDeTeste(false), $whatsapp);
Assert::count(1, $whatsapp->enviados);

// O WhatsApp fora do ar não impede a notificação no celular.
$push = new PushDeTeste();
AvisosDeEscala::depoisDoEmail($aviso, 'sent', $monta, $push, new WhatsAppDeTeste(true, true));
Assert::count(1, $push->enviados);

Assert::same('Android · Chrome', NotificacoesPush::nomeDoAparelho('Mozilla/5.0 (Linux; Android 14; Pixel 7) AppleWebKit/537.36 Chrome/120.0 Mobile Safari/537.36'));
Assert::same('iPhone · Safari', NotificacoesPush::nomeDoAparelho('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Version/17.0 Mobile/15E148 Safari/604.1'));
Assert::same('Windows · Edge', NotificacoesPush::nomeDoAparelho('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0 Safari/537.36 Edg/120.0'));
