-- Emauz 7.9.1.2: ficha de inscrição da Revisão de Vidas, preenchida pela pessoa num link próprio.

CREATE TABLE IF NOT EXISTS `revisao_ficha_rvf` (
  `rvf_ID`                   int(11)      NOT NULL AUTO_INCREMENT,
  `rvf_rvc_ID`               int(11)      NOT NULL,
  `rvf_Codigo`               char(25)     NOT NULL,
  `rvf_Nascimento`           date                  DEFAULT NULL,
  `rvf_Telefone`             varchar(30)           DEFAULT NULL,
  `rvf_Email`                varchar(100)          DEFAULT NULL,
  `rvf_EmergenciaNome`       varchar(100)          DEFAULT NULL,
  `rvf_EmergenciaTelefone`   varchar(30)           DEFAULT NULL,
  `rvf_EmergenciaParentesco` varchar(40)           DEFAULT NULL,
  `rvf_Saude`                text                  DEFAULT NULL,
  `rvf_Alergias`             text                  DEFAULT NULL,
  `rvf_Medicamentos`         text                  DEFAULT NULL,
  `rvf_Alimentacao`          text                  DEFAULT NULL,
  `rvf_Camiseta`             varchar(5)            DEFAULT NULL,
  `rvf_Observacoes`          text                  DEFAULT NULL,
  `rvf_AceiteEm`             datetime              DEFAULT NULL,
  `rvf_PreenchidaEm`         datetime              DEFAULT NULL,
  `rvf_CriadaEm`             datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rvf_ID`),
  UNIQUE KEY `rvf_candidato_uq` (`rvf_rvc_ID`),
  UNIQUE KEY `rvf_codigo_uq` (`rvf_Codigo`),
  CONSTRAINT `fk_rvf_candidato` FOREIGN KEY (`rvf_rvc_ID`) REFERENCES `revisao_candidato_rvc` (`rvc_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
