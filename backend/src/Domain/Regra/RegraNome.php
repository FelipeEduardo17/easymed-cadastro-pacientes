<?php

declare(strict_types=1);

namespace App\Domain\Regra;

final class RegraNome implements RegraCampo
{
    private const MINIMO = 3;
    private const MAXIMO = 120;

    public function __construct(
        private readonly string $campo,
        private readonly string $rotulo,
    ) {
    }

    public function campo(): string
    {
        return $this->campo;
    }

    public function normalizar(string $valor): string
    {
        return preg_replace('/\s+/u', ' ', $valor) ?? $valor;
    }

    public function validar(string $valor): ?string
    {
        if ($valor === '') {
            return sprintf('O %s é obrigatório.', $this->rotulo);
        }

        if (mb_strlen($valor) < self::MINIMO) {
            return sprintf('O %s deve ter no mínimo %d caracteres.', $this->rotulo, self::MINIMO);
        }

        if (mb_strlen($valor) > self::MAXIMO) {
            return sprintf('O %s deve ter no máximo %d caracteres.', $this->rotulo, self::MAXIMO);
        }

        if (preg_match("/^[\p{L}][\p{L} '.-]*$/u", $valor) !== 1) {
            return sprintf('O %s contém caracteres inválidos.', $this->rotulo);
        }

        return null;
    }
}