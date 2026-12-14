<?php

namespace ChurchCRM\Sara\Acesso;

use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\model\ChurchCRM\UserQuery;
use ChurchCRM\model\ChurchCRM\UsuarioIgreja;
use ChurchCRM\model\ChurchCRM\UsuarioIgrejaQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Service\UserService;

/** Tela do Pastor: usuários da própria igreja, com papéis dentro do que ele mesmo pode dar. */
class AcessosDaIgreja
{
    /**
     * O operador só altera quem acessa apenas igrejas que ele também acessa, nunca um
     * administrador do sistema e nunca a si mesmo.
     *
     * @param list<int> $igrejasDoAlvo
     * @param list<int> $igrejasDoOperador
     */
    public static function podeAlterar(array $igrejasDoAlvo, array $igrejasDoOperador, bool $alvoAdmin, bool $mesmaPessoa): bool
    {
        return !$alvoAdmin
            && !$mesmaPessoa
            && array_diff($igrejasDoAlvo, $igrejasDoOperador) === [];
    }

    /** @return list<int> */
    public static function igrejasDoUsuario(int $usuarioId): array
    {
        return array_map('intval', UsuarioIgrejaQuery::create()
            ->filterByUsuarioId($usuarioId)
            ->select(['IgrejaId'])
            ->find()
            ->toArray());
    }

    /**
     * Igreja em que o Pastor está trabalhando. Exige uma igreja escolhida e a permissão de gerir usuários.
     */
    public static function igrejaDoOperador(User $operador): int
    {
        if (!AcessoService::podeGerirUsuarios($operador)) {
            throw new \RuntimeException(gettext('Você não tem permissão para gerir usuários.'));
        }
        $ativa = IgrejaContexto::ativaId();
        if ($ativa === null || $ativa === IgrejaContexto::TODAS) {
            throw new \RuntimeException(gettext('Escolha uma igreja no seletor do topo.'));
        }

        return $ativa;
    }

    /** @return list<array{id: int, nome: string, login: string, papeis: list<string>, editavel: bool}> */
    public static function usuarios(User $operador, int $igrejaId): array
    {
        $meusIds = array_map('intval', IgrejaContexto::idsAcessiveis() ?? []);
        $lista = [];
        foreach (self::igrejaIds($igrejaId) as $usuarioId) {
            $usuario = UserQuery::create()->findPk($usuarioId);
            if ($usuario === null) {
                continue;
            }
            $pessoa = $usuario->getPerson();
            $lista[] = [
                'id'       => $usuarioId,
                'nome'     => $pessoa !== null ? $pessoa->getFullName() : $usuario->getUserName(),
                'login'    => (string) $usuario->getUserName(),
                'papeis'   => AcessoService::papeisDe($usuarioId),
                'editavel' => self::podeAlterar(self::igrejasDoUsuario($usuarioId), $meusIds, $usuario->isAdmin(), $usuarioId === (int) $operador->getId()),
            ];
        }
        usort($lista, static fn (array $a, array $b): int => strcasecmp($a['nome'], $b['nome']));

        return $lista;
    }

    /**
     * Pessoas da igreja ativa que ainda não têm usuário.
     *
     * @return list<array{id: int, nome: string}>
     */
    public static function pessoasSemUsuario(): array
    {
        $comUsuario = array_map('intval', UserQuery::create()->select(['PersonId'])->find()->toArray());
        $query = PersonQuery::create()->orderByLastName()->limit(500);
        if ($comUsuario !== []) {
            $query->filterById($comUsuario, \Propel\Runtime\ActiveQuery\Criteria::NOT_IN);
        }
        $lista = [];
        foreach ($query->find() as $pessoa) {
            $lista[] = ['id' => (int) $pessoa->getId(), 'nome' => $pessoa->getFullName()];
        }

        return $lista;
    }

    /**
     * Cria o usuário de uma pessoa da igreja, com os papéis escolhidos e uma senha provisória.
     *
     * @param list<string> $papeis
     *
     * @return array{usuario: User, senha: string}
     */
    public static function criar(User $operador, int $pessoaId, string $login, array $papeis): array
    {
        $igrejaId = self::igrejaDoOperador($operador);
        if (!$operador->isAdmin() && !Papeis::podeAtribuir(AcessoService::permissoesDe($operador), $papeis)) {
            throw new \RuntimeException(gettext('Você não pode atribuir um dos papéis escolhidos.'));
        }
        // A consulta já filtra pela igreja ativa: pessoa de outra igreja não é encontrada.
        if (PersonQuery::create()->findPk($pessoaId) === null) {
            throw new \RuntimeException(gettext('A pessoa escolhida não foi encontrada nesta igreja.'));
        }

        $semPermissoes = array_fill_keys(
            ['addRecords', 'editRecords', 'deleteRecords', 'manageGroups', 'finance', 'manageFundraisers', 'manageMinistries', 'manageMyMinistries', 'notes', 'admin', 'addEvent', 'editarSite', 'pesquisas', 'pastoral'],
            false,
        );
        $usuario = (new UserService())->createUser($pessoaId, $semPermissoes, trim($login));
        $senha = User::randomPassword();
        $usuario->updatePassword($senha);
        $usuario->setNeedPasswordChange(true);
        $usuario->save();
        (new UsuarioIgreja())->setUsuarioId($usuario->getId())->setIgrejaId($igrejaId)->save();
        IgrejaContexto::limparCache();
        AcessoService::definir($usuario, $papeis, $operador);

        return ['usuario' => $usuario, 'senha' => $senha];
    }

    /** @param list<string> $papeis */
    public static function mudarPapeis(User $operador, int $usuarioId, array $papeis): void
    {
        self::igrejaDoOperador($operador);
        $alvo = self::alvo($operador, $usuarioId);
        AcessoService::definir($alvo, $papeis, $operador);
    }

    /** Tira o acesso do usuário a esta igreja (a conta continua existindo). */
    public static function revogar(User $operador, int $usuarioId): void
    {
        $igrejaId = self::igrejaDoOperador($operador);
        self::alvo($operador, $usuarioId);
        UsuarioIgrejaQuery::create()->filterByUsuarioId($usuarioId)->filterByIgrejaId($igrejaId)->delete();
        IgrejaContexto::limparCache();
    }

    private static function alvo(User $operador, int $usuarioId): User
    {
        $alvo = UserQuery::create()->findPk($usuarioId);
        $meusIds = array_map('intval', IgrejaContexto::idsAcessiveis() ?? []);
        if ($alvo === null
            || !self::podeAlterar(self::igrejasDoUsuario($usuarioId), $meusIds, $alvo->isAdmin(), $usuarioId === (int) $operador->getId())) {
            throw new \RuntimeException(gettext('Você não pode alterar este usuário.'));
        }

        return $alvo;
    }

    /** @return list<int> */
    private static function igrejaIds(int $igrejaId): array
    {
        return array_map('intval', UsuarioIgrejaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->select(['UsuarioId'])
            ->find()
            ->toArray());
    }
}
