-- SARA 7.9.0.14: aparelhos que recebem notificações do portal do membro.

CREATE TABLE IF NOT EXISTS `push_inscricao_pin` (
  `pin_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `pin_igr_ID`         int(11)               NOT NULL,
  `pin_per_ID`         mediumint(9) unsigned NOT NULL,
  `pin_Endpoint`       varchar(1000)         NOT NULL,
  `pin_EndpointHash`   char(64)              NOT NULL,
  `pin_P256dh`         varchar(150)          NOT NULL,
  `pin_Auth`           varchar(50)           NOT NULL,
  `pin_Aparelho`       varchar(80)           NOT NULL DEFAULT '',
  `pin_CriadoEm`       datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `pin_UltimoEnvioEm`  datetime                       DEFAULT NULL,
  PRIMARY KEY (`pin_ID`),
  UNIQUE KEY `pin_endpoint_unq` (`pin_EndpointHash`),
  KEY `pin_pessoa_idx` (`pin_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
