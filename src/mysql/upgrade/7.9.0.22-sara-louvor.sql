-- SARA 7.9.0.22: repertório do louvor. As músicas com cifra, o tom em que cada ministro canta e a
-- lista de músicas de cada culto, ligada ao evento em que a equipe está escalada.

CREATE TABLE IF NOT EXISTS `louvor_musica_lmu` (
  `lmu_ID`          int(11)       NOT NULL AUTO_INCREMENT,
  `lmu_igr_ID`      int(11)       NOT NULL,
  `lmu_Titulo`      varchar(150)  NOT NULL,
  `lmu_Artista`     varchar(100)  NOT NULL DEFAULT '',
  `lmu_Tom`         varchar(4)    NOT NULL DEFAULT '',
  `lmu_Bpm`         smallint(6)            DEFAULT NULL,
  `lmu_Cifra`       mediumtext             DEFAULT NULL,
  `lmu_Link`        varchar(255)  NOT NULL DEFAULT '',
  `lmu_Tags`        varchar(255)  NOT NULL DEFAULT '',
  `lmu_Ativa`       tinyint(1)    NOT NULL DEFAULT 1,
  `lmu_CriadaEm`    datetime      NOT NULL,
  `lmu_AtualizadaEm` datetime     NOT NULL,
  PRIMARY KEY (`lmu_ID`),
  KEY `lmu_igreja` (`lmu_igr_ID`, `lmu_Ativa`, `lmu_Titulo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `louvor_tom_ltm` (
  `ltm_ID`      int(11)       NOT NULL AUTO_INCREMENT,
  `ltm_lmu_ID`  int(11)       NOT NULL,
  `ltm_per_ID`  mediumint(9) unsigned NOT NULL,
  `ltm_Tom`     varchar(4)    NOT NULL,
  PRIMARY KEY (`ltm_ID`),
  UNIQUE KEY `ltm_musica_pessoa` (`ltm_lmu_ID`, `ltm_per_ID`),
  KEY `ltm_pessoa` (`ltm_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `louvor_lista_lls` (
  `lls_ID`          int(11)       NOT NULL AUTO_INCREMENT,
  `lls_igr_ID`      int(11)       NOT NULL,
  `lls_event_ID`    int(11)       NOT NULL,
  `lls_Observacoes` text                   DEFAULT NULL,
  `lls_AtualizadaEm` datetime     NOT NULL,
  `lls_AtualizadaPor` int(11)              DEFAULT NULL,
  PRIMARY KEY (`lls_ID`),
  UNIQUE KEY `lls_evento` (`lls_event_ID`),
  KEY `lls_igreja` (`lls_igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `louvor_lista_item_lli` (
  `lli_ID`         int(11)       NOT NULL AUTO_INCREMENT,
  `lli_lls_ID`     int(11)       NOT NULL,
  `lli_lmu_ID`     int(11)       NOT NULL,
  `lli_Ordem`      int(11)       NOT NULL DEFAULT 0,
  `lli_Tom`        varchar(4)    NOT NULL DEFAULT '',
  `lli_per_ID`     mediumint(9) unsigned  DEFAULT NULL,
  `lli_Observacao` varchar(255)  NOT NULL DEFAULT '',
  PRIMARY KEY (`lli_ID`),
  KEY `lli_lista` (`lli_lls_ID`, `lli_Ordem`),
  KEY `lli_musica` (`lli_lmu_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
