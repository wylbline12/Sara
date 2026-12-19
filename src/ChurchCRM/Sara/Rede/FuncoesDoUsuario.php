<?php

namespace ChurchCRM\Sara\Rede;

use ChurchCRM\model\ChurchCRM\CelulaQuery;
use ChurchCRM\model\ChurchCRM\EventQuery;
use ChurchCRM\model\ChurchCRM\GroupQuery;
use ChurchCRM\model\ChurchCRM\MembroDaCelulaQuery;
use ChurchCRM\model\ChurchCRM\Person2group2roleP2g2rQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\model\ChurchCRM\VolunteerPositionQuery;
use ChurchCRM\model\ChurchCRM\VolunteerQualificationQuery;
use ChurchCRM\model\ChurchCRM\VolunteerTeamQuery;
use ChurchCRM\Volunteer\Service\VolunteerAuthorizationService;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * O que pertence às outras funções de um líder, além do ramo de discipulado: os ministérios que ele
 * coordena e as equipes de escala que lidera (grupos, pessoas, eventos e escalas) e as células que
 * lidera (os membros). Quem tem a função vê tudo o que está ligado a ela.
 */
final class FuncoesDoUsuario
{
    /**
     * @param list<int> $ministerios
     * @param list<int> $equipes     equipes de escala (as lideradas e as dos ministérios coordenados)
     * @param list<int> $grupos
     * @param list<int> $pessoas
     * @param list<int> $eventos
     */
    public function __construct(
        public readonly array $ministerios = [],
        public readonly array $equipes = [],
        public readonly array $grupos = [],
        public readonly array $pessoas = [],
        public readonly array $eventos = [],
    ) {
    }

    public static function de(User $usuario): self
    {
        $autorizacao = new VolunteerAuthorizationService();
        $ministerios = self::inteiros($autorizacao->getManagedMinistryIds($usuario));
        $equipes = self::inteiros($autorizacao->getManagedTeamIds($usuario));

        $grupos = [];
        $eventos = [];
        if ($ministerios !== []) {
            foreach (GroupQuery::create()->filterByMinistryId($ministerios, Criteria::IN)->find() as $grupo) {
                $grupos[] = (int) $grupo->getId();
            }
            $eventos = self::inteiros(EventQuery::create()->filterByMinistryId($ministerios, Criteria::IN)->select(['Id'])->find()->toArray());
        }

        $pessoas = [];
        if ($equipes !== []) {
            foreach (VolunteerTeamQuery::create()->filterById($equipes, Criteria::IN)->filterByClassGroupId(null, Criteria::ISNOTNULL)->find() as $equipe) {
                $grupos[] = (int) $equipe->getClassGroupId();
            }
            $posicoes = self::inteiros(VolunteerPositionQuery::create()->filterByTeamId($equipes, Criteria::IN)->select(['Id'])->find()->toArray());
            if ($posicoes !== []) {
                $pessoas = self::inteiros(VolunteerQualificationQuery::create()
                    ->filterByPositionId($posicoes, Criteria::IN)
                    ->filterByActive(true)
                    ->select(['PersonId'])
                    ->find()
                    ->toArray());
            }
        }

        $grupos = array_values(array_unique($grupos));
        if ($grupos !== []) {
            $pessoas = array_merge($pessoas, self::inteiros(Person2group2roleP2g2rQuery::create()->filterByGroupId($grupos, Criteria::IN)->select(['PersonId'])->find()->toArray()));
        }

        $celulas = self::inteiros(CelulaQuery::create()->filterByLiderId((int) $usuario->getPersonId())->select(['Id'])->find()->toArray());
        if ($celulas !== []) {
            $pessoas = array_merge($pessoas, self::inteiros(MembroDaCelulaQuery::create()->filterByCelulaId($celulas, Criteria::IN)->select(['PessoaId'])->find()->toArray()));
        }

        return new self($ministerios, $equipes, $grupos, array_values(array_unique($pessoas)), $eventos);
    }

    /**
     * @param array<mixed> $valores
     *
     * @return list<int>
     */
    private static function inteiros(array $valores): array
    {
        return array_values(array_unique(array_map('intval', $valores)));
    }
}
