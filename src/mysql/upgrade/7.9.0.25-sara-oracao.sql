-- SARA 7.9.0.25: pedidos de oração. Cada pedido tem um nível de privacidade (a equipe de
-- intercessão vê, ou só o cuidado pastoral), pode ser anônimo para a equipe, e guarda quem orou.
-- A permissão bPastoral libera os pedidos sigilosos e, depois, o gabinete pastoral.

CREATE TABLE IF NOT EXISTS `pedido_ora` (
  `ora_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `ora_igr_ID`         int(11)        NOT NULL,
  `ora_per_ID`         mediumint(9) unsigned   DEFAULT NULL,
  `ora_Nome`           varchar(100)   NOT NULL DEFAULT '',
  `ora_Contato`        varchar(100)   NOT NULL DEFAULT '',
  `ora_Categoria`      enum('saude','familia','financas','trabalho','espiritual','luto','gratidao','outro') NOT NULL DEFAULT 'outro',
  `ora_Texto`          text           NOT NULL,
  `ora_Privacidade`    enum('equipe','pastoral') NOT NULL DEFAULT 'equipe',
  `ora_Anonimo`        tinyint(1)     NOT NULL DEFAULT 0,
  `ora_Status`         enum('aberto','respondido','encerrado') NOT NULL DEFAULT 'aberto',
  `ora_Testemunho`     varchar(1000)  NOT NULL DEFAULT '',
  `ora_Origem`         enum('painel','portal') NOT NULL DEFAULT 'painel',
  `ora_ValidoAte`      date           NOT NULL,
  `ora_CriadoPor`      int(11)                 DEFAULT NULL,
  `ora_CriadoEm`       datetime       NOT NULL,
  `ora_AtualizadoEm`   datetime       NOT NULL,
  `ora_EncerradoEm`    datetime                DEFAULT NULL,
  PRIMARY KEY (`ora_ID`),
  KEY `ora_igreja` (`ora_igr_ID`, `ora_Status`, `ora_Privacidade`, `ora_CriadoEm`),
  KEY `ora_pessoa` (`ora_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `intercessor_itc` (
  `itc_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `itc_igr_ID`         int(11)        NOT NULL,
  `itc_per_ID`         mediumint(9) unsigned NOT NULL,
  `itc_Desde`          date           NOT NULL,
  PRIMARY KEY (`itc_ID`),
  UNIQUE KEY `itc_igreja_pessoa` (`itc_igr_ID`, `itc_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `oracao_orr` (
  `orr_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `orr_ora_ID`         int(11)        NOT NULL,
  `orr_per_ID`         mediumint(9) unsigned NOT NULL,
  `orr_Dia`            date           NOT NULL,
  PRIMARY KEY (`orr_ID`),
  UNIQUE KEY `orr_pedido_pessoa_dia` (`orr_ora_ID`, `orr_per_ID`, `orr_Dia`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `userconfig_ucfg` (`ucfg_per_id`, `ucfg_id`, `ucfg_name`, `ucfg_value`, `ucfg_type`, `ucfg_tooltip`, `ucfg_permission`, `ucfg_cat`)
VALUES (0, 22, 'bPastoral', '0', 'boolean', 'Permite ver pedidos de oração sigilosos e usar o gabinete pastoral', 'FALSE', 'SECURITY');
