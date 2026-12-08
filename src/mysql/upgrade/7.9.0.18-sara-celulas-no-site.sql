-- SARA 7.9.0.18: a célula pode aparecer no site da igreja (só bairro, dia e horário).

ALTER TABLE `celula_cel` ADD COLUMN `cel_NoSite` tinyint(1) NOT NULL DEFAULT 0 AFTER `cel_Ativa`;
