<?php

namespace ChurchCRM\Sara\Pessoa;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\Sara\Brasil\Cpf;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use DateTime;
use Propel\Runtime\ActiveQuery\Criteria;

class DadosPessoaisService
{
    public const ORIGEM_AUTOCADASTRO = 'autocadastro';
    public const ORIGEM_SECRETARIA = 'secretaria';
    public const ORIGEM_SITE = 'site';
    public const ORIGEM_CELULA = 'celula';
    public const ORIGEM_PORTAL = 'portal';

    /**
     * @return string|null mensagem de erro, ou null quando o CPF pode ser gravado
     */
    public static function erroNoCpf(string $cpf, ?int $pessoaId): ?string
    {
        if (trim($cpf) === '') {
            return null;
        }
        if (!Cpf::valido($cpf)) {
            return gettext('CPF inválido. Confira os números.');
        }

        // O mesmo CPF em outra igreja da rede também é duplicidade.
        $outra = IgrejaContexto::semFiltro(function () use ($cpf, $pessoaId) {
            $consulta = PersonQuery::create()->filterByCpf(Cpf::formatar($cpf));
            if ($pessoaId !== null && $pessoaId > 0) {
                $consulta->filterById($pessoaId, Criteria::NOT_EQUAL);
            }

            return $consulta->count();
        });

        return $outra > 0 ? gettext('Este CPF já está cadastrado para outra pessoa.') : null;
    }

    public static function cpfParaGravar(string $cpf): ?string
    {
        return trim($cpf) === '' ? null : Cpf::formatar($cpf);
    }

    public static function consentiu(mixed $valor): bool
    {
        return filter_var($valor, FILTER_VALIDATE_BOOLEAN);
    }

    public static function erroSemConsentimento(bool $consentiu): ?string
    {
        if ($consentiu || !SystemConfig::getBooleanValue('bLgpdExigirConsentimento')) {
            return null;
        }

        return gettext('Para enviar, marque a autorização de uso dos dados.');
    }

    public static function registrarConsentimento(Person $pessoa, bool $consentiu, string $origem): void
    {
        if (!$consentiu) {
            $pessoa->setLgpdConsentimentoEm(null)->setLgpdConsentimentoOrigem(null);

            return;
        }
        if ($pessoa->getLgpdConsentimentoEm() === null) {
            $pessoa->setLgpdConsentimentoEm(new DateTime())->setLgpdConsentimentoOrigem($origem);
        }
    }

    public static function resumoDoConsentimento(Person $pessoa): string
    {
        $em = $pessoa->getLgpdConsentimentoEm();
        if (!$em instanceof \DateTimeInterface) {
            return '';
        }
        $data = $em->format(SystemConfig::getValue('sDateFormatLong'));

        return match ($pessoa->getLgpdConsentimentoOrigem()) {
            self::ORIGEM_AUTOCADASTRO => sprintf(gettext('Autorização dada no autocadastro em %s.'), $data),
            self::ORIGEM_SECRETARIA => sprintf(gettext('Autorização registrada pela secretaria em %s.'), $data),
            self::ORIGEM_SITE => sprintf(gettext('Autorização dada num formulário do site em %s.'), $data),
            self::ORIGEM_CELULA => sprintf(gettext('Autorização dada ao líder da célula em %s.'), $data),
            self::ORIGEM_PORTAL => sprintf(gettext('Autorização dada no portal do membro em %s.'), $data),
            default => sprintf(gettext('Autorização registrada em %s.'), $data),
        };
    }
}
