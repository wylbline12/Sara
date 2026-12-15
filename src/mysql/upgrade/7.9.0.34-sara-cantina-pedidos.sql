-- SARA 7.9.0.34: cantina (parte 5). Pedidos com retirada ou entrega, status, taxa e observacao.

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cantina_venda_cve' AND COLUMN_NAME='cve_Tipo')=0,
    'ALTER TABLE `cantina_venda_cve`
       ADD COLUMN `cve_Tipo` varchar(10) NOT NULL DEFAULT \'balcao\',
       ADD COLUMN `cve_Status` varchar(10) NOT NULL DEFAULT \'entregue\',
       ADD COLUMN `cve_Endereco` varchar(200) DEFAULT NULL,
       ADD COLUMN `cve_Telefone` varchar(20) DEFAULT NULL,
       ADD COLUMN `cve_Taxa` decimal(10,2) NOT NULL DEFAULT 0.00,
       ADD COLUMN `cve_Obs` varchar(200) DEFAULT NULL',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;
