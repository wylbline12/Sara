<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\EventQuery as BaseEventQuery;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Connection\ConnectionInterface;

/**
 * Skeleton subclass for performing query and update operations on the 'events_event' table.
 *
 *
 *
 * You should add additional methods to this class to meet the
 * application requirements.  This class will only be generated as
 * long as it does not already exist in the output directory.
 */
class EventQuery extends BaseEventQuery
{
    use FiltroPorIgreja;

    /**
     * Quem é restrito ao ramo vê os eventos da igreja toda, os voltados a grupos da sua equipe e
     * aqueles cujo contato é da sua equipe.
     */
    public function preSelect(ConnectionInterface $con): void
    {
        $this->filtrarPorIgrejaAtiva();
        $ramo = EscopoDeRede::ids();
        $fora = EscopoDeRede::eventosDeOutrasEquipes();
        if ($ramo !== null && $fora !== null && $fora !== []) {
            $alias = $this->getModelAliasOrName();
            $this->condition('eqpForaDoRamo', $alias . '.Id NOT IN ?', $fora)
                ->condition('eqpContato', $alias . '.PrimaryContactPersonId IN ?', $ramo)
                ->condition('eqpContato2', $alias . '.SecondaryContactPersonId IN ?', $ramo)
                ->where(['eqpForaDoRamo', 'eqpContato', 'eqpContato2'], Criteria::LOGICAL_OR);
        }
        parent::preSelect($con);
    }

    public function findPk($key, ?ConnectionInterface $con = null)
    {
        $evento = IgrejaContexto::semFiltro(fn () => parent::findPk($key, $con));
        if ($evento === null) {
            return null;
        }
        $visivel = EscopoDeRede::eventoVisivel(
            EscopoDeRede::ids(),
            EscopoDeRede::eventosDeOutrasEquipes(),
            (int) $evento->getId(),
            (int) $evento->getPrimaryContactPersonId(),
            (int) $evento->getSecondaryContactPersonId(),
        );

        return $visivel ? $evento : null;
    }
}
