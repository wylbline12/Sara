<?php

namespace ChurchCRM\Sara\Privacidade;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\model\ChurchCRM\AcessoSensivel;
use ChurchCRM\Utils\LoggerUtils;

/**
 * Registra quem leu ou mudou um dado sensível (LGPD, art. 37): anotações pastorais e o que mais
 * for marcado como sensível. Uma falha ao registrar não impede o uso, mas fica no log.
 */
final class RegistroDeAcesso
{
    public const VER = 'ver';
    public const CRIAR = 'criar';
    public const EDITAR = 'editar';
    public const EXCLUIR = 'excluir';

    public static function registrar(string $tipo, string $acao, ?int $igrejaId, ?int $pessoaId = null, ?int $registroId = null): void
    {
        try {
            $usuario = AuthenticationManager::getCurrentUser();
            (new AcessoSensivel())
                ->setIgrejaId($igrejaId)
                ->setUsuarioId((int) $usuario->getId())
                ->setTipo(mb_substr($tipo, 0, 30))
                ->setAcao(mb_substr($acao, 0, 20))
                ->setPessoaId($pessoaId !== null && $pessoaId > 0 ? $pessoaId : null)
                ->setRegistroId($registroId)
                ->setIp(mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45))
                ->setEm(new \DateTimeImmutable())
                ->save();
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->warning('Acesso a dado sensível não registrado: ' . $erro->getMessage());
        }
    }
}
