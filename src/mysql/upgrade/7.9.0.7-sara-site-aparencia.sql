-- SARA 7.9.0.7: menu editável, redes sociais, logo e aparência do site.

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_sit' AND COLUMN_NAME='sit_Menu')=0,
    'ALTER TABLE `site_sit` ADD COLUMN `sit_Menu` text NULL DEFAULT NULL, ADD COLUMN `sit_Redes` text NULL DEFAULT NULL, ADD COLUMN `sit_Logo` varchar(500) NULL DEFAULT NULL, ADD COLUMN `sit_Tema` varchar(20) NOT NULL DEFAULT ''contemporaneo'', ADD COLUMN `sit_Cor` varchar(20) NULL DEFAULT NULL',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;
