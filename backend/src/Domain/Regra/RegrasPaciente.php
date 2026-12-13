<?php

declare(strict_types=1);

namespace App\Domain\Regra;

/**
 * Lista das regras do cadastro. Campo novo = regra nova registrada aqui.
 */
final class RegrasPaciente
{
    /**
     * @return RegraCampo[]
     */
    public static function todas(): array
    {
return [
    new RegraNome('nome', 'nome'),
    new RegraCpf(),
    new RegraRg(),
    new RegraNome('nome_genitora', 'nome da genitora'),
    new RegraDataNascimento(),
    new RegraTelefone(),
    new RegraEmail(),
    new RegraConvenio(),
];
    }
}