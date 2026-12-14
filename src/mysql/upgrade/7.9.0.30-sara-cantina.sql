-- SARA 7.9.0.30: cantina da igreja (parte 1). Produtos à venda e a equipe responsável em cada dia da semana.

CREATE TABLE IF NOT EXISTS `cantina_produto_cpr` (
  `cpr_ID`        int(11)       NOT NULL AUTO_INCREMENT,
  `cpr_igr_ID`    int(11)       NOT NULL,
  `cpr_Nome`      varchar(80)   NOT NULL,
  `cpr_Categoria` varchar(40)   NOT NULL DEFAULT '',
  `cpr_Preco`     decimal(10,2) NOT NULL DEFAULT 0.00,
  `cpr_Ativo`     tinyint(1)    NOT NULL DEFAULT 1,
  PRIMARY KEY (`cpr_ID`),
  KEY `cpr_igreja_idx` (`cpr_igr_ID`),
  CONSTRAINT `fk_cpr_igreja` FOREIGN KEY (`cpr_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cantina_equipe_cqe` (
  `cqe_ID`          int(11)               NOT NULL AUTO_INCREMENT,
  `cqe_igr_ID`      int(11)               NOT NULL,
  `cqe_Dia`         tinyint(4)            NOT NULL,
  `cqe_Equipe`      varchar(80)           NOT NULL,
  `cqe_Responsavel` mediumint(9) unsigned          DEFAULT NULL,
  PRIMARY KEY (`cqe_ID`),
  KEY `cqe_igreja_idx` (`cqe_igr_ID`),
  CONSTRAINT `fk_cqe_igreja` FOREIGN KEY (`cqe_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
