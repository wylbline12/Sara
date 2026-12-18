-- Emauz 7.9.1.2: ficha de inscrição, pagamento e logística da Revisão de Vidas.

CREATE TABLE IF NOT EXISTS `revisao_ficha_rvf` (
  `rvf_ID`                   int(11)      NOT NULL AUTO_INCREMENT,
  `rvf_rvc_ID`               int(11)      NOT NULL,
  `rvf_Codigo`               char(25)     NOT NULL,
  `rvf_Nascimento`           date                  DEFAULT NULL,
  `rvf_Telefone`             varchar(30)           DEFAULT NULL,
  `rvf_Email`                varchar(100)          DEFAULT NULL,
  `rvf_EmergenciaNome`       varchar(100)          DEFAULT NULL,
  `rvf_EmergenciaTelefone`   varchar(30)           DEFAULT NULL,
  `rvf_EmergenciaParentesco` varchar(40)           DEFAULT NULL,
  `rvf_Saude`                text                  DEFAULT NULL,
  `rvf_Alergias`             text                  DEFAULT NULL,
  `rvf_Medicamentos`         text                  DEFAULT NULL,
  `rvf_Alimentacao`          text                  DEFAULT NULL,
  `rvf_Camiseta`             varchar(5)            DEFAULT NULL,
  `rvf_Observacoes`          text                  DEFAULT NULL,
  `rvf_AceiteEm`             datetime              DEFAULT NULL,
  `rvf_PreenchidaEm`         datetime              DEFAULT NULL,
  `rvf_CriadaEm`             datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rvf_ID`),
  UNIQUE KEY `rvf_candidato_uq` (`rvf_rvc_ID`),
  UNIQUE KEY `rvf_codigo_uq` (`rvf_Codigo`),
  CONSTRAINT `fk_rvf_candidato` FOREIGN KEY (`rvf_rvc_ID`) REFERENCES `revisao_candidato_rvc` (`rvc_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `revisao_evento_rve` ADD COLUMN `rve_Fundo` tinyint(3) DEFAULT NULL AFTER `rve_Valor`;

CREATE TABLE IF NOT EXISTS `revisao_pagamento_rvp` (
  `rvp_ID`       int(11)               NOT NULL AUTO_INCREMENT,
  `rvp_rvc_ID`   int(11)               NOT NULL,
  `rvp_ctb_ID`   int(11)                        DEFAULT NULL,
  `rvp_Valor`    decimal(10,2)         NOT NULL,
  `rvp_Forma`    varchar(20)           NOT NULL DEFAULT 'pix',
  `rvp_PagoEm`   datetime                       DEFAULT NULL,
  `rvp_Autor`    mediumint(9) unsigned          DEFAULT NULL,
  `rvp_CriadoEm` datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rvp_ID`),
  UNIQUE KEY `rvp_contribuicao_uq` (`rvp_ctb_ID`),
  KEY `rvp_candidato_idx` (`rvp_rvc_ID`),
  CONSTRAINT `fk_rvp_candidato` FOREIGN KEY (`rvp_rvc_ID`) REFERENCES `revisao_candidato_rvc` (`rvc_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `revisao_quarto_rvq` (
  `rvq_ID`         int(11)      NOT NULL AUTO_INCREMENT,
  `rvq_rve_ID`     int(11)      NOT NULL,
  `rvq_Nome`       varchar(60)  NOT NULL,
  `rvq_Capacidade` int(11)      NOT NULL,
  `rvq_Publico`    varchar(10)  NOT NULL DEFAULT 'misto',
  PRIMARY KEY (`rvq_ID`),
  KEY `rvq_revisao_idx` (`rvq_rve_ID`),
  CONSTRAINT `fk_rvq_revisao` FOREIGN KEY (`rvq_rve_ID`) REFERENCES `revisao_evento_rve` (`rve_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `revisao_servo_rvs` (
  `rvs_ID`     int(11)               NOT NULL AUTO_INCREMENT,
  `rvs_rve_ID` int(11)               NOT NULL,
  `rvs_per_ID` mediumint(9) unsigned NOT NULL,
  `rvs_Funcao` varchar(60)           NOT NULL,
  `rvs_rvq_ID` int(11)                        DEFAULT NULL,
  PRIMARY KEY (`rvs_ID`),
  UNIQUE KEY `rvs_pessoa_uq` (`rvs_rve_ID`, `rvs_per_ID`),
  KEY `rvs_quarto_idx` (`rvs_rvq_ID`),
  CONSTRAINT `fk_rvs_revisao` FOREIGN KEY (`rvs_rve_ID`) REFERENCES `revisao_evento_rve` (`rve_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_rvs_pessoa` FOREIGN KEY (`rvs_per_ID`) REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_rvs_quarto` FOREIGN KEY (`rvs_rvq_ID`) REFERENCES `revisao_quarto_rvq` (`rvq_ID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `revisao_candidato_rvc`
  ADD COLUMN `rvc_rvq_ID` int(11) DEFAULT NULL AFTER `rvc_InscritoEm`,
  ADD COLUMN `rvc_Transporte` varchar(20) DEFAULT NULL AFTER `rvc_rvq_ID`,
  ADD COLUMN `rvc_CheckinEm` datetime DEFAULT NULL AFTER `rvc_Transporte`,
  ADD KEY `rvc_quarto_idx` (`rvc_rvq_ID`),
  ADD CONSTRAINT `fk_rvc_quarto` FOREIGN KEY (`rvc_rvq_ID`) REFERENCES `revisao_quarto_rvq` (`rvq_ID`) ON DELETE SET NULL;
