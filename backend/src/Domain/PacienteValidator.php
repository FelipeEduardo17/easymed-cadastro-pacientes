<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Regra\RegraCampo;

/**
 * Aplica uma lista de regras por campo. Não conhece nenhum campo em particular.
 */
final class PacienteValidator implements PacienteValidatorInterface
{
    /**
     * @param RegraCampo[] $regras
     */
    public function __construct(private readonly array $regras)
    {
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function validar(array $dados): ValidationResult
    {
        $normalizados = [];
        $erros = [];

        foreach ($this->regras as $regra) {
            $campo = $regra->campo();
            $valor = $regra->normalizar($this->texto($dados, $campo));

            $normalizados[$campo] = $valor;

            $erro = $regra->validar($valor);

            if ($erro !== null) {
                $erros[$campo] = $erro;
            }
        }

        return new ValidationResult($normalizados, $erros);
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function texto(array $dados, string $campo): string
    {
        $valor = $dados[$campo] ?? '';

        return is_scalar($valor) ? trim((string) $valor) : '';
    }
}