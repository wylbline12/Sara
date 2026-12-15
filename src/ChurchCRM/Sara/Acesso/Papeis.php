<?php

namespace ChurchCRM\Sara\Acesso;

/**
 * Papéis prontos do SARA. Um papel é um pacote de permissões; uma pessoa pode ter qualquer
 * combinação de papéis e as permissões se somam. Quem atribui papéis só concede o que ele mesmo tem.
 */
class Papeis
{
    /** Permissão do módulo da cantina: produtos, equipes, vendas e fiado. */
    public const CANTINA = 'cantina';
    public const FINANCAS = 'financas';

    /** Permissão nova: criar e editar usuários da própria igreja. */
    public const GERIR_USUARIOS = 'gerir_usuarios';

    /** @return array<string, list<string>> papel => permissões */
    public static function permissoes(): array
    {
        return [
            'pastor'            => ['add', 'edit', 'delete', 'grupos', 'financas', 'arrecadacoes', 'ministerios', 'meus_ministerios', 'notas', self::CANTINA, self::GERIR_USUARIOS],
            'secretaria'        => ['add', 'edit', 'grupos', 'notas'],
            'tesouraria'        => ['financas', 'arrecadacoes'],
            'lider_ministerio'  => ['meus_ministerios'],
            'lider_equipe'      => ['meus_ministerios'],
            'lider_celula'      => [],
            'cantina'           => [self::CANTINA],
        ];
    }

    /** @return array<string, string> papel => rótulo */
    public static function rotulos(): array
    {
        return [
            'pastor'           => gettext('Pastor'),
            'secretaria'       => gettext('Secretaria'),
            'tesouraria'       => gettext('Tesouraria'),
            'lider_ministerio' => gettext('Líder de ministério'),
            'lider_equipe'     => gettext('Líder de equipe'),
            'lider_celula'     => gettext('Líder de célula'),
            'cantina'          => gettext('Equipe da cantina'),
        ];
    }

    /**
     * Soma das permissões de qualquer combinação de papéis. Papel desconhecido é ignorado.
     *
     * @param list<string> $papeis
     *
     * @return list<string>
     */
    public static function combinar(array $papeis): array
    {
        $todas = self::permissoes();
        $soma = [];
        foreach ($papeis as $papel) {
            foreach ($todas[$papel] ?? [] as $permissao) {
                $soma[$permissao] = true;
            }
        }
        $lista = array_keys($soma);
        sort($lista);

        return $lista;
    }

    /**
     * Papéis que o operador pode dar: aqueles cujas permissões ele já tem por inteiro.
     *
     * @param list<string> $permissoesDoOperador
     *
     * @return list<string>
     */
    public static function atribuiveis(array $permissoesDoOperador): array
    {
        $atribuiveis = [];
        foreach (self::permissoes() as $papel => $permissoes) {
            if (array_diff($permissoes, $permissoesDoOperador) === []) {
                $atribuiveis[] = $papel;
            }
        }

        return $atribuiveis;
    }

    /**
     * @param list<string> $permissoesDoOperador
     * @param list<string> $papeisPedidos
     */
    public static function podeAtribuir(array $permissoesDoOperador, array $papeisPedidos): bool
    {
        $conhecidos = array_keys(self::permissoes());
        if (array_diff($papeisPedidos, $conhecidos) !== []) {
            return false;
        }

        return array_diff($papeisPedidos, self::atribuiveis($permissoesDoOperador)) === [];
    }
}
