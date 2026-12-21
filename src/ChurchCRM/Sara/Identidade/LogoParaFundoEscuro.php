<?php

namespace ChurchCRM\Sara\Identidade;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Service\ChurchLogoService;
use ChurchCRM\Utils\ImageSupportUtils;

/**
 * A versão da logo para fundo escuro (letras claras), mostrada no painel quando o tema é escuro.
 * Arquivo único ao lado da logo normal, com o mesmo tratamento: só imagens aceitas, reduzida
 * para caber em 1200×400 e regravada em PNG por troca atômica.
 */
final class LogoParaFundoEscuro
{
    public const ARQUIVO = 'church-logo-escuro.png';

    public static function caminho(): string
    {
        return SystemURLs::getImagesRoot() . '/' . self::ARQUIVO;
    }

    public static function existe(): bool
    {
        return is_file(self::caminho());
    }

    /** Endereço relativo à raiz do sistema, com ?v= do conteúdo para trocar o cache; null sem arquivo. */
    public static function url(): ?string
    {
        $caminho = self::caminho();
        $hash = is_file($caminho) ? hash_file('xxh3', $caminho) : false;

        return $hash === false ? null : '/Images/' . self::ARQUIVO . '?v=' . $hash;
    }

    /**
     * @throws \Exception quando não é uma imagem aceita
     * @throws \ChurchCRM\Exceptions\PhotoSizeException quando passa do limite de envio ou de tamanho
     */
    public static function gravar(string $base64): void
    {
        $pasta = SystemURLs::getImagesRoot();
        if (!is_dir($pasta)) {
            @mkdir($pasta, 0755, true);
        }
        $imagem = ImageSupportUtils::createResizedImage(
            ImageSupportUtils::decodeBase64Image($base64),
            ChurchLogoService::LOGO_MAX_WIDTH,
            ChurchLogoService::LOGO_MAX_HEIGHT
        );
        ImageSupportUtils::savePngAtomically($imagem, self::caminho());
    }

    public static function remover(): bool
    {
        return !self::existe() || @unlink(self::caminho());
    }
}
