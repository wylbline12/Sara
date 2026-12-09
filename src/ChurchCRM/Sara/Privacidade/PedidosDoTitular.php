<?php

namespace ChurchCRM\Sara\Privacidade;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\PedidoTitular;
use ChurchCRM\model\ChurchCRM\PedidoTitularQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\Sara\Aplicativo\NotificacoesPush;
use ChurchCRM\Sara\Pessoa\DadosPessoaisService;
use ChurchCRM\Utils\LoggerUtils;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Pedidos da pessoa sobre os próprios dados (LGPD, art. 18): feitos pelo portal ou registrados pela
 * secretaria, respondidos pelo encarregado dentro do prazo.
 */
final class PedidosDoTitular
{
    public const PORTAL = 'portal';
    public const PAINEL = 'painel';

    /** Pedidos em aberto da mesma pessoa, para o portal não virar fila de repetidos. */
    public const MAXIMO_EM_ABERTO = 5;

    public static function podeAtender(User $usuario): bool
    {
        return $usuario->isAdmin();
    }

    /**
     * @return array{pedido: ?PedidoTitular, erros: array<string, string>}
     */
    public function registrar(Person $pessoa, array $dados, string $origem): array
    {
        $tipo = (string) ($dados['tipo'] ?? '');
        $detalhe = mb_substr(trim((string) ($dados['detalhe'] ?? '')), 0, 1000);
        $erros = [];
        if (!isset(DireitosDoTitular::tipos()[$tipo])) {
            $erros['tipo'] = gettext('Escolha o que você quer pedir.');
        }
        if ($tipo === DireitosDoTitular::CORRECAO && $detalhe === '') {
            $erros['detalhe'] = gettext('Diga qual dado está errado e como fica certo.');
        }
        if ($origem === self::PORTAL && $this->emAberto((int) $pessoa->getId()) >= self::MAXIMO_EM_ABERTO) {
            $erros['tipo'] = gettext('Você já tem pedidos em aberto. Espere a resposta antes de fazer outro.');
        }
        if ($erros !== []) {
            return ['pedido' => null, 'erros' => $erros];
        }

        $agora = new \DateTimeImmutable();
        $pedido = (new PedidoTitular())
            ->setIgrejaId((int) $pessoa->getIgrejaId())
            ->setPessoaId((int) $pessoa->getId())
            ->setTipo($tipo)
            ->setDetalhe($detalhe)
            ->setOrigem($origem === self::PAINEL ? self::PAINEL : self::PORTAL)
            ->setCriadoEm($agora)
            ->setPrazo(DireitosDoTitular::prazo($agora));
        $pedido->save();

        return ['pedido' => $pedido, 'erros' => []];
    }

    /**
     * A pessoa retira a autorização pelo portal: vale na hora e fica registrada como pedido atendido,
     * para o encarregado ver e interromper o que dependia dela.
     */
    public function revogarConsentimento(Person $pessoa): PedidoTitular
    {
        DadosPessoaisService::registrarConsentimento($pessoa, false, '');
        $pessoa->save();
        $agora = new \DateTimeImmutable();
        $pedido = (new PedidoTitular())
            ->setIgrejaId((int) $pessoa->getIgrejaId())
            ->setPessoaId((int) $pessoa->getId())
            ->setTipo(DireitosDoTitular::REVOGACAO)
            ->setOrigem(self::PORTAL)
            ->setCriadoEm($agora)
            ->setPrazo(DireitosDoTitular::prazo($agora))
            ->setStatus(DireitosDoTitular::ATENDIDO)
            ->setResposta(gettext('Autorização retirada pelo portal. O registro do consentimento foi apagado.'))
            ->setAtendidoEm($agora);
        $pedido->save();

        return $pedido;
    }

    public function emAberto(int $pessoaId): int
    {
        return PedidoTitularQuery::create()->filterByPessoaId($pessoaId)->filterByStatus(DireitosDoTitular::ABERTO)->count();
    }

    /** @return PedidoTitular[] */
    public function daPessoa(int $pessoaId): array
    {
        return iterator_to_array(PedidoTitularQuery::create()->filterByPessoaId($pessoaId)->orderByCriadoEm(Criteria::DESC)->limit(50)->find());
    }

    /**
     * @param int[]|null $igrejas null = todas
     *
     * @return list<array{pedido: PedidoTitular, pessoa: ?Person}>
     */
    public function fila(?array $igrejas, bool $abertos): array
    {
        $consulta = PedidoTitularQuery::create();
        if ($igrejas !== null) {
            $consulta->filterByIgrejaId($igrejas, Criteria::IN);
        }
        if ($abertos) {
            $consulta->filterByStatus(DireitosDoTitular::ABERTO)->orderByPrazo()->orderById();
        } else {
            $consulta->filterByStatus(DireitosDoTitular::ABERTO, Criteria::NOT_EQUAL)->orderByAtendidoEm(Criteria::DESC)->limit(100);
        }
        $pedidos = iterator_to_array($consulta->find());
        $pessoas = [];
        $ids = array_unique(array_map(static fn (PedidoTitular $p): int => (int) $p->getPessoaId(), $pedidos));
        if ($ids !== []) {
            foreach (PersonQuery::create()->filterById($ids, Criteria::IN)->find() as $pessoa) {
                $pessoas[(int) $pessoa->getId()] = $pessoa;
            }
        }

        return array_map(static fn (PedidoTitular $p): array => ['pedido' => $p, 'pessoa' => $pessoas[(int) $p->getPessoaId()] ?? null], $pedidos);
    }

    /** @param int[]|null $igrejas */
    public function pedido(int $id, ?array $igrejas): ?PedidoTitular
    {
        $pedido = PedidoTitularQuery::create()->findPk($id);
        if ($pedido === null || ($igrejas !== null && !in_array((int) $pedido->getIgrejaId(), $igrejas, true))) {
            return null;
        }

        return $pedido;
    }

    /** @return array<string, string> erros; vazio quando respondeu */
    public function responder(PedidoTitular $pedido, string $status, string $resposta, User $por): array
    {
        $resposta = mb_substr(trim($resposta), 0, 1000);
        if (!in_array($status, [DireitosDoTitular::ATENDIDO, DireitosDoTitular::RECUSADO], true)) {
            return ['status' => gettext('Escolha se o pedido foi atendido ou recusado.')];
        }
        if ($status === DireitosDoTitular::RECUSADO && $resposta === '') {
            return ['resposta' => gettext('Ao recusar, explique o motivo para a pessoa (art. 18, § 4º).')];
        }
        $pedido->setStatus($status)->setResposta($resposta)->setAtendidoEm(new \DateTimeImmutable())->setAtendidoPor((int) $por->getId())->save();
        $this->avisar($pedido);

        return [];
    }

    public function reabrir(PedidoTitular $pedido): void
    {
        $pedido->setStatus(DireitosDoTitular::ABERTO)->setAtendidoEm(null)->setAtendidoPor(null)->save();
    }

    private function avisar(PedidoTitular $pedido): void
    {
        try {
            $titulo = $pedido->getStatus() === DireitosDoTitular::ATENDIDO ? gettext('Seu pedido sobre seus dados foi atendido') : gettext('Resposta ao seu pedido sobre seus dados');
            (new NotificacoesPush())->enviar(
                (int) $pedido->getPessoaId(),
                $titulo,
                DireitosDoTitular::tipos()[(string) $pedido->getTipo()] ?? '',
                SystemURLs::getURL() . '/portal/meus-dados',
                'titular-' . (int) $pedido->getId()
            );
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->warning('Aviso do pedido do titular não enviado: ' . $erro->getMessage());
        }
    }
}
