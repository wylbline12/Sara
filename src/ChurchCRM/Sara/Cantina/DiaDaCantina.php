<?php

namespace ChurchCRM\Sara\Cantina;

use ChurchCRM\model\ChurchCRM\CantinaDia;
use ChurchCRM\model\ChurchCRM\CantinaDiaItem;
use ChurchCRM\model\ChurchCRM\CantinaDiaItemQuery;
use ChurchCRM\model\ChurchCRM\CantinaDiaQuery;
use ChurchCRM\model\ChurchCRM\CantinaEquipeQuery;
use ChurchCRM\model\ChurchCRM\CantinaProdutoQuery;
use Propel\Runtime\Propel;

/** Abertura e fechamento do dia de venda: equipe, caixa e cardápio do dia. */
class DiaDaCantina
{
    /** 1 = segunda ... 7 = domingo. */
    public static function diaDaSemana(\DateTimeInterface $data): int
    {
        return (int) $data->format('N');
    }

    /** O dia aberto agora, se houver; só um fica aberto por vez em cada igreja. */
    public static function aberto(int $igrejaId): ?CantinaDia
    {
        return CantinaDiaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByFechadoEm(null, \Propel\Runtime\ActiveQuery\Criteria::ISNULL)
            ->orderByAbertoEm('DESC')
            ->findOne();
    }

    /** Nome da equipe cadastrada para o dia da semana da data, ou ''. */
    public static function equipeSugerida(\DateTimeInterface $data): string
    {
        $linha = CantinaEquipeQuery::create()->filterByDia(self::diaDaSemana($data))->orderById()->findOne();

        return $linha !== null ? $linha->getEquipe() : '';
    }

    /** @return list<CantinaDia> os últimos dias já fechados */
    public static function ultimos(int $igrejaId, int $limite = 10): array
    {
        return iterator_to_array(CantinaDiaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByFechadoEm(null, \Propel\Runtime\ActiveQuery\Criteria::ISNOTNULL)
            ->orderByAbertoEm('DESC')
            ->limit($limite)
            ->find(), false);
    }

    /** @return list<int> ids dos produtos do cardápio do dia */
    public static function cardapio(CantinaDia $dia): array
    {
        return array_map('intval', CantinaDiaItemQuery::create()->filterByDiaId($dia->getId())->select(['ProdutoId'])->find()->toArray());
    }

    /**
     * @param array<string, mixed> $dados equipe, caixa e produtos[]
     *
     * @throws \InvalidArgumentException
     */
    public static function abrir(int $igrejaId, int $usuarioId, array $dados, \DateTimeImmutable $agora): CantinaDia
    {
        if (self::aberto($igrejaId) !== null) {
            throw new \InvalidArgumentException(gettext('Já existe um dia de cantina aberto. Feche-o antes de abrir outro.'));
        }
        $equipe = trim((string) ($dados['equipe'] ?? ''));
        if ($equipe === '') {
            throw new \InvalidArgumentException(gettext('Informe a equipe responsável pelo dia.'));
        }
        $caixa = CantinaService::preco((string) (($dados['caixa'] ?? '') === '' ? '0' : $dados['caixa']));
        if ($caixa === null) {
            throw new \InvalidArgumentException(gettext('Informe um valor válido para o caixa inicial, por exemplo 50,00.'));
        }
        $escolhidos = array_values(array_unique(array_map('intval', (array) ($dados['produtos'] ?? []))));
        $validos = array_map('intval', CantinaProdutoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByAtivo(true)
            ->filterById($escolhidos === [] ? [0] : $escolhidos)
            ->select(['Id'])
            ->find()
            ->toArray());
        if ($validos === []) {
            throw new \InvalidArgumentException(gettext('Escolha ao menos um produto para o cardápio do dia.'));
        }

        $dia = (new CantinaDia())
            ->setIgrejaId($igrejaId)
            ->setData($agora->format('Y-m-d'))
            ->setEquipe(mb_substr($equipe, 0, 80))
            ->setCaixaInicial($caixa)
            ->setAbertoEm($agora)
            ->setAbertoPor($usuarioId > 0 ? $usuarioId : null);

        Propel::getWriteConnection('default')->transaction(function () use ($dia, $validos): void {
            $dia->save();
            foreach ($validos as $produtoId) {
                (new CantinaDiaItem())->setDiaId($dia->getId())->setProdutoId($produtoId)->save();
            }
        });

        return $dia;
    }

    /** @throws \InvalidArgumentException */
    public static function fechar(int $igrejaId, int $diaId, string $caixaContado, \DateTimeImmutable $agora): CantinaDia
    {
        $dia = CantinaDiaQuery::create()->findPk($diaId);
        if ($dia === null || (int) $dia->getIgrejaId() !== $igrejaId || $dia->getFechadoEm() !== null) {
            throw new \InvalidArgumentException(gettext('Dia de cantina não encontrado ou já fechado.'));
        }
        $contado = CantinaService::preco($caixaContado === '' ? '0' : $caixaContado);
        if ($contado === null) {
            throw new \InvalidArgumentException(gettext('Informe o dinheiro contado no caixa, por exemplo 120,00.'));
        }
        $dia->setFechadoEm($agora)->setCaixaContado($contado)->save();

        return $dia;
    }
}
