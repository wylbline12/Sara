-- SARA 7.9.0.32: cantina (parte 3). Vendas rapidas (PDV) com itens e forma de pagamento.

CREATE TABLE IF NOT EXISTS `cantina_venda_cve` (
  `cve_ID`        int(11)       NOT NULL AUTO_INCREMENT,
  `cve_igr_ID`    int(11)       NOT NULL,
  `cve_cdi_ID`    int(11)       NOT NULL,
  `cve_Numero`    int(11)       NOT NULL,
  `cve_Total`     decimal(10,2) NOT NULL DEFAULT 0.00,
  `cve_Forma`     varchar(10)   NOT NULL,
  `cve_Cliente`   varchar(80)            DEFAULT NULL,
  `cve_Pago`      tinyint(1)    NOT NULL DEFAULT 1,
  `cve_Cancelada` tinyint(1)    NOT NULL DEFAULT 0,
  `cve_CriadoEm`  timestamp     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cve_CriadoPor` mediumint(9) unsigned DEFAULT NULL,
  PRIMARY KEY (`cve_ID`),
  KEY `cve_igreja_dia_idx` (`cve_igr_ID`, `cve_cdi_ID`),
  KEY `fk_cve_dia` (`cve_cdi_ID`),
  CONSTRAINT `fk_cve_igreja` FOREIGN KEY (`cve_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`),
  CONSTRAINT `fk_cve_dia` FOREIGN KEY (`cve_cdi_ID`) REFERENCES `cantina_dia_cdi` (`cdi_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cantina_venda_item_cvi` (
  `cvi_ID`         int(11)       NOT NULL AUTO_INCREMENT,
  `cvi_cve_ID`     int(11)       NOT NULL,
  `cvi_cpr_ID`     int(11)                DEFAULT NULL,
  `cvi_Nome`       varchar(80)   NOT NULL,
  `cvi_Quantidade` int(11)       NOT NULL DEFAULT 1,
  `cvi_Preco`      decimal(10,2) NOT NULL,
  PRIMARY KEY (`cvi_ID`),
  KEY `cvi_venda_idx` (`cvi_cve_ID`),
  CONSTRAINT `fk_cvi_venda` FOREIGN KEY (`cvi_cve_ID`) REFERENCES `cantina_venda_cve` (`cve_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
