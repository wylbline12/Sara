<?php

namespace ChurchCRM\Portal;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Plugin\PluginManager;
use ChurchCRM\Portal\Auth\PortalContext;
use ChurchCRM\Portal\Auth\PortalPrincipal;
use ChurchCRM\Portal\Permissions\CorePortalCapabilities;
use ChurchCRM\Portal\Permissions\PortalAuthorizationService;
use ChurchCRM\Sara\Celulas\CelulaService;
use ChurchCRM\Sara\Discipulado\DiscipuladoService;
use ChurchCRM\Sara\Oracao\OracaoService;
use ChurchCRM\Sara\Contribuicao\ContribuicaoService;
use ChurchCRM\Sara\Pesquisa\QuestionarioService;
use ChurchCRM\Sara\Revisao\IndicacaoDoMembroService;
use ChurchCRM\Sara\Venda\Licenca;

/**
 * The Member Portal navigation model: what this member may see, in order.
 *
 * Design §5 fixes the order — Home · Calendar · Volunteering · My Teams ·
 * Directory · My Giving · My Family · Profile. Email History and Sign-in and devices are in the
 * header's account menu instead. Each entry names the portal capability it
 * needs and is shown when the member holds it on at least one scope (member
 * sign-in design §8.2), so the menu and the routes ask the same question.
 * Home needs nothing. My Giving and My Family need FAMILY_VIEW, which only a
 * member with a family holds (#10932). Active plugins add their own entries
 * before My Family.
 *
 * A nav entry is `{id, label, url, icon, capability, active, badge}`; `url` is
 * already prefixed with the install root path, and `icon` is a Font Awesome
 * class.
 */
class PortalNav
{
    public const HOME = 'home';
    public const CALENDAR = 'calendar';
    public const VOLUNTEER = 'volunteer';
    public const TEAMS = 'teams';
    public const DIRECTORY = 'directory';
    public const GIVING = 'giving';
    public const FAMILY = 'family';
    public const PROFILE = 'profile';
    public const QUESTIONARIOS = 'questionarios';
    public const CELULA = 'celula';
    public const DISCIPULADO = 'discipulado';
    public const ORACAO = 'oracao';
    public const REVISAO = 'revisao';
    public const GABINETE = 'gabinete';
    public const CONTRIBUIR = 'contribuir';
    public const MEUS_DADOS = 'meus-dados';
    public const CARTEIRINHA = 'carteirinha';

    /**
     * @return array<int, array{id: string, label: string, url: string, icon: string, capability: string|string[]|null, active: bool, badge: string}>
     */
    public static function build(?string $activeId = null): array
    {
        $rootPath = SystemURLs::getRootPath();

        $entries = [
            [
                'id' => self::HOME,
                'label' => gettext('Home'),
                'url' => $rootPath . '/portal/',
                'icon' => 'fa-solid fa-house',
                'capability' => null,
            ],
            [
                'id' => self::CALENDAR,
                'label' => gettext('Calendar'),
                'url' => $rootPath . '/portal/calendar',
                'icon' => 'fa-solid fa-calendar-days',
                'capability' => CorePortalCapabilities::CALENDAR_VIEW,
            ],
            [
                'id' => self::VOLUNTEER,
                // "Volunteering", not "My Volunteer Schedule": the entry covers
                // both pages, and the volunteer design §5.6 keeps the member's
                // vocabulary plain.
                'label' => gettext('Volunteering'),
                'url' => $rootPath . '/portal/volunteer/schedule',
                'icon' => 'fa-solid fa-handshake-angle',
                'capability' => CorePortalCapabilities::VOLUNTEER_USE,
            ],
            [
                'id' => self::TEAMS,
                // "My Teams", never "Ministries", the admin shell's word for the
                // level above (P16).
                'label' => gettext('My Teams'),
                'url' => $rootPath . '/portal/teams',
                'icon' => 'fa-solid fa-people-group',
                'capability' => CorePortalCapabilities::TEAM_MANAGE,
            ],
            [
                'id' => self::DIRECTORY,
                'label' => gettext('Directory'),
                'url' => $rootPath . '/portal/directory',
                'icon' => 'fa-solid fa-address-book',
                'capability' => CorePortalCapabilities::DIRECTORY_VIEW,
            ],
            [
                'id' => self::GIVING,
                'label' => gettext('My Giving'),
                'url' => $rootPath . '/portal/giving',
                'icon' => 'fa-solid fa-file-invoice-dollar',
                'capability' => [CorePortalCapabilities::FAMILY_VIEW, CorePortalCapabilities::GIVING_PLEDGES],
            ],
            [
                'id' => self::FAMILY,
                'label' => gettext('My Family'),
                'url' => $rootPath . '/portal/family',
                'icon' => 'fa-solid fa-people-roof',
                'capability' => CorePortalCapabilities::FAMILY_VIEW,
            ],
            [
                'id' => self::PROFILE,
                'label' => gettext('Profile'),
                'url' => $rootPath . '/portal/profile',
                'icon' => 'fa-solid fa-user',
                'capability' => CorePortalCapabilities::PROFILE_EDIT,
            ],
        ];

        // SARA: questionários abertos da igreja, antes do perfil, só quando há algum; o selo
        // conta os que a pessoa ainda não respondeu.
        $pessoa = PortalContext::person();
        $abertos = $pessoa !== null ? (new QuestionarioService())->paraMembro($pessoa) : [];
        if ($abertos !== []) {
            $pendentes = count(array_filter($abertos, static fn (array $item): bool => $item['respondidaEm'] === null
                && $item['questionario']->getIdentificacao() !== QuestionarioService::ANONIMO));
            array_splice($entries, (int) array_search(self::PROFILE, array_column($entries, 'id'), true), 0, [[
                'id' => self::QUESTIONARIOS,
                'label' => gettext('Questionários'),
                'url' => $rootPath . '/portal/questionarios',
                'icon' => 'fa-solid fa-clipboard-question',
                'capability' => null,
                'badge' => $pendentes > 0 ? (string) $pendentes : '',
            ]]);
        }

        // SARA: a célula da pessoa, só para quem participa de alguma; para o líder, o selo marca o
        // relatório da semana que ainda não chegou.
        $celulas = $pessoa !== null ? (new CelulaService())->daPessoa($pessoa) : [];
        if ($celulas !== []) {
            $pendentes = (new CelulaService())->relatoriosPendentes($celulas, (int) $pessoa->getId());
            array_splice($entries, (int) array_search(self::PROFILE, array_column($entries, 'id'), true), 0, [[
                'id' => self::CELULA,
                'label' => gettext('Minha célula'),
                'url' => $rootPath . '/portal/celula',
                'icon' => 'fa-solid fa-house-user',
                'capability' => null,
                'badge' => $pendentes > 0 ? (string) $pendentes : '',
            ]]);
        }

        // SARA: o discipulado da pessoa, só para quem já começou uma trilha.
        if ($pessoa !== null && DiscipuladoService::temCaminhada((int) $pessoa->getIgrejaId(), (int) $pessoa->getId())) {
            array_splice($entries, (int) array_search(self::PROFILE, array_column($entries, 'id'), true), 0, [[
                'id' => self::DISCIPULADO,
                'label' => gettext('Meu discipulado'),
                'url' => $rootPath . '/portal/discipulado',
                'icon' => 'fa-solid fa-shoe-prints',
                'capability' => null,
                'badge' => '',
            ]]);
        }

        // SARA: pedidos de oração, para todo membro; o selo conta, para quem está na equipe de
        // intercessão, os pedidos pelos quais ainda não orou hoje.
        if ($pessoa !== null) {
            $igrejaDaPessoa = (int) $pessoa->getIgrejaId();
            $pendentes = OracaoService::eIntercessor($igrejaDaPessoa, (int) $pessoa->getId()) ? (new OracaoService())->pendentesHoje($igrejaDaPessoa, (int) $pessoa->getId()) : 0;
            array_splice($entries, (int) array_search(self::PROFILE, array_column($entries, 'id'), true), 0, [[
                'id' => self::ORACAO,
                'label' => gettext('Oração'),
                'url' => $rootPath . '/portal/oracao',
                'icon' => 'fa-solid fa-hands-praying',
                'capability' => null,
                'badge' => $pendentes > 0 ? (string) $pendentes : '',
            ]]);
        }

        // SARA: indicar um amigo para a Revisão de Vidas, enquanto houver uma recebendo indicações.
        if ($pessoa !== null && Licenca::tem('revisao') && (new IndicacaoDoMembroService())->abertas((new \DateTimeImmutable('today'))->format('Y-m-d')) !== []) {
            array_splice($entries, (int) array_search(self::PROFILE, array_column($entries, 'id'), true), 0, [[
                'id' => self::REVISAO,
                'label' => gettext('Indicar para a Revisão'),
                'url' => $rootPath . '/portal/revisao',
                'icon' => 'fa-solid fa-user-plus',
                'capability' => null,
                'badge' => '',
            ]]);
        }

        // SARA: pedir uma conversa com o pastor.
        if ($pessoa !== null) {
            array_splice($entries, (int) array_search(self::PROFILE, array_column($entries, 'id'), true), 0, [[
                'id' => self::GABINETE,
                'label' => gettext('Falar com um pastor'),
                'url' => $rootPath . '/portal/gabinete',
                'icon' => 'fa-solid fa-user-tie',
                'capability' => null,
                'badge' => '',
            ]]);
        }

        // SARA: a carteirinha digital, logo depois do perfil.
        if ($pessoa !== null) {
            array_splice($entries, (int) array_search(self::PROFILE, array_column($entries, 'id'), true) + 1, 0, [[
                'id' => self::CARTEIRINHA,
                'label' => gettext('Carteirinha'),
                'url' => $rootPath . '/portal/carteirinha',
                'icon' => 'fa-solid fa-id-card',
                'capability' => null,
                'badge' => '',
            ]]);
        }

        // SARA: os próprios dados (LGPD): baixar, pedir correção ou exclusão, retirar a autorização.
        if ($pessoa !== null) {
            array_splice($entries, (int) array_search(self::PROFILE, array_column($entries, 'id'), true) + 1, 0, [[
                'id' => self::MEUS_DADOS,
                'label' => gettext('Meus dados'),
                'url' => $rootPath . '/portal/meus-dados',
                'icon' => 'fa-solid fa-user-shield',
                'capability' => null,
                'badge' => '',
            ]]);
        }

        // SARA: contribuição online, quando a igreja da pessoa ligou.
        if ($pessoa !== null && (new ContribuicaoService())->meioAtivo((int) $pessoa->getIgrejaId()) !== null) {
            array_splice($entries, (int) array_search(self::PROFILE, array_column($entries, 'id'), true), 0, [[
                'id' => self::CONTRIBUIR,
                'label' => gettext('Contribuir'),
                'url' => $rootPath . '/portal/contribuir',
                'icon' => 'fa-solid fa-hand-holding-heart',
                'capability' => null,
                'badge' => '',
            ]]);
        }

        // Plugin entries (member sign-in design §8.5) go before My Family.
        array_splice($entries, (int) array_search(self::FAMILY, array_column($entries, 'id'), true), 0, PluginManager::getPortalNavItems());

        $principal = PortalContext::principal();
        $authz = new PortalAuthorizationService();
        $visible = array_filter(
            $entries,
            static fn (array $entry): bool => $entry['capability'] === null
                || ($principal instanceof PortalPrincipal && array_filter(
                    (array) $entry['capability'],
                    static fn (string $capability): bool => $authz->scopesFor($principal, $capability) !== []
                ) !== [])
        );

        return array_values(array_map(
            static fn (array $entry): array => $entry + [
                'active' => $activeId === $entry['id'],
                'badge' => '',
            ],
            $visible
        ));
    }
}
