<?php

namespace ChurchCRM\dto;

use ChurchCRM\model\ChurchCRM\Config;
use ChurchCRM\model\ChurchCRM\ConfigQuery;

class ConfigItem
{
    private $name;
    private $value;
    private $type;
    private $default;
    private $tooltip;
    private $url;
    private $data;
    private $dbConfigItem;
    private bool $hasStoredRow = false;
    private $section;
    private $category;
    private $sanitizeInput;

    public function __construct($name, $type, $default, $tooltip = '', $url = '', $data = '', $sanitizeInput = true)
    {
        $this->name = $name;
        $this->type = $type;
        $this->default = $default;
        $this->tooltip = $tooltip;
        $this->data = $data;
        $this->url = $url;
        $this->sanitizeInput = $sanitizeInput;
    }

    public function getName()
    {
        return $this->name;
    }

    public function getUrl()
    {
        return $this->url;
    }

    public function setDBConfigObject($dbConfigItem): void
    {
        $this->dbConfigItem = $dbConfigItem;
        $this->hasStoredRow = true;
        $this->value = $dbConfigItem->getValue();
    }

    /**
     * A value read from the settings cache: the row exists, but is only loaded on a write.
     */
    public function setStoredValue($value): void
    {
        $this->dbConfigItem = null;
        $this->hasStoredRow = true;
        $this->value = $value;
    }

    private function storedRow(): ?Config
    {
        if ($this->dbConfigItem === null && $this->hasStoredRow) {
            $this->dbConfigItem = ConfigQuery::create()->findOneByName($this->getName());
        }

        return $this->dbConfigItem;
    }

    public function getValue()
    {
        if (isset($this->value)) {
            return $this->value;
        } else {
            return $this->default;
        }
    }

    public function getBooleanValue(): bool
    {
        return boolval($this->getValue());
    }

    public function setValue($value): void
    {
        if ($value == $this->getDefault()) {
          //if the value is being set to the default value
            $this->storedRow()?->delete();
            $this->dbConfigItem = null;
            $this->hasStoredRow = false;
            $this->value = null;
        } else {
            //if the value is being set to a non-default value
            if ($this->storedRow() === null) {
                $this->dbConfigItem = new Config();
                $this->dbConfigItem->setName($this->getName());
            }
            $this->dbConfigItem->setValue($value);
            $this->dbConfigItem->save();
            $this->hasStoredRow = true;
            $this->value = $value;
        }
    }

    public function getDefault()
    {
        return $this->default;
    }

    public function getType()
    {
        return $this->type;
    }

    public function getTooltip()
    {
        return $this->tooltip;
    }

    public function getSection()
    {
        return $this->section;
    }

    public function getCategory()
    {
        return $this->category;
    }

    public function getData()
    {
        return $this->data;
    }

    public function shouldSanitizeInput(): bool
    {
        return $this->sanitizeInput;
    }
}
