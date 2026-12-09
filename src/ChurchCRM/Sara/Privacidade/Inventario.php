<?php

namespace ChurchCRM\Sara\Privacidade;

use ChurchCRM\model\ChurchCRM\TratamentoDeDados;
use ChurchCRM\model\ChurchCRM\TratamentoDeDadosQuery;

/**
 * O inventário do que a rede faz com os dados pessoais e com qual base legal (LGPD, art. 37).
 * Vale para a rede toda, como a política de privacidade que o mostra.
 */
final class Inventario
{
    /**
     * As linhas gravadas ou, se a rede ainda não escreveu nenhuma, o modelo.
     *
     * @return list<array{id: ?int, finalidade: string, dados: string, base: string, sensivel: bool, retencao: string}>
     */
    public function linhas(): array
    {
        $gravadas = TratamentoDeDadosQuery::create()->orderByOrdem()->orderById()->find();
        if ($gravadas->count() === 0) {
            return array_map(static fn (array $l): array => ['id' => null] + $l, BaseLegal::modelo());
        }
        $linhas = [];
        foreach ($gravadas as $t) {
            $linhas[] = [
                'id' => (int) $t->getId(),
                'finalidade' => (string) $t->getFinalidade(),
                'dados' => (string) $t->getDados(),
                'base' => (string) $t->getBaseLegal(),
                'sensivel' => (bool) $t->getSensivel(),
                'retencao' => (string) $t->getRetencao(),
            ];
        }

        return $linhas;
    }

    public function personalizado(): bool
    {
        return TratamentoDeDadosQuery::create()->count() > 0;
    }

    /** Grava o modelo para a rede poder editar linha por linha. */
    public function adotarModelo(): void
    {
        if ($this->personalizado()) {
            return;
        }
        foreach (BaseLegal::modelo() as $ordem => $linha) {
            $this->gravar(new TratamentoDeDados(), $linha, $ordem);
        }
    }

    /** @return array<string, string> erros por campo; vazio quando gravou */
    public function salvar(?int $id, array $dados): array
    {
        $this->adotarModelo();
        ['valores' => $valores, 'erros' => $erros] = BaseLegal::validar($dados);
        if ($erros !== []) {
            return $erros;
        }
        if ($id === null) {
            $ordem = (int) TratamentoDeDadosQuery::create()->withColumn('MAX(tdd_Ordem)', 'maior')->select(['maior'])->findOne();
            $this->gravar(new TratamentoDeDados(), $valores, $ordem + 1);

            return [];
        }
        $linha = TratamentoDeDadosQuery::create()->findPk($id);
        if ($linha === null) {
            return ['finalidade' => gettext('Essa linha não existe mais.')];
        }
        $this->gravar($linha, $valores, (int) $linha->getOrdem());

        return [];
    }

    public function excluir(int $id): void
    {
        TratamentoDeDadosQuery::create()->filterById($id)->delete();
    }

    /** @param array{finalidade: string, dados: string, base: string, sensivel: bool, retencao: string} $valores */
    private function gravar(TratamentoDeDados $linha, array $valores, int $ordem): void
    {
        $linha->setFinalidade($valores['finalidade'])
            ->setDados($valores['dados'])
            ->setBaseLegal($valores['base'])
            ->setSensivel($valores['sensivel'])
            ->setRetencao($valores['retencao'])
            ->setOrdem($ordem)
            ->save();
    }
}
