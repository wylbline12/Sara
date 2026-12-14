<?php

namespace ChurchCRM\Sara\PrimeirosPassos;

use ChurchCRM\model\ChurchCRM\IgrejaQuery;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\UserQuery;
use ChurchCRM\model\ChurchCRM\VolunteerMinistryQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Service\ChurchLogoService;

/**
 * Lista de etapas para a igreja começar a usar o sistema. Cada etapa é marcada como feita
 * a partir dos dados que já existem, sem guardar estado próprio.
 */
class PrimeirosPassosService
{
    /**
     * @param array{igrejaId: int, cidade: string, logo: bool, igrejas: int, usuarios: int, ministerios: int, pessoas: int} $dados
     *
     * @return list<array{chave: string, titulo: string, descricao: string, url: string, botao: string, feito: bool, opcional: bool}>
     */
    public static function montar(array $dados): array
    {
        return [
            [
                'chave'     => 'igreja',
                'titulo'    => gettext('Dados da igreja'),
                'descricao' => gettext('Nome, endereço, cidade e telefone da igreja.'),
                'url'       => '/admin/igrejas/' . $dados['igrejaId'],
                'botao'     => gettext('Preencher dados'),
                'feito'     => trim($dados['cidade']) !== '',
                'opcional'  => false,
            ],
            [
                'chave'     => 'logo',
                'titulo'    => gettext('Logo e cor da igreja'),
                'descricao' => gettext('Envie o logo; a cor de destaque é escolhida nos dados da igreja.'),
                'url'       => '/admin/system/church-info',
                'botao'     => gettext('Enviar logo'),
                'feito'     => $dados['logo'],
                'opcional'  => false,
            ],
            [
                'chave'     => 'congregacoes',
                'titulo'    => gettext('Congregações e filiais'),
                'descricao' => gettext('Só se a sua igreja tem outras unidades. Cada uma vê apenas os próprios dados.'),
                'url'       => '/admin/igrejas',
                'botao'     => gettext('Cadastrar igreja'),
                'feito'     => $dados['igrejas'] > 1,
                'opcional'  => true,
            ],
            [
                'chave'     => 'usuarios',
                'titulo'    => gettext('Usuários e acessos'),
                'descricao' => gettext('Crie os usuários da equipe e escolha a igreja e as permissões de cada um.'),
                'url'       => '/admin/system/users',
                'botao'     => gettext('Criar usuários'),
                'feito'     => $dados['usuarios'] > 1,
                'opcional'  => false,
            ],
            [
                'chave'     => 'ministerios',
                'titulo'    => gettext('Ministérios e escalas'),
                'descricao' => gettext('Crie o primeiro ministério (Louvor, Recepção, Mídia, Infantil) para montar as escalas.'),
                'url'       => '/ministries/dashboard',
                'botao'     => gettext('Criar ministério'),
                'feito'     => $dados['ministerios'] > 0,
                'opcional'  => false,
            ],
            [
                'chave'     => 'membros',
                'titulo'    => gettext('Membros'),
                'descricao' => gettext('Importe os membros por planilha ou cadastre um a um.'),
                'url'       => '/admin/import',
                'botao'     => gettext('Importar membros'),
                'feito'     => $dados['pessoas'] > 1,
                'opcional'  => false,
            ],
        ];
    }

    /** Percentual de etapas obrigatórias concluídas, de 0 a 100. */
    public static function progresso(array $passos): int
    {
        $obrigatorios = array_filter($passos, static fn (array $p): bool => !$p['opcional']);
        if ($obrigatorios === []) {
            return 100;
        }
        $feitos = count(array_filter($obrigatorios, static fn (array $p): bool => $p['feito']));

        return (int) floor($feitos * 100 / count($obrigatorios));
    }

    /** @return list<array{chave: string, titulo: string, descricao: string, url: string, botao: string, feito: bool, opcional: bool}> */
    public static function passosDaIgrejaAtiva(): array
    {
        $ativa = IgrejaContexto::ativaId();
        $igreja = $ativa === null || $ativa === IgrejaContexto::TODAS
            ? IgrejaContexto::semFiltro(fn () => IgrejaQuery::create()->orderById()->findOne())
            : IgrejaContexto::semFiltro(fn () => IgrejaQuery::create()->findPk($ativa));

        return self::montar([
            'igrejaId'    => (int) $igreja?->getId(),
            'cidade'      => (string) $igreja?->getCidade(),
            'logo'        => ChurchLogoService::hasCustomLogo(),
            'igrejas'     => IgrejaContexto::semFiltro(fn () => IgrejaQuery::create()->count()),
            'usuarios'    => UserQuery::create()->count(),
            'ministerios' => VolunteerMinistryQuery::create()->count(),
            'pessoas'     => PersonQuery::create()->count(),
        ]);
    }
}
