-- SARA 7.9.0.21: check-in infantil seguro. A ficha de cuidados de cada criança (alergias, cuidados
-- e quem pode buscar) e cada entrada na sala, com o código de retirada que o responsável leva.

CREATE TABLE IF NOT EXISTS `crianca_ficha_cfi` (
  `cfi_ID`            int(11)       NOT NULL AUTO_INCREMENT,
  `cfi_igr_ID`        int(11)       NOT NULL,
  `cfi_per_ID`        mediumint(9) unsigned NOT NULL,
  `cfi_Alergias`      varchar(500)           DEFAULT NULL,
  `cfi_Cuidados`      text                   DEFAULT NULL,
  `cfi_Autorizados`   text                   DEFAULT NULL,
  `cfi_AtualizadoEm`  datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cfi_AtualizadoPor` int(11)                DEFAULT NULL,
  PRIMARY KEY (`cfi_ID`),
  UNIQUE KEY `cfi_pessoa` (`cfi_per_ID`),
  KEY `cfi_igreja` (`cfi_igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `checkin_infantil_cki` (
  `cki_ID`          int(11)       NOT NULL AUTO_INCREMENT,
  `cki_igr_ID`      int(11)       NOT NULL,
  `cki_event_ID`    int(11)       NOT NULL,
  `cki_per_ID`      mediumint(9) unsigned  DEFAULT NULL,
  `cki_Nome`        varchar(100)  NOT NULL,
  `cki_grp_ID`      mediumint(8) unsigned  DEFAULT NULL,
  `cki_Sala`        varchar(100)  NOT NULL DEFAULT '',
  `cki_Codigo`      char(4)       NOT NULL,
  `cki_Responsavel` varchar(100)  NOT NULL,
  `cki_Telefone`    varchar(30)   NOT NULL DEFAULT '',
  `cki_Alergias`    varchar(500)           DEFAULT NULL,
  `cki_Cuidados`    varchar(500)           DEFAULT NULL,
  `cki_EntradaEm`   datetime      NOT NULL,
  `cki_EntradaPor`  int(11)                DEFAULT NULL,
  `cki_SaidaEm`     datetime               DEFAULT NULL,
  `cki_SaidaPor`    int(11)                DEFAULT NULL,
  `cki_RetiradoPor` varchar(100)           DEFAULT NULL,
  PRIMARY KEY (`cki_ID`),
  KEY `cki_codigo` (`cki_event_ID`, `cki_Codigo`),
  KEY `cki_pessoa` (`cki_event_ID`, `cki_per_ID`),
  KEY `cki_igreja` (`cki_igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
