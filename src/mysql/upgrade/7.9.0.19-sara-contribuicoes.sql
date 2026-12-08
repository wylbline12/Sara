-- SARA 7.9.0.19: contribuição online. O meio de pagamento de cada igreja (PIX com conferência
-- manual, Mercado Pago ou InfinitePay) e cada contribuição, do pedido ao lançamento no financeiro.

CREATE TABLE IF NOT EXISTS `meio_pagamento_mpg` (
  `mpg_ID`           int(11)      NOT NULL AUTO_INCREMENT,
  `mpg_igr_ID`       int(11)      NOT NULL,
  `mpg_Provedor`     varchar(20)  NOT NULL DEFAULT 'manual',
  `mpg_Ativo`        tinyint(1)   NOT NULL DEFAULT 0,
  `mpg_PixChave`     varchar(77)           DEFAULT NULL,
  `mpg_PixNome`      varchar(25)           DEFAULT NULL,
  `mpg_PixCidade`    varchar(15)           DEFAULT NULL,
  `mpg_MpToken`      varchar(255)          DEFAULT NULL,
  `mpg_MpSegredo`    varchar(255)          DEFAULT NULL,
  `mpg_InfiniteTag`  varchar(80)           DEFAULT NULL,
  `mpg_Fundos`       varchar(255)          DEFAULT NULL,
  `mpg_Agradecimento` text                 DEFAULT NULL,
  `mpg_AtualizadoEm` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`mpg_ID`),
  UNIQUE KEY `mpg_igreja` (`mpg_igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contribuicao_ctb` (
  `ctb_ID`          int(11)               NOT NULL AUTO_INCREMENT,
  `ctb_igr_ID`      int(11)               NOT NULL,
  `ctb_Codigo`      char(25)              NOT NULL,
  `ctb_per_ID`      mediumint(9) unsigned          DEFAULT NULL,
  `ctb_Nome`        varchar(120)          NOT NULL,
  `ctb_Email`       varchar(150)                   DEFAULT NULL,
  `ctb_Telefone`    varchar(30)                    DEFAULT NULL,
  `ctb_fun_ID`      tinyint(3)            NOT NULL,
  `ctb_Valor`       decimal(10,2)         NOT NULL,
  `ctb_Provedor`    varchar(20)           NOT NULL,
  `ctb_Origem`      varchar(10)           NOT NULL DEFAULT 'site',
  `ctb_Status`      varchar(12)           NOT NULL DEFAULT 'pendente',
  `ctb_Forma`       varchar(10)                    DEFAULT NULL,
  `ctb_ExternoId`   varchar(64)                    DEFAULT NULL,
  `ctb_Transacao`   varchar(64)                    DEFAULT NULL,
  `ctb_PixCopiaCola` text                          DEFAULT NULL,
  `ctb_Link`        varchar(500)                   DEFAULT NULL,
  `ctb_Comprovante` varchar(500)                   DEFAULT NULL,
  `ctb_CriadaEm`    datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ctb_ExpiraEm`    datetime                       DEFAULT NULL,
  `ctb_ConferidaEm` datetime                       DEFAULT NULL,
  `ctb_PagaEm`      datetime                       DEFAULT NULL,
  `ctb_ConfirmadaPor` mediumint(9) unsigned        DEFAULT NULL,
  `ctb_GrupoLancamento` varchar(64)                DEFAULT NULL,
  `ctb_ReciboEm`    datetime                       DEFAULT NULL,
  PRIMARY KEY (`ctb_ID`),
  UNIQUE KEY `ctb_codigo` (`ctb_Codigo`),
  KEY `ctb_igreja_idx` (`ctb_igr_ID`, `ctb_Status`, `ctb_CriadaEm`),
  KEY `ctb_externo_idx` (`ctb_Provedor`, `ctb_ExternoId`),
  KEY `ctb_pessoa_idx` (`ctb_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
