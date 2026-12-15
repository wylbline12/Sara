<?php

namespace ChurchCRM\Sara\Sistema;

use ChurchCRM\Sara\Backup\BackupsGuardados;

/** Quem atualizou o sistema, quando, de qual versão para qual e com que resultado (arquivo ao lado dos backups). */
class HistoricoDeAtualizacao
{
    private static function arquivo(?string $pasta): string
    {
        return ($pasta ?? BackupsGuardados::pasta()) . '/atualizacoes.jsonl';
    }

    public static function registrar(string $quem, string $de, string $para, bool $ok, string $mensagem = '', ?string $pasta = null): void
    {
        $linha = json_encode(['em' => date('Y-m-d H:i:s'), 'quem' => $quem, 'de' => $de, 'para' => $para, 'ok' => $ok, 'mensagem' => $mensagem], JSON_UNESCAPED_UNICODE);
        file_put_contents(self::arquivo($pasta), $linha . "\n", FILE_APPEND | LOCK_EX);
    }

    /** @return list<array<string,mixed>> mais recentes primeiro */
    public static function ler(int $limite = 20, ?string $pasta = null): array
    {
        $arquivo = self::arquivo($pasta);
        if (!is_file($arquivo)) {
            return [];
        }
        $itens = [];
        foreach (file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $linha) {
            $dados = json_decode($linha, true);
            if (is_array($dados)) {
                $itens[] = $dados;
            }
        }

        return array_slice(array_reverse($itens), 0, $limite);
    }
}
