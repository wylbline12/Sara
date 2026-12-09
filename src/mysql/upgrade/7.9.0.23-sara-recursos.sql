-- SARA 7.9.0.23: salas e patrimônio. O inventário de salas e equipamentos, as reservas (sem choque
-- de horário), os empréstimos e as manutenções de cada item.

CREATE TABLE IF NOT EXISTS `recurso_rec` (
  `rec_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `rec_igr_ID`         int(11)        NOT NULL,
  `rec_Tipo`           enum('sala','equipamento') NOT NULL,
  `rec_Nome`           varchar(100)   NOT NULL,
  `rec_Descricao`      varchar(255)   NOT NULL DEFAULT '',
  `rec_Categoria`      varchar(60)    NOT NULL DEFAULT '',
  `rec_Local`          varchar(100)   NOT NULL DEFAULT '',
  `rec_Capacidade`     smallint(6)             DEFAULT NULL,
  `rec_Patrimonio`     varchar(40)    NOT NULL DEFAULT '',
  `rec_Estado`         enum('bom','regular','ruim') NOT NULL DEFAULT 'bom',
  `rec_DataAquisicao`  date                    DEFAULT NULL,
  `rec_Valor`          decimal(10,2)           DEFAULT NULL,
  `rec_Reservavel`     tinyint(1)     NOT NULL DEFAULT 1,
  `rec_Emprestavel`    tinyint(1)     NOT NULL DEFAULT 0,
  `rec_Folga`          smallint(6)    NOT NULL DEFAULT 0,
  `rec_Ativo`          tinyint(1)     NOT NULL DEFAULT 1,
  `rec_CriadoEm`       datetime       NOT NULL,
  `rec_AtualizadoEm`   datetime       NOT NULL,
  PRIMARY KEY (`rec_ID`),
  KEY `rec_igreja` (`rec_igr_ID`, `rec_Ativo`, `rec_Tipo`, `rec_Nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reserva_rsv` (
  `rsv_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `rsv_igr_ID`         int(11)        NOT NULL,
  `rsv_rec_ID`         int(11)        NOT NULL,
  `rsv_Titulo`         varchar(150)   NOT NULL,
  `rsv_Inicio`         datetime       NOT NULL,
  `rsv_Fim`            datetime       NOT NULL,
  `rsv_event_ID`       int(11)                 DEFAULT NULL,
  `rsv_per_ID`         mediumint(9) unsigned   DEFAULT NULL,
  `rsv_Pessoas`        smallint(6)             DEFAULT NULL,
  `rsv_Observacao`     varchar(255)   NOT NULL DEFAULT '',
  `rsv_Status`         enum('confirmada','cancelada') NOT NULL DEFAULT 'confirmada',
  `rsv_Justificativa`  varchar(255)            DEFAULT NULL,
  `rsv_LiberadaPor`    int(11)                 DEFAULT NULL,
  `rsv_CriadaEm`       datetime       NOT NULL,
  `rsv_CriadaPor`      int(11)                 DEFAULT NULL,
  `rsv_CanceladaEm`    datetime                DEFAULT NULL,
  `rsv_CanceladaPor`   int(11)                 DEFAULT NULL,
  PRIMARY KEY (`rsv_ID`),
  KEY `rsv_recurso` (`rsv_rec_ID`, `rsv_Status`, `rsv_Inicio`),
  KEY `rsv_igreja` (`rsv_igr_ID`, `rsv_Inicio`),
  KEY `rsv_evento` (`rsv_event_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `emprestimo_emp` (
  `emp_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `emp_igr_ID`         int(11)        NOT NULL,
  `emp_rec_ID`         int(11)        NOT NULL,
  `emp_per_ID`         mediumint(9) unsigned   DEFAULT NULL,
  `emp_Nome`           varchar(100)   NOT NULL,
  `emp_Telefone`       varchar(30)    NOT NULL DEFAULT '',
  `emp_Saida`          datetime       NOT NULL,
  `emp_PrevistoPara`   datetime       NOT NULL,
  `emp_DevolvidoEm`    datetime                DEFAULT NULL,
  `emp_Observacao`     varchar(255)   NOT NULL DEFAULT '',
  `emp_RegistradoPor`  int(11)                 DEFAULT NULL,
  `emp_RecebidoPor`    int(11)                 DEFAULT NULL,
  PRIMARY KEY (`emp_ID`),
  KEY `emp_recurso` (`emp_rec_ID`, `emp_DevolvidoEm`),
  KEY `emp_igreja` (`emp_igr_ID`, `emp_DevolvidoEm`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `manutencao_man` (
  `man_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `man_igr_ID`         int(11)        NOT NULL,
  `man_rec_ID`         int(11)        NOT NULL,
  `man_Inicio`         date           NOT NULL,
  `man_Fim`            date                    DEFAULT NULL,
  `man_Descricao`      varchar(255)   NOT NULL,
  `man_Fornecedor`     varchar(100)   NOT NULL DEFAULT '',
  `man_Custo`          decimal(10,2)           DEFAULT NULL,
  `man_RegistradoPor`  int(11)                 DEFAULT NULL,
  PRIMARY KEY (`man_ID`),
  KEY `man_recurso` (`man_rec_ID`, `man_Inicio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
