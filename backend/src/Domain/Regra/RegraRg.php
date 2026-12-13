<?php

declare(strict_types=1);

namespace App\Domain\Regra;

final class RegraRg implements RegraCampo
{
    private const MINIMO = 4;
    private const MAXIMO = 20;

    public function campo(): string
    {
        return 'rg';
    }

    public function normalizar(string $valor): string
    {
        return $valor;
    }

    public function validar(string $valor): ?string
    {
        if ($valor === '') {
            return 'O RG é obrigatório.';
        }

        if (mb_strlen($valor) < self::MINIMO || mb_strlen($valor) > self::MAXIMO) {
            return sprintf('O RG deve ter entre %d e %d caracteres.', self::MINIMO, self::MAXIMO);
        }

        if (preg_match('#^[A-Za-z0-9./\- ]+$#', $valor) !== 1) {
            return 'O RG contém caracteres inválidos.';
        }

        return null;
    }
}