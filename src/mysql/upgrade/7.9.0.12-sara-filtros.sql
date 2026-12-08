-- SARA 7.9.0.12: filtros de pessoas salvos por igreja.

CREATE TABLE IF NOT EXISTS `filtro_pessoa_fpe` (
  `fpe_ID`           int(11)               NOT NULL AUTO_INCREMENT,
  `fpe_igr_ID`       int(11)               NOT NULL,
  `fpe_Nome`         varchar(100)          NOT NULL,
  `fpe_Criterios`    text                  NOT NULL,
  `fpe_CriadoPor`    mediumint(9) unsigned          DEFAULT NULL,
  `fpe_CriadoEm`     datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fpe_AtualizadoEm` datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`fpe_ID`),
  KEY `fpe_igreja_idx` (`fpe_igr_ID`, `fpe_Nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
