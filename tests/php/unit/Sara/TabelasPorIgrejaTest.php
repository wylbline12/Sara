<?php

declare(strict_types=1);

use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

/**
 * Trava de isolamento entre igrejas. Toda tabela com coluna *_igr_ID deve usar o filtro
 * automático por igreja (trait FiltroPorIgreja na classe Query). As tabelas abaixo existiam antes
 * da trava e filtram por igreja nos próprios serviços; elas só saem da lista (nunca entram).
 * Tabela nova com igreja sem o filtro automático faz este teste falhar.
 */
$legado = [
    'usuario_igreja_uig',
    'indisponibilidade_ind',
    'regra_conflito_rcf',
    'exclusividade_ministerio_exm',
    'liberacao_conflito_lib',
    'site_sit',
    'pagina_pag',
    'sermao_ser',
    'site_resposta_sre',
    'pagina_versao_pve',
    'filtro_pessoa_fpe',
    'questionario_qst',
    'questionario_resposta_qre',
    'push_inscricao_pin',
    'whatsapp_contato_wct',
    'consolidacao_csl',
    'celula_cel',
    'midia_mid',
    'meio_pagamento_mpg',
    'contribuicao_ctb',
    'inscricao_evento_iev',
    'inscricao_ins',
    'crianca_ficha_cfi',
    'checkin_infantil_cki',
    'louvor_musica_lmu',
    'louvor_lista_lls',
    'recurso_rec',
    'reserva_rsv',
    'emprestimo_emp',
    'manutencao_man',
    'trilha_tri',
    'caminhada_cam',
    'pedido_ora',
    'intercessor_itc',
    'atendimento_atd',
    'anotacao_ant',
    'acesso_sensivel_acs',
    'centro_custo_ccu',
    'lancamento_lan',
    'orcamento_orc',
    'pedido_titular_ptt',
];

$raiz = dirname(__DIR__, 4);
$schema = simplexml_load_file($raiz . '/orm/schema.xml');
$semFiltro = [];
$comFiltro = [];
foreach ($schema->table as $tabela) {
    $temIgreja = false;
    foreach ($tabela->column as $coluna) {
        if (preg_match('/_igr_ID$/i', (string) $coluna['name']) === 1) {
            $temIgreja = true;
        }
    }
    if (!$temIgreja) {
        continue;
    }
    $arquivo = $raiz . '/src/ChurchCRM/model/ChurchCRM/' . (string) $tabela['phpName'] . 'Query.php';
    $usa = is_file($arquivo) && str_contains((string) file_get_contents($arquivo), 'FiltroPorIgreja');
    $usa ? $comFiltro[] = (string) $tabela['name'] : $semFiltro[] = (string) $tabela['name'];
}

Assert::same([], array_values(array_diff($semFiltro, $legado)), 'tabela nova com igreja precisa usar FiltroPorIgreja');
Assert::same([], array_values(array_intersect($comFiltro, $legado)), 'tabela que já usa FiltroPorIgreja deve sair da lista legada');
