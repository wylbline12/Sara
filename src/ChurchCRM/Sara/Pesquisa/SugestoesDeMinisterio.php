<?php

namespace ChurchCRM\Sara\Pesquisa;

use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\Questionario;
use ChurchCRM\model\ChurchCRM\RespostaDoQuestionarioQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\Volunteer\Service\VolunteerAuthorizationService;
use ChurchCRM\Volunteer\Service\VolunteerMinistryService;
use InvalidArgumentException;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Do questionário para a ficha: as opções de escolha podem apontar um ministério, e quem marcou
 * uma delas aparece como sugestão de voluntário daquele ministério. Nada entra sozinho na equipe:
 * quem cuida do ministério confirma cada pessoa.
 */
final class SugestoesDeMinisterio
{
    /** Respostas lidas de uma vez para montar as sugestões. */
    private const LIMITE = 2000;

    /**
     * Ministérios apontados pelas opções que a resposta marcou, sem repetir.
     *
     * @param list<array<string, mixed>> $perguntas
     * @param array<string, mixed>       $respostas
     *
     * @return list<int>
     */
    public static function ministeriosMarcados(array $perguntas, array $respostas): array
    {
        $ids = [];
        foreach ($perguntas as $pergunta) {
            $mapa = is_array($pergunta['ministerios'] ?? null) ? $pergunta['ministerios'] : [];
            if ($mapa === []) {
                continue;
            }
            $dada = $respostas[$pergunta['id']] ?? null;
            foreach (is_array($dada) ? $dada : [$dada] as $opcao) {
                if (is_string($opcao) && isset($mapa[$opcao])) {
                    $ids[(int) $mapa[$opcao]] = true;
                }
            }
        }

        return array_keys($ids);
    }

    /** O questionário tem alguma opção ligada a um ministério? */
    public static function temMinisterios(Questionario $questionario): bool
    {
        foreach (QuestionarioService::perguntasDo($questionario) as $pergunta) {
            if (!empty($pergunta['ministerios'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Uma linha por pessoa que sugere algum ministério, pela resposta mais recente dela: a pessoa
     * ligada (ou a provável, achada pelo e-mail) e, para cada ministério, se ela já serve nele e se
     * o usuário pode incluí-la.
     *
     * @return list<array<string, mixed>>
     */
    public function lista(Questionario $questionario, User $usuario): array
    {
        $igrejaId = (int) $questionario->getIgrejaId();
        $perguntas = QuestionarioService::perguntasDo($questionario);
        $nomes = array_column((new QuestionarioService())->ministeriosDaIgreja($igrejaId), 'nome', 'id');
        $autorizacao = new VolunteerAuthorizationService();
        $ministerios = new VolunteerMinistryService($autorizacao);
        $equipes = [];
        $podeIncluir = [];
        $semEquipe = [];
        $linhas = [];
        $vistas = [];
        $respostas = RespostaDoQuestionarioQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByQuestionarioId((int) $questionario->getId())
            ->orderByCriadoEm(Criteria::DESC)
            ->limit(self::LIMITE)
            ->find();
        foreach ($respostas as $resposta) {
            $dadas = json_decode((string) $resposta->getRespostas(), true);
            $ids = array_values(array_filter(
                self::ministeriosMarcados($perguntas, is_array($dadas) ? $dadas : []),
                static fn (int $id): bool => isset($nomes[$id])
            ));
            if ($ids === []) {
                continue;
            }
            $pessoa = $resposta->getPessoaId() !== null ? PersonQuery::create()->filterByIgrejaId($igrejaId)->findPk((int) $resposta->getPessoaId()) : null;
            $provavel = $pessoa === null ? $this->pessoaPeloEmail($igrejaId, (string) ($resposta->getEmail() ?? '')) : null;
            if ($pessoa === null && $provavel === null && (string) ($resposta->getNome() ?? '') === '') {
                continue;
            }
            $quem = $pessoa !== null || $provavel !== null
                ? 'p' . (int) ($pessoa ?? $provavel)->getId()
                : 'c' . mb_strtolower((string) ($resposta->getEmail() ?: $resposta->getTelefone() ?: $resposta->getNome()));
            if (isset($vistas[$quem])) {
                continue;
            }
            $vistas[$quem] = true;
            $itens = [];
            foreach ($ids as $id) {
                $equipes[$id] ??= array_flip($ministerios->getPoolPersonIds($id));
                $podeIncluir[$id] ??= $autorizacao->canManageMinistry($usuario, $id);
                $semEquipe[$id] ??= $ministerios->getPoolGroup($id) === null;
                $itens[] = [
                    'id' => $id,
                    'nome' => $nomes[$id],
                    'jaServe' => $pessoa !== null && isset($equipes[$id][(int) $pessoa->getId()]),
                    'podeIncluir' => $podeIncluir[$id] && !$semEquipe[$id],
                    'semEquipe' => $semEquipe[$id],
                ];
            }
            $linhas[] = [
                'resposta' => (int) $resposta->getId(),
                'em' => $resposta->getCriadoEm()?->format('d/m/Y') ?? '',
                'nome' => (string) ($resposta->getNome() ?? ''),
                'email' => (string) ($resposta->getEmail() ?? ''),
                'pessoa' => $pessoa !== null ? self::pessoaParaJson($pessoa) : null,
                'provavel' => $provavel !== null ? self::pessoaParaJson($provavel) : null,
                'ministerios' => $itens,
            ];
        }

        return $linhas;
    }

    /** Liga a resposta à ficha de uma pessoa da mesma igreja. */
    public function ligar(Questionario $questionario, int $respostaId, int $pessoaId): void
    {
        $igrejaId = (int) $questionario->getIgrejaId();
        $resposta = RespostaDoQuestionarioQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByQuestionarioId((int) $questionario->getId())
            ->findPk($respostaId) ?? throw new InvalidArgumentException(gettext('Resposta não encontrada.'));
        if (PersonQuery::create()->filterByIgrejaId($igrejaId)->findPk($pessoaId) === null) {
            throw new InvalidArgumentException(gettext('Pessoa não encontrada nesta igreja.'));
        }
        $resposta->setPessoaId($pessoaId)->save();
    }

    /**
     * Inclui a pessoa ligada à resposta na equipe de voluntários do ministério, se a resposta
     * sugere esse ministério. A permissão sobre o ministério é conferida pelo serviço de ministérios.
     *
     * @return bool false quando a pessoa já estava na equipe
     */
    public function incluir(Questionario $questionario, int $respostaId, int $ministerioId, User $usuario): bool
    {
        $igrejaId = (int) $questionario->getIgrejaId();
        $resposta = RespostaDoQuestionarioQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByQuestionarioId((int) $questionario->getId())
            ->findPk($respostaId) ?? throw new InvalidArgumentException(gettext('Resposta não encontrada.'));
        if ($resposta->getPessoaId() === null) {
            throw new InvalidArgumentException(gettext('Ligue a resposta a uma ficha antes de incluir a pessoa.'));
        }
        $dadas = json_decode((string) $resposta->getRespostas(), true);
        $sugeridos = self::ministeriosMarcados(QuestionarioService::perguntasDo($questionario), is_array($dadas) ? $dadas : []);
        $daIgreja = array_column((new QuestionarioService())->ministeriosDaIgreja($igrejaId), 'id');
        if (!in_array($ministerioId, $sugeridos, true) || !in_array($ministerioId, $daIgreja, true)) {
            throw new InvalidArgumentException(gettext('Esta resposta não sugere esse ministério.'));
        }

        $ministerios = new VolunteerMinistryService();
        if ($ministerios->getPoolGroup($ministerioId) === null) {
            throw new InvalidArgumentException(gettext('Este ministério ainda não tem equipe de voluntários. Abra o ministério no painel para criá-la.'));
        }

        return $ministerios->addPoolMember($ministerioId, (int) $resposta->getPessoaId(), $usuario);
    }

    private function pessoaPeloEmail(int $igrejaId, string $email): ?Person
    {
        if ($email === '') {
            return null;
        }
        $achadas = PersonQuery::create()->filterByIgrejaId($igrejaId)->filterByEmail($email)->limit(2)->find();

        return count($achadas) === 1 ? $achadas->getFirst() : null;
    }

    /** @return array{id: int, nome: string, url: string} */
    private static function pessoaParaJson(Person $pessoa): array
    {
        return ['id' => (int) $pessoa->getId(), 'nome' => $pessoa->getFullName(), 'url' => $pessoa->getViewURI()];
    }
}
