-- SARA 7.9.0.8: posts do blog na mesma tabela das páginas, com endereço próprio em /blog.

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pagina_pag' AND COLUMN_NAME='pag_Tipo')=0,
    'ALTER TABLE `pagina_pag` ADD COLUMN `pag_Tipo` varchar(10) NOT NULL DEFAULT ''pagina'' AFTER `pag_igr_ID`, ADD COLUMN `pag_Resumo` varchar(300) NULL DEFAULT NULL, ADD COLUMN `pag_Capa` varchar(500) NULL DEFAULT NULL, ADD COLUMN `pag_PublicadoEm` datetime NULL DEFAULT NULL, DROP INDEX `pag_slug_unq`, ADD UNIQUE INDEX `pag_slug_unq` (`pag_igr_ID`, `pag_Tipo`, `pag_Slug`), ADD INDEX `pag_blog_idx` (`pag_igr_ID`, `pag_Tipo`, `pag_Status`, `pag_PublicadoEm`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;
