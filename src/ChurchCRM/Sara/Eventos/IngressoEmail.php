<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Eventos;

use ChurchCRM\dto\ChurchMetaData;
use ChurchCRM\Emails\BaseEmail;
use ChurchCRM\model\ChurchCRM\Event;
use ChurchCRM\model\ChurchCRM\Inscricao;
use ChurchCRM\Sara\Site\ConteudoDoSite;

/** O ingresso que a pessoa recebe por e-mail quando a inscrição é confirmada, com o link do QR Code. */
final class IngressoEmail extends BaseEmail
{
    public function __construct(string $email, Inscricao $inscricao, Event $evento, string $link, string $instrucoes)
    {
        parent::__construct([$email]);
        $igreja = ChurchMetaData::getChurchName();
        $quando = ConteudoDoSite::quando($evento->getStart(), $evento->getEnd());
        $inicio = $evento->getStart();
        $linhas = [
            sprintf(gettext('Olá, %s!'), (string) strtok((string) $inscricao->getNome(), ' ')),
            '',
            sprintf(gettext('Sua inscrição em %s está confirmada.'), (string) $evento->getTitle()),
            '',
            sprintf(gettext('Quando: %s'), trim(($inicio instanceof \DateTimeInterface ? ConteudoDoSite::dataPorExtenso($inicio) . ', ' : '') . $quando, ', ')),
            sprintf(gettext('Inscrito: %s'), (string) $inscricao->getNome()),
            sprintf(gettext('Código: %s'), (string) $inscricao->getCodigo()),
            '',
            gettext('Seu ingresso, com o QR Code para mostrar na entrada:'),
            $link,
        ];
        if (trim($instrucoes) !== '') {
            array_push($linhas, '', trim($instrucoes));
        }
        array_push($linhas, '', $igreja);

        $this->mail->Subject = sprintf(gettext('Seu ingresso — %s'), (string) $evento->getTitle());
        $this->mail->isHTML(false);
        $this->mail->Body = implode("\n", $linhas);
    }

    public function getTokens(): array
    {
        return [];
    }

    protected function getFullURL(): string
    {
        return '';
    }

    protected function getButtonText(): string
    {
        return '';
    }
}
