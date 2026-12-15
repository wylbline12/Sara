-- SARA 7.9.0.39: equipe = lider da rede de discipulado + ramo; aqui fica o nome da equipe de cada lider.

CREATE TABLE IF NOT EXISTS `equipe_eqp` (
  `eqp_ID`     int(11)               NOT NULL AUTO_INCREMENT,
  `eqp_igr_ID` int(11)               NOT NULL,
  `eqp_Lider`  mediumint(9) unsigned NOT NULL,
  `eqp_Nome`   varchar(80)           NOT NULL,
  PRIMARY KEY (`eqp_ID`),
  UNIQUE KEY `eqp_lider_uq` (`eqp_Lider`),
  KEY `eqp_igreja_idx` (`eqp_igr_ID`),
  CONSTRAINT `fk_eqp_igreja` FOREIGN KEY (`eqp_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`),
  CONSTRAINT `fk_eqp_lider`  FOREIGN KEY (`eqp_Lider`)  REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
