<?php

namespace ChurchCRM\Sara\Privacidade;

/**
 * As bases legais que autorizam tratar um dado (LGPD, arts. 7 e 11). Dado sensível, como a
 * convicção religiosa e a saúde, só aceita as hipóteses do art. 11.
 */
final class BaseLegal
{
    public const CONSENTIMENTO = 'consentimento';
    public const OBRIGACAO_LEGAL = 'obrigacao_legal';
    public const CONTRATO = 'contrato';
    public const EXERCICIO_DE_DIREITOS = 'exercicio_direitos';
    public const PROTECAO_DA_VIDA = 'protecao_vida';
    public const TUTELA_DA_SAUDE = 'tutela_saude';
    public const INTERESSE_LEGITIMO = 'interesse_legitimo';

    private const SO_DADO_COMUM = [self::CONTRATO, self::INTERESSE_LEGITIMO];

    /** @return array<string, array{nome: string, artigo: string}> */
    public static function todas(): array
    {
        return [
            self::CONSENTIMENTO => ['nome' => gettext('Consentimento'), 'artigo' => gettext('art. 7, I; art. 11, I')],
            self::OBRIGACAO_LEGAL => ['nome' => gettext('Obrigação legal'), 'artigo' => gettext('art. 7, II; art. 11, II, a')],
            self::CONTRATO => ['nome' => gettext('Execução de contrato'), 'artigo' => gettext('art. 7, V')],
            self::EXERCICIO_DE_DIREITOS => ['nome' => gettext('Exercício regular de direitos'), 'artigo' => gettext('art. 7, VI; art. 11, II, d')],
            self::PROTECAO_DA_VIDA => ['nome' => gettext('Proteção da vida'), 'artigo' => gettext('art. 7, VII; art. 11, II, e')],
            self::TUTELA_DA_SAUDE => ['nome' => gettext('Tutela da saúde'), 'artigo' => gettext('art. 7, VIII; art. 11, II, f')],
            self::INTERESSE_LEGITIMO => ['nome' => gettext('Interesse legítimo'), 'artigo' => gettext('art. 7, IX')],
        ];
    }

    public static function nome(string $base): string
    {
        return self::todas()[$base]['nome'] ?? $base;
    }

    public static function valeParaSensivel(string $base): bool
    {
        return isset(self::todas()[$base]) && !in_array($base, self::SO_DADO_COMUM, true);
    }

    /**
     * Confere uma linha do inventário.
     *
     * @param array<string, mixed> $dados
     *
     * @return array{valores: array{finalidade: string, dados: string, base: string, sensivel: bool, retencao: string}, erros: array<string, string>}
     */
    public static function validar(array $dados): array
    {
        $valores = [
            'finalidade' => mb_substr(trim((string) ($dados['finalidade'] ?? '')), 0, 120),
            'dados' => mb_substr(trim((string) ($dados['dados'] ?? '')), 0, 300),
            'base' => (string) ($dados['base'] ?? ''),
            'sensivel' => !empty($dados['sensivel']),
            'retencao' => mb_substr(trim((string) ($dados['retencao'] ?? '')), 0, 150),
        ];
        $erros = [];
        if ($valores['finalidade'] === '') {
            $erros['finalidade'] = gettext('Diga para que o dado é usado.');
        }
        if (!isset(self::todas()[$valores['base']])) {
            $erros['base'] = gettext('Escolha a base legal.');
        } elseif ($valores['sensivel'] && !self::valeParaSensivel($valores['base'])) {
            $erros['base'] = gettext('Dado sensível (fé, saúde) não pode ser tratado com essa base. Use consentimento ou outra hipótese do art. 11.');
        }

        return ['valores' => $valores, 'erros' => $erros];
    }

    /**
     * O inventário sugerido para uma igreja, até a rede escrever o seu.
     *
     * @return list<array{finalidade: string, dados: string, base: string, sensivel: bool, retencao: string}>
     */
    public static function modelo(): array
    {
        $linha = static fn (string $finalidade, string $dados, string $base, bool $sensivel, string $retencao): array => compact('finalidade', 'dados', 'base', 'sensivel', 'retencao');

        return [
            $linha(gettext('Cadastro de membros e visitantes'), gettext('Nome, contatos, endereço, nascimento, família, participação na igreja'), self::CONSENTIMENTO, true, gettext('Enquanto houver vínculo com a igreja')),
            $linha(gettext('Cuidado pastoral, células, discipulado e pedidos de oração'), gettext('Acompanhamento, presença, pedidos e anotações pastorais'), self::CONSENTIMENTO, true, gettext('Enquanto houver vínculo; anotações apagadas a pedido')),
            $linha(gettext('Escalas de voluntários'), gettext('Nome, contatos, ministérios, disponibilidade'), self::CONSENTIMENTO, true, gettext('Enquanto a pessoa servir')),
            $linha(gettext('Contribuições, recibos e contabilidade'), gettext('Nome, CPF, valores e datas'), self::OBRIGACAO_LEGAL, true, gettext('5 anos após o exercício, pela legislação fiscal')),
            $linha(gettext('Check-in infantil e alergias'), gettext('Nome da criança, responsáveis, alergias e cuidados'), self::PROTECAO_DA_VIDA, true, gettext('Enquanto a criança frequentar')),
            $linha(gettext('Inscrições e pagamentos de eventos'), gettext('Nome, contatos, valor e forma de pagamento'), self::CONSENTIMENTO, true, gettext('5 anos após o evento')),
            $linha(gettext('Avisos por e-mail, WhatsApp e notificação'), gettext('E-mail, celular e inscrição do aparelho'), self::CONSENTIMENTO, false, gettext('Até a pessoa cancelar')),
        ];
    }
}
