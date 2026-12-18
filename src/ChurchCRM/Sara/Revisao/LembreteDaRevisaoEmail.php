<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Revisao;

use ChurchCRM\dto\ChurchMetaData;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Emails\BaseEmail;

/** O resumo diário que o líder recebe com as tarefas da Revisão de Vidas que venceram. */
final class LembreteDaRevisaoEmail extends BaseEmail
{
    /** @param list<array{tarefa:string,pessoa:string,vence:string}> $tarefas */
    public function __construct(string $email, string $nome, array $tarefas)
    {
        parent::__construct([$email]);
        $linhas = [sprintf(gettext('Olá, %s!'), $nome), '', gettext('Estas tarefas da Revisão de Vidas estão esperando por você:'), ''];
        foreach ($tarefas as $t) {
            $linhas[] = sprintf('• %s — %s (%s)', $t['tarefa'], $t['pessoa'], sprintf(gettext('desde %s'), $t['vence']));
        }
        $linhas[] = '';
        $linhas[] = sprintf(gettext('Veja e marque como feitas em: %s'), rtrim(SystemURLs::getURL(), '/') . '/v2/revisao/tarefas');
        $linhas[] = '';
        $linhas[] = ChurchMetaData::getChurchName();

        $this->mail->Subject = sprintf(ngettext('Revisão de Vidas: %d tarefa para hoje', 'Revisão de Vidas: %d tarefas para hoje', count($tarefas)), count($tarefas));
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
