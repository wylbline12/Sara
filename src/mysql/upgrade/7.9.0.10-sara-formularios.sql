-- SARA 7.9.0.10: mensagens dos formulários do site (visitante, oração, contato, ministério).

CREATE TABLE IF NOT EXISTS `site_resposta_sre` (
  `sre_ID`              int(11)               NOT NULL AUTO_INCREMENT,
  `sre_igr_ID`          int(11)               NOT NULL,
  `sre_Tipo`            varchar(20)           NOT NULL,
  `sre_Nome`            varchar(120)                   DEFAULT NULL,
  `sre_Email`           varchar(150)                   DEFAULT NULL,
  `sre_Telefone`        varchar(30)                    DEFAULT NULL,
  `sre_Mensagem`        text                           DEFAULT NULL,
  `sre_Dados`           text                           DEFAULT NULL,
  `sre_Pagina`          varchar(200)                   DEFAULT NULL,
  `sre_Status`          varchar(12)           NOT NULL DEFAULT 'nova',
  `sre_per_ID`          mediumint(9) unsigned          DEFAULT NULL,
  `sre_ConsentimentoEm` datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sre_CriadoEm`        datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sre_AtendidoEm`      datetime                       DEFAULT NULL,
  `sre_AtendidoPor`     mediumint(9) unsigned          DEFAULT NULL,
  PRIMARY KEY (`sre_ID`),
  KEY `sre_lista_idx` (`sre_igr_ID`, `sre_Status`, `sre_CriadoEm`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
