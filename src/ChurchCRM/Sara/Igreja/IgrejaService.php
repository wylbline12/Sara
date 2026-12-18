<?php

namespace ChurchCRM\Sara\Igreja;

use ChurchCRM\model\ChurchCRM\Family;
use ChurchCRM\model\ChurchCRM\FamilyQuery;
use ChurchCRM\model\ChurchCRM\Igreja;
use ChurchCRM\model\ChurchCRM\IgrejaQuery;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\UserQuery;
use ChurchCRM\Sara\Brasil\Cep;
use ChurchCRM\Utils\EmailAddress;
use Propel\Runtime\ActiveQuery\Criteria;

class IgrejaService
{
    /**
     * Cores de destaque do Tabler (data-bs-theme-primary) que a igreja pode escolher.
     *
     * @return array<string, string> valor => nome
     */
    public static function cores(): array
    {
        return [
            'blue'   => gettext('Blue'),
            'azure'  => gettext('Azure'),
            'indigo' => gettext('Indigo'),
            'purple' => gettext('Purple'),
            'pink'   => gettext('Pink'),
            'red'    => gettext('Red'),
            'orange' => gettext('Orange'),
            'yellow' => gettext('Yellow'),
            'lime'   => gettext('Lime'),
            'green'  => gettext('Green'),
            'teal'   => gettext('Teal'),
            'cyan'   => gettext('Cyan'),
        ];
    }

    /** Cor de destaque da igreja, ou '' para o padrão do sistema. */
    public static function corDaAtiva(): string
    {
        if (IgrejaContexto::ativaId() === null) {
            return '';
        }
        $cor = (string) IgrejaContexto::semFiltro(fn () => IgrejaQuery::create()->findPk(IgrejaContexto::id())?->getCor());

        return array_key_exists($cor, self::cores()) ? $cor : '';
    }

    /**
     * Valida e grava os dados da igreja. Devolve as mensagens de erro, ou [] quando gravou.
     *
     * @param array<string, mixed> $dados
     *
     * @return string[]
     */
    public static function salvar(Igreja $igreja, array $dados): array
    {
        $nome = trim((string) ($dados['nome'] ?? ''));
        $uf = strtoupper(trim((string) ($dados['uf'] ?? '')));
        $cep = Cep::digitos((string) ($dados['cep'] ?? ''));
        $email = trim((string) ($dados['email'] ?? ''));
        $cor = (string) ($dados['cor'] ?? '');

        $erros = [];
        if ($nome === '' || mb_strlen($nome) > 100) {
            $erros[] = gettext('Informe o nome da igreja (até 100 caracteres).');
        }
        if ($uf !== '' && preg_match('/^[A-Z]{2}$/', $uf) !== 1) {
            $erros[] = gettext('A UF deve ter duas letras, como SP ou MG.');
        }
        if ($cep !== '' && !Cep::valido($cep)) {
            $erros[] = gettext('O CEP deve ter 8 dígitos.');
        }
        if ($email !== '' && !EmailAddress::isValid($email)) {
            $erros[] = EmailAddress::validationMessage();
        }
        if ($cor !== '' && !array_key_exists($cor, self::cores())) {
            $erros[] = gettext('Cor inválida.');
        }
        if ($erros !== []) {
            return $erros;
        }

        $igreja->setNome($nome)
            ->setEndereco(self::textoOuNulo($dados['endereco'] ?? '', 150))
            ->setCidade(self::textoOuNulo($dados['cidade'] ?? '', 80))
            ->setUf($uf !== '' ? $uf : null)
            ->setCep($cep !== '' ? Cep::formatar($cep) : null)
            ->setTelefone(self::textoOuNulo($dados['telefone'] ?? '', 20))
            ->setEmail($email !== '' ? $email : null)
            ->setCor($cor !== '' ? $cor : null)
            ->setAtiva(true);
        if ($igreja->isNew()) {
            $igreja->setTipo('sede')->setCriadaEm(new \DateTimeImmutable());
        }
        $igreja->save();
        IgrejaContexto::limparCache();

        return [];
    }

    /**
     * Usuários do sistema (todos atendem a igreja da instalação).
     *
     * @return list<array{id: int, nome: string, admin: bool}>
     */
    public static function usuarios(): array
    {
        $lista = [];
        foreach (UserQuery::create()->find() as $usuario) {
            $pessoa = $usuario->getPerson();
            $lista[] = [
                'id'    => (int) $usuario->getPersonId(),
                'nome'  => $pessoa !== null ? $pessoa->getFullName() : $usuario->getUserName(),
                'admin' => $usuario->isAdmin(),
            ];
        }
        usort($lista, fn (array $a, array $b): int => strcasecmp($a['nome'], $b['nome']));

        return $lista;
    }

    /**
     * Famílias da igreja, mais a família atual da pessoa quando ela ficou numa igreja antiga:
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

    /** Leva todos os membros da família para a igreja da família. */
    public static function alinharMembrosDaFamilia(Family $familia): void
    {
        IgrejaContexto::semFiltro(function () use ($familia): void {
            PersonQuery::create()
                ->filterByFamId((int) $familia->getId())
                ->filterByIgrejaId((int) $familia->getIgrejaId(), Criteria::NOT_EQUAL)
                ->update(['IgrejaId' => (int) $familia->getIgrejaId()]);
        });
    }

    private static function textoOuNulo(mixed $valor, int $max): ?string
    {
        $texto = trim((string) $valor);

        return $texto === '' ? null : mb_substr($texto, 0, $max);
    }
}
