-- Emauz 7.9.0.46: assinaturas dos clientes (cobrança mensal pelo Mercado Pago).

CREATE TABLE IF NOT EXISTS `assinatura_asn` (
  `asn_ID`        int(11)       NOT NULL AUTO_INCREMENT,
  `asn_Codigo`    char(32)      NOT NULL,
  `asn_Cliente`   varchar(150)  NOT NULL,
  `asn_Email`     varchar(100)  NOT NULL,
  `asn_Plano`     varchar(20)   NOT NULL,
  `asn_Valor`     decimal(10,2) NOT NULL,
  `asn_Dominio`   varchar(190)           DEFAULT NULL,
  `asn_MpId`      varchar(80)            DEFAULT NULL,
  `asn_Link`      varchar(500)           DEFAULT NULL,
  `asn_Situacao`  varchar(20)   NOT NULL DEFAULT 'pendente',
  `asn_PagaAte`   date                   DEFAULT NULL,
  `asn_CriadaEm`  datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`asn_ID`),
  UNIQUE KEY `asn_codigo` (`asn_Codigo`),
  KEY `idx_asn_MpId` (`asn_MpId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
