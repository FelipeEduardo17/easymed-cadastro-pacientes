<?php

declare(strict_types=1);

namespace App\Domain\Regra;

/**
 * Regra de um único campo: normaliza o valor e devolve a mensagem de erro, se houver.
 */
interface RegraCampo
{
    public function campo(): string;

    public function normalizar(string $valor): string;

    public function validar(string $valor): ?string;
}