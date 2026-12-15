<?php

namespace ChurchCRM\Sara\Acesso;

use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\model\ChurchCRM\UsuarioPapel;
use ChurchCRM\model\ChurchCRM\UsuarioPapelQuery;
use Propel\Runtime\Propel;

/** Guarda os papéis de cada usuário e aplica a soma das permissões nos campos do usuário. */
class AcessoService
{
    /** Permissão de papel => método que a grava no usuário. */
    private const CAMPOS = [
        'add'              => 'setAddRecords',
        'edit'             => 'setEditRecords',
        'delete'           => 'setDeleteRecords',
        'grupos'           => 'setManageGroups',
        'financas'         => 'setFinance',
        'arrecadacoes'     => 'setManageFundraisers',
        'ministerios'      => 'setManageMinistries',
        'meus_ministerios' => 'setManageMyMinistries',
        'notas'            => 'setNotes',
    ];

    /** @return list<string> */
    public static function papeisDe(int $usuarioId): array
    {
        $papeis = [];
        foreach (UsuarioPapelQuery::create()->filterByUsuarioId($usuarioId)->find() as $linha) {
            $papeis[] = $linha->getPapel();
        }
        sort($papeis);

        return $papeis;
    }

    /**
     * Permissões efetivas de um usuário. O administrador do sistema (Master) tem todas.
     *
     * @return list<string>
     */
    public static function permissoesDe(User $usuario): array
    {
        if ($usuario->isAdmin()) {
            return array_keys(array_merge(...array_map(
                static fn (array $p): array => array_fill_keys($p, true),
                array_values(Papeis::permissoes()),
            )));
        }

        return Papeis::combinar(self::papeisDe((int) $usuario->getId()));
    }

    public static function podeGerirUsuarios(User $usuario): bool
    {
        return $usuario->isAdmin() || in_array(Papeis::GERIR_USUARIOS, self::permissoesDe($usuario), true);
    }

    /** Vê e gere a cantina de todos os dias: Master, Pastor e quem tem o acesso financeiro. */
    public static function podeGerirCantina(User $usuario): bool
    {
        return $usuario->isAdmin() || $usuario->isFinanceEnabled() || in_array(Papeis::FINANCAS, self::permissoesDe($usuario), true);
    }

    public static function podeUsarCantina(User $usuario): bool
    {
        return $usuario->isAdmin() || in_array(Papeis::CANTINA, self::permissoesDe($usuario), true);
    }

    /**
     * Define os papéis do usuário alvo. O operador só pode dar o que já tem; senão lança
     * InvalidArgumentException e nada é gravado.
     *
     * @param list<string> $papeis
     */
    public static function definir(User $alvo, array $papeis, User $operador): void
    {
        $papeis = array_values(array_unique($papeis));
        if (!$operador->isAdmin() && !Papeis::podeAtribuir(self::permissoesDe($operador), $papeis)) {
            throw new \InvalidArgumentException(gettext('Você não pode atribuir um dos papéis escolhidos.'));
        }
        $permissoes = Papeis::combinar($papeis);

        Propel::getWriteConnection(\ChurchCRM\model\ChurchCRM\Map\UsuarioPapelTableMap::DATABASE_NAME)
            ->transaction(function () use ($alvo, $papeis, $permissoes): void {
                UsuarioPapelQuery::create()->filterByUsuarioId($alvo->getId())->delete();
                foreach ($papeis as $papel) {
                    $linha = new UsuarioPapel();
                    $linha->setUsuarioId($alvo->getId());
                    $linha->setPapel($papel);
                    $linha->save();
                }
                foreach (self::CAMPOS as $permissao => $metodo) {
                    $alvo->$metodo(in_array($permissao, $permissoes, true));
                }
                $alvo->save();
            });
    }
}
