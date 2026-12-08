-- SARA: várias igrejas (sede, congregações e filiais) numa única instalação.

CREATE TABLE IF NOT EXISTS `igreja_igr` (
  `igr_ID`       int(11)             NOT NULL AUTO_INCREMENT,
  `igr_Nome`     varchar(100)        NOT NULL,
  `igr_Tipo`     varchar(20)         NOT NULL DEFAULT 'congregacao',
  `igr_Endereco` varchar(150)                 DEFAULT NULL,
  `igr_Cidade`   varchar(80)                  DEFAULT NULL,
  `igr_UF`       char(2)                      DEFAULT NULL,
  `igr_CEP`      varchar(9)                   DEFAULT NULL,
  `igr_Telefone` varchar(20)                  DEFAULT NULL,
  `igr_Email`    varchar(100)                 DEFAULT NULL,
  `igr_Ativa`    tinyint(1) unsigned NOT NULL DEFAULT 1,
  `igr_Ordem`    int(11)             NOT NULL DEFAULT 0,
  `igr_CriadaEm` datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `igreja_igr` (`igr_ID`, `igr_Nome`, `igr_Tipo`, `igr_Ordem`)
SELECT 1,
       COALESCE(NULLIF((SELECT `cfg_value` FROM `config_cfg` WHERE `cfg_name` = 'sChurchName'), ''), 'Igreja Sede'),
       'sede', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `igreja_igr`);

CREATE TABLE IF NOT EXISTS `usuario_igreja_uig` (
  `uig_usr_ID` mediumint(9) unsigned NOT NULL,
  `uig_igr_ID` int(11)               NOT NULL,
  PRIMARY KEY (`uig_usr_ID`, `uig_igr_ID`),
  KEY `uig_igr_idx` (`uig_igr_ID`),
  CONSTRAINT `fk_uig_usuario` FOREIGN KEY (`uig_usr_ID`) REFERENCES `user_usr` (`usr_per_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_uig_igreja`  FOREIGN KEY (`uig_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `usuario_igreja_uig` (`uig_usr_ID`, `uig_igr_ID`)
SELECT `usr_per_ID`, 1 FROM `user_usr`;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='family_fam' AND COLUMN_NAME='fam_igr_ID')=0,
    'ALTER TABLE `family_fam` ADD COLUMN `fam_igr_ID` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_fam_igr_ID` (`fam_igr_ID`), ADD CONSTRAINT `fk_fam_igr_ID` FOREIGN KEY (`fam_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='person_per' AND COLUMN_NAME='per_igr_ID')=0,
    'ALTER TABLE `person_per` ADD COLUMN `per_igr_ID` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_per_igr_ID` (`per_igr_ID`), ADD CONSTRAINT `fk_per_igr_ID` FOREIGN KEY (`per_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='group_grp' AND COLUMN_NAME='grp_igr_ID')=0,
    'ALTER TABLE `group_grp` ADD COLUMN `grp_igr_ID` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_grp_igr_ID` (`grp_igr_ID`), ADD CONSTRAINT `fk_grp_igr_ID` FOREIGN KEY (`grp_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='events_event' AND COLUMN_NAME='event_igr_id')=0,
    'ALTER TABLE `events_event` ADD COLUMN `event_igr_id` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_event_igr_id` (`event_igr_id`), ADD CONSTRAINT `fk_event_igr_id` FOREIGN KEY (`event_igr_id`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='calendars' AND COLUMN_NAME='calendar_igr_id')=0,
    'ALTER TABLE `calendars` ADD COLUMN `calendar_igr_id` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_calendar_igr_id` (`calendar_igr_id`), ADD CONSTRAINT `fk_calendar_igr_id` FOREIGN KEY (`calendar_igr_id`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='volunteer_ministry_vmin' AND COLUMN_NAME='vmin_igr_ID')=0,
    'ALTER TABLE `volunteer_ministry_vmin` ADD COLUMN `vmin_igr_ID` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_vmin_igr_ID` (`vmin_igr_ID`), ADD CONSTRAINT `fk_vmin_igr_ID` FOREIGN KEY (`vmin_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='deposit_dep' AND COLUMN_NAME='dep_igr_ID')=0,
    'ALTER TABLE `deposit_dep` ADD COLUMN `dep_igr_ID` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_dep_igr_ID` (`dep_igr_ID`), ADD CONSTRAINT `fk_dep_igr_ID` FOREIGN KEY (`dep_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;
