-- SARA 7.9.0.5: site público por igreja, com páginas montadas por blocos.

CREATE TABLE IF NOT EXISTS `site_sit` (
  `sit_ID`           int(11)             NOT NULL AUTO_INCREMENT,
  `sit_igr_ID`       int(11)             NOT NULL,
  `sit_Titulo`       varchar(150)        NOT NULL,
  `sit_Descricao`    varchar(300)                 DEFAULT NULL,
  `sit_Dominio`      varchar(190)                 DEFAULT NULL,
  `sit_Publicado`    tinyint(1) unsigned NOT NULL DEFAULT 0,
  `sit_AtualizadoEm` datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`sit_ID`),
  UNIQUE KEY `sit_igr_unq` (`sit_igr_ID`),
  UNIQUE KEY `sit_dominio_unq` (`sit_Dominio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pagina_pag` (
  `pag_ID`            int(11)               NOT NULL AUTO_INCREMENT,
  `pag_igr_ID`        int(11)               NOT NULL,
  `pag_Slug`          varchar(100)          NOT NULL,
  `pag_Titulo`        varchar(150)          NOT NULL,
  `pag_Blocos`        mediumtext            NOT NULL,
  `pag_Status`        varchar(12)           NOT NULL DEFAULT 'rascunho',
  `pag_Inicial`       tinyint(1) unsigned   NOT NULL DEFAULT 0,
  `pag_NoMenu`        tinyint(1) unsigned   NOT NULL DEFAULT 1,
  `pag_Ordem`         int(11)               NOT NULL DEFAULT 0,
  `pag_SeoTitulo`     varchar(150)                   DEFAULT NULL,
  `pag_SeoDescricao`  varchar(300)                   DEFAULT NULL,
  `pag_CriadoEm`      datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `pag_AtualizadoEm`  datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `pag_AtualizadoPor` mediumint(9) unsigned          DEFAULT NULL,
  PRIMARY KEY (`pag_ID`),
  UNIQUE KEY `pag_slug_unq` (`pag_igr_ID`, `pag_Slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `userconfig_ucfg` (`ucfg_per_id`, `ucfg_id`, `ucfg_name`, `ucfg_value`, `ucfg_type`, `ucfg_tooltip`, `ucfg_permission`, `ucfg_cat`)
VALUES (0, 20, 'bEditarSite', '0', 'boolean', 'Permite editar o site público da igreja', 'FALSE', 'SECURITY');
