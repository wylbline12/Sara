<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Aplicativo;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\Portal\PortalSelfService;
use ChurchCRM\Sara\Contribuicao\PixCopiaECola;
use ChurchCRM\Sara\Identidade\IdentidadeVisual;
use ChurchCRM\Utils\KeyManagerUtils;

/**
 * A carteirinha digital do membro: nome, foto, classificação e um QR Code que leva à página de
 * conferência. O código do QR é o número da pessoa assinado com o segredo desta instalação, então
 * não dá para chegar à ficha de outra pessoa trocando o número.
 */
class Carteirinha
{
    private const TAMANHO_DA_ASSINATURA = 20;

    /** O código que vai no QR: o número da pessoa em base 36, um traço e a assinatura. */
    public static function codigo(int $pessoaId, string $segredo): string
    {
        return base_convert((string) $pessoaId, 10, 36) . '-' . self::assinatura($pessoaId, $segredo);
    }

    /** O número da pessoa, quando o código é desta instalação; null para qualquer outro. */
    public static function pessoaDoCodigo(string $codigo, string $segredo): ?int
    {
        if (preg_match('/^([0-9a-z]{1,10})-([0-9a-f]{' . self::TAMANHO_DA_ASSINATURA . '})$/', $codigo, $partes) !== 1) {
            return null;
        }
        $pessoaId = (int) base_convert($partes[1], 36, 10);
        if ($pessoaId <= 0 || !hash_equals(self::assinatura($pessoaId, $segredo), $partes[2])) {
            return null;
        }

        return $pessoaId;
    }

    /** O número impresso na carteirinha, com zeros à esquerda. */
    public static function numero(int $pessoaId): string
    {
        return str_pad((string) $pessoaId, 6, '0', STR_PAD_LEFT);
    }

    /** @return array<string, mixed> */
    public function daPessoa(Person $pessoa): array
    {
        $pessoaId = (int) $pessoa->getId();
        $endereco = SystemURLs::getURL() . '/portal/carteirinha/validar/' . self::codigo($pessoaId, self::segredo());

        return $this->resumo($pessoa) + [
            'numero' => self::numero($pessoaId),
            'fotoUrl' => PortalSelfService::getPhotoUrl($pessoa, $pessoa),
            'iniciais' => mb_strtoupper(mb_substr((string) $pessoa->getFirstName(), 0, 1) . mb_substr((string) $pessoa->getLastName(), 0, 1)),
            'nascimento' => self::data($pessoa->getBirthDate()),
            'logo' => IdentidadeVisual::logo() ?? '',
            'qrCode' => PixCopiaECola::qrCode($endereco),
            'validacao' => $endereco,
        ];
    }

    /**
     * O que quem lê o QR pode ver: o nome, a classificação, desde quando é membro e se o cadastro
     * está ativo. Nada de contato, endereço ou documento. Null quando o código não é desta igreja.
     *
     * @return array<string, mixed>|null
     */
    public function conferir(string $codigo): ?array
    {
        $pessoaId = self::pessoaDoCodigo($codigo, self::segredo());
        $pessoa = $pessoaId === null ? null : PersonQuery::create()->findPk($pessoaId);

        return $pessoa === null ? null : $this->resumo($pessoa);
    }

    /** @return array<string, mixed> */
    private function resumo(Person $pessoa): array
    {
        $classificacao = $pessoa->getClassification();

        return [
            'nome' => trim((string) $pessoa->getFirstName() . ' ' . (string) $pessoa->getLastName()),
            'classificacao' => $classificacao !== null ? gettext((string) $classificacao->getOptionName()) : '',
            'membroDesde' => self::data($pessoa->getMembershipDate()),
            'ativo' => $pessoa->isActive(),
            'igreja' => IdentidadeVisual::nome(),
        ];
    }

    private static function data(mixed $data): string
    {
        return $data instanceof \DateTimeInterface ? $data->format('d/m/Y') : '';
    }

    private static function assinatura(int $pessoaId, string $segredo): string
    {
        return substr(hash_hmac('sha256', 'carteirinha:' . $pessoaId, $segredo), 0, self::TAMANHO_DA_ASSINATURA);
    }

    private static function segredo(): string
    {
        return (string) KeyManagerUtils::getTwoFASecretKey() . __DIR__;
    }
}
