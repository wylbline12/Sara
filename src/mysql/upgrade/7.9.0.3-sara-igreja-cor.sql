-- SARA 7.9.0.3: cor de destaque de cada igreja.

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='igreja_igr' AND COLUMN_NAME='igr_Cor')=0,
    'ALTER TABLE `igreja_igr` ADD COLUMN `igr_Cor` varchar(20) NULL DEFAULT NULL AFTER `igr_Email`',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;
