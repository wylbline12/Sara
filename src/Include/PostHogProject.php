<?php
// SARA: telemetria desligada. O ChurchCRM enviava dados de uso para o projeto PostHog dele (nos EUA);
// com a chave vazia, TelemetryService, o pacote do navegador (via Header.php) e as páginas de erro
// não enviam nada. Plain PHP so the error pages can load it on any PHP.
const POSTHOG_PROJECT_KEY = '';
const POSTHOG_PROJECT_HOST = 'https://us.i.posthog.com';
