<?php

namespace ChurchCRM\Sara\Onboarding;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\Service\InstallSetupService;

/**
 * O servidor SMTP pelo qual o sistema envia e-mails. Grava as mesmas chaves da tela de e-mail do
 * Admin; usuário preenchido liga a autenticação, e senha em branco mantém a que já está gravada.
 */
final class ServidorDeEmail
{
    /** @return array{servidor: string, criptografia: string, usuario: string, temSenha: bool, ligado: bool} */
    public static function valores(): array
    {
        return [
            'servidor'     => (string) SystemConfig::getValue('sSMTPHost'),
            'criptografia' => trim((string) SystemConfig::getValue('sPHPMailerSMTPSecure')),
            'usuario'      => SystemConfig::getBooleanValue('bSMTPAuth') ? (string) SystemConfig::getValue('sSMTPUser') : '',
            'temSenha'     => SystemConfig::getValue('sSMTPPass') !== '',
            'ligado'       => SystemConfig::getBooleanValue('bEnabledEmail'),
        ];
    }

    /**
     * @param array<string, mixed> $dados servidor, criptografia, usuario, senha
     *
     * @return array{servidor: string, criptografia: string, usuario: string, senha: string, erros: list<string>}
     */
    public static function ler(array $dados, bool $temSenhaGravada): array
    {
        $servidor = trim((string) ($dados['servidor'] ?? ''));
        $criptografia = trim((string) ($dados['criptografia'] ?? ''));
        $usuario = trim((string) ($dados['usuario'] ?? ''));
        $senha = (string) ($dados['senha'] ?? '');
        $erros = [];
        if (preg_match('/^[a-z0-9.-]+(:\d{1,5})?$/i', $servidor) !== 1) {
            $erros[] = gettext('Informe o servidor SMTP, como smtp.hostinger.com:465.');
        }
        if (!in_array($criptografia, ['', 'tls', 'ssl'], true)) {
            $erros[] = gettext('Escolha nenhuma, TLS ou SSL na criptografia.');
        }
        if (mb_strlen($usuario) > 100) {
            $erros[] = gettext('O usuário pode ter até 100 caracteres.');
        }
        if ($usuario !== '' && $senha === '' && !$temSenhaGravada) {
            $erros[] = gettext('Informe a senha do e-mail.');
        }

        return ['servidor' => $servidor, 'criptografia' => $criptografia, 'usuario' => $usuario, 'senha' => $senha, 'erros' => $erros];
    }

    /**
     * @param array<string, mixed> $dados
     *
     * @return list<string> erros; [] quando gravou
     */
    public static function salvar(array $dados): array
    {
        $lido = self::ler($dados, SystemConfig::getValue('sSMTPPass') !== '');
        if ($lido['erros'] !== []) {
            return $lido['erros'];
        }
        $funcionavaAntes = SystemConfig::isEmailEnabled();
        $autenticar = $lido['usuario'] !== '';
        SystemConfig::setValue('sSMTPHost', $lido['servidor']);
        SystemConfig::setValue('sPHPMailerSMTPSecure', $lido['criptografia']);
        SystemConfig::setValue('bSMTPAuth', $autenticar ? '1' : '0');
        SystemConfig::setValue('sSMTPUser', $lido['usuario']);
        if (!$autenticar) {
            SystemConfig::setValue('sSMTPPass', '');
        } elseif ($lido['senha'] !== '') {
            SystemConfig::setValue('sSMTPPass', $lido['senha']);
        }
        SystemConfig::setValue('bEnabledEmail', '1');
        InstallSetupService::turnOnMemberSignInWhenEmailStarts($funcionavaAntes);

        return [];
    }
}
