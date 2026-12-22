-- Emauz 7.9.1.5: conciliação bancária. O extrato importado (OFX ou CSV) e cada linha dele,
-- ligada ao lançamento ou ao depósito do sistema que ela confirma.

CREATE TABLE IF NOT EXISTS `extrato_ext` (
  `ext_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `ext_igr_ID`         int(11)        NOT NULL,
  `ext_Arquivo`        varchar(150)   NOT NULL DEFAULT '',
  `ext_Formato`        enum('ofx','csv') NOT NULL,
  `ext_Banco`          varchar(60)    NOT NULL DEFAULT '',
  `ext_Conta`          varchar(40)    NOT NULL DEFAULT '',
  `ext_Inicio`         date           NOT NULL,
  `ext_Fim`            date           NOT NULL,
  `ext_Saldo`          decimal(12,2)           DEFAULT NULL,
  `ext_ImportadoPor`   int(11)                 DEFAULT NULL,
  `ext_ImportadoEm`    datetime       NOT NULL,
  PRIMARY KEY (`ext_ID`),
  KEY `ext_igreja` (`ext_igr_ID`, `ext_Fim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `extrato_item_exi` (
  `exi_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `exi_igr_ID`         int(11)        NOT NULL,
  `exi_ext_ID`         int(11)        NOT NULL,
  `exi_Data`           date           NOT NULL,
  `exi_Valor`          decimal(12,2)  NOT NULL,
  `exi_Descricao`      varchar(255)   NOT NULL DEFAULT '',
  `exi_Documento`      varchar(60)    NOT NULL DEFAULT '',
  `exi_Chave`          char(40)       NOT NULL,
  `exi_Situacao`       enum('pendente','conciliado','ignorado') NOT NULL DEFAULT 'pendente',
  `exi_lan_ID`         int(11)                 DEFAULT NULL,
  `exi_dep_ID`         int(11)                 DEFAULT NULL,
  `exi_Baixou`         tinyint(1)     NOT NULL DEFAULT 0,
  `exi_ConciliadoPor`  int(11)                 DEFAULT NULL,
  `exi_ConciliadoEm`   datetime                DEFAULT NULL,
  PRIMARY KEY (`exi_ID`),
  UNIQUE KEY `exi_chave` (`exi_igr_ID`, `exi_Chave`),
  KEY `exi_extrato` (`exi_ext_ID`, `exi_Data`),
  KEY `exi_lancamento` (`exi_lan_ID`),
  KEY `exi_deposito` (`exi_dep_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
