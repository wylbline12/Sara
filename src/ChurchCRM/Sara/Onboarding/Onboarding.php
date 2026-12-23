<?php

namespace ChurchCRM\Sara\Onboarding;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\model\ChurchCRM\IgrejaQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\Sara\Identidade\IdentidadeVisual;
use ChurchCRM\Sara\Igreja\IgrejaContexto;

/**
 * O assistente de configuração inicial: dados da igreja, cultos semanais, pastor titular, e-mail e
 * cores. O fim do assistente fica em config_cfg (bOnboardingCompleto); depois disso ele não abre
 * mais sozinho na entrada.
 */
final class Onboarding
{
    public const CONCLUIDO = 'bOnboardingCompleto';
    public const CAMINHO = '/v2/onboarding';
    public const PASSOS = ['igreja', 'cultos', 'pastor', 'email', 'cores'];

    /** @return array<string, string> passo => título */
    public static function titulos(): array
    {
        return [
            'igreja' => gettext('Dados da igreja'),
            'cultos' => gettext('Cultos e eventos semanais'),
            'pastor' => gettext('Pastor titular'),
            'email'  => gettext('Envio de e-mails'),
            'cores'  => gettext('Cores da igreja'),
        ];
    }

    public static function concluido(): bool
    {
        return SystemConfig::getBooleanValue(self::CONCLUIDO);
    }

    public static function concluir(): void
    {
        SystemConfig::setValue(self::CONCLUIDO, '1');
    }

    /**
     * O assistente abre na entrada de um administrador enquanto não foi concluído, se é a primeira
     * entrada dele ou se a igreja ainda não tem os dados básicos.
     */
    public static function deveAbrir(bool $admin, bool $concluido, int $entradas, bool $temDadosBasicos): bool
    {
        return $admin && !$concluido && ($entradas <= 1 || !$temDadosBasicos);
    }

    public static function abrirNaEntrada(User $usuario): bool
    {
        if (!$usuario->isAdmin() || self::concluido()) {
            return false;
        }

        return self::deveAbrir(true, false, (int) $usuario->getLoginCount(), self::temDadosBasicos());
    }

    /** A igreja tem cidade preenchida: é o mesmo critério da lista de primeiros passos. */
    public static function temDadosBasicos(): bool
    {
        $igreja = IgrejaContexto::semFiltro(fn () => IgrejaQuery::create()->findPk(IgrejaContexto::id()));

        return trim((string) $igreja?->getCidade()) !== '';
    }

    /** @return array<string, bool> passo => já tem o que o passo pede */
    public static function situacao(): array
    {
        $igreja = IgrejaContexto::semFiltro(fn () => IgrejaQuery::create()->findPk(IgrejaContexto::id()));

        return [
            'igreja' => trim((string) $igreja?->getCidade()) !== '',
            'cultos' => CultosSemanais::lista() !== [],
            'pastor' => PastorTitular::pessoa() !== null,
            'email'  => SystemConfig::isEmailEnabled(),
            'cores'  => IdentidadeVisual::coresDa($igreja)['primaria'] !== null,
        ];
    }

    public static function existe(string $passo): bool
    {
        return in_array($passo, self::PASSOS, true);
    }

    public static function proximo(string $passo): ?string
    {
        $indice = array_search($passo, self::PASSOS, true);

        return $indice === false ? null : (self::PASSOS[$indice + 1] ?? null);
    }

    public static function anterior(string $passo): ?string
    {
        $indice = array_search($passo, self::PASSOS, true);

        return $indice === false || $indice === 0 ? null : self::PASSOS[$indice - 1];
    }

    /** @param array<string, bool> $situacao */
    public static function primeiroPendente(array $situacao): string
    {
        foreach (self::PASSOS as $passo) {
            if (!($situacao[$passo] ?? false)) {
                return $passo;
            }
        }

        return self::PASSOS[0];
    }
}
