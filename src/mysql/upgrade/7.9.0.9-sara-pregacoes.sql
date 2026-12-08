-- SARA 7.9.0.9: pregações no site e link da transmissão ao vivo.

CREATE TABLE IF NOT EXISTS `sermao_ser` (
  `ser_ID`            int(11)               NOT NULL AUTO_INCREMENT,
  `ser_igr_ID`        int(11)               NOT NULL,
  `ser_Slug`          varchar(100)          NOT NULL,
  `ser_Titulo`        varchar(150)          NOT NULL,
  `ser_Data`          date                  NOT NULL,
  `ser_Pregador`      varchar(120)                   DEFAULT NULL,
  `ser_Serie`         varchar(120)                   DEFAULT NULL,
  `ser_Passagem`      varchar(120)                   DEFAULT NULL,
  `ser_Video`         varchar(500)                   DEFAULT NULL,
  `ser_Audio`         varchar(500)                   DEFAULT NULL,
  `ser_Resumo`        text                           DEFAULT NULL,
  `ser_Capa`          varchar(500)                   DEFAULT NULL,
  `ser_Status`        varchar(12)           NOT NULL DEFAULT 'rascunho',
  `ser_CriadoEm`      datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ser_AtualizadoEm`  datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ser_AtualizadoPor` mediumint(9) unsigned          DEFAULT NULL,
  PRIMARY KEY (`ser_ID`),
  UNIQUE KEY `ser_slug_unq` (`ser_igr_ID`, `ser_Slug`),
  KEY `ser_lista_idx` (`ser_igr_ID`, `ser_Status`, `ser_Data`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_sit' AND COLUMN_NAME='sit_AoVivo')=0,
    'ALTER TABLE `site_sit` ADD COLUMN `sit_AoVivo` varchar(500) NULL DEFAULT NULL',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;
