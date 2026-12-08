-- SARA 7.9.0.17: células, quem participa e o relatório semanal do líder.

CREATE TABLE IF NOT EXISTS `celula_cel` (
  `cel_ID`          int(11)               NOT NULL AUTO_INCREMENT,
  `cel_igr_ID`      int(11)               NOT NULL,
  `cel_Nome`        varchar(80)           NOT NULL,
  `cel_Lider`       mediumint(9) unsigned          DEFAULT NULL,
  `cel_Anfitriao`   mediumint(9) unsigned          DEFAULT NULL,
  `cel_DiaDaSemana` tinyint(4)            NOT NULL DEFAULT 3,
  `cel_Horario`     varchar(5)            NOT NULL DEFAULT '20:00',
  `cel_Endereco`    varchar(200)                   DEFAULT NULL,
  `cel_Bairro`      varchar(80)                    DEFAULT NULL,
  `cel_Cidade`      varchar(80)                    DEFAULT NULL,
  `cel_Latitude`    double                         DEFAULT NULL,
  `cel_Longitude`   double                         DEFAULT NULL,
  `cel_Mae`         int(11)                        DEFAULT NULL,
  `cel_Ativa`       tinyint(1)            NOT NULL DEFAULT 1,
  `cel_CriadaEm`    datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cel_ID`),
  KEY `cel_igreja_idx` (`cel_igr_ID`, `cel_Ativa`),
  KEY `cel_lider_idx` (`cel_Lider`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `celula_membro_cmb` (
  `cmb_ID`     int(11)               NOT NULL AUTO_INCREMENT,
  `cmb_cel_ID` int(11)               NOT NULL,
  `cmb_per_ID` mediumint(9) unsigned NOT NULL,
  `cmb_Desde`  date                  NOT NULL,
  PRIMARY KEY (`cmb_ID`),
  UNIQUE KEY `cmb_celula_pessoa` (`cmb_cel_ID`, `cmb_per_ID`),
  KEY `cmb_pessoa_idx` (`cmb_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `celula_relatorio_crl` (
  `crl_ID`         int(11)               NOT NULL AUTO_INCREMENT,
  `crl_cel_ID`     int(11)               NOT NULL,
  `crl_Data`       date                  NOT NULL,
  `crl_Realizada`  tinyint(1)            NOT NULL DEFAULT 1,
  `crl_Presentes`  smallint(6)           NOT NULL DEFAULT 0,
  `crl_Visitantes` smallint(6)           NOT NULL DEFAULT 0,
  `crl_Observacao` text                           DEFAULT NULL,
  `crl_Autor`      mediumint(9) unsigned          DEFAULT NULL,
  `crl_CriadoEm`   datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`crl_ID`),
  UNIQUE KEY `crl_celula_data` (`crl_cel_ID`, `crl_Data`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `celula_presenca_cpr` (
  `cpr_ID`     int(11)               NOT NULL AUTO_INCREMENT,
  `cpr_crl_ID` int(11)               NOT NULL,
  `cpr_per_ID` mediumint(9) unsigned NOT NULL,
  PRIMARY KEY (`cpr_ID`),
  UNIQUE KEY `cpr_relatorio_pessoa` (`cpr_crl_ID`, `cpr_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
