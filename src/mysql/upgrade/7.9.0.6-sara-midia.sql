-- SARA 7.9.0.6: biblioteca de mídia do site, com as imagens convertidas para WebP.

CREATE TABLE IF NOT EXISTS `midia_mid` (
  `mid_ID`        int(11)               NOT NULL AUTO_INCREMENT,
  `mid_igr_ID`    int(11)               NOT NULL,
  `mid_Arquivo`   varchar(32)           NOT NULL,
  `mid_Nome`      varchar(150)          NOT NULL,
  `mid_Alt`       varchar(150)          NOT NULL DEFAULT '',
  `mid_Largura`   int(11)               NOT NULL,
  `mid_Altura`    int(11)               NOT NULL,
  `mid_Larguras`  varchar(40)           NOT NULL,
  `mid_Bytes`     int(11)               NOT NULL DEFAULT 0,
  `mid_CriadoEm`  datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `mid_CriadoPor` mediumint(9) unsigned          DEFAULT NULL,
  PRIMARY KEY (`mid_ID`),
  UNIQUE KEY `mid_arquivo_unq` (`mid_Arquivo`),
  KEY `mid_igr_idx` (`mid_igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
