-- SARA 7.9.0.33: cantina (parte 4). Conta do fiado, pagamentos e cobranca por WhatsApp (botao com mensagem pronta).

CREATE TABLE IF NOT EXISTS `cantina_cliente_ccl` (
  `ccl_ID`        int(11)     NOT NULL AUTO_INCREMENT,
  `ccl_igr_ID`    int(11)     NOT NULL,
  `ccl_Nome`      varchar(80) NOT NULL,
  `ccl_Telefone`  varchar(20)          DEFAULT NULL,
  `ccl_NaoCobrar` tinyint(1)  NOT NULL DEFAULT 0,
  PRIMARY KEY (`ccl_ID`),
  UNIQUE KEY `ccl_igreja_nome_uq` (`ccl_igr_ID`, `ccl_Nome`),
  CONSTRAINT `fk_ccl_igreja` FOREIGN KEY (`ccl_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cantina_pagamento_cpg` (
  `cpg_ID`       int(11)       NOT NULL AUTO_INCREMENT,
  `cpg_igr_ID`   int(11)       NOT NULL,
  `cpg_Cliente`  varchar(80)   NOT NULL,
  `cpg_Valor`    decimal(10,2) NOT NULL,
  `cpg_Forma`    varchar(10)   NOT NULL,
  `cpg_CriadoEm` timestamp     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cpg_CriadoPor` mediumint(9) unsigned DEFAULT NULL,
  PRIMARY KEY (`cpg_ID`),
  KEY `cpg_igreja_cliente_idx` (`cpg_igr_ID`, `cpg_Cliente`),
  CONSTRAINT `fk_cpg_igreja` FOREIGN KEY (`cpg_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cantina_aviso_cav` (
  `cav_igr_ID`     int(11)      NOT NULL,
  `cav_Nome`       varchar(80)  NOT NULL DEFAULT 'Cantina',
  `cav_Pix`        varchar(120)          DEFAULT NULL,
  `cav_Fechamento` date                  DEFAULT NULL,
  `cav_Modelo`     text                  DEFAULT NULL,
  PRIMARY KEY (`cav_igr_ID`),
  CONSTRAINT `fk_cav_igreja` FOREIGN KEY (`cav_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
