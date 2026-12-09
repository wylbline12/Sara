<?php

namespace ChurchCRM\Sara\Privacidade;

/**
 * Os pedidos que a pessoa pode fazer sobre os próprios dados (LGPD, art. 18) e o prazo de resposta.
 */
final class DireitosDoTitular
{
    public const ACESSO = 'acesso';
    public const CORRECAO = 'correcao';
    public const EXCLUSAO = 'exclusao';
    public const PORTABILIDADE = 'portabilidade';
    public const REVOGACAO = 'revogacao';
    public const INFORMACAO = 'informacao';

    public const ABERTO = 'aberto';
    public const ATENDIDO = 'atendido';
    public const RECUSADO = 'recusado';

    /** Art. 19, II: a declaração completa sai em até 15 dias do pedido. */
    public const PRAZO_EM_DIAS = 15;

    /** Faltando isso ou menos, o pedido aparece como "vence logo". */
    public const AVISO_EM_DIAS = 3;

    /** @return array<string, string> */
    public static function tipos(): array
    {
        return [
            self::ACESSO => gettext('Ver os meus dados'),
            self::CORRECAO => gettext('Corrigir um dado'),
            self::EXCLUSAO => gettext('Apagar os meus dados'),
            self::PORTABILIDADE => gettext('Levar os meus dados'),
            self::REVOGACAO => gettext('Retirar a autorização'),
            self::INFORMACAO => gettext('Saber com quem os dados são compartilhados'),
        ];
    }

    /** @return array<string, string> */
    public static function situacoes(): array
    {
        return [
            self::ABERTO => gettext('Em aberto'),
            self::ATENDIDO => gettext('Atendido'),
            self::RECUSADO => gettext('Recusado'),
        ];
    }

    public static function prazo(\DateTimeImmutable $pedidoEm): \DateTimeImmutable
    {
        return $pedidoEm->setTime(0, 0)->modify('+' . self::PRAZO_EM_DIAS . ' days');
    }

    /** Dias até o prazo; negativo quando já passou. */
    public static function diasRestantes(\DateTimeImmutable $prazo, \DateTimeImmutable $hoje): int
    {
        $diferenca = $hoje->setTime(0, 0)->diff($prazo->setTime(0, 0));

        return $diferenca->invert === 1 ? -$diferenca->days : $diferenca->days;
    }

    /** 'atrasado', 'vence_logo' ou 'no_prazo'. */
    public static function situacaoDoPrazo(\DateTimeImmutable $prazo, \DateTimeImmutable $hoje): string
    {
        $dias = self::diasRestantes($prazo, $hoje);

        return match (true) {
            $dias < 0 => 'atrasado',
            $dias <= self::AVISO_EM_DIAS => 'vence_logo',
            default => 'no_prazo',
        };
    }
}
