<?php

namespace ChurchCRM\Sara\Igreja;

use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Connection\ConnectionInterface;

/**
 * Para tabelas de escala que não guardam a igreja: a igreja é a do ministério ao qual o
 * registro pertence. A classe Query define COLUNA_MINISTERIO_FILTRO (a coluna filtrada) e
 * SUBCONSULTA_MINISTERIO (o SELECT que lista os ids aceitos, com %s no lugar das igrejas).
 * Consultas pela chave do registro não são filtradas, pelo mesmo motivo de FiltroPorIgreja.
 */
trait FiltroPorIgrejaDoMinisterio
{
    public function preSelect(ConnectionInterface $con): void
    {
        $this->filtrarPelaIgrejaDoMinisterio();
        parent::preSelect($con);
    }

    public function findPk($key, ?ConnectionInterface $con = null)
    {
        return IgrejaContexto::semFiltro(fn () => parent::findPk($key, $con));
    }

    public function findPks($keys, ?ConnectionInterface $con = null)
    {
        return IgrejaContexto::semFiltro(fn () => parent::findPks($keys, $con));
    }

    protected function filtrarPelaIgrejaDoMinisterio(): void
    {
        if ($this->consultaPelaChaveDoRegistro()) {
            return;
        }
        $igrejas = IgrejaContexto::filtro();
        if ($igrejas === null) {
            return;
        }
        $lista = $igrejas === [] ? '0' : implode(',', array_map('intval', $igrejas));
        $coluna = static::COLUNA_MINISTERIO_FILTRO;
        $this->addAnd($coluna, $coluna . ' IN (' . sprintf(static::SUBCONSULTA_MINISTERIO, $lista) . ')', Criteria::CUSTOM);
    }

    private function consultaPelaChaveDoRegistro(): bool
    {
        $chaves = array_map(
            fn ($coluna): string => strtolower($coluna->getName()),
            $this->getTableMapOrFail()->getPrimaryKeys()
        );
        foreach ($this->getColumnFilters() as $filtro) {
            if (in_array(strtolower((string) $filtro->getColumnName()), $chaves, true)
                && in_array(strtoupper($filtro->getOperator()), [Criteria::EQUAL, Criteria::IN], true)) {
                return true;
            }
        }

        return false;
    }
}
