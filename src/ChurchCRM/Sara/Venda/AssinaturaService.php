<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Venda;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\model\ChurchCRM\Assinatura;
use ChurchCRM\model\ChurchCRM\AssinaturaQuery;
use ChurchCRM\Sara\Brasil\Telefone;
use ChurchCRM\Sara\Contribuicao\FalhaNoPagamento;
use ChurchCRM\Sara\Contribuicao\MercadoPago;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Utils\LoggerUtils;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Mensalidade de cada cliente pelo Mercado Pago (assinatura recorrente). O aviso do Mercado Pago
 * só faz o sistema consultar a assinatura e o pagamento: nada é dado como pago pelo corpo do aviso.
 */
final class AssinaturaService
{
    public const API = 'https://api.mercadopago.com';
    /** A licença emitida vale alguns dias além do que está pago, para um atraso do aviso não cortar o cliente. */
    public const MARGEM_EM_DIAS = 5;
    /** Quantos dias antes do vencimento a licença aparece como "vencendo". */
    public const AVISO_EM_DIAS = 15;
    public const BLOQUEADA = 'bloqueada';
    public const MANUAL = 'manual';
    /** Filtros da lista de clientes, na ordem das abas. */
    public const GRUPOS = ['ativa', 'vencendo', 'expirada', 'suspensa', 'pendente'];

    private readonly ClientInterface $http;

    public function __construct(?ClientInterface $http = null)
    {
        $this->http = $http ?? new Client(['timeout' => 15, 'connect_timeout' => 5]);
    }

    public static function situacaoDoMercadoPago(string $status): string
    {
        return match ($status) {
            'authorized' => 'ativa',
            'paused' => 'suspensa',
            'cancelled' => 'cancelada',
            default => 'pendente',
        };
    }

    /** Pagamento feito em $dataDoPagamento cobre um mês; nunca diminui o que já estava pago. */
    public static function novaDataPaga(?string $pagaAte, string $dataDoPagamento): string
    {
        $base = new \DateTimeImmutable($dataDoPagamento);
        $dia = (int) $base->format('j');
        $proximo = $base->modify('first day of next month');
        $novo = $proximo->setDate((int) $proximo->format('Y'), (int) $proximo->format('n'), min($dia, (int) $proximo->format('t')));
        $atual = $pagaAte !== null && $pagaAte !== '' ? new \DateTimeImmutable($pagaAte) : null;

        return ($atual !== null && $atual > $novo ? $atual : $novo)->format('Y-m-d');
    }

    /**
     * Prazo da licença de um cliente: bloqueada, sem-pagamento, vencida, vencendo ou em-dia.
     */
    public static function prazo(string $situacao, ?string $pagaAte, string $hoje): string
    {
        if ($situacao === self::BLOQUEADA) {
            return self::BLOQUEADA;
        }
        if ($pagaAte === null || $pagaAte === '') {
            return 'sem-pagamento';
        }
        if ($pagaAte < $hoje) {
            return 'vencida';
        }
        $limite = (new \DateTimeImmutable($hoje))->modify('+' . self::AVISO_EM_DIAS . ' days')->format('Y-m-d');

        return $pagaAte <= $limite ? 'vencendo' : 'em-dia';
    }

    /**
     * Onde o cliente cai nos filtros da lista: ativa, vencendo, expirada, suspensa ou pendente.
     * Suspensa vale para bloqueio do vendedor e para assinatura pausada ou cancelada no Mercado Pago.
     */
    public static function grupo(string $situacao, string $prazo): string
    {
        if (in_array($situacao, [self::BLOQUEADA, 'suspensa', 'cancelada'], true)) {
            return 'suspensa';
        }

        return match ($prazo) {
            'sem-pagamento' => 'pendente',
            'vencida' => 'expirada',
            'vencendo' => 'vencendo',
            default => 'ativa',
        };
    }

    /** Filtro vazio mostra todos; o filtro "ativa" inclui as que estão vencendo. */
    public static function noFiltro(string $filtro, string $grupo): bool
    {
        return $filtro === '' || $filtro === $grupo || ($filtro === 'ativa' && $grupo === 'vencendo');
    }

    /** Dia em que a licença emitida deixa de valer no sistema do cliente. */
    public static function expiraEm(?string $pagaAte): ?string
    {
        if ($pagaAte === null || $pagaAte === '') {
            return null;
        }

        return (new \DateTimeImmutable($pagaAte))->modify('+' . self::MARGEM_EM_DIAS . ' days')->format('Y-m-d');
    }

    /**
     * Quantos clientes há em cada prazo.
     *
     * @param list<string> $prazos
     *
     * @return array<string, int>
     */
    public static function resumo(array $prazos): array
    {
        $contagem = ['em-dia' => 0, 'vencendo' => 0, 'vencida' => 0, 'sem-pagamento' => 0, self::BLOQUEADA => 0];
        foreach ($prazos as $prazo) {
            $contagem[$prazo] = ($contagem[$prazo] ?? 0) + 1;
        }

        return $contagem;
    }

    /** Licença do cliente enquanto houver mensalidade paga; o vencimento acompanha o que está pago. */
    public static function licencaDe(Assinatura $assinatura, string $chavePem): ?string
    {
        $expira = self::expiraEm($assinatura->getPagaAte('Y-m-d'));
        if ($expira === null || $assinatura->getSituacao() === self::BLOQUEADA) {
            return null;
        }

        return EmissorDeLicenca::emitir($chavePem, (string) $assinatura->getCliente(), (string) $assinatura->getPlano(), $expira);
    }

    /**
     * Licença vendida fora do Mercado Pago (PIX, boleto, combinado): o vendedor informa até quando está paga.
     *
     * @throws \InvalidArgumentException dados inválidos
     */
    public function registrarManual(string $cliente, string $responsavel, string $email, string $telefone, string $plano, float $valor, string $dominio, string $pagaAte, string $observacao): Assinatura
    {
        [$cliente, $email] = self::validar($cliente, $email, $plano, $valor);
        [$responsavel, $telefone] = self::contato($responsavel, $telefone);
        $pagaAte = self::dataValida($pagaAte);
        $assinatura = (new Assinatura())
            ->setCodigo(bin2hex(random_bytes(16)))
            ->setCliente($cliente)
            ->setEmail($email)
            ->setPlano($plano)
            ->setValor(number_format($valor, 2, '.', ''))
            ->setDominio(trim($dominio) !== '' ? mb_substr(trim($dominio), 0, 190) : null)
            ->setResponsavel($responsavel)
            ->setTelefone($telefone)
            ->setForma(self::MANUAL)
            ->setObservacao(self::observacao($observacao))
            ->setPagaAte($pagaAte)
            ->setAtivadaEm((new \DateTimeImmutable('today'))->format('Y-m-d'))
            ->setSituacao('ativa')
            ->setCriadaEm(new \DateTimeImmutable());
        $assinatura->save();

        return $assinatura;
    }

    /**
     * Corrige os dados do cliente. O valor de uma assinatura do Mercado Pago só muda lá, então aqui
     * ele fica como está.
     *
     * @throws \InvalidArgumentException dados inválidos
     */
    public function editar(Assinatura $assinatura, string $cliente, string $responsavel, string $email, string $telefone, string $plano, float $valor, string $dominio, string $observacao): void
    {
        if ($assinatura->getForma() !== self::MANUAL) {
            $valor = (float) $assinatura->getValor();
        }
        [$cliente, $email] = self::validar($cliente, $email, $plano, $valor);
        [$responsavel, $telefone] = self::contato($responsavel, $telefone);
        $assinatura
            ->setCliente($cliente)
            ->setResponsavel($responsavel)
            ->setEmail($email)
            ->setTelefone($telefone)
            ->setPlano($plano)
            ->setValor(number_format($valor, 2, '.', ''))
            ->setDominio(trim($dominio) !== '' ? mb_substr(trim($dominio), 0, 190) : null)
            ->setObservacao(self::observacao($observacao))
            ->save();
    }

    /** @throws \InvalidArgumentException data inválida */
    public function renovar(Assinatura $assinatura, string $pagaAte): void
    {
        $assinatura->setPagaAte(self::dataValida($pagaAte));
        if ($assinatura->getAtivadaEm() === null) {
            $assinatura->setAtivadaEm((new \DateTimeImmutable('today'))->format('Y-m-d'));
        }
        if ($assinatura->getForma() === self::MANUAL && $assinatura->getSituacao() !== self::BLOQUEADA) {
            $assinatura->setSituacao('ativa');
        }
        $assinatura->save();
    }

    /** Bloqueada, a tela do vendedor deixa de emitir a licença; ao desbloquear volta a ativa. */
    public function bloquear(Assinatura $assinatura, bool $bloquear): void
    {
        $assinatura->setSituacao($bloquear ? self::BLOQUEADA : 'ativa')->save();
    }

    /**
     * @throws \InvalidArgumentException
     *
     * @return array{0:string,1:string}
     */
    private static function validar(string $cliente, string $email, string $plano, float $valor): array
    {
        $cliente = trim($cliente);
        $email = trim($email);
        if ($cliente === '' || mb_strlen($cliente) > 150) {
            throw new \InvalidArgumentException(gettext('Informe o nome do cliente.'));
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException(gettext('Informe um e-mail válido de quem paga.'));
        }
        if (!in_array($plano, Licenca::PLANOS_A_VENDA, true)) {
            throw new \InvalidArgumentException(gettext('Escolha um plano.'));
        }
        if ($valor <= 0) {
            throw new \InvalidArgumentException(gettext('Informe o valor mensal.'));
        }

        return [$cliente, $email];
    }

    /**
     * Nome e telefone de quem cuida da conta, os dois opcionais. O telefone fica no formato do WhatsApp.
     *
     * @throws \InvalidArgumentException telefone que não dá para entender
     *
     * @return array{0:?string,1:?string}
     */
    public static function contato(string $responsavel, string $telefone): array
    {
        $responsavel = trim($responsavel);
        if (mb_strlen($responsavel) > 100) {
            throw new \InvalidArgumentException(gettext('O nome do responsável passa de 100 letras.'));
        }
        $numero = null;
        if (trim($telefone) !== '') {
            $numero = Telefone::internacional($telefone) ?? throw new \InvalidArgumentException(gettext('Confira o telefone do responsável, com DDD.'));
        }

        return [$responsavel !== '' ? $responsavel : null, $numero];
    }

    private static function observacao(string $observacao): ?string
    {
        return trim($observacao) !== '' ? mb_substr(trim($observacao), 0, 255) : null;
    }

    /** @throws \InvalidArgumentException */
    private static function dataValida(string $data): string
    {
        $data = DateTimeUtils::parseIsoDate(trim($data), 2000);
        if ($data === '') {
            throw new \InvalidArgumentException(gettext('Informe até quando a licença está paga.'));
        }

        return $data;
    }

    /**
     * Cria a assinatura no Mercado Pago e guarda o endereço onde o cliente autoriza a cobrança.
     *
     * @throws FalhaNoPagamento
     * @throws \InvalidArgumentException dados inválidos
     */
    public function criar(string $cliente, string $responsavel, string $email, string $telefone, string $plano, float $valor, string $dominio, string $urlDeRetorno, string $urlDeAviso): Assinatura
    {
        [$cliente, $email] = self::validar($cliente, $email, $plano, $valor);
        [$responsavel, $telefone] = self::contato($responsavel, $telefone);
        $codigo = bin2hex(random_bytes(16));
        $dados = $this->pedir('POST', '/preapproval', [
            'json' => array_filter([
                'reason' => mb_substr('Emauz ' . ucfirst($plano) . ' — ' . $cliente, 0, 250),
                'external_reference' => $codigo,
                'payer_email' => $email,
                'back_url' => $urlDeRetorno,
                'notification_url' => $urlDeAviso !== '' ? $urlDeAviso : null,
                'status' => 'pending',
                'auto_recurring' => ['frequency' => 1, 'frequency_type' => 'months', 'transaction_amount' => round($valor, 2), 'currency_id' => 'BRL'],
            ], static fn ($v): bool => $v !== null),
            'headers' => ['X-Idempotency-Key' => $codigo],
        ]);
        if (!isset($dados['id'], $dados['init_point'])) {
            throw new FalhaNoPagamento(gettext('O Mercado Pago não devolveu o endereço de autorização.'));
        }
        $assinatura = (new Assinatura())
            ->setCodigo($codigo)
            ->setCliente($cliente)
            ->setResponsavel($responsavel)
            ->setEmail($email)
            ->setTelefone($telefone)
            ->setPlano($plano)
            ->setValor(number_format($valor, 2, '.', ''))
            ->setDominio(trim($dominio) !== '' ? mb_substr(trim($dominio), 0, 190) : null)
            ->setMpId((string) $dados['id'])
            ->setLink(mb_substr((string) $dados['init_point'], 0, 500))
            ->setSituacao(self::situacaoDoMercadoPago((string) ($dados['status'] ?? '')))
            ->setCriadaEm(new \DateTimeImmutable());
        $assinatura->save();

        return $assinatura;
    }

    /**
     * Aviso do Mercado Pago: assinatura (subscription_preapproval) ou cobrança do mês
     * (subscription_authorized_payment).
     *
     * @return int status HTTP da resposta
     */
    public function avisar(string $tipo, string $dataId, string $assinatura, string $requestId): int
    {
        if (preg_match('/^[A-Za-z0-9]{1,64}$/', $dataId) !== 1 || !in_array($tipo, ['subscription_preapproval', 'subscription_authorized_payment'], true)) {
            return 200;
        }
        $segredo = trim((string) SystemConfig::getValue('sVendaMpSegredo'));
        if ($segredo !== '' && !MercadoPago::assinaturaValida($assinatura, $requestId, mb_strtolower($dataId), $segredo)) {
            return 401;
        }
        try {
            if ($tipo === 'subscription_preapproval') {
                $this->conferirAssinatura($dataId);
            } else {
                $this->conferirCobranca($dataId);
            }
        } catch (FalhaNoPagamento $erro) {
            LoggerUtils::getAppLogger()->warning('Aviso de assinatura não conferido: ' . $erro->getMessage());

            return 503;
        }

        return 200;
    }

    public function conferirAssinatura(string $mpId): ?Assinatura
    {
        $dados = $this->pedir('GET', '/preapproval/' . rawurlencode($mpId), []);
        $assinatura = $this->porReferencia((string) ($dados['external_reference'] ?? ''), $mpId);
        if ($assinatura === null) {
            return null;
        }
        if ($assinatura->getSituacao() !== self::BLOQUEADA) {
            $assinatura->setSituacao(self::situacaoDoMercadoPago((string) ($dados['status'] ?? '')))->save();
        }

        return $assinatura;
    }

    public function conferirCobranca(string $cobrancaId): ?Assinatura
    {
        $dados = $this->pedir('GET', '/authorized_payments/' . rawurlencode($cobrancaId), []);
        $assinatura = AssinaturaQuery::create()->filterByMpId((string) ($dados['preapproval_id'] ?? ''))->findOne();
        $aprovado = ($dados['status'] ?? '') === 'processed' && ($dados['payment']['status'] ?? '') === 'approved';
        if ($assinatura === null || !$aprovado) {
            return null;
        }
        $quando = substr((string) ($dados['last_modified'] ?? $dados['date_created'] ?? ''), 0, 10);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $quando) !== 1) {
            $quando = date('Y-m-d');
        }
        $assinatura->setPagaAte(self::novaDataPaga($assinatura->getPagaAte('Y-m-d'), $quando));
        if ($assinatura->getAtivadaEm() === null) {
            $assinatura->setAtivadaEm($quando);
        }
        if ($assinatura->getSituacao() !== self::BLOQUEADA) {
            $assinatura->setSituacao('ativa');
        }
        $assinatura->save();

        return $assinatura;
    }

    private function porReferencia(string $codigo, string $mpId): ?Assinatura
    {
        $assinatura = $codigo !== '' ? AssinaturaQuery::create()->filterByCodigo($codigo)->findOne() : null;

        return $assinatura ?? AssinaturaQuery::create()->filterByMpId($mpId)->findOne();
    }

    /** @return array<string, mixed> */
    private function pedir(string $metodo, string $caminho, array $opcoes): array
    {
        $token = trim((string) SystemConfig::getValue('sVendaMpToken'));
        if ($token === '') {
            throw new FalhaNoPagamento(gettext('Configure o Access Token do Mercado Pago da venda.'));
        }
        $opcoes['headers'] = ($opcoes['headers'] ?? []) + ['Authorization' => 'Bearer ' . $token];
        $opcoes['http_errors'] = false;
        try {
            $resposta = $this->http->request($metodo, self::API . $caminho, $opcoes);
        } catch (GuzzleException $e) {
            throw new FalhaNoPagamento(gettext('Não foi possível falar com o Mercado Pago agora. Tente de novo em instantes.'));
        }
        $dados = json_decode((string) $resposta->getBody(), true);
        $status = $resposta->getStatusCode();
        if ($status >= 200 && $status < 300 && is_array($dados)) {
            return $dados;
        }
        LoggerUtils::getAppLogger()->warning('Mercado Pago recusou o pedido da assinatura', ['status' => $status, 'resposta' => mb_substr((string) $resposta->getBody(), 0, 500)]);

        throw new FalhaNoPagamento(in_array($status, [401, 403], true)
            ? gettext('O Mercado Pago recusou o acesso. Confira o Access Token.')
            : gettext('O Mercado Pago recusou o pedido. Tente de novo em instantes.'));
    }
}
