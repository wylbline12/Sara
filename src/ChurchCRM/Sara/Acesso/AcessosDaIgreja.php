<?php

namespace ChurchCRM\Sara\Acesso;

use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\model\ChurchCRM\UserConfigQuery;
use ChurchCRM\model\ChurchCRM\UserQuery;
use ChurchCRM\Service\UserService;

/** Tela do Pastor: usuários do sistema, com papéis dentro do que ele mesmo pode dar. */
class AcessosDaIgreja
{
    /** O operador nunca altera um administrador do sistema (Master) nem a si mesmo. */
    public static function podeAlterar(bool $alvoAdmin, bool $mesmaPessoa): bool
    {
        return !$alvoAdmin && !$mesmaPessoa;
    }

    public static function exigirGestor(User $operador): void
    {
        if (!AcessoService::podeGerirUsuarios($operador)) {
            throw new \RuntimeException(gettext('Você não tem permissão para gerir usuários.'));
        }
    }

    /** @return list<array{id: int, nome: string, login: string, papeis: list<string>, editavel: bool}> */
    public static function usuarios(User $operador): array
    {
        self::exigirGestor($operador);
        $lista = [];
        foreach (UserQuery::create()->find() as $usuario) {
            $usuarioId = (int) $usuario->getId();
            $pessoa = $usuario->getPerson();
            $lista[] = [
                'id'       => $usuarioId,
                'nome'     => $pessoa !== null ? $pessoa->getFullName() : $usuario->getUserName(),
                'login'    => (string) $usuario->getUserName(),
                'papeis'   => AcessoService::papeisDe($usuarioId),
                'editavel' => self::podeAlterar($usuario->isAdmin(), $usuarioId === (int) $operador->getId()),
            ];
        }
        usort($lista, static fn (array $a, array $b): int => strcasecmp($a['nome'], $b['nome']));

        return $lista;
    }

    /**
     * Pessoas que ainda não têm usuário.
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
     * Cria o usuário de uma pessoa, com os papéis escolhidos e uma senha provisória:
     * a digitada pelo operador ou, sem ela, uma sorteada. A mesma senha vai no email
     * e volta para a tela, porque o email pode não chegar.
     *
     * @param list<string> $papeis
     *
     * @return array{usuario: User, senha: string, email: string} email é uma das constantes UserService::EMAIL_*
     */
    public static function criar(User $operador, int $pessoaId, string $login, array $papeis, ?string $senha = null): array
    {
        self::exigirGestor($operador);
        if (!$operador->isAdmin() && !Papeis::podeAtribuir(AcessoService::permissoesDe($operador), $papeis)) {
            throw new \RuntimeException(gettext('Você não pode atribuir um dos papéis escolhidos.'));
        }
        if (PersonQuery::create()->findPk($pessoaId) === null) {
            throw new \RuntimeException(gettext('A pessoa escolhida não foi encontrada.'));
        }

        $semPermissoes = array_fill_keys(
            ['addRecords', 'editRecords', 'deleteRecords', 'manageGroups', 'finance', 'manageFundraisers', 'manageMinistries', 'manageMyMinistries', 'notes', 'admin', 'addEvent', 'editarSite', 'pesquisas', 'pastoral'],
            false,
        );
        $criado = (new UserService())->createUser($pessoaId, $semPermissoes, trim($login), $senha);
        AcessoService::definir($criado['user'], $papeis, $operador);

        return ['usuario' => $criado['user'], 'senha' => $criado['password'], 'email' => $criado['email']];
    }

    /** @param list<string> $papeis */
    public static function mudarPapeis(User $operador, int $usuarioId, array $papeis): void
    {
        self::exigirGestor($operador);
        $alvo = self::alvo($operador, $usuarioId);
        AcessoService::definir($alvo, $papeis, $operador);
    }

    /** Tira o acesso ao sistema: a conta de usuário é apagada; o cadastro da pessoa continua. */
    public static function revogar(User $operador, int $usuarioId): void
    {
        self::exigirGestor($operador);
        $alvo = self::alvo($operador, $usuarioId);
        UserConfigQuery::create()->filterByPeronId($usuarioId)->delete();
        $alvo->delete();
    }

    private static function alvo(User $operador, int $usuarioId): User
    {
        $alvo = UserQuery::create()->findPk($usuarioId);
        if ($alvo === null || !self::podeAlterar($alvo->isAdmin(), $usuarioId === (int) $operador->getId())) {
            throw new \RuntimeException(gettext('Você não pode alterar este usuário.'));
        }

        return $alvo;
    }
}
