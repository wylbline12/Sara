-- SARA 7.9.0.31: cantina (parte 2). Dia de venda com equipe, caixa e cardápio do dia.

CREATE TABLE IF NOT EXISTS `cantina_dia_cdi` (
  `cdi_ID`           int(11)               NOT NULL AUTO_INCREMENT,
  `cdi_igr_ID`       int(11)               NOT NULL,
  `cdi_Data`         date                  NOT NULL,
  `cdi_Equipe`       varchar(80)           NOT NULL,
  `cdi_CaixaInicial` decimal(10,2)         NOT NULL DEFAULT 0.00,
  `cdi_AbertoEm`     timestamp             NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cdi_AbertoPor`    mediumint(9) unsigned          DEFAULT NULL,
  `cdi_FechadoEm`    timestamp             NULL     DEFAULT NULL,
  `cdi_CaixaContado` decimal(10,2)                  DEFAULT NULL,
  PRIMARY KEY (`cdi_ID`),
  KEY `cdi_igreja_data_idx` (`cdi_igr_ID`, `cdi_Data`),
  CONSTRAINT `fk_cdi_igreja` FOREIGN KEY (`cdi_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cantina_dia_item_cdt` (
  `cdt_cdi_ID` int(11) NOT NULL,
  `cdt_cpr_ID` int(11) NOT NULL,
  PRIMARY KEY (`cdt_cdi_ID`, `cdt_cpr_ID`),
  KEY `cdt_produto_idx` (`cdt_cpr_ID`),
  CONSTRAINT `fk_cdt_dia`     FOREIGN KEY (`cdt_cdi_ID`) REFERENCES `cantina_dia_cdi` (`cdi_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_cdt_produto` FOREIGN KEY (`cdt_cpr_ID`) REFERENCES `cantina_produto_cpr` (`cpr_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
