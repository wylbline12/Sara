<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Aplicativo\WhatsApp;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\ContatoWhatsApp;
use ChurchCRM\model\ChurchCRM\ContatoWhatsAppQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\Sara\Brasil\Telefone;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Utils\LoggerUtils;
use InvalidArgumentException;

/**
 * Avisos da igreja no WhatsApp: só para quem aceitou no portal, no número que a pessoa viu
 * ao aceitar. Desligado até a igreja ter uma conta do WhatsApp Business configurada.
 */
class AvisosPorWhatsApp
{
    public function __construct(private readonly ?ProvedorWhatsApp $provedor = null)
    {
    }

    /** Ligado e com número e token preenchidos. */
    public static function configurado(): bool
    {
        return SystemConfig::getBooleanValue('bWhatsAppAtivo')
            && trim((string) SystemConfig::getValue('sWhatsAppNumeroId')) !== ''
            && trim((string) SystemConfig::getValue('sWhatsAppToken')) !== ''
            && trim((string) SystemConfig::getValue('sWhatsAppModelo')) !== '';
    }

    /** O celular da ficha da pessoa, pronto para o WhatsApp; null quando falta ou não é um número. */
    public static function celularDaFicha(Person $pessoa): ?string
    {
        return Telefone::internacional((string) $pessoa->getCellPhone());
    }

    public function contato(int $pessoaId): ?ContatoWhatsApp
    {
        return ContatoWhatsAppQuery::create()->findOneByPessoaId($pessoaId);
    }

    /**
     * O que a página de aparelhos do portal mostra; null quando a igreja não usa o WhatsApp.
     *
     * @return array{aceito: bool, numero: string}|null
     */
    public function estadoNoPortal(Person $pessoa): ?array
    {
        if (!self::configurado()) {
            return null;
        }
        $contato = $this->contato((int) $pessoa->getId());
        $numero = $contato !== null ? (string) $contato->getTelefone() : self::celularDaFicha($pessoa);

        return ['aceito' => $contato !== null, 'numero' => $numero === null ? '' : Telefone::formatar($numero)];
    }

    /** A pessoa aceita receber os avisos no celular que está na ficha dela. */
    public function aceitar(Person $pessoa): ContatoWhatsApp
    {
        $telefone = self::celularDaFicha($pessoa);
        if ($telefone === null) {
            throw new InvalidArgumentException(gettext('Cadastre um celular válido no seu perfil para receber os avisos no WhatsApp.'));
        }
        $contato = $this->contato((int) $pessoa->getId()) ?? (new ContatoWhatsApp())->setPessoaId((int) $pessoa->getId());
        $contato->setIgrejaId((int) $pessoa->getIgrejaId())
            ->setTelefone($telefone)
            ->setAceitoEm(DateTimeUtils::getToday())
            ->save();

        return $contato;
    }

    public function cancelar(int $pessoaId): void
    {
        ContatoWhatsAppQuery::create()->filterByPessoaId($pessoaId)->delete();
    }

    public function aceitou(int $pessoaId): bool
    {
        return self::configurado() && ContatoWhatsAppQuery::create()->filterByPessoaId($pessoaId)->exists();
    }

    /**
     * Manda o aviso a quem aceitou. Um número que o WhatsApp diz não existir (ou que bloqueou
     * a igreja) é esquecido, e a pessoa volta a escolher no portal.
     */
    public function enviar(int $pessoaId, string $titulo, string $corpo, string $url): bool
    {
        $contato = self::configurado() ? $this->contato($pessoaId) : null;
        if ($contato === null) {
            return false;
        }

        try {
            $this->entregar((string) $contato->getTelefone(), $titulo, $corpo, $url);
        } catch (FalhaNoWhatsApp $e) {
            if ($e->numeroInvalido) {
                $contato->delete();
            }
            LoggerUtils::getAppLogger()->warning('WhatsApp message was not delivered', ['pessoa' => $pessoaId, 'motivo' => $e->getMessage()]);

            return false;
        }
        $contato->setUltimoEnvioEm(DateTimeUtils::getToday())->save();

        return true;
    }

    /** O administrador confere a conta mandando um aviso de teste a um número qualquer. */
    public function testar(string $telefone): void
    {
        $numero = Telefone::internacional($telefone);
        if ($numero === null) {
            throw new InvalidArgumentException(gettext('Digite um celular com DDD, por exemplo (11) 98765-4321.'));
        }
        $this->entregar($numero, gettext('Teste do Emauz'), gettext('Se esta mensagem chegou, os avisos de escala vão chegar no WhatsApp.'), SystemURLs::getURL() . '/portal/');
    }

    private function entregar(string $telefone, string $titulo, string $corpo, string $url): void
    {
        $provedor = $this->provedor ?? new WhatsAppCloud(
            trim((string) SystemConfig::getValue('sWhatsAppNumeroId')),
            trim((string) SystemConfig::getValue('sWhatsAppToken'))
        );
        $provedor->enviarModelo(
            $telefone,
            trim((string) SystemConfig::getValue('sWhatsAppModelo')),
            trim((string) SystemConfig::getValue('sWhatsAppIdioma')) ?: 'pt_BR',
            [$titulo, $corpo, $url]
        );
    }
}
