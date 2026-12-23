<?php

namespace ChurchCRM\Sara\Onboarding;

use ChurchCRM\model\ChurchCRM\EventType;
use ChurchCRM\model\ChurchCRM\EventTypeQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Site\CacheDoSite;

/**
 * Os cultos e eventos que se repetem toda semana são tipos de evento semanais ativos: é deles que
 * o site tira os horários de culto. Tirar um da lista o desativa, para não perder os eventos que
 * já usaram o tipo.
 */
final class CultosSemanais
{
    public const NOVAS_LINHAS = 3;

    /** @return array<string, string> dia gravado no tipo de evento => nome do dia */
    public static function dias(): array
    {
        return [
            'Sunday'    => gettext('Domingo'),
            'Monday'    => gettext('Segunda-feira'),
            'Tuesday'   => gettext('Terça-feira'),
            'Wednesday' => gettext('Quarta-feira'),
            'Thursday'  => gettext('Quinta-feira'),
            'Friday'    => gettext('Sexta-feira'),
            'Saturday'  => gettext('Sábado'),
        ];
    }

    /** @return list<array{id: int, nome: string, dia: string, hora: string}> */
    public static function lista(): array
    {
        $ordem = array_flip(array_keys(self::dias()));
        $lista = [];
        foreach (EventTypeQuery::create()->filterByActive(1)->filterByDefRecurType('weekly')->orderById()->find() as $tipo) {
            $hora = $tipo->getDefStartTime('H:i');
            $lista[] = [
                'id'   => (int) $tipo->getId(),
                'nome' => (string) $tipo->getName(),
                'dia'  => (string) $tipo->getDefRecurDOW(),
                'hora' => is_string($hora) ? $hora : '',
            ];
        }
        usort($lista, static fn (array $a, array $b): int => [$ordem[$a['dia']] ?? 9, $a['hora']] <=> [$ordem[$b['dia']] ?? 9, $b['hora']]);

        return $lista;
    }

    /**
     * Lê as linhas do formulário. Linha nova sem nome é ignorada; linha existente marcada para
     * remover vai para a lista de remoção.
     *
     * @param mixed $linhas cultos[n][id|nome|dia|hora|remover]
     *
     * @return array{salvar: list<array{id: int, nome: string, dia: string, hora: string}>, remover: list<int>, erros: list<string>}
     */
    public static function ler(mixed $linhas): array
    {
        $dias = self::dias();
        $salvar = [];
        $remover = [];
        $erros = [];
        foreach (is_array($linhas) ? $linhas : [] as $linha) {
            if (!is_array($linha)) {
                continue;
            }
            $id = (int) ($linha['id'] ?? 0);
            $nome = trim((string) ($linha['nome'] ?? ''));
            if ($id > 0 && ($linha['remover'] ?? '') === '1') {
                $remover[] = $id;
                continue;
            }
            if ($nome === '') {
                if ($id > 0) {
                    $erros[] = gettext('Dê um nome a cada culto ou marque "Remover".');
                }
                continue;
            }
            $dia = (string) ($linha['dia'] ?? '');
            $hora = trim((string) ($linha['hora'] ?? ''));
            if (!isset($dias[$dia])) {
                $erros[] = sprintf(gettext('%s: escolha o dia da semana.'), $nome);
                continue;
            }
            if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora) !== 1) {
                $erros[] = sprintf(gettext('%s: informe o horário, como 19:30.'), $nome);
                continue;
            }
            $salvar[] = ['id' => $id, 'nome' => mb_substr($nome, 0, 100), 'dia' => $dia, 'hora' => $hora];
        }

        return ['salvar' => $salvar, 'remover' => $remover, 'erros' => array_values(array_unique($erros))];
    }

    /**
     * @param mixed $linhas
     *
     * @return list<string> erros; [] quando gravou
     */
    public static function salvar(mixed $linhas): array
    {
        $lido = self::ler($linhas);
        if ($lido['erros'] !== []) {
            return $lido['erros'];
        }
        if ($lido['salvar'] === [] && count($lido['remover']) >= count(self::lista())) {
            return [gettext('Cadastre pelo menos um culto ou evento semanal.')];
        }
        foreach ($lido['remover'] as $id) {
            EventTypeQuery::create()->findPk($id)?->setActive(0)->save();
        }
        foreach ($lido['salvar'] as $culto) {
            $tipo = $culto['id'] > 0 ? EventTypeQuery::create()->findPk($culto['id']) : null;
            $tipo ??= (new EventType())->setActive(1);
            $tipo->setName($culto['nome'])
                ->setDefRecurType('weekly')
                ->setDefRecurDOW($culto['dia'])
                ->setDefStartTime($culto['hora'] . ':00')
                ->save();
        }
        CacheDoSite::limpar(IgrejaContexto::id());

        return [];
    }
}
