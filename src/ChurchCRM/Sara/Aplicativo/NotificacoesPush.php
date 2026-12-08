<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Aplicativo;

use ChurchCRM\dto\ChurchMetaData;
use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\InscricaoPush;
use ChurchCRM\model\ChurchCRM\InscricaoPushQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Utils\LoggerUtils;
use GuzzleHttp\Client;
use InvalidArgumentException;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Notificações do portal no celular (Web Push): os aparelhos de cada pessoa e o envio.
 * Nenhuma conta de terceiros é necessária; o navegador do aparelho entrega a mensagem.
 */
class NotificacoesPush
{
    /** Aparelhos guardados por pessoa; o mais antigo sai quando chega um novo. */
    public const MAX_POR_PESSOA = 10;

    /** Por quanto tempo o serviço do navegador tenta entregar a um aparelho desligado. */
    private const VALIDADE_SEGUNDOS = 86400;

    /** Um serviço de push lento não segura a fila de avisos. */
    private const TEMPO_LIMITE_SEGUNDOS = 10;

    /** A chave pública que o navegador precisa para se inscrever. Cria o par na primeira vez. */
    public static function chavePublica(): string
    {
        return self::chaves()['publicKey'];
    }

    /**
     * Guarda o aparelho em que a pessoa aceitou as notificações. Um aparelho que já era de
     * outra pessoa (celular emprestado, outra conta no mesmo navegador) passa a ser desta.
     *
     * @param array<string, mixed> $inscricao o PushSubscription.toJSON() do navegador
     */
    public function inscrever(Person $pessoa, array $inscricao, string $navegador): void
    {
        $endpoint = (string) ($inscricao['endpoint'] ?? '');
        $chaves = is_array($inscricao['keys'] ?? null) ? $inscricao['keys'] : [];
        $p256dh = (string) ($chaves['p256dh'] ?? '');
        $auth = (string) ($chaves['auth'] ?? '');
        if (!self::enderecoValido($endpoint) || !self::chaveValida($p256dh, 150) || !self::chaveValida($auth, 50)) {
            throw new InvalidArgumentException(gettext('Este navegador enviou uma inscrição inválida.'));
        }

        $hash = hash('sha256', $endpoint);
        $aparelho = InscricaoPushQuery::create()->findOneByEndpointHash($hash) ?? (new InscricaoPush())
            ->setEndpointHash($hash)
            ->setCriadoEm(DateTimeUtils::getToday());
        $aparelho
            ->setIgrejaId((int) $pessoa->getIgrejaId())
            ->setPessoaId((int) $pessoa->getId())
            ->setEndpoint($endpoint)
            ->setP256dh($p256dh)
            ->setAuth($auth)
            ->setAparelho(self::nomeDoAparelho($navegador))
            ->save();

        $sobram = InscricaoPushQuery::create()
            ->filterByPessoaId((int) $pessoa->getId())
            ->orderByCriadoEm(Criteria::DESC)
            ->offset(self::MAX_POR_PESSOA)
            ->limit(100)
            ->find();
        foreach ($sobram as $antigo) {
            $antigo->delete();
        }
    }

    public function cancelar(Person $pessoa, string $endpoint): void
    {
        InscricaoPushQuery::create()
            ->filterByPessoaId((int) $pessoa->getId())
            ->filterByEndpointHash(hash('sha256', $endpoint))
            ->delete();
    }

    public function temAparelho(int $pessoaId): bool
    {
        return InscricaoPushQuery::create()->filterByPessoaId($pessoaId)->exists();
    }

    /**
     * Envia uma notificação a todos os aparelhos da pessoa e esquece os que o navegador diz
     * que não existem mais.
     *
     * @return int quantos aparelhos aceitaram
     */
    public function enviar(int $pessoaId, string $titulo, string $corpo, string $url, string $marca = ''): int
    {
        $aparelhos = InscricaoPushQuery::create()->filterByPessoaId($pessoaId)->find();
        if (count($aparelhos) === 0) {
            return 0;
        }

        $chaves = self::chaves();
        $push = new WebPush(
            ['VAPID' => ['subject' => self::assunto(), 'publicKey' => $chaves['publicKey'], 'privateKey' => $chaves['privateKey']]],
            ['TTL' => self::VALIDADE_SEGUNDOS, 'urgency' => 'normal', 'topic' => $marca !== '' ? substr(hash('sha256', $marca), 0, 32) : null],
            new Client(['timeout' => self::TEMPO_LIMITE_SEGUNDOS, 'connect_timeout' => 5])
        );
        $mensagem = (string) json_encode(
            ['titulo' => mb_substr($titulo, 0, 120), 'corpo' => mb_substr($corpo, 0, 300), 'url' => $url, 'marca' => $marca],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        $porEndpoint = [];
        foreach ($aparelhos as $aparelho) {
            $porEndpoint[(string) $aparelho->getEndpoint()] = $aparelho;
            $push->queueNotification(Subscription::create([
                'endpoint' => (string) $aparelho->getEndpoint(),
                'publicKey' => (string) $aparelho->getP256dh(),
                'authToken' => (string) $aparelho->getAuth(),
                'contentEncoding' => 'aes128gcm',
            ]), $mensagem);
        }

        $entregues = 0;
        foreach ($push->flush() as $relatorio) {
            $aparelho = $porEndpoint[$relatorio->getEndpoint()] ?? null;
            if ($aparelho === null) {
                continue;
            }
            if ($relatorio->isSuccess()) {
                $aparelho->setUltimoEnvioEm(DateTimeUtils::getToday())->save();
                ++$entregues;
            } elseif ($relatorio->isSubscriptionExpired()) {
                $aparelho->delete();
            } else {
                LoggerUtils::getAppLogger()->warning('Push notification was not delivered', ['pessoa' => $pessoaId, 'motivo' => $relatorio->getReason()]);
            }
        }

        return $entregues;
    }

    /** "Android · Chrome", "iPhone · Safari": o bastante para a pessoa reconhecer o aparelho. */
    public static function nomeDoAparelho(string $navegador): string
    {
        $sistema = match (true) {
            str_contains($navegador, 'iPhone') => 'iPhone',
            str_contains($navegador, 'iPad') => 'iPad',
            str_contains($navegador, 'Android') => 'Android',
            str_contains($navegador, 'Windows') => 'Windows',
            str_contains($navegador, 'Mac OS') => 'Mac',
            str_contains($navegador, 'Linux') => 'Linux',
            default => '',
        };
        $programa = match (true) {
            str_contains($navegador, 'Edg/') => 'Edge',
            str_contains($navegador, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($navegador, 'Firefox/') || str_contains($navegador, 'FxiOS') => 'Firefox',
            str_contains($navegador, 'Chrome/') || str_contains($navegador, 'CriOS') => 'Chrome',
            str_contains($navegador, 'Safari/') => 'Safari',
            default => '',
        };

        return implode(' · ', array_filter([$sistema, $programa])) ?: gettext('Navegador');
    }

    /** @return array{publicKey: string, privateKey: string} */
    private static function chaves(): array
    {
        $publica = (string) SystemConfig::getValue('sPushChavePublica');
        $privada = (string) SystemConfig::getValue('sPushChavePrivada');
        if ($publica === '' || $privada === '') {
            $novas = VAPID::createVapidKeys();
            SystemConfig::setValue('sPushChavePublica', $novas['publicKey']);
            SystemConfig::setValue('sPushChavePrivada', $novas['privateKey']);

            return $novas;
        }

        return ['publicKey' => $publica, 'privateKey' => $privada];
    }

    /** Quem assina as notificações: o e-mail da igreja, senão o endereço do sistema. */
    private static function assunto(): string
    {
        $email = (string) ChurchMetaData::getChurchEmail();
        if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            return 'mailto:' . $email;
        }
        $url = SystemURLs::getURL();

        return str_starts_with($url, 'https://') ? $url : 'mailto:avisos@' . (parse_url($url, PHP_URL_HOST) ?: 'localhost.localdomain');
    }

    private static function enderecoValido(string $endpoint): bool
    {
        return strlen($endpoint) <= 1000
            && str_starts_with($endpoint, 'https://')
            && filter_var($endpoint, FILTER_VALIDATE_URL) !== false;
    }

    private static function chaveValida(string $chave, int $tamanho): bool
    {
        return $chave !== '' && strlen($chave) <= $tamanho && preg_match('/^[A-Za-z0-9_\-=]+$/', $chave) === 1;
    }
}
