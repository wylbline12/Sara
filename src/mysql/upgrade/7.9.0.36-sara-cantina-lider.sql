-- SARA 7.9.0.36: cantina. O dia da cantina guarda o lider da equipe responsavel (rede de discipulado).

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cantina_dia_cdi' AND COLUMN_NAME='cdi_Lider')=0,
    'ALTER TABLE `cantina_dia_cdi` ADD COLUMN `cdi_Lider` mediumint(9) unsigned DEFAULT NULL AFTER `cdi_Equipe`',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;
