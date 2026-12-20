-- Emauz 7.9.1.4: identidade visual da igreja (nome de exibição e cores primária, secundária e de destaque).

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='igreja_igr' AND COLUMN_NAME='igr_NomeExibicao')=0,
    'ALTER TABLE `igreja_igr` ADD COLUMN `igr_NomeExibicao` varchar(100) NULL DEFAULT NULL AFTER `igr_Cor`',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='igreja_igr' AND COLUMN_NAME='igr_CorPrimaria')=0,
    'ALTER TABLE `igreja_igr` ADD COLUMN `igr_CorPrimaria` char(7) NULL DEFAULT NULL AFTER `igr_NomeExibicao`',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='igreja_igr' AND COLUMN_NAME='igr_CorSecundaria')=0,
    'ALTER TABLE `igreja_igr` ADD COLUMN `igr_CorSecundaria` char(7) NULL DEFAULT NULL AFTER `igr_CorPrimaria`',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='igreja_igr' AND COLUMN_NAME='igr_CorDestaque')=0,
    'ALTER TABLE `igreja_igr` ADD COLUMN `igr_CorDestaque` char(7) NULL DEFAULT NULL AFTER `igr_CorSecundaria`',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

-- A cor que a igreja já tinha (a do painel ou, sem ela, a do site) vira a cor primária.
UPDATE `igreja_igr` i
LEFT JOIN `site_sit` s ON s.`sit_igr_ID` = i.`igr_ID`
SET i.`igr_CorPrimaria` = CASE COALESCE(NULLIF(i.`igr_Cor`, ''), s.`sit_Cor`)
    WHEN 'blue' THEN '#066fd1'
    WHEN 'azure' THEN '#4299e1'
    WHEN 'indigo' THEN '#4263eb'
    WHEN 'purple' THEN '#ae3ec9'
    WHEN 'pink' THEN '#d6336c'
    WHEN 'red' THEN '#d63939'
    WHEN 'orange' THEN '#f76707'
    WHEN 'yellow' THEN '#f59f00'
    WHEN 'lime' THEN '#74b816'
    WHEN 'green' THEN '#2fb344'
    WHEN 'teal' THEN '#0ca678'
    WHEN 'cyan' THEN '#17a2b8'
    ELSE NULL
END
WHERE i.`igr_CorPrimaria` IS NULL;
