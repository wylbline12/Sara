<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Revisao;

use ChurchCRM\model\ChurchCRM\CandidatoDaRevisao;
use ChurchCRM\model\ChurchCRM\FichaDaRevisao;
use ChurchCRM\model\ChurchCRM\FichaDaRevisaoQuery;
use ChurchCRM\Sara\Contribuicao\ContribuicaoService;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Privacidade\RegistroDeAcesso;
use ChurchCRM\Utils\DateTimeUtils;

/**
 * A ficha de inscrição da Revisão de Vidas: contato de emergência, saúde e o aceite do uso dos
 * dados. O líder gera um link com código e a própria pessoa preenche; ao enviar, ela avança
 * sozinha para a etapa "ficha" do funil.
 */
final class FichaDaRevisaoService
{
    public const CAMISETAS = ['PP', 'P', 'M', 'G', 'GG', 'XG'];

    /** Campos de texto livre: nome => tamanho máximo. */
    private const TEXTOS = [
        'telefone' => 30,
        'email' => 100,
        'emergenciaNome' => 100,
        'emergenciaTelefone' => 30,
        'emergenciaParentesco' => 40,
        'saude' => 2000,
        'alergias' => 2000,
        'medicamentos' => 2000,
        'alimentacao' => 2000,
        'observacoes' => 2000,
    ];

    public function __construct(private readonly RevisaoDeVidasService $revisao = new RevisaoDeVidasService())
    {
    }

    /**
     * Confere e limpa o que veio do formulário.
     *
     * @throws \InvalidArgumentException
     *
     * @return array<string, string|null> os campos da ficha, vazios como null
     */
    public static function validar(array $dados, string $hoje): array
    {
        $limpo = [];
        foreach (self::TEXTOS as $campo => $tamanho) {
            $valor = is_string($dados[$campo] ?? null) ? trim($dados[$campo]) : '';
            $limpo[$campo] = $valor === '' ? null : mb_substr($valor, 0, $tamanho);
        }
        if ($limpo['emergenciaNome'] === null || $limpo['emergenciaTelefone'] === null) {
            throw new \InvalidArgumentException(gettext('Informe quem avisar em caso de emergência e o telefone dessa pessoa.'));
        }
        if (preg_match_all('/[0-9]/', $limpo['emergenciaTelefone']) < 8) {
            throw new \InvalidArgumentException(gettext('Confira o telefone de emergência, com DDD.'));
        }
        if ($limpo['email'] !== null && filter_var($limpo['email'], FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException(gettext('Confira o e-mail.'));
        }
        $nascimento = is_string($dados['nascimento'] ?? null) ? trim($dados['nascimento']) : '';
        $limpo['nascimento'] = null;
        if ($nascimento !== '') {
            $data = DateTimeUtils::parseIsoDate($nascimento, 1900);
            if ($data === '' || $data >= $hoje) {
                throw new \InvalidArgumentException(gettext('Confira a data de nascimento.'));
            }
            $limpo['nascimento'] = $data;
        }
        $camiseta = is_string($dados['camiseta'] ?? null) ? $dados['camiseta'] : '';
        $limpo['camiseta'] = in_array($camiseta, self::CAMISETAS, true) ? $camiseta : null;
        if (($dados['aceite'] ?? '') !== '1') {
            throw new \InvalidArgumentException(gettext('Para enviar, autorize o uso dos seus dados pela equipe da Revisão.'));
        }

        return $limpo;
    }

    public function fichaDo(CandidatoDaRevisao $candidato): ?FichaDaRevisao
    {
        return FichaDaRevisaoQuery::create()->findOneByCandidatoId((int) $candidato->getId());
    }

    /** A ficha para alguém da equipe ler: saúde, alergias e remédios são dado sensível, e a leitura fica na auditoria. */
    public function lerFichaDo(CandidatoDaRevisao $candidato): ?FichaDaRevisao
    {
        $ficha = $this->fichaDo($candidato);
        if ($ficha !== null && $ficha->getPreenchidaEm() !== null) {
            RegistroDeAcesso::registrar(RegistroDeAcesso::TIPO_FICHA_DA_REVISAO, RegistroDeAcesso::VER, IgrejaContexto::id(), (int) $candidato->getPessoaId(), (int) $ficha->getId());
        }

        return $ficha;
    }

    /** A ficha do candidato, criada com um código novo na primeira vez. */
    public function linkDa(CandidatoDaRevisao $candidato): FichaDaRevisao
    {
        $ficha = $this->fichaDo($candidato);
        if ($ficha !== null) {
            return $ficha;
        }
        $ficha = (new FichaDaRevisao())
            ->setCandidatoId((int) $candidato->getId())
            ->setCodigo(ContribuicaoService::novoCodigo())
            ->setCriadaEm(new \DateTimeImmutable());
        $ficha->save();

        return $ficha;
    }

    public function porCodigo(string $codigo): ?FichaDaRevisao
    {
        return preg_match('/^[A-Za-z0-9]{25}$/', $codigo) === 1 ? FichaDaRevisaoQuery::create()->findOneByCodigo($codigo) : null;
    }

    /**
     * Grava a ficha e, se a pessoa ainda estava antes da etapa "ficha", leva ela para lá.
     *
     * @throws \InvalidArgumentException
     */
    public function preencher(FichaDaRevisao $ficha, CandidatoDaRevisao $candidato, array $dados, int $autorId): void
    {
        $agora = new \DateTimeImmutable();
        $limpo = self::validar($dados, $agora->format('Y-m-d'));
        $primeiraVez = $ficha->getPreenchidaEm() === null;
        $ficha->setNascimento($limpo['nascimento'])
            ->setTelefone($limpo['telefone'])
            ->setEmail($limpo['email'])
            ->setEmergenciaNome($limpo['emergenciaNome'])
            ->setEmergenciaTelefone($limpo['emergenciaTelefone'])
            ->setEmergenciaParentesco($limpo['emergenciaParentesco'])
            ->setSaude($limpo['saude'])
            ->setAlergias($limpo['alergias'])
            ->setMedicamentos($limpo['medicamentos'])
            ->setAlimentacao($limpo['alimentacao'])
            ->setCamiseta($limpo['camiseta'])
            ->setObservacoes($limpo['observacoes'])
            ->setAceiteEm($agora)
            ->setPreenchidaEm($agora)
            ->save();
        $this->revisao->registrar($candidato, 'ficha', $primeiraVez ? gettext('Ficha de inscrição preenchida') : gettext('Ficha de inscrição atualizada'), $autorId);
        if (self::antesDaFicha((string) $candidato->getEtapa()) && !$candidato->getDesistiu()) {
            $this->revisao->mover($candidato, 'ficha', $autorId);
        }
    }

    /** A pessoa ainda não chegou na etapa "ficha". */
    public static function antesDaFicha(string $etapa): bool
    {
        $atual = array_search($etapa, RevisaoDeVidasService::ETAPAS, true);

        return $atual !== false && $atual < array_search('ficha', RevisaoDeVidasService::ETAPAS, true);
    }
}
