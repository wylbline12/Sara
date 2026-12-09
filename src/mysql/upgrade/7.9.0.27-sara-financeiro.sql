-- SARA 7.9.0.27: financeiro ampliado. Contas a pagar e a receber com vencimento, baixa e
-- conferência com o extrato; centros de custo (opcionalmente ligados a um ministério) com
-- orçamento anual; o relatório para o contador junta isso às contribuições dos depósitos.

CREATE TABLE IF NOT EXISTS `centro_custo_ccu` (
  `ccu_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `ccu_igr_ID`         int(11)        NOT NULL,
  `ccu_Nome`           varchar(80)    NOT NULL,
  `ccu_vmin_ID`        int(11)                 DEFAULT NULL,
  `ccu_Ativo`          tinyint(1)     NOT NULL DEFAULT 1,
  `ccu_CriadoEm`       datetime       NOT NULL,
  PRIMARY KEY (`ccu_ID`),
  KEY `ccu_igreja` (`ccu_igr_ID`, `ccu_Ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lancamento_lan` (
  `lan_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `lan_igr_ID`         int(11)        NOT NULL,
  `lan_Tipo`           enum('pagar','receber') NOT NULL,
  `lan_Descricao`      varchar(150)   NOT NULL,
  `lan_Categoria`      varchar(30)    NOT NULL DEFAULT 'outros',
  `lan_ccu_ID`         int(11)                 DEFAULT NULL,
  `lan_Parte`          varchar(100)   NOT NULL DEFAULT '',
  `lan_Documento`      varchar(50)    NOT NULL DEFAULT '',
  `lan_Valor`          decimal(12,2)  NOT NULL,
  `lan_Vencimento`     date           NOT NULL,
  `lan_Status`         enum('aberto','pago','cancelado') NOT NULL DEFAULT 'aberto',
  `lan_PagoEm`         date                    DEFAULT NULL,
  `lan_ValorPago`      decimal(12,2)           DEFAULT NULL,
  `lan_Forma`          enum('pix','dinheiro','boleto','cartao','transferencia','debito','outro') DEFAULT NULL,
  `lan_Conciliado`     tinyint(1)     NOT NULL DEFAULT 0,
  `lan_Grupo`          varchar(20)    NOT NULL DEFAULT '',
  `lan_Parcela`        smallint(6)    NOT NULL DEFAULT 1,
  `lan_Parcelas`       smallint(6)    NOT NULL DEFAULT 1,
  `lan_Observacao`     varchar(500)   NOT NULL DEFAULT '',
  `lan_CriadoPor`      int(11)                 DEFAULT NULL,
  `lan_CriadoEm`       datetime       NOT NULL,
  `lan_AtualizadoEm`   datetime       NOT NULL,
  PRIMARY KEY (`lan_ID`),
  KEY `lan_vencimento` (`lan_igr_ID`, `lan_Status`, `lan_Vencimento`),
  KEY `lan_pagamento` (`lan_igr_ID`, `lan_PagoEm`),
  KEY `lan_centro` (`lan_ccu_ID`),
  KEY `lan_grupo` (`lan_Grupo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orcamento_orc` (
  `orc_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `orc_igr_ID`         int(11)        NOT NULL,
  `orc_ccu_ID`         int(11)        NOT NULL,
  `orc_Ano`            smallint(6)    NOT NULL,
  `orc_Valor`          decimal(12,2)  NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`orc_ID`),
  UNIQUE KEY `orc_centro_ano` (`orc_ccu_ID`, `orc_Ano`),
  KEY `orc_igreja` (`orc_igr_ID`, `orc_Ano`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
