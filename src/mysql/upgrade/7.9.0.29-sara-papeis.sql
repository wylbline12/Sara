-- SARA 7.9.0.29: papéis prontos acumuláveis por usuário (Pastor, Secretaria, Tesouraria, Líder de
-- ministério, Líder de equipe, Líder de célula, Cantina). As permissões dos papéis se somam.

CREATE TABLE IF NOT EXISTS `usuario_papel_upa` (
  `upa_usr_ID` mediumint(9) unsigned NOT NULL,
  `upa_Papel`  varchar(30)           NOT NULL,
  PRIMARY KEY (`upa_usr_ID`, `upa_Papel`),
  CONSTRAINT `fk_upa_usuario` FOREIGN KEY (`upa_usr_ID`) REFERENCES `user_usr` (`usr_per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
