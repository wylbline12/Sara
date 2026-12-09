-- SARA 7.9.0.24: trilhas de discipulado. Cada trilha (novo convertido, batismo, membresia,
-- liderança...) tem etapas em ordem; a caminhada é a pessoa percorrendo a trilha, com um mentor,
-- e cada etapa concluída fica registrada. Ao fim, a trilha pode emitir certificado.

CREATE TABLE IF NOT EXISTS `trilha_tri` (
  `tri_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `tri_igr_ID`         int(11)        NOT NULL,
  `tri_Nome`           varchar(100)   NOT NULL,
  `tri_Descricao`      varchar(500)   NOT NULL DEFAULT '',
  `tri_Certificado`    tinyint(1)     NOT NULL DEFAULT 1,
  `tri_TextoCertificado` varchar(300) NOT NULL DEFAULT '',
  `tri_Ativa`          tinyint(1)     NOT NULL DEFAULT 1,
  `tri_CriadaEm`       datetime       NOT NULL,
  `tri_AtualizadaEm`   datetime       NOT NULL,
  PRIMARY KEY (`tri_ID`),
  KEY `tri_igreja` (`tri_igr_ID`, `tri_Ativa`, `tri_Nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `etapa_eta` (
  `eta_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `eta_tri_ID`         int(11)        NOT NULL,
  `eta_Ordem`          smallint(6)    NOT NULL DEFAULT 0,
  `eta_Nome`           varchar(100)   NOT NULL,
  `eta_Descricao`      varchar(500)   NOT NULL DEFAULT '',
  `eta_Ativa`          tinyint(1)     NOT NULL DEFAULT 1,
  PRIMARY KEY (`eta_ID`),
  KEY `eta_trilha` (`eta_tri_ID`, `eta_Ativa`, `eta_Ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `caminhada_cam` (
  `cam_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `cam_igr_ID`         int(11)        NOT NULL,
  `cam_tri_ID`         int(11)        NOT NULL,
  `cam_per_ID`         mediumint(9) unsigned NOT NULL,
  `cam_Mentor`         mediumint(9) unsigned   DEFAULT NULL,
  `cam_Inicio`         date           NOT NULL,
  `cam_Status`         enum('andamento','pausada','concluida','desistiu') NOT NULL DEFAULT 'andamento',
  `cam_ConcluidaEm`    date                    DEFAULT NULL,
  `cam_Codigo`         char(10)                DEFAULT NULL,
  `cam_Observacao`     varchar(500)   NOT NULL DEFAULT '',
  `cam_CriadaPor`      int(11)                 DEFAULT NULL,
  `cam_CriadaEm`       datetime       NOT NULL,
  PRIMARY KEY (`cam_ID`),
  UNIQUE KEY `cam_pessoa_trilha` (`cam_tri_ID`, `cam_per_ID`),
  UNIQUE KEY `cam_codigo` (`cam_Codigo`),
  KEY `cam_igreja` (`cam_igr_ID`, `cam_Status`),
  KEY `cam_pessoa` (`cam_per_ID`),
  KEY `cam_mentor` (`cam_Mentor`, `cam_Status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `passo_pas` (
  `pas_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `pas_cam_ID`         int(11)        NOT NULL,
  `pas_eta_ID`         int(11)        NOT NULL,
  `pas_ConcluidoEm`    date           NOT NULL,
  `pas_Observacao`     varchar(255)   NOT NULL DEFAULT '',
  `pas_RegistradoPor`  int(11)                 DEFAULT NULL,
  PRIMARY KEY (`pas_ID`),
  UNIQUE KEY `pas_caminhada_etapa` (`pas_cam_ID`, `pas_eta_ID`),
  KEY `pas_etapa` (`pas_eta_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
