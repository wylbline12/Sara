<?php

namespace ChurchCRM\Sara\Venda;

use ChurchCRM\dto\SystemConfig;

/**
 * Licença de uso do Emauz: um texto assinado pelo vendedor que diz o plano da igreja e até quando
 * vale. Só quem tem a chave privada (guardada fora do sistema) emite licenças; aqui só se confere
 * a assinatura com a chave pública, então a igreja não consegue trocar o plano editando o banco.
 *
 * Sem licença o sistema fica com todos os módulos (uso próprio, instalação sem venda). Licença
 * vencida dá 15 dias de tolerância e depois o plano cai para o Essencial até a renovação.
 */
class Licenca
{
    public const CHAVE_PUBLICA = '9rydS/ydRFFr0n+yU7p6C1uix+ZOetij2cm6grzytYs=';
    public const TOLERANCIA_EM_DIAS = 15;

    public const ESSENCIAL = 'essencial';
    public const COMPLETO = 'completo';
    /** Plano antigo (multi-igreja), aceito nas licenças já emitidas: vale como o Completo. */
    public const REDE = 'rede';
    public const INTERNO = 'interno';

    /** Planos oferecidos na venda. */
    public const PLANOS_A_VENDA = [self::ESSENCIAL, self::COMPLETO];

    /**
     * Módulos ligados em cada plano; o que não está aqui fica fora do plano. A rede de equipes
     * (modelo dos 12) é a base do sistema e vale em todos os planos.
     */
    public const MODULOS_DO_PLANO = [
        self::ESSENCIAL => [],
        self::COMPLETO => ['cantina', 'questionarios', 'celulas', 'site', 'louvor', 'recursos', 'infantil', 'discipulado', 'oracao', 'gabinete', 'revisao'],
        self::REDE => ['cantina', 'questionarios', 'celulas', 'site', 'louvor', 'recursos', 'infantil', 'discipulado', 'oracao', 'gabinete', 'revisao'],
    ];

    /** Começo do endereço (depois de /v2) de cada módulo controlado por plano. */
    public const ENDERECOS_DO_MODULO = [
        'cantina' => ['/cantina'],
        'questionarios' => ['/questionarios'],
        'celulas' => ['/celulas', '/consolidacao'],
        'site' => ['/site'],
        'louvor' => ['/louvor'],
        'recursos' => ['/recursos'],
        'infantil' => ['/infantil'],
        'discipulado' => ['/discipulado'],
        'oracao' => ['/oracao'],
        'gabinete' => ['/gabinete'],
        'revisao' => ['/revisao'],
    ];

    /**
     * @return array{plano:string,cliente:string,expira:?string,situacao:string,modulos:list<string>,mensagem:string}
     */
    public static function estado(?string $token = null, ?\DateTimeImmutable $hoje = null, ?string $chavePublica = null): array
    {
        $token = trim($token ?? (string) SystemConfig::getValue('sLicenca'));
        $hoje ??= new \DateTimeImmutable('today');
        if ($token === '') {
            return self::montar(self::INTERNO, '', null, 'sem-licenca', gettext('Sem licença: todos os módulos estão liberados.'));
        }

        $dados = self::verificar($token, $chavePublica ?? self::CHAVE_PUBLICA);
        if ($dados === null) {
            return self::montar(self::ESSENCIAL, '', null, 'invalida', gettext('A licença não é válida. O sistema está no plano Essencial.'));
        }

        $plano = (string) $dados['plano'];
        $expira = (string) $dados['expira'];
        $fim = \DateTimeImmutable::createFromFormat('!Y-m-d', $expira);
        $dias = (int) $hoje->diff($fim)->format('%r%a');
        if ($dias >= 0) {
            return self::montar($plano, (string) $dados['cliente'], $expira, 'ativa', sprintf(gettext('Licença válida até %s.'), $fim->format('d/m/Y')));
        }
        if (-$dias <= self::TOLERANCIA_EM_DIAS) {
            return self::montar($plano, (string) $dados['cliente'], $expira, 'tolerancia', sprintf(gettext('A licença venceu em %s. Renove em até %d dias para não perder módulos.'), $fim->format('d/m/Y'), self::TOLERANCIA_EM_DIAS + $dias));
        }

        return self::montar(self::ESSENCIAL, (string) $dados['cliente'], $expira, 'vencida', sprintf(gettext('A licença venceu em %s. O sistema está no plano Essencial até a renovação.'), $fim->format('d/m/Y')));
    }

    public static function tem(string $modulo, ?array $estado = null): bool
    {
        $estado ??= self::estado();

        return in_array($modulo, $estado['modulos'], true);
    }

    /** Módulo que controla um endereço do /v2 (ex.: /cantina/relatorio), ou null se o endereço é livre. */
    public static function moduloDoEndereco(string $caminho): ?string
    {
        foreach (self::ENDERECOS_DO_MODULO as $modulo => $inicios) {
            foreach ($inicios as $inicio) {
                if ($caminho === $inicio || str_starts_with($caminho, $inicio . '/')) {
                    return $modulo;
                }
            }
        }

        return null;
    }

    /** @return array{cliente:string,plano:string,expira:string}|null null quando a assinatura ou o conteúdo não conferem */
    public static function verificar(string $token, string $chavePublica): ?array
    {
        $partes = explode('.', trim($token));
        if (count($partes) !== 2) {
            return null;
        }
        $json = self::base64Url($partes[0]);
        $assinatura = self::base64Url($partes[1]);
        $chave = base64_decode($chavePublica, true);
        if ($json === null || $assinatura === null || $chave === false || strlen($chave) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES || strlen($assinatura) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return null;
        }
        if (!sodium_crypto_sign_verify_detached($assinatura, $json, $chave)) {
            return null;
        }
        $dados = json_decode($json, true);
        if (!is_array($dados) || ($dados['v'] ?? null) !== 1 || !isset(self::MODULOS_DO_PLANO[$dados['plano'] ?? '']) || !is_string($dados['cliente'] ?? null) || !is_string($dados['expira'] ?? null) || \DateTimeImmutable::createFromFormat('!Y-m-d', $dados['expira']) === false) {
            return null;
        }

        return ['cliente' => $dados['cliente'], 'plano' => $dados['plano'], 'expira' => $dados['expira']];
    }

    /** @return array{plano:string,cliente:string,expira:?string,situacao:string,modulos:list<string>,mensagem:string} */
    private static function montar(string $plano, string $cliente, ?string $expira, string $situacao, string $mensagem): array
    {
        $modulos = $plano === self::INTERNO ? array_keys(self::ENDERECOS_DO_MODULO) : self::MODULOS_DO_PLANO[$plano];

        return ['plano' => $plano, 'cliente' => $cliente, 'expira' => $expira, 'situacao' => $situacao, 'modulos' => $modulos, 'mensagem' => $mensagem];
    }

    private static function base64Url(string $texto): ?string
    {
        $bruto = base64_decode(strtr($texto, '-_', '+/'), true);

        return $bruto === false ? null : $bruto;
    }
}
