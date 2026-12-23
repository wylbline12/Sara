-- Emauz 7.9.1.7: fila do WhatsApp. As mensagens (lembrete de tarefa da Revisão de Vidas ao líder,
-- confirmação da inscrição pelo link) entram aqui e a rotina as envia fora do pedido de quem as criou.

CREATE TABLE IF NOT EXISTS `whatsapp_fila_whf` (
  `whf_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `whf_igr_ID`         int(11)               NOT NULL,
  `whf_per_ID`         mediumint(9) unsigned          DEFAULT NULL,
  `whf_Telefone`       varchar(20)           NOT NULL,
  `whf_Tipo`           enum('texto','modelo') NOT NULL,
  `whf_Conteudo`       text                  NOT NULL,
  `whf_Origem`         varchar(60)           NOT NULL DEFAULT '',
  `whf_Situacao`       enum('pendente','enviando','enviada','falhou') NOT NULL DEFAULT 'pendente',
  `whf_Tentativas`     tinyint(4)            NOT NULL DEFAULT 0,
  `whf_Erro`           varchar(255)          NOT NULL DEFAULT '',
  `whf_MensagemId`     varchar(128)                   DEFAULT NULL,
  `whf_CriadaEm`       datetime              NOT NULL,
  `whf_TentarApos`     datetime              NOT NULL,
  `whf_EnviadaEm`      datetime                       DEFAULT NULL,
  PRIMARY KEY (`whf_ID`),
  KEY `whf_proximas` (`whf_Situacao`, `whf_TentarApos`),
  KEY `whf_pessoa` (`whf_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
