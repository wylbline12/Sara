<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\ConfigQuery as BaseConfigQuery;
use ChurchCRM\Sara\Sistema\CacheDeConfiguracoes;
use Propel\Runtime\Connection\ConnectionInterface;

/**
 * Skeleton subclass for performing query and update operations on the 'config_cfg' table.
 *
 *
 *
 * You should add additional methods to this class to meet the
 * application requirements.  This class will only be generated as
 * long as it does not already exist in the output directory.
 */
class ConfigQuery extends BaseConfigQuery
{
    protected function postUpdate(int $affectedRows, ConnectionInterface $con): ?int
    {
        if ($affectedRows > 0) {
            CacheDeConfiguracoes::invalidar();
        }

        return null;
    }

    protected function postDelete(int $affectedRows, ConnectionInterface $con): ?int
    {
        if ($affectedRows > 0) {
            CacheDeConfiguracoes::invalidar();
        }

        return null;
    }
}
