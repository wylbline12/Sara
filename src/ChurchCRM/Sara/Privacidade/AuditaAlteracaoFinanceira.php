<?php

namespace ChurchCRM\Sara\Privacidade;

use ChurchCRM\Sara\Igreja\IgrejaContexto;
use Propel\Runtime\Connection\ConnectionInterface;
use Propel\Runtime\Map\TableMap;

/**
 * Para um modelo do financeiro: cada criação, mudança e exclusão vai para a auditoria, com os
 * campos que mudaram. Fica no modelo, e não nas telas, para que nenhum caminho escape (a tela, a
 * API, a conciliação, o webhook do PIX). Uma atualização em massa pela consulta não passa por aqui.
 */
trait AuditaAlteracaoFinanceira
{
    /** @var list<string> */
    private array $camposMudadosNaAuditoria = [];

    abstract protected function rotuloNaAuditoria(): string;

    /** Linhas que entram e saem em lote (as de um extrato) só registram quando mudam uma a uma. */
    protected function fazParteDeUmLote(): bool
    {
        return false;
    }

    public function preUpdate(?ConnectionInterface $con = null): bool
    {
        $mapa = static::TABLE_MAP;
        $this->camposMudadosNaAuditoria = array_values(array_map(
            static fn (string $coluna): string => (string) $mapa::translateFieldName($coluna, TableMap::TYPE_COLNAME, TableMap::TYPE_PHPNAME),
            $this->getModifiedColumns()
        ));

        return parent::preUpdate($con);
    }

    public function postInsert(?ConnectionInterface $con = null): void
    {
        parent::postInsert($con);
        if (!$this->fazParteDeUmLote()) {
            $this->registrarNaAuditoria(RegistroDeAcesso::CRIAR, '');
        }
    }

    public function postUpdate(?ConnectionInterface $con = null): void
    {
        parent::postUpdate($con);
        $campos = array_diff($this->camposMudadosNaAuditoria, ['AtualizadoEm']);
        $this->camposMudadosNaAuditoria = [];
        if ($campos !== []) {
            $this->registrarNaAuditoria(RegistroDeAcesso::EDITAR, implode(', ', $campos));
        }
    }

    public function postDelete(?ConnectionInterface $con = null): void
    {
        parent::postDelete($con);
        if (!$this->fazParteDeUmLote()) {
            $this->registrarNaAuditoria(RegistroDeAcesso::EXCLUIR, '');
        }
    }

    private function registrarNaAuditoria(string $acao, string $campos): void
    {
        $id = (int) $this->getPrimaryKey();
        $detalhe = sprintf('%s #%d', $this->rotuloNaAuditoria(), $id);
        RegistroDeAcesso::registrar(
            RegistroDeAcesso::TIPO_FINANCEIRO,
            $acao,
            IgrejaContexto::id(),
            null,
            $id,
            $campos === '' ? $detalhe : $detalhe . ': ' . $campos
        );
    }
}
