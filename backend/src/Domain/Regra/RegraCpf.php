<?php

declare(strict_types=1);

namespace App\Domain\Regra;

use App\Domain\Cpf;

final class RegraCpf implements RegraCampo
{
    public function campo(): string
    {
        return 'cpf';
    }

    public function normalizar(string $valor): string
    {
        return preg_replace('/\D+/', '', $valor) ?? '';
    }

    public function validar(string $valor): ?string
    {
        if ($valor === '') {
            return 'O CPF é obrigatório.';
        }

        if (strlen($valor) !== 11) {
            return 'O CPF deve conter 11 dígitos.';
        }

        if (!(new Cpf($valor))->valido()) {
            return 'O CPF informado é inválido.';
        }

        return null;
    }
}