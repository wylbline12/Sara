<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\model\ChurchCRM\Base\Config as BaseConfig;
use ChurchCRM\Sara\Sistema\CacheDeConfiguracoes;
use Propel\Runtime\Connection\ConnectionInterface;

/**
 * Skeleton subclass for representing a row from the 'config_cfg' table.
 *
 *
 *
 * You should add additional methods to this class to meet the
 * application requirements.  This class will only be generated as
 * long as it does not already exist in the output directory.
 */
class Config extends BaseConfig
{
    public function postSave(?ConnectionInterface $con = null): void
    {
        SystemConfig::rememberStoredRow((string) $this->getName(), $this->getValue());
        CacheDeConfiguracoes::invalidar();
    }

    public function postDelete(?ConnectionInterface $con = null): void
    {
        SystemConfig::forgetStoredRow((string) $this->getName());
        CacheDeConfiguracoes::invalidar();
    }
}
