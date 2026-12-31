<?php

namespace ChurchCRM\Sara\Onboarding;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Utils\EmailAddress;

/** Os pastores e pastoras da igreja; os ids ficam em config_cfg (sPastoresIds) e o primeiro é o titular (iPastorTitular). */
final class PastorTitular
{
    public const CONFIG = 'iPastorTitular';

    public static function pessoa(): ?Person
    {
        return self::pessoas()[0] ?? null;
    }

    /**
     * @param array<string, mixed> $dados nome, sobrenome, email, celular
     *
     * @return list<string> erros
     */
    public static function validar(array $dados): array
    {
        $erros = [];
        foreach (['nome' => gettext('Informe o nome do pastor.'), 'sobrenome' => gettext('Informe o sobrenome do pastor.')] as $campo => $mensagem) {
            $valor = trim((string) ($dados[$campo] ?? ''));
            if (mb_strlen($valor) < 2 || mb_strlen($valor) > 50) {
                $erros[] = $mensagem . ' ' . gettext('(de 2 a 50 letras)');
            }
        }
        $email = trim((string) ($dados['email'] ?? ''));
        if ($email !== '' && !EmailAddress::isValid($email)) {
            $erros[] = EmailAddress::validationMessage();
        }
        if (mb_strlen(trim((string) ($dados['celular'] ?? ''))) > 30) {
            $erros[] = gettext('O celular pode ter até 30 caracteres.');
        }

        return $erros;
    }

    public const LISTA = 'sPastoresIds';
    public const NOVAS_LINHAS = 2;

    /** @return list<int> ids dos pastores e pastoras, na ordem; o primeiro é o titular */
    public static function ids(): array
    {
        $lista = array_values(array_unique(array_filter(array_map('intval', explode(',', SystemConfig::getValue(self::LISTA))), static fn (int $id): bool => $id > 0)));
        if ($lista === [] && SystemConfig::getIntValue(self::CONFIG) > 0) {
            $lista = [SystemConfig::getIntValue(self::CONFIG)];
        }

        return $lista;
    }

    /** @return list<Person> */
    public static function pessoas(): array
    {
        $ids = self::ids();
        if ($ids === []) {
            return [];
        }
        $porId = [];
        foreach (PersonQuery::create()->filterById($ids)->find() as $pessoa) {
            $porId[$pessoa->getId()] = $pessoa;
        }

        return array_values(array_filter(array_map(static fn (int $id): ?Person => $porId[$id] ?? null, $ids)));
    }

    /** @return list<string> as funções que a pessoa pode ter */
    public static function funcoes(): array
    {
        return ['pastor' => gettext('Pastor'), 'pastora' => gettext('Pastora')];
    }

    /**
     * Lê as linhas do formulário. Linha nova e vazia é ignorada; linha existente pode sair da lista
     * (a pessoa continua no cadastro).
     *
     * @param mixed $linhas pastores[n][id|funcao|nome|sobrenome|email|celular|remover]
     *
     * @return array{salvar: list<array<string, mixed>>, remover: list<int>, erros: list<string>}
     */
    public static function ler(mixed $linhas): array
    {
        $salvar = [];
        $remover = [];
        $erros = [];
        foreach ((array) $linhas as $linha) {
            $linha = (array) $linha;
            $id = (int) ($linha['id'] ?? 0);
            if ($id > 0 && ($linha['remover'] ?? '') === '1') {
                $remover[] = $id;
                continue;
            }
            $vazia = trim((string) ($linha['nome'] ?? '')) === '' && trim((string) ($linha['sobrenome'] ?? '')) === ''
                && trim((string) ($linha['email'] ?? '')) === '' && trim((string) ($linha['celular'] ?? '')) === '';
            if ($id === 0 && $vazia) {
                continue;
            }
            $erros = [...$erros, ...self::validar($linha)];
            $funcao = array_key_exists((string) ($linha['funcao'] ?? ''), self::funcoes()) ? (string) $linha['funcao'] : 'pastor';
            $salvar[] = [
                'id'        => $id,
                'funcao'    => $funcao,
                'nome'      => trim((string) ($linha['nome'] ?? '')),
                'sobrenome' => trim((string) ($linha['sobrenome'] ?? '')),
                'email'     => trim((string) ($linha['email'] ?? '')),
                'celular'   => trim((string) ($linha['celular'] ?? '')),
            ];
        }
        if ($erros === [] && $salvar === []) {
            $erros[] = gettext('Informe pelo menos um pastor ou pastora.');
        }

        return ['salvar' => $salvar, 'remover' => $remover, 'erros' => array_values(array_unique($erros))];
    }

    /**
     * Grava todos os pastores e pastoras; o primeiro da lista é o titular.
     *
     * @param mixed $linhas
     *
     * @return list<string> erros; [] quando gravou
     */
    public static function salvarLista(mixed $linhas, int $autorId): array
    {
        $lido = self::ler($linhas);
        if ($lido['erros'] !== []) {
            return $lido['erros'];
        }
        $ids = array_values(array_diff(self::ids(), $lido['remover']));
        foreach ($lido['salvar'] as $dados) {
            $pessoa = $dados['id'] > 0 && in_array($dados['id'], self::ids(), true) ? PersonQuery::create()->findPk($dados['id']) : null;
            $pessoa ??= (new Person())
                ->setIgrejaId(IgrejaContexto::id())
                ->setEnteredBy($autorId)
                ->setDateEntered(new \DateTime());
            $pessoa->setFirstName($dados['nome'])
                ->setLastName($dados['sobrenome'])
                ->setTitle(self::funcoes()[$dados['funcao']])
                ->setGender($dados['funcao'] === 'pastora' ? 2 : 1)
                ->setEmail($dados['email'] !== '' ? $dados['email'] : null)
                ->setCellPhone($dados['celular'] !== '' ? $dados['celular'] : null)
                ->save();
            $ids[] = $pessoa->getId();
        }
        $ids = array_values(array_unique($ids));
        SystemConfig::setValue(self::LISTA, implode(',', $ids));
        SystemConfig::setValue(self::CONFIG, (string) ($ids[0] ?? 0));

        return [];
    }
}
