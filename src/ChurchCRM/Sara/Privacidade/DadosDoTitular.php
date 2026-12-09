<?php

namespace ChurchCRM\Sara\Privacidade;

use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\UserQuery;
use ChurchCRM\Service\CustomFieldService;
use ChurchCRM\Utils\LoggerUtils;
use Propel\Runtime\Propel;

/**
 * Os dados de uma pessoa reunidos para ela levar (LGPD, art. 18, II e V) e a anonimização quando ela
 * pede para apagar (art. 18, VI). O que a lei manda guardar, como contribuições e pagamentos, fica
 * (art. 16, I).
 */
final class DadosDoTitular
{
    public const TIPO_ACESSO = 'dados_titular';

    /**
     * Consultas por seção. Anotações pastorais e observações internas ficam de fora: o encarregado
     * decide, no pedido de acesso, o que delas entregar.
     *
     * @return array<string, string>
     */
    private static function secoes(): array
    {
        return [
            'grupos' => 'SELECT g.grp_Name grupo FROM person2group2role_p2g2r p JOIN group_grp g ON g.grp_ID = p.p2g2r_grp_ID WHERE p.p2g2r_per_ID = :p',
            'presencas_em_eventos' => 'SELECT e.event_title evento, e.event_start inicio, a.checkin_date entrada, a.checkout_date saida FROM event_attend a JOIN events_event e ON e.event_id = a.event_id WHERE a.person_id = :p ORDER BY e.event_start',
            'celulas' => 'SELECT c.cel_Nome celula, m.cmb_Desde desde FROM celula_membro_cmb m JOIN celula_cel c ON c.cel_ID = m.cmb_cel_ID WHERE m.cmb_per_ID = :p',
            'presencas_em_celulas' => 'SELECT c.cel_Nome celula, r.crl_Data data FROM celula_presenca_cpr p JOIN celula_relatorio_crl r ON r.crl_ID = p.cpr_crl_ID JOIN celula_cel c ON c.cel_ID = r.crl_cel_ID WHERE p.cpr_per_ID = :p ORDER BY r.crl_Data',
            'consolidacao' => 'SELECT csl_Etapa etapa, csl_Origem origem, csl_Encerrado encerrado, csl_CriadoEm inicio FROM consolidacao_csl WHERE csl_per_ID = :p',
            'discipulado' => 'SELECT t.tri_Nome trilha, c.cam_Inicio inicio, c.cam_Status situacao, c.cam_ConcluidaEm concluida_em FROM caminhada_cam c JOIN trilha_tri t ON t.tri_ID = c.cam_tri_ID WHERE c.cam_per_ID = :p',
            'pedidos_de_oracao' => 'SELECT ora_Categoria categoria, ora_Texto texto, ora_Privacidade privacidade, ora_Status situacao, ora_Testemunho testemunho, ora_CriadoEm criado_em FROM pedido_ora WHERE ora_per_ID = :p',
            'atendimentos_pastorais' => 'SELECT atd_Tipo tipo, atd_Status situacao, atd_Inicio inicio, atd_Motivo motivo, atd_CriadoEm pedido_em FROM atendimento_atd WHERE atd_per_ID = :p',
            'escalas' => 'SELECT o.vocc_OccurrenceDate data, s.vsch_Name escala, g.vasg_Status situacao FROM volunteer_assignment_vasg g JOIN volunteer_occurrence_vocc o ON o.vocc_ID = g.vasg_vocc_ID JOIN volunteer_schedule_vsch s ON s.vsch_ID = o.vocc_vsch_ID WHERE g.vasg_per_ID = :p ORDER BY o.vocc_OccurrenceDate',
            'indisponibilidades' => 'SELECT * FROM indisponibilidade_ind WHERE ind_per_ID = :p',
            'inscricoes_em_eventos' => 'SELECT ins_Codigo codigo, ins_Nome nome, ins_Email email, ins_Telefone telefone, ins_Valor valor, ins_Status situacao, ins_CriadaEm criada_em FROM inscricao_ins WHERE ins_per_ID = :p',
            'contribuicoes_online' => 'SELECT ctb_Codigo codigo, ctb_Nome nome, ctb_Email email, ctb_Valor valor, ctb_Forma forma, ctb_Status situacao, ctb_CriadaEm criada_em, ctb_PagaEm paga_em FROM contribuicao_ctb WHERE ctb_per_ID = :p',
            'contribuicoes_registradas' => 'SELECT plg_date data, plg_amount valor, plg_method forma, f.fun_Name fundo FROM pledge_plg LEFT JOIN donationfund_fun f ON f.fun_ID = plg_fundID WHERE plg_PledgeOrPayment = \'Payment\' AND (plg_PerID = :p OR (plg_FamID = :f AND plg_FamID > 0)) ORDER BY plg_date',
            'formularios_do_site' => 'SELECT sre_Tipo tipo, sre_Nome nome, sre_Email email, sre_Telefone telefone, sre_Mensagem mensagem, sre_CriadoEm enviado_em FROM site_resposta_sre WHERE sre_per_ID = :p',
            'questionarios' => 'SELECT q.qst_Titulo questionario, r.qre_Respostas respostas, r.qre_CriadoEm respondido_em FROM questionario_resposta_qre r JOIN questionario_qst q ON q.qst_ID = r.qre_qst_ID WHERE r.qre_per_ID = :p',
            'ficha_infantil' => 'SELECT * FROM crianca_ficha_cfi WHERE cfi_per_ID = :p',
            'whatsapp' => 'SELECT wct_Telefone telefone, wct_AceitoEm aceito_em FROM whatsapp_contato_wct WHERE wct_per_ID = :p',
            'pedidos_sobre_os_dados' => 'SELECT ptt_Tipo tipo, ptt_Detalhe detalhe, ptt_Status situacao, ptt_Resposta resposta, ptt_CriadoEm pedido_em, ptt_AtendidoEm respondido_em FROM pedido_titular_ptt WHERE ptt_per_ID = :p',
        ];
    }

    /** @return array<string, mixed> */
    public function exportar(Person $pessoa, bool $peloProprio): array
    {
        $id = (int) $pessoa->getId();
        $data = static fn (?\DateTimeInterface $d, string $formato = 'Y-m-d'): ?string => $d?->format($formato);
        $dados = [
            'gerado_em' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            'pessoa' => [
                'nome' => trim($pessoa->getFirstName() . ' ' . $pessoa->getMiddleName() . ' ' . $pessoa->getLastName()),
                'tratamento' => (string) $pessoa->getTitle(),
                'cpf' => (string) $pessoa->getCpf(),
                'nascimento' => sprintf('%04d-%02d-%02d', (int) $pessoa->getBirthYear(), (int) $pessoa->getBirthMonth(), (int) $pessoa->getBirthDay()),
                'email' => (string) $pessoa->getEmail(),
                'email_trabalho' => (string) $pessoa->getWorkEmail(),
                'celular' => (string) $pessoa->getCellPhone(),
                'telefone' => (string) $pessoa->getHomePhone(),
                'telefone_trabalho' => (string) $pessoa->getWorkPhone(),
                'endereco' => array_filter([$pessoa->getAddress1(), $pessoa->getAddress2(), $pessoa->getCity(), $pessoa->getState(), $pessoa->getZip(), $pessoa->getCountry()]),
                'redes' => array_filter(['facebook' => $pessoa->getFacebook(), 'twitter' => $pessoa->getTwitter(), 'linkedin' => $pessoa->getLinkedIn()]),
                'membro_desde' => $data($pessoa->getMembershipDate()),
                'cadastrado_em' => $data($pessoa->getDateEntered(), 'Y-m-d H:i'),
                'igreja' => $pessoa->getIgreja()?->getNome(),
            ],
            'consentimento' => [
                'em' => $data($pessoa->getLgpdConsentimentoEm(), 'Y-m-d H:i'),
                'origem' => $pessoa->getLgpdConsentimentoOrigem(),
            ],
        ];
        $familia = $pessoa->getFamily();
        if ($familia !== null) {
            $dados['familia'] = [
                'nome' => (string) $familia->getName(),
                'endereco' => array_values(array_filter([$familia->getAddress1(), $familia->getAddress2(), $familia->getCity(), $familia->getState(), $familia->getZip(), $familia->getCountry()])),
                'telefone' => (string) $familia->getHomePhone(),
            ];
        }
        try {
            $dados['campos_personalizados'] = (new CustomFieldService())->personValuesForDataSubject($id);
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->warning('Campos personalizados fora da exportação: ' . $erro->getMessage());
        }

        $conexao = Propel::getConnection();
        foreach (self::secoes() as $secao => $sql) {
            try {
                $comando = $conexao->prepare($sql);
                $parametros = ['p' => $id];
                if (str_contains($sql, ':f')) {
                    $parametros['f'] = (int) $pessoa->getFamId();
                }
                $comando->execute($parametros);
                $linhas = $comando->fetchAll(\PDO::FETCH_ASSOC);
                if ($linhas !== []) {
                    $dados[$secao] = $linhas;
                }
            } catch (\Throwable $erro) {
                LoggerUtils::getAppLogger()->warning("Seção {$secao} fora da exportação: " . $erro->getMessage());
            }
        }
        if (!$peloProprio) {
            RegistroDeAcesso::registrar(self::TIPO_ACESSO, RegistroDeAcesso::EXPORTAR, (int) $pessoa->getIgrejaId(), $id);
        }

        return $dados;
    }

    /** Por que a pessoa não pode ser anonimizada agora; null quando pode. */
    public function impedimento(Person $pessoa): ?string
    {
        if (UserQuery::create()->findPk((int) $pessoa->getId()) !== null) {
            return gettext('Essa pessoa tem acesso ao sistema. Remova o usuário dela antes de anonimizar.');
        }
        if ($pessoa->getDateDeactivated() !== null && $pessoa->getLastName() === self::sobrenomeAnonimo()) {
            return gettext('Essa pessoa já foi anonimizada.');
        }

        return null;
    }

    public static function sobrenomeAnonimo(): string
    {
        return gettext('(anonimizado)');
    }

    /**
     * Apaga o que identifica a pessoa e os registros sensíveis ligados a ela. Ficam os números
     * (presenças, escalas) e o que a lei manda guardar (contribuições e pagamentos).
     */
    public function anonimizar(Person $pessoa): void
    {
        $id = (int) $pessoa->getId();
        $conexao = Propel::getConnection();
        $conexao->beginTransaction();
        try {
            $pessoa->deletePhoto();
            $pessoa
                ->setTitle('')->setFirstName(gettext('Titular'))->setMiddleName('')->setLastName(self::sobrenomeAnonimo())->setSuffix('')
                ->setAddress1('')->setAddress2('')->setCity('')->setState('')->setZip('')->setCountry('')
                ->setHomePhone('')->setWorkPhone('')->setCellPhone('')->setEmail('')->setWorkEmail('')
                ->setBirthMonth(0)->setBirthDay(0)->setBirthYear(null)->setGender(0)
                ->setFacebook('')->setTwitter('')->setLinkedIn('')->setCpf(null)->setExternalId(null)
                ->setFamId(0)
                ->setLgpdConsentimentoEm(null)->setLgpdConsentimentoOrigem(null)
                ->setDateDeactivated(new \DateTimeImmutable('today'))
                ->save($conexao);
            (new CustomFieldService())->clearPersonValues($id);
            foreach ([
                'DELETE FROM note_nte WHERE nte_per_ID = :p',
                'DELETE FROM person2group2role_p2g2r WHERE p2g2r_per_ID = :p',
                'DELETE FROM celula_membro_cmb WHERE cmb_per_ID = :p',
                'DELETE FROM consolidacao_contato_cct WHERE cct_csl_ID IN (SELECT csl_ID FROM consolidacao_csl WHERE csl_per_ID = :p)',
                'DELETE FROM consolidacao_csl WHERE csl_per_ID = :p',
                'DELETE FROM oracao_orr WHERE orr_per_ID = :p',
                'DELETE FROM oracao_orr WHERE orr_ora_ID IN (SELECT ora_ID FROM pedido_ora WHERE ora_per_ID = :p)',
                'DELETE FROM pedido_ora WHERE ora_per_ID = :p',
                'DELETE FROM intercessor_itc WHERE itc_per_ID = :p',
                'DELETE FROM anotacao_ant WHERE ant_per_ID = :p',
                'DELETE FROM atendimento_atd WHERE atd_per_ID = :p',
                'DELETE FROM crianca_ficha_cfi WHERE cfi_per_ID = :p',
                'DELETE FROM indisponibilidade_ind WHERE ind_per_ID = :p',
                'DELETE FROM push_inscricao_pin WHERE pin_per_ID = :p',
                'DELETE FROM whatsapp_contato_wct WHERE wct_per_ID = :p',
                'DELETE FROM site_resposta_sre WHERE sre_per_ID = :p',
                'UPDATE questionario_resposta_qre SET qre_Nome = NULL, qre_Email = NULL, qre_Telefone = NULL, qre_per_ID = NULL WHERE qre_per_ID = :p',
            ] as $sql) {
                $conexao->prepare($sql)->execute(['p' => $id]);
            }
            $conexao->commit();
        } catch (\Throwable $erro) {
            $conexao->rollBack();

            throw $erro;
        }
        RegistroDeAcesso::registrar(self::TIPO_ACESSO, RegistroDeAcesso::ANONIMIZAR, (int) $pessoa->getIgrejaId(), $id);
    }
}
