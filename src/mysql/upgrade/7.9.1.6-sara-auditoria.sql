-- Emauz 7.9.1.6: o registro de acesso a dado sensível vira a auditoria da LGPD. Cada linha ganha
-- um detalhe curto (o que foi exportado, quais campos de uma conta mudaram) e um índice por tipo,
-- para filtrar a ficha de saúde da Revisão, o financeiro, as exportações e o "Entrar como".

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='acesso_sensivel_acs' AND COLUMN_NAME='acs_Detalhe')=0,
    'ALTER TABLE `acesso_sensivel_acs` ADD COLUMN `acs_Detalhe` varchar(255) NOT NULL DEFAULT '''' AFTER `acs_Registro`',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='acesso_sensivel_acs' AND INDEX_NAME='acs_tipo')=0,
    'ALTER TABLE `acesso_sensivel_acs` ADD KEY `acs_tipo` (`acs_Tipo`, `acs_Em`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;
