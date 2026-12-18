-- Emauz 7.9.0.47: uma igreja por instalação (licenças), gerenciador de licenças do fornecedor,
-- site de divulgação do produto e o módulo Revisão de Vidas.

DROP TABLE IF EXISTS `usuario_igreja_uig`;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='assinatura_asn' AND COLUMN_NAME='asn_Forma')=0,
    'ALTER TABLE `assinatura_asn` ADD COLUMN `asn_Forma` varchar(20) NOT NULL DEFAULT ''mercadopago''',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='assinatura_asn' AND COLUMN_NAME='asn_Observacao')=0,
    'ALTER TABLE `assinatura_asn` ADD COLUMN `asn_Observacao` varchar(255) NULL DEFAULT NULL',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

CREATE TABLE IF NOT EXISTS `interessado_itr` (
  `itr_ID`       int(11)      NOT NULL AUTO_INCREMENT,
  `itr_Nome`     varchar(100) NOT NULL,
  `itr_Igreja`   varchar(150) NOT NULL,
  `itr_Telefone` varchar(30)           DEFAULT NULL,
  `itr_Email`    varchar(100)          DEFAULT NULL,
  `itr_Cidade`   varchar(100)          DEFAULT NULL,
  `itr_Mensagem` text                  DEFAULT NULL,
  `itr_Atendido` tinyint(1)   NOT NULL DEFAULT 0,
  `itr_CriadoEm` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`itr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `revisao_evento_rve` (
  `rve_ID`            int(11)       NOT NULL AUTO_INCREMENT,
  `rve_Nome`          varchar(100)  NOT NULL,
  `rve_Inicio`        date          NOT NULL,
  `rve_Fim`           date          NOT NULL,
  `rve_Local`         varchar(150)           DEFAULT NULL,
  `rve_Vagas`         int(11)                DEFAULT NULL,
  `rve_Valor`         decimal(10,2)          DEFAULT NULL,
  `rve_InscricoesAte` date                   DEFAULT NULL,
  `rve_Encerrado`     tinyint(1)    NOT NULL DEFAULT 0,
  `rve_CriadoEm`      datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rve_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `revisao_candidato_rvc` (
  `rvc_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `rvc_rve_ID`         int(11)               NOT NULL,
  `rvc_per_ID`         mediumint(9) unsigned NOT NULL,
  `rvc_Lider`          mediumint(9) unsigned          DEFAULT NULL,
  `rvc_Etapa`          varchar(20)           NOT NULL DEFAULT 'indicado',
  `rvc_ProximoContato` date                           DEFAULT NULL,
  `rvc_Desistiu`       tinyint(1)            NOT NULL DEFAULT 0,
  `rvc_Motivo`         varchar(200)                   DEFAULT NULL,
  `rvc_InscritoEm`     datetime                       DEFAULT NULL,
  `rvc_CriadoEm`       datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `rvc_AtualizadoEm`   datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rvc_ID`),
  UNIQUE KEY `rvc_pessoa_uq` (`rvc_rve_ID`, `rvc_per_ID`),
  KEY `rvc_lider_idx` (`rvc_Lider`),
  KEY `rvc_per_idx` (`rvc_per_ID`),
  CONSTRAINT `fk_rvc_revisao` FOREIGN KEY (`rvc_rve_ID`) REFERENCES `revisao_evento_rve` (`rve_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_rvc_pessoa`  FOREIGN KEY (`rvc_per_ID`) REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `revisao_historico_rvh` (
  `rvh_ID`     int(11)               NOT NULL AUTO_INCREMENT,
  `rvh_rvc_ID` int(11)               NOT NULL,
  `rvh_Tipo`   varchar(20)           NOT NULL,
  `rvh_Nota`   text                           DEFAULT NULL,
  `rvh_Autor`  mediumint(9) unsigned          DEFAULT NULL,
  `rvh_Em`     datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rvh_ID`),
  KEY `rvh_candidato_idx` (`rvh_rvc_ID`),
  CONSTRAINT `fk_rvh_candidato` FOREIGN KEY (`rvh_rvc_ID`) REFERENCES `revisao_candidato_rvc` (`rvc_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `revisao_tarefa_rvt` (
  `rvt_ID`          int(11)               NOT NULL AUTO_INCREMENT,
  `rvt_rvc_ID`      int(11)               NOT NULL,
  `rvt_Responsavel` mediumint(9) unsigned          DEFAULT NULL,
  `rvt_Titulo`      varchar(200)          NOT NULL,
  `rvt_Chave`       varchar(40)                    DEFAULT NULL,
  `rvt_VenceEm`     date                  NOT NULL,
  `rvt_ConcluidaEm` datetime                       DEFAULT NULL,
  `rvt_AvisadaEm`   datetime                       DEFAULT NULL,
  `rvt_CriadaEm`    datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rvt_ID`),
  UNIQUE KEY `rvt_chave_uq` (`rvt_rvc_ID`, `rvt_Chave`),
  KEY `rvt_responsavel_idx` (`rvt_Responsavel`, `rvt_ConcluidaEm`),
  CONSTRAINT `fk_rvt_candidato` FOREIGN KEY (`rvt_rvc_ID`) REFERENCES `revisao_candidato_rvc` (`rvc_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
