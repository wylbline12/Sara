-- SARA 7.9.0.4: motor de conflitos das escalas.

CREATE TABLE IF NOT EXISTS `indisponibilidade_ind` (
  `ind_ID`         int(11)               NOT NULL AUTO_INCREMENT,
  `ind_per_ID`     mediumint(9) unsigned NOT NULL,
  `ind_igr_ID`     int(11)               NOT NULL DEFAULT 1,
  `ind_Tipo`       varchar(10)           NOT NULL DEFAULT 'periodo',
  `ind_DataInicio` date                           DEFAULT NULL,
  `ind_DataFim`    date                           DEFAULT NULL,
  `ind_DiaSemana`  tinyint(1) unsigned            DEFAULT NULL,
  `ind_Ordem`      tinyint(1) unsigned            DEFAULT NULL,
  `ind_HoraInicio` time                           DEFAULT NULL,
  `ind_HoraFim`    time                           DEFAULT NULL,
  `ind_Motivo`     varchar(255)                   DEFAULT NULL,
  `ind_CriadoEm`   datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ind_CriadoPor`  mediumint(9) unsigned          DEFAULT NULL,
  PRIMARY KEY (`ind_ID`),
  KEY `ind_per_idx` (`ind_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `regra_conflito_rcf` (
  `rcf_ID`         int(11)             NOT NULL AUTO_INCREMENT,
  `rcf_igr_ID`     int(11)             NOT NULL DEFAULT 1,
  `rcf_vmin_ID`    int(11)                      DEFAULT NULL,
  `rcf_Regra`      varchar(30)         NOT NULL,
  `rcf_Ativa`      tinyint(1) unsigned NOT NULL DEFAULT 1,
  `rcf_Severidade` varchar(10)         NOT NULL DEFAULT 'alerta',
  `rcf_Valor`      int(11)                      DEFAULT NULL,
  PRIMARY KEY (`rcf_ID`),
  UNIQUE KEY `rcf_regra_unq` (`rcf_igr_ID`, `rcf_vmin_ID`, `rcf_Regra`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exclusividade_ministerio_exm` (
  `exm_ID`       int(11) NOT NULL AUTO_INCREMENT,
  `exm_igr_ID`   int(11) NOT NULL DEFAULT 1,
  `exm_vmin_A`   int(11) NOT NULL,
  `exm_vmin_B`   int(11) NOT NULL,
  PRIMARY KEY (`exm_ID`),
  UNIQUE KEY `exm_par_unq` (`exm_vmin_A`, `exm_vmin_B`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `liberacao_conflito_lib` (
  `lib_ID`            int(11)               NOT NULL AUTO_INCREMENT,
  `lib_igr_ID`        int(11)               NOT NULL DEFAULT 1,
  `lib_vasg_ID`       int(11)               NOT NULL,
  `lib_Regra`         varchar(30)           NOT NULL,
  `lib_Mensagem`      varchar(255)          NOT NULL,
  `lib_Justificativa` varchar(500)          NOT NULL,
  `lib_per_ID`        mediumint(9) unsigned          DEFAULT NULL,
  `lib_Data`          datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`lib_ID`),
  KEY `lib_vasg_idx` (`lib_vasg_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
