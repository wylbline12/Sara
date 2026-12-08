-- SARA 7.9.0.11: histórico de versões das páginas e posts do site.

CREATE TABLE IF NOT EXISTS `pagina_versao_pve` (
  `pve_ID`        int(11)               NOT NULL AUTO_INCREMENT,
  `pve_pag_ID`    int(11)               NOT NULL,
  `pve_igr_ID`    int(11)               NOT NULL,
  `pve_Conteudo`  mediumtext            NOT NULL,
  `pve_Hash`      char(40)              NOT NULL,
  `pve_CriadoEm`  datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `pve_CriadoPor` mediumint(9) unsigned          DEFAULT NULL,
  PRIMARY KEY (`pve_ID`),
  KEY `pve_pagina_idx` (`pve_pag_ID`, `pve_CriadoEm`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
