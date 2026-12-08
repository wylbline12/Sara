-- SARA 7.9.0.15: quem aceitou receber os avisos da igreja no WhatsApp.

CREATE TABLE IF NOT EXISTS `whatsapp_contato_wct` (
  `wct_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `wct_igr_ID`         int(11)               NOT NULL,
  `wct_per_ID`         mediumint(9) unsigned NOT NULL,
  `wct_Telefone`       varchar(20)           NOT NULL,
  `wct_AceitoEm`       datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `wct_UltimoEnvioEm`  datetime                       DEFAULT NULL,
  PRIMARY KEY (`wct_ID`),
  UNIQUE KEY `wct_pessoa_unq` (`wct_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
