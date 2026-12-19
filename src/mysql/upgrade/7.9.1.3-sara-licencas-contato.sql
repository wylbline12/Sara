-- Emauz 7.9.1.3: contato do cliente e data de ativação no gerenciador de licenças.

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='assinatura_asn' AND COLUMN_NAME='asn_Responsavel')=0,
    'ALTER TABLE `assinatura_asn` ADD COLUMN `asn_Responsavel` varchar(100) NULL DEFAULT NULL AFTER `asn_Cliente`',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='assinatura_asn' AND COLUMN_NAME='asn_Telefone')=0,
    'ALTER TABLE `assinatura_asn` ADD COLUMN `asn_Telefone` varchar(30) NULL DEFAULT NULL AFTER `asn_Email`',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='assinatura_asn' AND COLUMN_NAME='asn_AtivadaEm')=0,
    'ALTER TABLE `assinatura_asn` ADD COLUMN `asn_AtivadaEm` date NULL DEFAULT NULL AFTER `asn_PagaAte`',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

UPDATE `assinatura_asn` SET `asn_AtivadaEm` = DATE(`asn_CriadaEm`)
WHERE `asn_AtivadaEm` IS NULL AND `asn_PagaAte` IS NOT NULL;
