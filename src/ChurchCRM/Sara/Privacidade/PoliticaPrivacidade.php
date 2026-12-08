<?php

namespace ChurchCRM\Sara\Privacidade;

use ChurchCRM\dto\ChurchMetaData;
use ChurchCRM\dto\SystemConfig;

class PoliticaPrivacidade
{
    /**
     * Linhas que começam com "# " viram títulos; linhas em branco separam parágrafos.
     *
     * @return list<array{titulo: ?string, paragrafos: list<string>}>
     */
    public static function secoes(?string $texto = null, ?string $igreja = null, ?string $encarregado = null): array
    {
        $texto ??= trim(SystemConfig::getValue('sLgpdPolitica')) !== '' ? SystemConfig::getValue('sLgpdPolitica') : self::modelo();
        $igreja ??= ChurchMetaData::getChurchName() !== '' ? ChurchMetaData::getChurchName() : gettext('nossa igreja');
        $encarregado ??= trim(SystemConfig::getValue('sLgpdEncarregado')) !== ''
            ? SystemConfig::getValue('sLgpdEncarregado')
            : gettext('a secretaria da igreja');
        $texto = strtr($texto, ['{igreja}' => $igreja, '{encarregado}' => $encarregado]);

        $secoes = [];
        $atual = ['titulo' => null, 'paragrafos' => []];
        $paragrafo = [];
        $fecharParagrafo = function () use (&$paragrafo, &$atual): void {
            if ($paragrafo !== []) {
                $atual['paragrafos'][] = implode(' ', $paragrafo);
                $paragrafo = [];
            }
        };

        foreach (preg_split('/\R/', $texto) as $linha) {
            $linha = trim($linha);
            if (str_starts_with($linha, '# ')) {
                $fecharParagrafo();
                if ($atual['titulo'] !== null || $atual['paragrafos'] !== []) {
                    $secoes[] = $atual;
                }
                $atual = ['titulo' => trim(substr($linha, 2)), 'paragrafos' => []];
            } elseif ($linha === '') {
                $fecharParagrafo();
            } else {
                $paragrafo[] = $linha;
            }
        }
        $fecharParagrafo();
        if ($atual['titulo'] !== null || $atual['paragrafos'] !== []) {
            $secoes[] = $atual;
        }

        return $secoes;
    }

    public static function modelo(): string
    {
        return implode("\n\n", [
            gettext('Esta política explica como {igreja} trata os dados pessoais de membros, visitantes e famílias, conforme a Lei Geral de Proteção de Dados (Lei nº 13.709/2018).'),
            '# ' . gettext('Quais dados guardamos'),
            gettext('Nome, contatos (telefone, e-mail e endereço), data de nascimento, CPF quando informado, composição da família, participação em grupos, ministérios, escalas e eventos, e contribuições registradas pela tesouraria.'),
            '# ' . gettext('Para que usamos'),
            gettext('Para cuidar das pessoas e da comunidade: contato pastoral, organização de ministérios e escalas, comunicação de eventos, emissão de recibos e cumprimento de obrigações legais. Não vendemos nem compartilhamos dados para fins comerciais.'),
            '# ' . gettext('Quem tem acesso'),
            gettext('Somente pessoas autorizadas pela liderança, cada uma com acesso ao que precisa para a sua função. Os dados ficam em servidor contratado pela igreja, com acesso protegido por senha.'),
            '# ' . gettext('Por quanto tempo'),
            gettext('Enquanto houver vínculo com a igreja ou enquanto a lei exigir. Depois disso, os dados são apagados ou anonimizados.'),
            '# ' . gettext('Seus direitos'),
            gettext('Você pode pedir a qualquer momento para ver, corrigir, levar ou apagar seus dados, e pode retirar a autorização dada. Basta falar com {encarregado}.'),
            '# ' . gettext('Contato'),
            gettext('Responsável pelos dados pessoais: {encarregado}.'),
        ]);
    }
}
