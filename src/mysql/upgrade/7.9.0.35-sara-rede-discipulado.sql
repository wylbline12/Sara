-- SARA 7.9.0.35: rede de discipulado (pastor, 12, 144...). Cada pessoa pode ter mais de um discipulador.

CREATE TABLE IF NOT EXISTS `rede_discipulado_rde` (
  `rde_ID`           int(11)               NOT NULL AUTO_INCREMENT,
  `rde_igr_ID`       int(11)               NOT NULL,
  `rde_Discipulo`    mediumint(9) unsigned NOT NULL,
  `rde_Discipulador` mediumint(9) unsigned NOT NULL,
  `rde_CriadoEm`     timestamp             NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rde_ID`),
  UNIQUE KEY `rde_par_uq` (`rde_Discipulo`, `rde_Discipulador`),
  KEY `rde_discipulador_idx` (`rde_Discipulador`),
  KEY `rde_igreja_idx` (`rde_igr_ID`),
  CONSTRAINT `fk_rde_igreja`       FOREIGN KEY (`rde_igr_ID`)       REFERENCES `igreja_igr` (`igr_ID`),
  CONSTRAINT `fk_rde_discipulo`    FOREIGN KEY (`rde_Discipulo`)    REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_rde_discipulador` FOREIGN KEY (`rde_Discipulador`) REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
