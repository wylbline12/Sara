-- SARA 7.9.0.26: gabinete pastoral. A agenda de atendimentos (aconselhamento, visita, casal)
-- recebe pedidos do portal e marcações do painel; as anotações do atendimento são confidenciais
-- e cada leitura ou mudança fica registrada em acesso_sensivel_acs.

CREATE TABLE IF NOT EXISTS `atendimento_atd` (
  `atd_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `atd_igr_ID`         int(11)        NOT NULL,
  `atd_per_ID`         mediumint(9) unsigned   DEFAULT NULL,
  `atd_Nome`           varchar(100)   NOT NULL DEFAULT '',
  `atd_Contato`        varchar(100)   NOT NULL DEFAULT '',
  `atd_Pastor`         mediumint(9) unsigned   DEFAULT NULL,
  `atd_Tipo`           enum('aconselhamento','visita','casal','oracao','discipulado','outro') NOT NULL DEFAULT 'aconselhamento',
  `atd_Status`         enum('solicitado','agendado','realizado','cancelado','faltou') NOT NULL DEFAULT 'agendado',
  `atd_Inicio`         datetime                DEFAULT NULL,
  `atd_Duracao`        smallint(6)    NOT NULL DEFAULT 60,
  `atd_Local`          varchar(100)   NOT NULL DEFAULT '',
  `atd_Motivo`         varchar(500)   NOT NULL DEFAULT '',
  `atd_Preferencia`    varchar(200)   NOT NULL DEFAULT '',
  `atd_Origem`         enum('painel','portal') NOT NULL DEFAULT 'painel',
  `atd_CriadoPor`      int(11)                 DEFAULT NULL,
  `atd_CriadoEm`       datetime       NOT NULL,
  `atd_AtualizadoEm`   datetime       NOT NULL,
  PRIMARY KEY (`atd_ID`),
  KEY `atd_agenda` (`atd_igr_ID`, `atd_Status`, `atd_Inicio`),
  KEY `atd_pastor` (`atd_Pastor`, `atd_Inicio`),
  KEY `atd_pessoa` (`atd_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `anotacao_ant` (
  `ant_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `ant_igr_ID`         int(11)        NOT NULL,
  `ant_per_ID`         mediumint(9) unsigned   DEFAULT NULL,
  `ant_atd_ID`         int(11)                 DEFAULT NULL,
  `ant_Autor`          int(11)        NOT NULL,
  `ant_Texto`          text           NOT NULL,
  `ant_Sigilo`         enum('autor','pastoral') NOT NULL DEFAULT 'autor',
  `ant_CriadaEm`       datetime       NOT NULL,
  `ant_AtualizadaEm`   datetime       NOT NULL,
  PRIMARY KEY (`ant_ID`),
  KEY `ant_pessoa` (`ant_igr_ID`, `ant_per_ID`),
  KEY `ant_atendimento` (`ant_atd_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `acesso_sensivel_acs` (
  `acs_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `acs_igr_ID`         int(11)                 DEFAULT NULL,
  `acs_usr_ID`         int(11)        NOT NULL,
  `acs_Tipo`           varchar(30)    NOT NULL,
  `acs_Acao`           varchar(20)    NOT NULL,
  `acs_per_ID`         mediumint(9) unsigned   DEFAULT NULL,
  `acs_Registro`       int(11)                 DEFAULT NULL,
  `acs_IP`             varchar(45)    NOT NULL DEFAULT '',
  `acs_Em`             datetime       NOT NULL,
  PRIMARY KEY (`acs_ID`),
  KEY `acs_pessoa` (`acs_per_ID`, `acs_Em`),
  KEY `acs_usuario` (`acs_usr_ID`, `acs_Em`),
  KEY `acs_em` (`acs_Em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
