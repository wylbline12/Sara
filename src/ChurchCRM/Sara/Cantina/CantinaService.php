<?php

namespace ChurchCRM\Sara\Cantina;

use ChurchCRM\model\ChurchCRM\CantinaEquipe;
use ChurchCRM\model\ChurchCRM\CantinaEquipeQuery;
use ChurchCRM\model\ChurchCRM\CantinaProduto;
use ChurchCRM\model\ChurchCRM\CantinaProdutoQuery;
use ChurchCRM\model\ChurchCRM\PersonQuery;

/** Cadastro da cantina: produtos à venda e a equipe responsável em cada dia da semana. */
class CantinaService
{
    /** @return array<int, string> 1 = segunda ... 7 = domingo */
    public static function dias(): array
    {
        return [
            1 => gettext('Segunda-feira'),
            2 => gettext('Terça-feira'),
            3 => gettext('Quarta-feira'),
            4 => gettext('Quinta-feira'),
            5 => gettext('Sexta-feira'),
            6 => gettext('Sábado'),
            7 => gettext('Domingo'),
        ];
    }

    /**
     * Preço digitado como "12,50", "R$ 1.250,00" ou "7" vira "12.50", "1250.00", "7.00".
     * Texto inválido, negativo ou acima de 99999999,99 devolve null.
     */
    public static function preco(string $texto): ?string
    {
        $limpo = trim(str_replace(['R$', ' '], '', $texto));
        if ($limpo === '' || preg_match('/^\d{1,3}(\.\d{3})*(,\d{1,2})?$|^\d+(,\d{1,2})?$|^\d+\.\d{1,2}$/', $limpo) !== 1) {
            return null;
        }
        $numero = str_contains($limpo, ',') ? str_replace(['.', ','], ['', '.'], $limpo) : (str_contains($limpo, '.') && preg_match('/^\d{1,3}(\.\d{3})+$/', $limpo) === 1 ? str_replace('.', '', $limpo) : $limpo);
        if ((float) $numero > 99999999.99) {
            return null;
        }

        return number_format((float) $numero, 2, '.', '');
    }

    /** @return list<CantinaProduto> */
    public static function produtos(): array
    {
        return iterator_to_array(CantinaProdutoQuery::create()->orderByCategoria()->orderByNome()->find(), false);
    }

    /** @return list<CantinaEquipe> */
    public static function equipes(): array
    {
        return iterator_to_array(CantinaEquipeQuery::create()->orderByDia()->orderByEquipe()->find(), false);
    }

    /**
     * @param array<string, mixed> $dados
     *
     * @throws \InvalidArgumentException
     */
    public static function salvarProduto(int $igrejaId, ?int $id, array $dados): CantinaProduto
    {
        $nome = trim((string) ($dados['nome'] ?? ''));
        if ($nome === '') {
            throw new \InvalidArgumentException(gettext('Informe o nome do produto.'));
        }
        $preco = self::preco((string) ($dados['preco'] ?? ''));
        if ($preco === null) {
            throw new \InvalidArgumentException(gettext('Informe um preço válido, por exemplo 4,50.'));
        }
        $produto = $id === null ? (new CantinaProduto())->setIgrejaId($igrejaId) : CantinaProdutoQuery::create()->findPk($id);
        if ($produto === null || (int) $produto->getIgrejaId() !== $igrejaId) {
            throw new \InvalidArgumentException(gettext('Produto não encontrado nesta igreja.'));
        }
        $produto->setNome(mb_substr($nome, 0, 80))
            ->setCategoria(mb_substr(trim((string) ($dados['categoria'] ?? '')), 0, 40))
            ->setPreco($preco)
            ->setAtivo(!empty($dados['ativo']))
            ->save();

        return $produto;
    }

    public static function removerProduto(int $igrejaId, int $id): void
    {
        $produto = CantinaProdutoQuery::create()->findPk($id);
        if ($produto !== null && (int) $produto->getIgrejaId() === $igrejaId) {
            $produto->delete();
        }
    }

    /**
     * @param array<string, mixed> $dados
     *
     * @throws \InvalidArgumentException
     */
    public static function salvarEquipe(int $igrejaId, array $dados): CantinaEquipe
    {
        $dia = (int) ($dados['dia'] ?? 0);
        if (!array_key_exists($dia, self::dias())) {
            throw new \InvalidArgumentException(gettext('Escolha o dia da semana.'));
        }
        $equipe = trim((string) ($dados['equipe'] ?? ''));
        if ($equipe === '') {
            throw new \InvalidArgumentException(gettext('Informe o nome da equipe.'));
        }
        $responsavel = (int) ($dados['responsavel'] ?? 0);
        if ($responsavel > 0 && PersonQuery::create()->findPk($responsavel) === null) {
            throw new \InvalidArgumentException(gettext('Escolha um responsável cadastrado nesta igreja.'));
        }

        $linha = (new CantinaEquipe())
            ->setIgrejaId($igrejaId)
            ->setDia($dia)
            ->setEquipe(mb_substr($equipe, 0, 80))
            ->setResponsavelId($responsavel > 0 ? $responsavel : null);
        $linha->save();

        return $linha;
    }

    public static function removerEquipe(int $igrejaId, int $id): void
    {
        $linha = CantinaEquipeQuery::create()->findPk($id);
        if ($linha !== null && (int) $linha->getIgrejaId() === $igrejaId) {
            $linha->delete();
        }
    }
}
