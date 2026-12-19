<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\PersonQuery as BasePersonQuery;
use ChurchCRM\Service\ClassificationService;
use Propel\Runtime\ActiveQuery\Criteria;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use Propel\Runtime\Connection\ConnectionInterface;

/**
 * Skeleton subclass for performing query and update operations on the 'person_per' table.
 *
 *
 *
 * You should add additional methods to this class to meet the
 * application requirements.  This class will only be generated as
 * long as it does not already exist in the output directory.
 */
class PersonQuery extends BasePersonQuery
{
    use FiltroPorIgreja;

    /** Além da igreja ativa, quem é líder de equipe só enxerga o seu ramo da rede de discipulado. */
    public function preSelect(ConnectionInterface $con): void
    {
        $this->filtrarPorIgrejaAtiva();
        $visiveis = EscopoDeRede::pessoas();
        if ($visiveis !== null) {
            $this->where($this->getModelAliasOrName() . '.Id IN ?', $visiveis);
        }
        parent::preSelect($con);
    }

    public function findPk($key, ?ConnectionInterface $con = null)
    {
        $pessoa = IgrejaContexto::semFiltro(fn () => parent::findPk($key, $con));

        return $pessoa !== null && !EscopoDeRede::permite((int) $pessoa->getId()) ? null : $pessoa;
    }

    public function findPks($keys, ?ConnectionInterface $con = null)
    {
        $lista = IgrejaContexto::semFiltro(fn () => parent::findPks($keys, $con));
        $visiveis = EscopoDeRede::pessoas();
        if ($visiveis === null) {
            return $lista;
        }
        foreach ($lista as $i => $pessoa) {
            if (!in_array((int) $pessoa->getId(), $visiveis, true)) {
                unset($lista[$i]);
            }
        }

        return $lista;
    }

    /**
     * Active people: not deactivated, not awaiting review, outside the Inactive classifications.
     */
    public function filterByActive(): self
    {
        return $this->filterByDateDeactivated(null, Criteria::ISNULL)->filterByNeedsReview(false)->filterByActiveClassification();
    }

    /**
     * Only living persons (per_DateDeceased IS NULL).
     */
    public function filterByLiving(): self
    {
        return $this->filterByDateDeceased(null, Criteria::ISNULL);
    }

    /**
     * Only deceased persons (per_DateDeceased IS NOT NULL).
     */
    public function filterByDeceased(): self
    {
        return $this->filterByDateDeceased(null, Criteria::ISNOTNULL);
    }

    /**
     * Only persons outside the Inactive classifications (sInactiveClassification).
     */
    public function filterByActiveClassification(): self
    {
        return (new ClassificationService())->excludeInactive($this);
    }
}
