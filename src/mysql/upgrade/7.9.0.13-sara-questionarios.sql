-- SARA 7.9.0.13: questionários por igreja, respondidos pelo site.

CREATE TABLE IF NOT EXISTS `questionario_qst` (
  `qst_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `qst_igr_ID`         int(11)               NOT NULL,
  `qst_Titulo`         varchar(150)          NOT NULL,
  `qst_Slug`           varchar(80)           NOT NULL,
  `qst_Descricao`      text                           DEFAULT NULL,
  `qst_Perguntas`      mediumtext            NOT NULL,
  `qst_Status`         varchar(12)           NOT NULL DEFAULT 'rascunho',
  `qst_Identificacao`  varchar(12)           NOT NULL DEFAULT 'opcional',
  `qst_Agradecimento`  varchar(500)                   DEFAULT NULL,
  `qst_EncerraEm`      datetime                       DEFAULT NULL,
  `qst_CriadoPor`      mediumint(9) unsigned          DEFAULT NULL,
  `qst_CriadoEm`       datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `qst_AtualizadoEm`   datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`qst_ID`),
  UNIQUE KEY `qst_slug_unq` (`qst_igr_ID`, `qst_Slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `questionario_resposta_qre` (
  `qre_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `qre_qst_ID`         int(11)               NOT NULL,
  `qre_igr_ID`         int(11)               NOT NULL,
  `qre_Respostas`      mediumtext            NOT NULL,
  `qre_Nome`           varchar(120)                   DEFAULT NULL,
  `qre_Email`          varchar(150)                   DEFAULT NULL,
  `qre_Telefone`       varchar(30)                    DEFAULT NULL,
  `qre_per_ID`         mediumint(9) unsigned          DEFAULT NULL,
  `qre_ConsentimentoEm` datetime                      DEFAULT NULL,
  `qre_CriadoEm`       datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`qre_ID`),
  KEY `qre_questionario_idx` (`qre_qst_ID`, `qre_CriadoEm`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `userconfig_ucfg` (`ucfg_per_id`, `ucfg_id`, `ucfg_name`, `ucfg_value`, `ucfg_type`, `ucfg_tooltip`, `ucfg_permission`, `ucfg_cat`)
VALUES (0, 21, 'bPesquisas', '0', 'boolean', 'Permite criar questionários e ver as respostas', 'FALSE', 'SECURITY');
