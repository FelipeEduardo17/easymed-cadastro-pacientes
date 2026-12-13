<?php

declare(strict_types=1);

namespace App\Domain\Regra;

final class RegraEmail implements RegraCampo
{
    private const MAXIMO = 120;

    public function campo(): string
    {
        return 'email';
    }

    public function normalizar(string $valor): string
    {
        return mb_strtolower($valor);
    }

    public function validar(string $valor): ?string
    {
        if ($valor === '') {
            return null; // opcional
        }

        if (mb_strlen($valor) > self::MAXIMO) {
            return sprintf('O e-mail deve ter no máximo %d caracteres.', self::MAXIMO);
        }

        if (filter_var($valor, FILTER_VALIDATE_EMAIL) === false) {
            return 'O e-mail informado é inválido.';
        }

        return null;
    }
}