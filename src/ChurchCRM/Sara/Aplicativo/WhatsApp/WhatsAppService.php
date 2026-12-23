<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Aplicativo\WhatsApp;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\model\ChurchCRM\ContatoWhatsAppQuery;
use ChurchCRM\model\ChurchCRM\WhatsAppNaFila;
use ChurchCRM\model\ChurchCRM\WhatsAppNaFilaQuery;
use ChurchCRM\Sara\Brasil\Telefone;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Utils\LoggerUtils;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Envio pela conta do WhatsApp Business da igreja (Meta Cloud API). Quem gera uma mensagem a põe
 * na fila e segue; a rotina (cron) envia em lotes curtos, sem prender o pedido de ninguém. Uma
 * mensagem que falha volta para a fila algumas vezes; número sem WhatsApp não volta.
 */
final class WhatsAppService
{
    public const TEXTO = 'texto';
    public const MODELO = 'modelo';

    public const PENDENTE = 'pendente';
    public const ENVIANDO = 'enviando';
    public const ENVIADA = 'enviada';
    public const FALHOU = 'falhou';

    /** Quantas vezes uma mensagem é tentada antes de ficar como falha. */
    public const TENTATIVAS = 3;

    /** Quantas mensagens uma rodada da rotina envia, no máximo. */
    public const POR_RODADA = 50;

    /** Tempo de uma rodada, abaixo do limite de execução do PHP na hospedagem compartilhada. */
    public const SEGUNDOS_POR_RODADA = 20.0;

    /** Mensagem presa em "enviando" (a rodada caiu no meio) volta para a fila depois deste tempo. */
    private const MINUTOS_PRESA = 15;

    /** O número e o conteúdo das mensagens que já saíram (ou desistiram) são apagados depois disto. */
    private const DIAS_GUARDADA = 30;

    public function __construct(private readonly ?ProvedorWhatsApp $provedor = null)
    {
    }

    /** Ligado e com o ID do número e o token preenchidos. */
    public static function configurado(): bool
    {
        return SystemConfig::getBooleanValue('bWhatsAppAtivo')
            && trim((string) SystemConfig::getValue('sWhatsAppNumeroId')) !== ''
            && trim((string) SystemConfig::getValue('sWhatsAppToken')) !== '';
    }

    /** Os avisos usam o modelo aprovado com três variáveis (título, detalhes e link). */
    public static function avisosConfigurados(): bool
    {
        return self::configurado() && trim((string) SystemConfig::getValue('sWhatsAppModelo')) !== '';
    }

    public static function provedorDaConta(): ProvedorWhatsApp
    {
        return new WhatsAppCloud(
            trim((string) SystemConfig::getValue('sWhatsAppNumeroId')),
            trim((string) SystemConfig::getValue('sWhatsAppToken'))
        );
    }

    /**
     * Envia agora um texto livre. O WhatsApp só entrega texto livre a quem escreveu para a igreja
     * nas últimas 24 horas; fora disso, use um modelo.
     *
     * @throws FalhaNoWhatsApp
     * @throws \InvalidArgumentException quando o número não é válido
     */
    public function enviarTexto(string $telefone, string $texto): string
    {
        return $this->provedor()->enviarTexto($this->numeroOuErro($telefone), $texto);
    }

    /**
     * Envia agora um modelo aprovado pela Meta.
     *
     * @param list<string> $variaveis na ordem do modelo
     *
     * @throws FalhaNoWhatsApp
     * @throws \InvalidArgumentException quando o número não é válido
     */
    public function enviarModelo(string $telefone, string $modelo, string $idioma, array $variaveis): string
    {
        return $this->provedor()->enviarModelo($this->numeroOuErro($telefone), $modelo, $idioma, $variaveis);
    }

    /** Põe um texto livre na fila. Null quando o WhatsApp está desligado ou o número não serve. */
    public function enfileirarTexto(string $telefone, string $texto, string $origem, ?int $pessoaId = null): ?WhatsAppNaFila
    {
        return $this->enfileirar(self::TEXTO, $telefone, ['texto' => trim($texto)], $origem, $pessoaId);
    }

    /**
     * Põe um modelo na fila. Null quando o WhatsApp está desligado ou o número não serve.
     *
     * @param list<string> $variaveis na ordem do modelo
     */
    public function enfileirarModelo(string $telefone, string $modelo, string $idioma, array $variaveis, string $origem, ?int $pessoaId = null): ?WhatsAppNaFila
    {
        return $this->enfileirar(self::MODELO, $telefone, ['modelo' => $modelo, 'idioma' => $idioma, 'variaveis' => array_values($variaveis)], $origem, $pessoaId);
    }

    /** Um aviso no modelo da igreja (título, detalhes e link). Null quando os avisos estão desligados. */
    public function enfileirarAviso(string $telefone, string $titulo, string $corpo, string $url, string $origem, ?int $pessoaId = null): ?WhatsAppNaFila
    {
        if (!self::avisosConfigurados()) {
            return null;
        }

        return $this->enfileirarModelo(
            $telefone,
            trim((string) SystemConfig::getValue('sWhatsAppModelo')),
            trim((string) SystemConfig::getValue('sWhatsAppIdioma')) ?: 'pt_BR',
            [$titulo, $corpo, $url],
            $origem,
            $pessoaId
        );
    }

    /**
     * Uma rodada da fila: envia as mensagens cuja vez chegou, até o limite de mensagens ou de tempo.
     *
     * @return array{enviadas: int, falharam: int, adiadas: int, pendentes: int}
     */
    public function processar(?\DateTimeImmutable $agora = null, int $limite = self::POR_RODADA, float $segundos = self::SEGUNDOS_POR_RODADA): array
    {
        $agora ??= new \DateTimeImmutable();
        $resultado = ['enviadas' => 0, 'falharam' => 0, 'adiadas' => 0];
        if (self::configurado()) {
            $this->soltarPresas($agora);
            $this->apagarAntigas($agora);
            $resultado = $this->enviarDaFila($agora, $limite, $segundos);
        }

        return $resultado + ['pendentes' => WhatsAppNaFilaQuery::create()->filterBySituacao(self::PENDENTE)->count()];
    }

    /** Quanto esperar antes da próxima tentativa: 5 minutos, depois 30, depois 3 horas. */
    public static function proximaTentativa(int $tentativasFeitas, \DateTimeImmutable $agora): \DateTimeImmutable
    {
        $minutos = 5 * (6 ** max(0, min($tentativasFeitas, 4) - 1));

        return $agora->modify('+' . $minutos . ' minutes');
    }

    /** O que fica da mensagem depois de uma falha: volta para a fila, ou desiste. */
    public static function situacaoDepoisDaFalha(int $tentativasFeitas, bool $numeroInvalido): string
    {
        return $numeroInvalido || $tentativasFeitas >= self::TENTATIVAS ? self::FALHOU : self::PENDENTE;
    }

    /**
     * O conteúdo guardado na fila, conferido antes de enviar.
     *
     * @return array{texto: string}|array{modelo: string, idioma: string, variaveis: list<string>}
     *
     * @throws \UnexpectedValueException
     */
    public static function conteudo(string $tipo, string $json): array
    {
        $dados = json_decode($json, true);
        if ($tipo === self::TEXTO && is_array($dados) && is_string($dados['texto'] ?? null) && $dados['texto'] !== '') {
            return ['texto' => $dados['texto']];
        }
        if ($tipo === self::MODELO && is_array($dados) && is_string($dados['modelo'] ?? null) && $dados['modelo'] !== '' && is_array($dados['variaveis'] ?? null)) {
            return [
                'modelo' => $dados['modelo'],
                'idioma' => is_string($dados['idioma'] ?? null) && $dados['idioma'] !== '' ? $dados['idioma'] : 'pt_BR',
                'variaveis' => array_values(array_map('strval', $dados['variaveis'])),
            ];
        }

        throw new \UnexpectedValueException('Conteúdo da fila do WhatsApp inválido');
    }

    /** @param array<string, mixed> $conteudo */
    private function enfileirar(string $tipo, string $telefone, array $conteudo, string $origem, ?int $pessoaId): ?WhatsAppNaFila
    {
        $numero = Telefone::internacional($telefone);
        if (!self::configurado() || $numero === null) {
            return null;
        }
        $agora = new \DateTimeImmutable();
        $mensagem = (new WhatsAppNaFila())
            ->setIgrejaId(IgrejaContexto::igrejaParaNovoRegistro())
            ->setPessoaId($pessoaId !== null && $pessoaId > 0 ? $pessoaId : null)
            ->setTelefone($numero)
            ->setTipo($tipo)
            ->setConteudo((string) json_encode($conteudo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            ->setOrigem(mb_substr($origem, 0, 60))
            ->setSituacao(self::PENDENTE)
            ->setTentativas(0)
            ->setErro('')
            ->setCriadaEm($agora)
            ->setTentarApos($agora);
        $mensagem->save();

        return $mensagem;
    }

    /** @return array{enviadas: int, falharam: int, adiadas: int} */
    private function enviarDaFila(\DateTimeImmutable $agora, int $limite, float $segundos): array
    {
        $resultado = ['enviadas' => 0, 'falharam' => 0, 'adiadas' => 0];
        $inicio = microtime(true);
        $provedor = $this->provedor();
        $fila = WhatsAppNaFilaQuery::create()
            ->filterBySituacao(self::PENDENTE)
            ->filterByTentarApos($agora->format('Y-m-d H:i:s'), Criteria::LESS_EQUAL)
            ->orderByTentarApos()
            ->orderById()
            ->limit(max(1, $limite))
            ->find();
        foreach ($fila as $mensagem) {
            if (microtime(true) - $inicio > $segundos) {
                break;
            }
            if (!$this->reservar($mensagem, $agora)) {
                continue;
            }
            $tentativas = (int) $mensagem->getTentativas() + 1;

            try {
                $id = $this->entregar($provedor, $mensagem);
                $mensagem->setSituacao(self::ENVIADA)->setTentativas($tentativas)->setErro('')
                    ->setMensagemId($id !== '' ? mb_substr($id, 0, 128) : null)->setEnviadaEm(new \DateTimeImmutable())->save();
                $resultado['enviadas']++;
            } catch (FalhaNoWhatsApp $falha) {
                if ($falha->contaRecusada) {
                    // Token vencido ou número da igreja desligado: nenhuma mensagem vai sair agora,
                    // e a culpa não é da mensagem. Ela volta sem gastar tentativa.
                    $mensagem->setSituacao(self::PENDENTE)->setErro(mb_substr($falha->getMessage(), 0, 255))->setTentarApos(self::proximaTentativa(1, $agora))->save();
                    LoggerUtils::getAppLogger()->warning('WhatsApp: a Meta recusou a conta da igreja', ['erro' => $falha->getMessage()]);
                    $resultado['adiadas']++;

                    break;
                }
                $resultado[$this->registrarFalha($mensagem, $tentativas, $falha->getMessage(), $falha->numeroInvalido, $agora) === self::FALHOU ? 'falharam' : 'adiadas']++;
            } catch (\Throwable $erro) {
                LoggerUtils::getAppLogger()->warning('WhatsApp: mensagem da fila não enviada', ['id' => $mensagem->getId(), 'erro' => $erro->getMessage()]);
                $resultado[$this->registrarFalha($mensagem, $tentativas, $erro->getMessage(), $erro instanceof \UnexpectedValueException, $agora) === self::FALHOU ? 'falharam' : 'adiadas']++;
            }
        }

        return $resultado;
    }

    /** Marca a mensagem como "enviando" só se ninguém pegou antes (duas rodadas ao mesmo tempo). */
    private function reservar(WhatsAppNaFila $mensagem, \DateTimeImmutable $agora): bool
    {
        $reservou = WhatsAppNaFilaQuery::create()
            ->filterById((int) $mensagem->getId())
            ->filterBySituacao(self::PENDENTE)
            ->update(['Situacao' => self::ENVIANDO, 'TentarApos' => $agora->format('Y-m-d H:i:s')]) === 1;
        if ($reservou) {
            // O objeto passa a refletir o banco; sem isso, voltar para "pendente" não seria gravado.
            $mensagem->setSituacao(self::ENVIANDO)->setTentarApos($agora)->resetModified();
        }

        return $reservou;
    }

    private function entregar(ProvedorWhatsApp $provedor, WhatsAppNaFila $mensagem): string
    {
        $conteudo = self::conteudo((string) $mensagem->getTipo(), (string) $mensagem->getConteudo());
        $numero = (string) $mensagem->getTelefone();

        return isset($conteudo['texto'])
            ? $provedor->enviarTexto($numero, $conteudo['texto'])
            : $provedor->enviarModelo($numero, $conteudo['modelo'], $conteudo['idioma'], $conteudo['variaveis']);
    }

    private function registrarFalha(WhatsAppNaFila $mensagem, int $tentativas, string $erro, bool $semVolta, \DateTimeImmutable $agora): string
    {
        $situacao = self::situacaoDepoisDaFalha($tentativas, $semVolta);
        $mensagem->setSituacao($situacao)->setTentativas($tentativas)->setErro(mb_substr($erro, 0, 255))
            ->setTentarApos(self::proximaTentativa($tentativas, $agora))->save();
        if ($situacao === self::FALHOU) {
            LoggerUtils::getAppLogger()->warning('WhatsApp: mensagem da fila não entregue', ['id' => $mensagem->getId(), 'origem' => $mensagem->getOrigem(), 'erro' => $erro]);
        }
        if ($semVolta && $mensagem->getPessoaId() !== null) {
            // O número não tem WhatsApp ou bloqueou a igreja: quem tinha aceitado volta a escolher no portal.
            ContatoWhatsAppQuery::create()->filterByPessoaId((int) $mensagem->getPessoaId())->filterByTelefone((string) $mensagem->getTelefone())->delete();
        }

        return $situacao;
    }

    private function soltarPresas(\DateTimeImmutable $agora): void
    {
        WhatsAppNaFilaQuery::create()
            ->filterBySituacao(self::ENVIANDO)
            ->filterByTentarApos($agora->modify('-' . self::MINUTOS_PRESA . ' minutes')->format('Y-m-d H:i:s'), Criteria::LESS_THAN)
            ->update(['Situacao' => self::PENDENTE]);
    }

    private function apagarAntigas(\DateTimeImmutable $agora): void
    {
        WhatsAppNaFilaQuery::create()
            ->filterBySituacao([self::ENVIADA, self::FALHOU], Criteria::IN)
            ->filterByCriadaEm($agora->modify('-' . self::DIAS_GUARDADA . ' days')->format('Y-m-d H:i:s'), Criteria::LESS_THAN)
            ->delete();
    }

    private function numeroOuErro(string $telefone): string
    {
        return Telefone::internacional($telefone) ?? throw new \InvalidArgumentException(gettext('Digite um celular com DDD, por exemplo (11) 98765-4321.'));
    }

    private function provedor(): ProvedorWhatsApp
    {
        return $this->provedor ?? self::provedorDaConta();
    }
}
