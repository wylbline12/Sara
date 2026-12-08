-- SARA 7.9.0.16: acompanhamento de visitantes até virarem membros.

CREATE TABLE IF NOT EXISTS `consolidacao_csl` (
  `csl_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `csl_igr_ID`         int(11)               NOT NULL,
  `csl_per_ID`         mediumint(9) unsigned NOT NULL,
  `csl_Etapa`          varchar(20)           NOT NULL DEFAULT 'visitante',
  `csl_Responsavel`    mediumint(9) unsigned          DEFAULT NULL,
  `csl_ProximoContato` date                           DEFAULT NULL,
  `csl_Origem`         varchar(20)           NOT NULL DEFAULT 'manual',
  `csl_sre_ID`         int(11)                        DEFAULT NULL,
  `csl_Encerrado`      tinyint(1)            NOT NULL DEFAULT 0,
  `csl_Motivo`         varchar(200)                   DEFAULT NULL,
  `csl_CriadoEm`       datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `csl_AtualizadoEm`   datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`csl_ID`),
  KEY `csl_quadro_idx` (`csl_igr_ID`, `csl_Encerrado`, `csl_Etapa`),
  KEY `csl_pessoa_idx` (`csl_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `consolidacao_contato_cct` (
  `cct_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `cct_csl_ID`         int(11)               NOT NULL,
  `cct_Tipo`           varchar(20)           NOT NULL,
  `cct_Nota`           text                           DEFAULT NULL,
  `cct_Autor`          mediumint(9) unsigned          DEFAULT NULL,
  `cct_Em`             datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cct_ID`),
  KEY `cct_acompanhamento_idx` (`cct_csl_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
