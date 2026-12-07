<?php

namespace ChurchCRM\Sara\Igreja;

/**
 * Registro novo nasce na igreja ativa do usuário, salvo quando a igreja já foi definida.
 */
trait PertenceAIgreja
{
    protected function atribuirIgrejaAtiva(): void
    {
        if ($this->isColumnModified(static::COLUNA_IGREJA)) {
            return;
        }
        $igreja = IgrejaContexto::igrejaParaNovoRegistro();
        if ($igreja !== null) {
            $this->setIgrejaId($igreja);
        }
    }
}
