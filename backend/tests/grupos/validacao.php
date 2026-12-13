<?php

declare(strict_types=1);

use App\Domain\PacienteValidator;
use App\Domain\Regra\RegrasPaciente;
use App\Domain\ValidationResult;

/**
 * @param array<string, mixed> $troca
 * @return array<string, mixed>
 */
function dadosValidos(array $troca = []): array
{
    return $troca + [
    'nome' => 'Maria da Silva',
    'cpf' => '111.444.777-35',
    'rg' => 'MG-1234',
    'nome_genitora' => 'Ana Lima',
    'data_nascimento' => '1990-05-20',
    'telefone' => '62999991234',
    'email' => 'maria@email.com',
    'convenio' => 'Unimed',
];
}

function testeValidacao(): int
{
    $casos = 0;
    $validador = new PacienteValidator(RegrasPaciente::todas());

    $resultado = $validador->validar(dadosValidos());
    afirmarIgual(true, $resultado->valido(), 'aceita os quatro campos válidos');
    $casos++;
    afirmarIgual([], $resultado->erros(), 'sem erro quando aceita');
    $casos++;
    afirmarIgual('11144477735', $resultado->dados()['cpf'], 'normaliza o CPF para dígitos');
    $casos++;

    $espacos = $validador->validar(dadosValidos([
        'nome' => '  Maria   da   Silva  ',
        'nome_genitora' => " Ana\tLima ",
    ]));
    afirmarIgual(
        ['Maria da Silva', 'Ana Lima'],
        [$espacos->dados()['nome'], $espacos->dados()['nome_genitora']],
        'colapsa espaços repetidos nos nomes',
    );
    $casos++;

    $recusas = [
        'nome vazio' => [['nome' => ''], 'O nome é obrigatório.'],
        'nome curto' => [['nome' => 'Jo'], 'O nome deve ter no mínimo 3 caracteres.'],
        'nome com número' => [['nome' => 'Maria 2'], 'O nome contém caracteres inválidos.'],
        'nome longo demais' => [['nome' => str_repeat('a', 121)], 'O nome deve ter no máximo 120 caracteres.'],
        'cpf vazio' => [['cpf' => ''], 'O CPF é obrigatório.'],
        'cpf curto' => [['cpf' => '123'], 'O CPF deve conter 11 dígitos.'],
        'cpf com verificador errado' => [['cpf' => '111.444.777-36'], 'O CPF informado é inválido.'],
        'rg vazio' => [['rg' => ''], 'O RG é obrigatório.'],
        'rg curto' => [['rg' => '123'], 'O RG deve ter entre 4 e 20 caracteres.'],
        'rg com símbolo' => [['rg' => 'MG@1234'], 'O RG contém caracteres inválidos.'],
        'genitora vazia' => [['nome_genitora' => ''], 'O nome da genitora é obrigatório.'],
        'genitora curta' => [['nome_genitora' => 'Al'], 'O nome da genitora deve ter no mínimo 3 caracteres.'],
        'data vazia' => [['data_nascimento' => ''], 'A data de nascimento é obrigatória.'],
        'data inexistente' => [['data_nascimento' => '2023-02-30'], 'A data de nascimento é inválida.'],
        'data futura' => [['data_nascimento' => '2999-01-01'], 'A data de nascimento não pode ser futura.'],
        'data antiga demais' => [['data_nascimento' => '1800-01-01'], 'A data de nascimento é inválida.'],
        'telefone vazio' => [['telefone' => ''], 'O telefone é obrigatório.'],
        'telefone curto' => [['telefone' => '123'], 'O telefone deve ter 10 ou 11 dígitos, com DDD.'],
        'telefone com DDD inválido' => [['telefone' => '0199999999'], 'O DDD do telefone é inválido.'],
        'celular sem 9' => [['telefone' => '62899991234'], 'O celular deve começar com 9 após o DDD.'],
        'email inválido' => [['email' => 'maria@'], 'O e-mail informado é inválido.'],
        'convênio com símbolo' => [['convenio' => 'Uni@med'], 'O convênio contém caracteres inválidos.'],
    ];

    foreach ($recusas as $descricao => [$troca, $mensagem]) {
        $erros = $validador->validar(dadosValidos($troca))->erros();
        afirmarIgual([$mensagem], array_values($erros), "recusa $descricao com a mensagem certa");
        $casos++;
    }

    $naoTexto = $validador->validar(dadosValidos(['nome' => ['Maria']]));
    afirmarIgual('O nome é obrigatório.', $naoTexto->erros()['nome'] ?? '', 'campo que não é texto conta como vazio');
    $casos++;

    $formatados = $validador->validar(dadosValidos(['telefone' => '(62) 99999-1234', 'email' => 'Maria@Email.com']));
afirmarIgual(
    ['62999991234', 'maria@email.com'],
    [$formatados->dados()['telefone'], $formatados->dados()['email']],
    'normaliza telefone para dígitos e e-mail para minúsculas',
);
$casos++;

$opcionais = $validador->validar(dadosValidos(['email' => '', 'convenio' => '']));
afirmarIgual(true, $opcionais->valido(), 'e-mail e convênio são opcionais');
$casos++;

    $tudoErrado = $validador->validar(['nome' => '', 'cpf' => '', 'rg' => '', 'nome_genitora' => '']);
afirmarIgual(
    ['nome', 'cpf', 'rg', 'nome_genitora', 'data_nascimento', 'telefone'],
    array_keys($tudoErrado->erros()),
    'devolve um erro por campo obrigatório, todos os seis',
);
$casos++;

    return $casos;
}

function testeResultado(): int
{
    $casos = 0;

    $limpo = new ValidationResult(['nome' => 'Maria']);
    afirmarIgual(true, $limpo->valido(), 'resultado sem erro é válido');
    $casos++;

    $comFalha = $limpo->comErro('cpf', 'O CPF é obrigatório.');
    afirmarIgual(true, $limpo->valido(), 'comErro devolve nova instância e não altera a original');
    $casos++;
    afirmarIgual(false, $comFalha->valido(), 'o novo resultado é inválido');
    $casos++;
    afirmarIgual(['nome' => 'Maria'], $comFalha->dados(), 'e preserva os dados normalizados');
    $casos++;

    $segunda = $comFalha->comErro('cpf', 'outra mensagem');
    afirmarIgual(
        'O CPF é obrigatório.',
        $segunda->erros()['cpf'] ?? '',
        'acrescentar erro ao mesmo campo não sobrescreve o primeiro',
    );
    $casos++;

    return $casos;
}
