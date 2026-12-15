-- Emauz 7.9.0.44: o financeiro (pagamentos e promessas) passa a ter igreja, e cada igreja ganha seu domínio.

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='igreja_igr' AND COLUMN_NAME='igr_Dominio')=0,
    'ALTER TABLE `igreja_igr` ADD COLUMN `igr_Dominio` varchar(190) NULL DEFAULT NULL',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pledge_plg' AND COLUMN_NAME='plg_igr_ID')=0,
    'ALTER TABLE `pledge_plg` ADD COLUMN `plg_igr_ID` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_plg_igr_ID` (`plg_igr_ID`), ADD CONSTRAINT `fk_plg_igr_ID` FOREIGN KEY (`plg_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

-- Cada lançamento fica na igreja do depósito; sem depósito (promessas), na da família.
UPDATE `pledge_plg` p
  LEFT JOIN `deposit_dep` d ON d.`dep_ID` = p.`plg_depID`
  LEFT JOIN `family_fam` f ON f.`fam_ID` = p.`plg_FamID`
   SET p.`plg_igr_ID` = COALESCE(d.`dep_igr_ID`, f.`fam_igr_ID`, 1);
