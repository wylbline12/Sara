<?php

namespace ChurchCRM\Sara\PrimeirosPassos;

use ChurchCRM\model\ChurchCRM\IgrejaQuery;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\RedeDiscipuladoQuery;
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
     * @param array{cidade: string, logo: bool, rede: int, usuarios: int, ministerios: int, pessoas: int} $dados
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
                'url'       => '/admin/igreja',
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
                'chave'     => 'equipes',
                'titulo'    => gettext('Rede de equipes'),
                'descricao' => gettext('Ligue o pastor aos seus 12 e cada líder aos dele. Cada líder passa a ver só a própria equipe.'),
                'url'       => '/v2/rede',
                'botao'     => gettext('Montar a rede'),
                'feito'     => $dados['rede'] > 0,
                'opcional'  => false,
            ],
            [
                'chave'     => 'usuarios',
                'titulo'    => gettext('Usuários e acessos'),
                'descricao' => gettext('Crie os usuários da equipe e escolha os papéis de cada um.'),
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
        $igreja = IgrejaContexto::semFiltro(fn () => IgrejaQuery::create()->findPk(IgrejaContexto::id()));

        return self::montar([
            'cidade'      => (string) $igreja?->getCidade(),
            'logo'        => ChurchLogoService::hasCustomLogo(),
            'rede'        => RedeDiscipuladoQuery::create()->count(),
            'usuarios'    => UserQuery::create()->count(),
            'ministerios' => VolunteerMinistryQuery::create()->count(),
            'pessoas'     => PersonQuery::create()->count(),
        ]);
    }
}
