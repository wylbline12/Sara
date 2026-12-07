<?php

namespace ChurchCRM\Sara\Igreja;

use ChurchCRM\model\ChurchCRM\Family;
use ChurchCRM\model\ChurchCRM\FamilyQuery;
use ChurchCRM\model\ChurchCRM\Igreja;
use ChurchCRM\model\ChurchCRM\IgrejaQuery;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\UserQuery;
use ChurchCRM\model\ChurchCRM\UsuarioIgreja;
use ChurchCRM\model\ChurchCRM\UsuarioIgrejaQuery;
use ChurchCRM\Utils\EmailAddress;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Propel;

class IgrejaService
{
    public const TIPOS = ['sede', 'congregacao', 'filial'];

    public static function nomeDoTipo(string $tipo): string
    {
        return match ($tipo) {
            'sede'        => gettext('Sede'),
            'filial'      => gettext('Filial'),
            default       => gettext('Congregação'),
        };
    }

    /**
     * Todas as igrejas com o total de pessoas, famílias e usuários de cada uma.
     *
     * @return list<array{igreja: Igreja, pessoas: int, familias: int, usuarios: int}>
     */
    public static function resumo(): array
    {
        return IgrejaContexto::semFiltro(function (): array {
            $pessoas = self::contarPorIgreja(PersonQuery::create()->groupByIgrejaId()->withColumn('COUNT(*)', 'total')->select(['IgrejaId', 'total'])->find()->toArray());
            $familias = self::contarPorIgreja(FamilyQuery::create()->groupByIgrejaId()->withColumn('COUNT(*)', 'total')->select(['IgrejaId', 'total'])->find()->toArray());
            $usuarios = self::contarPorIgreja(UsuarioIgrejaQuery::create()->groupByIgrejaId()->withColumn('COUNT(*)', 'total')->select(['IgrejaId', 'total'])->find()->toArray());

            $linhas = [];
            foreach (IgrejaQuery::create()->orderByOrdem()->orderById()->find() as $igreja) {
                $id = (int) $igreja->getId();
                $linhas[] = [
                    'igreja'   => $igreja,
                    'pessoas'  => $pessoas[$id] ?? 0,
                    'familias' => $familias[$id] ?? 0,
                    'usuarios' => $usuarios[$id] ?? 0,
                ];
            }

            return $linhas;
        });
    }

    /**
     * Valida e grava os dados de uma igreja. Devolve as mensagens de erro, ou [] quando gravou.
     *
     * @param array<string, mixed> $dados
     *
     * @return string[]
     */
    public static function salvar(Igreja $igreja, array $dados): array
    {
        $nome = trim((string) ($dados['nome'] ?? ''));
        $tipo = (string) ($dados['tipo'] ?? 'congregacao');
        $uf = strtoupper(trim((string) ($dados['uf'] ?? '')));
        $cep = preg_replace('/\D/', '', (string) ($dados['cep'] ?? ''));
        $email = trim((string) ($dados['email'] ?? ''));
        $ativa = !empty($dados['ativa']);

        $erros = [];
        if ($nome === '' || mb_strlen($nome) > 100) {
            $erros[] = gettext('Informe o nome da igreja (até 100 caracteres).');
        }
        if (!in_array($tipo, self::TIPOS, true)) {
            $erros[] = gettext('Tipo de igreja inválido.');
        }
        if ($uf !== '' && preg_match('/^[A-Z]{2}$/', $uf) !== 1) {
            $erros[] = gettext('A UF deve ter duas letras, como SP ou MG.');
        }
        if ($cep !== '' && strlen($cep) !== 8) {
            $erros[] = gettext('O CEP deve ter 8 dígitos.');
        }
        if ($email !== '' && !EmailAddress::isValid($email)) {
            $erros[] = EmailAddress::validationMessage();
        }
        if (!$ativa && !$igreja->isNew() && $igreja->getAtiva() && self::totalAtivas() <= 1) {
            $erros[] = gettext('A rede precisa de pelo menos uma igreja ativa.');
        }
        if ($erros !== []) {
            return $erros;
        }

        $igreja->setNome($nome)
            ->setTipo($tipo)
            ->setEndereco(self::textoOuNulo($dados['endereco'] ?? '', 150))
            ->setCidade(self::textoOuNulo($dados['cidade'] ?? '', 80))
            ->setUf($uf !== '' ? $uf : null)
            ->setCep($cep !== '' ? substr($cep, 0, 5) . '-' . substr($cep, 5) : null)
            ->setTelefone(self::textoOuNulo($dados['telefone'] ?? '', 20))
            ->setEmail($email !== '' ? $email : null)
            ->setOrdem((int) ($dados['ordem'] ?? 0))
            ->setAtiva($ativa);
        if ($igreja->isNew()) {
            $igreja->setCriadaEm(new \DateTimeImmutable());
        }
        $igreja->save();
        IgrejaContexto::limparCache();

        return [];
    }

    /**
     * Usuários da equipe com a marcação de quem acessa a igreja informada.
     *
     * @return list<array{id: int, nome: string, admin: bool, acessa: bool}>
     */
    public static function usuariosComAcesso(?int $igrejaId): array
    {
        $comAcesso = $igrejaId === null ? [] : array_map('intval', UsuarioIgrejaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->select(['UsuarioId'])
            ->find()
            ->toArray());

        $lista = [];
        foreach (UserQuery::create()->find() as $usuario) {
            $pessoa = $usuario->getPerson();
            $lista[] = [
                'id'     => (int) $usuario->getPersonId(),
                'nome'   => $pessoa !== null ? $pessoa->getFullName() : $usuario->getUserName(),
                'admin'  => $usuario->isAdmin(),
                'acessa' => in_array((int) $usuario->getPersonId(), $comAcesso, true),
            ];
        }
        usort($lista, fn (array $a, array $b): int => strcasecmp($a['nome'], $b['nome']));

        return $lista;
    }

    /**
     * Define exatamente quais usuários acessam a igreja.
     *
     * @param int[] $usuarioIds
     */
    public static function definirUsuarios(int $igrejaId, array $usuarioIds): void
    {
        $existentes = array_map('intval', UserQuery::create()->select(['PersonId'])->find()->toArray());
        $usuarioIds = array_values(array_intersect(array_unique(array_map('intval', $usuarioIds)), $existentes));

        $con = Propel::getWriteConnection('default');
        $con->transaction(function () use ($igrejaId, $usuarioIds, $con): void {
            UsuarioIgrejaQuery::create()->filterByIgrejaId($igrejaId)->delete($con);
            foreach ($usuarioIds as $usuarioId) {
                (new UsuarioIgreja())->setIgrejaId($igrejaId)->setUsuarioId($usuarioId)->save($con);
            }
        });
        IgrejaContexto::limparCache();
    }

    /**
     * Igrejas onde o usuário logado pode colocar registros, em ordem de exibição.
     *
     * @return array<int, string> id => nome
     */
    public static function opcoesDoUsuario(): array
    {
        $ids = IgrejaContexto::idsAcessiveis() ?? [];
        $opcoes = [];
        foreach (IgrejaQuery::create()->filterById($ids)->orderByOrdem()->orderById()->find() as $igreja) {
            $opcoes[(int) $igreja->getId()] = $igreja->getNome();
        }

        return $opcoes;
    }

    /**
     * Leva todos os membros da família para a igreja da família.
     */
    /**
     * Famílias da igreja ativa, mais a família atual da pessoa quando ela é de outra igreja:
     * sem isso, salvar a pessoa a desligaria da família.
     *
     * @return Family[]
     */
    public static function familiasParaEscolha(?int $familiaAtual): array
    {
        $familias = iterator_to_array(FamilyQuery::create()->orderByName()->find());
        if ($familiaAtual !== null && $familiaAtual > 0) {
            $ids = array_map(static fn (Family $familia): int => $familia->getId(), $familias);
            if (!in_array($familiaAtual, $ids, true)) {
                $atual = FamilyQuery::create()->findPk($familiaAtual);
                if ($atual !== null) {
                    array_unshift($familias, $atual);
                }
            }
        }

        return $familias;
    }

    public static function alinharMembrosDaFamilia(Family $familia): void
    {
        IgrejaContexto::semFiltro(function () use ($familia): void {
            PersonQuery::create()
                ->filterByFamId((int) $familia->getId())
                ->filterByIgrejaId((int) $familia->getIgrejaId(), Criteria::NOT_EQUAL)
                ->update(['IgrejaId' => (int) $familia->getIgrejaId()]);
        });
    }

    private static function totalAtivas(): int
    {
        return IgrejaQuery::create()->filterByAtiva(true)->count();
    }

    private static function textoOuNulo(mixed $valor, int $max): ?string
    {
        $texto = trim((string) $valor);

        return $texto === '' ? null : mb_substr($texto, 0, $max);
    }

    /**
     * @param array<int, array{IgrejaId: int|string, total: int|string}> $linhas
     *
     * @return array<int, int>
     */
    private static function contarPorIgreja(array $linhas): array
    {
        $totais = [];
        foreach ($linhas as $linha) {
            $totais[(int) $linha['IgrejaId']] = (int) $linha['total'];
        }

        return $totais;
    }
}
