<?php

declare(strict_types=1);

namespace App\Domain\Regra;

final class RegraTelefone implements RegraCampo
{
    public function campo(): string
    {
        return 'telefone';
    }

    public function normalizar(string $valor): string
    {
        return preg_replace('/\D+/', '', $valor) ?? '';
    }

    public function validar(string $valor): ?string
    {
        if ($valor === '') {
            return 'O telefone é obrigatório.';
        }

        if (strlen($valor) !== 10 && strlen($valor) !== 11) {
            return 'O telefone deve ter 10 ou 11 dígitos, com DDD.';
        }

        if ((int) substr($valor, 0, 2) < 11) {
            return 'O DDD do telefone é inválido.';
        }

        if (strlen($valor) === 11 && $valor[2] !== '9') {
            return 'O celular deve começar com 9 após o DDD.';
        }

        return null;
    }
}