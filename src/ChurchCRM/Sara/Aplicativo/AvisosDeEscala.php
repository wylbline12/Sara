<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Aplicativo;

use ChurchCRM\model\ChurchCRM\VolunteerNotification;
use ChurchCRM\Sara\Aplicativo\WhatsApp\AvisosPorWhatsApp;
use ChurchCRM\Utils\LoggerUtils;
use ChurchCRM\Volunteer\Email\VolunteerEmailContext;

/**
 * Os avisos de escala que também vão para o celular, por notificação e pelo WhatsApp: o
 * mesmo fato que o e-mail conta, em duas linhas curtas, com o link da página certa.
 */
class AvisosDeEscala
{
    /** Por que o e-mail não saiu, quando o aviso ainda vale para o celular. */
    public const SEM_EMAIL = ['email disabled', 'recipient is in the do-not-email set', 'recipient has no email address'];

    /** O que a fila faz com o aviso: enviado, pulado de propósito ou falhou e vai tentar de novo. */
    private const RESULTADOS = ['sent', 'failed'];

    /**
     * Manda para o celular (push e WhatsApp) o aviso que a fila tratou pela primeira vez:
     * enviado por e-mail, com o e-mail falhando (o servidor de e-mail fora do ar não atrasa o
     * celular) ou sem e-mail para mandar. Um aviso pulado por outro motivo (a data passou, a
     * pessoa voltou à vaga) não vai. Nunca lança: a fila de e-mail segue de qualquer jeito, e
     * um canal com problema não impede o outro.
     *
     * @param callable(): ?VolunteerEmailContext $contexto montado só se algum canal vai ser usado
     */
    public static function depoisDoEmail(VolunteerNotification $aviso, string $resultado, callable $contexto, ?NotificacoesPush $push = null, ?AvisosPorWhatsApp $whatsapp = null): void
    {
        if (!in_array($resultado, self::RESULTADOS, true) && !($resultado === 'skipped' && in_array((string) $aviso->getLastError(), self::SEM_EMAIL, true))) {
            return;
        }

        $pessoa = (int) $aviso->getPersonId();
        $canais = [];
        try {
            $push ??= new NotificacoesPush();
            if ($push->temAparelho($pessoa)) {
                $canais['push'] = static fn (array $m) => $push->enviar($pessoa, $m['titulo'], $m['corpo'], $m['url'], $aviso->getType() . '-' . (int) $aviso->getId());
            }
            $whatsapp ??= new AvisosPorWhatsApp();
            if ($whatsapp->aceitou($pessoa)) {
                $canais['whatsapp'] = static fn (array $m) => $whatsapp->enviar($pessoa, $m['titulo'], $m['corpo'], $m['url']);
            }
            if ($canais === []) {
                return;
            }
            $dados = $contexto();
            $mensagem = $dados === null || $dados->hasEnded() ? null : self::mensagem((string) $aviso->getType(), $dados);
        } catch (\Throwable $e) {
            LoggerUtils::getAppLogger()->warning('Phone notification failed', ['aviso' => $aviso->getId(), 'erro' => $e->getMessage()]);

            return;
        }
        if ($mensagem === null) {
            return;
        }

        foreach ($canais as $canal => $envia) {
            try {
                $envia($mensagem);
            } catch (\Throwable $e) {
                LoggerUtils::getAppLogger()->warning('Phone notification failed', ['aviso' => $aviso->getId(), 'canal' => $canal, 'erro' => $e->getMessage()]);
            }
        }
    }

    /** @return array{titulo: string, corpo: string, url: string}|null */
    public static function mensagem(string $tipo, VolunteerEmailContext $c): ?array
    {
        $ministerio = $c->getMinistryName();
        $posicao = (string) $c->getPositionName();
        $quando = $c->getWhen();
        $onde = $posicao !== '' ? $posicao . ' · ' . $ministerio : $ministerio;
        $minhaEscala = VolunteerEmailContext::getMyScheduleURL();
        $linha = static fn (string ...$partes): string => implode(' · ', array_filter($partes, static fn (string $p): bool => $p !== ''));

        return match ($tipo) {
            VolunteerNotification::TYPE_ASSIGNMENT => [
                'titulo' => sprintf(gettext('Nova escala para você: %s'), $onde),
                'corpo' => $linha($quando, gettext('Toque para confirmar ou recusar.')),
                'url' => $minhaEscala,
            ],
            VolunteerNotification::TYPE_REMINDER => [
                'titulo' => sprintf(gettext('Lembrete: você serve em %s'), $ministerio),
                'corpo' => $linha($posicao, $quando),
                'url' => $minhaEscala,
            ],
            VolunteerNotification::TYPE_SIGNUP_CONFIRM => [
                'titulo' => gettext('Inscrição confirmada'),
                'corpo' => $linha($onde, $quando),
                'url' => $minhaEscala,
            ],
            VolunteerNotification::TYPE_SWAP_RESOLVED => [
                'titulo' => gettext('Seu pedido de troca foi respondido'),
                'corpo' => $linha($onde, $quando),
                'url' => $minhaEscala,
            ],
            VolunteerNotification::TYPE_POOL_ADD => [
                'titulo' => sprintf(gettext('Você agora faz parte de %s'), $ministerio),
                'corpo' => gettext('A liderança pode te chamar para as próximas escalas.'),
                'url' => $minhaEscala,
            ],
            VolunteerNotification::TYPE_DECLINE_ALERT => [
                'titulo' => sprintf(gettext('Alguém não poderá servir em %s'), $ministerio),
                'corpo' => $linha($posicao, $quando, gettext('A vaga precisa de outra pessoa.')),
                'url' => $c->getOccurrenceURL() ?: $minhaEscala,
            ],
            VolunteerNotification::TYPE_GAP_ALERT => [
                'titulo' => sprintf(gettext('Faltam voluntários em %s'), $ministerio),
                'corpo' => $linha($quando, gettext('Toque para ver as vagas.')),
                'url' => $c->getOccurrenceURL() ?: $minhaEscala,
            ],
            VolunteerNotification::TYPE_SWAP_PROPOSED => [
                'titulo' => sprintf(gettext('Pedido de troca em %s'), $ministerio),
                'corpo' => $linha($posicao, $quando),
                'url' => $c->getSwapReviewURL(),
            ],
            VolunteerNotification::TYPE_HELP_OFFER => [
                'titulo' => sprintf(gettext('Alguém quer ajudar em %s'), $ministerio),
                'corpo' => gettext('Toque para ver quem se ofereceu.'),
                'url' => VolunteerEmailContext::getDashboardURL(),
            ],
            default => null,
        };
    }
}
