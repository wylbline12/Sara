<?php

namespace ChurchCRM\Sara\Igreja;

use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Connection\ConnectionInterface;

/**
 * Restringe listas, buscas e contagens de uma tabela à igreja ativa do usuário logado.
 * Consultas pela chave do registro (findPk, reload, bloqueio por id) não são filtradas, para que
 * vínculos entre igrejas (membro de um grupo de outra congregação, usuário de outra igreja) e a
 * gravação de um registro que acabou de mudar de igreja continuem funcionando.
 * Uma classe Query que já define preSelect() chama filtrarPorIgrejaAtiva() nele.
 */
trait FiltroPorIgreja
{
    public function preSelect(ConnectionInterface $con): void
    {
        $this->filtrarPorIgrejaAtiva();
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

    protected function filtrarPorIgrejaAtiva(): void
    {
        if ($this->consultaPelaChave()) {
            return;
        }
        $igrejas = IgrejaContexto::filtro();
        if ($igrejas !== null) {
            $this->filterByIgrejaId($igrejas, Criteria::IN);
        }
    }

    private function consultaPelaChave(): bool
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
