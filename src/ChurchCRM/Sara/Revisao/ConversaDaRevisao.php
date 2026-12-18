<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Revisao;

/**
 * A conversa do líder com a pessoa pelo WhatsApp: o link com o número e uma mensagem pronta para
 * cada etapa do funil, que o líder ainda pode mudar antes de enviar.
 */
final class ConversaDaRevisao
{
    /**
     * Link do WhatsApp com a mensagem pronta. Telefone brasileiro sem o 55 ganha o código do país;
     * sem telefone, o WhatsApp pergunta para quem enviar.
     */
    public static function linkDoWhatsApp(string $telefone, string $texto): string
    {
        $numero = preg_replace('/\D/', '', $telefone) ?? '';
        if (strlen($numero) === 10 || strlen($numero) === 11) {
            $numero = '55' . $numero;
        }
        if (strlen($numero) < 12) {
            $numero = '';
        }

        return 'https://wa.me/' . $numero . '?text=' . rawurlencode($texto);
    }

    /**
     * A mensagem da etapa. $link é o da ficha (até "decidiu") ou o da ficha com o pagamento
     * (em "ficha"); vazio, a mensagem não fala de link.
     */
    public static function mensagemDaEtapa(string $etapa, string $nome, string $lider, string $revisao, string $quando, string $link): string
    {
        $comLink = static fn (string $texto): string => $link === '' ? $texto : $texto . ' ' . $link;

        return match ($etapa) {
            'indicado' => $lider === ''
                ? sprintf(gettext('Oi, %s! Tudo bem? Sou da igreja e queria saber como você está.'), $nome)
                : sprintf(gettext('Oi, %1$s! Tudo bem? Aqui é %2$s, da igreja. Queria saber como você está.'), $nome, $lider),
            'contato' => sprintf(gettext('Oi, %1$s! Quero te fazer um convite especial: a %2$s, um encontro de três dias com Deus, %3$s. Posso te contar mais?'), $nome, $revisao, $quando),
            'convidado' => sprintf(gettext('Oi, %1$s! Pensou no convite para a %2$s? Estou aqui para tirar qualquer dúvida.'), $nome, $revisao),
            'decidiu' => $comLink(sprintf(gettext('Que alegria, %1$s! Para garantir sua vaga na %2$s, preencha a ficha de inscrição.'), $nome, $revisao)),
            'ficha' => $comLink(sprintf(gettext('Oi, %1$s! Recebemos sua ficha da %2$s. Falta só o pagamento da inscrição.'), $nome, $revisao)),
            'inscrito' => sprintf(gettext('Oi, %1$s! Está chegando a %2$s, %3$s. Separe roupa de cama, itens de higiene e sua Bíblia. Qualquer dúvida, me chama!'), $nome, $revisao, $quando),
            default => sprintf(gettext('Oi, %s! Tudo bem?'), $nome),
        };
    }
}
