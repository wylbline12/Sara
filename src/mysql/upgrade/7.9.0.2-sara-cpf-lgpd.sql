-- SARA 7.9.0.2: CPF e consentimento LGPD na pessoa.

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='person_per' AND COLUMN_NAME='per_CPF')=0,
    'ALTER TABLE `person_per` ADD COLUMN `per_CPF` varchar(14) NULL DEFAULT NULL, ADD INDEX `idx_per_CPF` (`per_CPF`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='person_per' AND COLUMN_NAME='per_LgpdConsentimentoEm')=0,
    'ALTER TABLE `person_per` ADD COLUMN `per_LgpdConsentimentoEm` datetime NULL DEFAULT NULL, ADD COLUMN `per_LgpdConsentimentoOrigem` varchar(20) NULL DEFAULT NULL',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;
