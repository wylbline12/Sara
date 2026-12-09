-- SARA 7.9.0.28: LGPD completo. Pedidos do titular (acesso, correção, exclusão, portabilidade,
-- revogação do consentimento) com o prazo de resposta, e o inventário do que a rede faz com os
-- dados e com qual base legal (LGPD, arts. 7, 11, 18 e 37). O inventário vale para a rede toda:
-- a política de privacidade é uma só para a instalação.

CREATE TABLE IF NOT EXISTS `pedido_titular_ptt` (
  `ptt_ID`          int(11)               NOT NULL AUTO_INCREMENT,
  `ptt_igr_ID`      int(11)               NOT NULL,
  `ptt_per_ID`      mediumint(9) unsigned NOT NULL,
  `ptt_Tipo`        varchar(20)           NOT NULL,
  `ptt_Detalhe`     varchar(1000)         NOT NULL DEFAULT '',
  `ptt_Status`      enum('aberto','atendido','recusado') NOT NULL DEFAULT 'aberto',
  `ptt_Resposta`    varchar(1000)         NOT NULL DEFAULT '',
  `ptt_Origem`      varchar(10)           NOT NULL DEFAULT 'portal',
  `ptt_CriadoEm`    datetime              NOT NULL,
  `ptt_Prazo`       date                  NOT NULL,
  `ptt_AtendidoEm`  datetime                       DEFAULT NULL,
  `ptt_AtendidoPor` int(11)                        DEFAULT NULL,
  PRIMARY KEY (`ptt_ID`),
  KEY `ptt_fila` (`ptt_igr_ID`, `ptt_Status`, `ptt_Prazo`),
  KEY `ptt_pessoa` (`ptt_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tratamento_dados_tdd` (
  `tdd_ID`         int(11)       NOT NULL AUTO_INCREMENT,
  `tdd_Finalidade` varchar(120)  NOT NULL,
  `tdd_Dados`      varchar(300)  NOT NULL DEFAULT '',
  `tdd_BaseLegal`  varchar(30)   NOT NULL,
  `tdd_Sensivel`   tinyint(1)    NOT NULL DEFAULT 0,
  `tdd_Retencao`   varchar(150)  NOT NULL DEFAULT '',
  `tdd_Ordem`      int(11)       NOT NULL DEFAULT 0,
  PRIMARY KEY (`tdd_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
