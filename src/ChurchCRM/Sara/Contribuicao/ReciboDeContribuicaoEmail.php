<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Contribuicao;

use ChurchCRM\dto\ChurchMetaData;
use ChurchCRM\Emails\BaseEmail;
use ChurchCRM\model\ChurchCRM\Contribuicao;
use ChurchCRM\Utils\CurrencyFormatter;

/** O recibo que quem contribuiu online recebe por e-mail quando o pagamento é confirmado. */
final class ReciboDeContribuicaoEmail extends BaseEmail
{
    public function __construct(string $email, Contribuicao $contribuicao, string $fundo, string $agradecimento)
    {
        parent::__construct([$email]);
        $igreja = ChurchMetaData::getChurchName();
        $paga = $contribuicao->getPagaEm() ?? new \DateTimeImmutable();
        $linhas = [
            sprintf(gettext('Olá, %s!'), (string) strtok((string) $contribuicao->getNome(), ' ')),
            '',
            $agradecimento !== '' ? $agradecimento : sprintf(gettext('Recebemos a sua contribuição para %s. Muito obrigado pela sua generosidade!'), $igreja),
            '',
            gettext('Recibo'),
            sprintf(gettext('Valor: %s'), CurrencyFormatter::format((float) $contribuicao->getValor())),
            sprintf(gettext('Destino: %s'), $fundo),
            sprintf(gettext('Data: %s'), $paga->format('d/m/Y H:i')),
            sprintf(gettext('Forma: %s'), $contribuicao->getForma() === 'cartao' ? gettext('cartão') : 'PIX'),
            sprintf(gettext('Código: %s'), (string) $contribuicao->getCodigo()),
        ];
        if ((string) $contribuicao->getComprovante() !== '') {
            $linhas[] = sprintf(gettext('Comprovante: %s'), (string) $contribuicao->getComprovante());
        }
        $linhas[] = '';
        $linhas[] = $igreja;

        $this->mail->Subject = sprintf(gettext('Recibo da sua contribuição — %s'), $igreja);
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
