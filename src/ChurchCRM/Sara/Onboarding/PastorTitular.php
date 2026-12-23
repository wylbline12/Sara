<?php

namespace ChurchCRM\Sara\Onboarding;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Utils\EmailAddress;

/** A pessoa que é o pastor titular da igreja; o id dela fica em config_cfg (iPastorTitular). */
final class PastorTitular
{
    public const CONFIG = 'iPastorTitular';

    public static function pessoa(): ?Person
    {
        $id = SystemConfig::getIntValue(self::CONFIG);

        return $id > 0 ? PersonQuery::create()->findPk($id) : null;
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

    /**
     * Cria o pastor, ou atualiza o que já foi escolhido.
     *
     * @param array<string, mixed> $dados
     *
     * @return list<string> erros; [] quando gravou
     */
    public static function salvar(array $dados, int $autorId): array
    {
        $erros = self::validar($dados);
        if ($erros !== []) {
            return $erros;
        }
        $email = trim((string) ($dados['email'] ?? ''));
        $celular = trim((string) ($dados['celular'] ?? ''));
        $pessoa = self::pessoa() ?? (new Person())
            ->setIgrejaId(IgrejaContexto::id())
            ->setEnteredBy($autorId)
            ->setDateEntered(new \DateTime());
        $pessoa->setFirstName(trim((string) $dados['nome']))
            ->setLastName(trim((string) $dados['sobrenome']))
            ->setEmail($email !== '' ? $email : null)
            ->setCellPhone($celular !== '' ? $celular : null)
            ->save();
        SystemConfig::setValue(self::CONFIG, (string) $pessoa->getId());

        return [];
    }
}
