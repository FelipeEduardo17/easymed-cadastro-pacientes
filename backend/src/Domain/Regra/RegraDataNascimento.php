<?php

declare(strict_types=1);

namespace App\Domain\Regra;

use DateTimeImmutable;

final class RegraDataNascimento implements RegraCampo
{
    private const ANO_MINIMO = 1900;

    public function __construct(private readonly ?DateTimeImmutable $hoje = null)
    {
    }

    public function campo(): string
    {
        return 'data_nascimento';
    }

    public function normalizar(string $valor): string
    {
        return $valor;
    }

    public function validar(string $valor): ?string
    {
        if ($valor === '') {
            return 'A data de nascimento é obrigatória.';
        }

        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        $erros = DateTimeImmutable::getLastErrors();

        if ($data === false || ($erros !== false && ($erros['warning_count'] > 0 || $erros['error_count'] > 0))) {
            return 'A data de nascimento é inválida.';
        }

        $hoje = $this->hoje ?? new DateTimeImmutable('today');

        if ($data > $hoje) {
            return 'A data de nascimento não pode ser futura.';
        }

        if ((int) $data->format('Y') < self::ANO_MINIMO) {
            return 'A data de nascimento é inválida.';
        }

        return null;
    }
}