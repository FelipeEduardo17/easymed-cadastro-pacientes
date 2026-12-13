<?php

declare(strict_types=1);

namespace App\Domain\Regra;

final class RegraConvenio implements RegraCampo
{
    private const MAXIMO = 60;

    public function campo(): string
    {
        return 'convenio';
    }

    public function normalizar(string $valor): string
    {
        return preg_replace('/\s+/u', ' ', $valor) ?? $valor;
    }

    public function validar(string $valor): ?string
    {
        if ($valor === '') {
            return null; // opcional
        }

        if (mb_strlen($valor) > self::MAXIMO) {
            return sprintf('O convênio deve ter no máximo %d caracteres.', self::MAXIMO);
        }

        if (preg_match("/^[\p{L}\p{N}][\p{L}\p{N} '.&-]*$/u", $valor) !== 1) {
            return 'O convênio contém caracteres inválidos.';
        }

        return null;
    }
}