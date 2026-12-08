-- SARA 7.9.0.20: inscrição em eventos. A configuração da inscrição de cada evento, os lotes (preço,
-- vagas e prazo), os cupons de desconto e cada inscrição, do pagamento ao check-in.

CREATE TABLE IF NOT EXISTS `inscricao_evento_iev` (
  `iev_ID`          int(11)       NOT NULL AUTO_INCREMENT,
  `iev_igr_ID`      int(11)       NOT NULL,
  `iev_event_ID`    int(11)       NOT NULL,
  `iev_Aberta`      tinyint(1)    NOT NULL DEFAULT 0,
  `iev_Vagas`       int(11)                DEFAULT NULL,
  `iev_EncerraEm`   datetime               DEFAULT NULL,
  `iev_fun_ID`      tinyint(3)             DEFAULT NULL,
  `iev_Descricao`   text                   DEFAULT NULL,
  `iev_Instrucoes`  text                   DEFAULT NULL,
  `iev_AtualizadoEm` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`iev_ID`),
  UNIQUE KEY `iev_evento` (`iev_event_ID`),
  KEY `iev_igreja` (`iev_igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inscricao_lote_ilt` (
  `ilt_ID`      int(11)        NOT NULL AUTO_INCREMENT,
  `ilt_iev_ID`  int(11)        NOT NULL,
  `ilt_Nome`    varchar(80)    NOT NULL,
  `ilt_Valor`   decimal(10,2)  NOT NULL DEFAULT 0.00,
  `ilt_Vagas`   int(11)                 DEFAULT NULL,
  `ilt_Ate`     datetime                DEFAULT NULL,
  `ilt_Ordem`   int(11)        NOT NULL DEFAULT 0,
  `ilt_Ativo`   tinyint(1)     NOT NULL DEFAULT 1,
  PRIMARY KEY (`ilt_ID`),
  KEY `ilt_inscricao` (`ilt_iev_ID`, `ilt_Ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inscricao_cupom_icp` (
  `icp_ID`        int(11)        NOT NULL AUTO_INCREMENT,
  `icp_iev_ID`    int(11)        NOT NULL,
  `icp_Codigo`    varchar(30)    NOT NULL,
  `icp_Tipo`      varchar(10)    NOT NULL DEFAULT 'percentual',
  `icp_Desconto`  decimal(10,2)  NOT NULL DEFAULT 0.00,
  `icp_Limite`    int(11)                 DEFAULT NULL,
  `icp_Ativo`     tinyint(1)     NOT NULL DEFAULT 1,
  PRIMARY KEY (`icp_ID`),
  UNIQUE KEY `icp_codigo` (`icp_iev_ID`, `icp_Codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inscricao_ins` (
  `ins_ID`           int(11)               NOT NULL AUTO_INCREMENT,
  `ins_igr_ID`       int(11)               NOT NULL,
  `ins_iev_ID`       int(11)               NOT NULL,
  `ins_ilt_ID`       int(11)               NOT NULL,
  `ins_icp_ID`       int(11)                        DEFAULT NULL,
  `ins_Codigo`       char(25)              NOT NULL,
  `ins_per_ID`       mediumint(9) unsigned          DEFAULT NULL,
  `ins_Nome`         varchar(120)          NOT NULL,
  `ins_Email`        varchar(150)                   DEFAULT NULL,
  `ins_Telefone`     varchar(30)                    DEFAULT NULL,
  `ins_Valor`        decimal(10,2)         NOT NULL DEFAULT 0.00,
  `ins_Desconto`     decimal(10,2)         NOT NULL DEFAULT 0.00,
  `ins_Status`       varchar(12)           NOT NULL DEFAULT 'pendente',
  `ins_ctb_ID`       int(11)                        DEFAULT NULL,
  `ins_CriadaEm`     datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ins_ConfirmadaEm` datetime                       DEFAULT NULL,
  `ins_IngressoEm`   datetime                       DEFAULT NULL,
  `ins_CheckinEm`    datetime                       DEFAULT NULL,
  `ins_CheckinPor`   int(11)                        DEFAULT NULL,
  PRIMARY KEY (`ins_ID`),
  UNIQUE KEY `ins_codigo` (`ins_Codigo`),
  KEY `ins_inscricao` (`ins_iev_ID`, `ins_Status`),
  KEY `ins_lote` (`ins_ilt_ID`),
  KEY `ins_contribuicao` (`ins_ctb_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
