<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Cpf;
use App\Domain\Paciente;
use PDO;

final class PdoPacienteRepository implements PacienteRepository
{
private const COLUMNS = 'id, nome, cpf, rg, nome_genitora, data_nascimento, telefone, email, convenio';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function todos(): array
    {
        $statement = $this->pdo->query(
            'SELECT ' . self::COLUMNS . ' FROM pacientes ORDER BY nome COLLATE NOCASE, id',
        );

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function buscar(int $id): ?Paciente
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM pacientes WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function buscarPorCpf(string $cpf): ?Paciente
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM pacientes WHERE cpf = :cpf');
        $statement->execute(['cpf' => $cpf]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function criar(Paciente $paciente): Paciente
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO pacientes (nome, cpf, rg, nome_genitora, data_nascimento, telefone, email, convenio)
 VALUES (:nome, :cpf, :rg, :nome_genitora, :data_nascimento, :telefone, :email, :convenio)',
        );

        $statement->execute($this->toParameters($paciente));

        return $paciente->comId((int) $this->pdo->lastInsertId());
    }

    public function atualizar(Paciente $paciente): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE pacientes
    SET nome = :nome,
        cpf = :cpf,
        rg = :rg,
        nome_genitora = :nome_genitora,
        data_nascimento = :data_nascimento,
        telefone = :telefone,
        email = :email,
        convenio = :convenio,
        atualizado_em = strftime(\'%Y-%m-%dT%H:%M:%SZ\', \'now\')
  WHERE id = :id',
        );

        $statement->execute($this->toParameters($paciente) + ['id' => $paciente->id()]);

        return $statement->rowCount() > 0;
    }

    public function remover(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM pacientes WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    /**
     * @return array<string, string>
     */
private function toParameters(Paciente $paciente): array
{
    return [
        'nome' => $paciente->nome(),
        'cpf' => $paciente->cpf()->digitos(),
        'rg' => $paciente->rg(),
        'nome_genitora' => $paciente->nomeGenitora(),
        'data_nascimento' => $paciente->dataNascimento(),
        'telefone' => $paciente->telefone(),
        'email' => $paciente->email(),
        'convenio' => $paciente->convenio(),
    ];
}

    /**
     * @param array<string, mixed> $row
     */
private function hydrate(array $row): Paciente
{
    return new Paciente(
        (int) $row['id'],
        (string) $row['nome'],
        new Cpf((string) $row['cpf']),
        (string) $row['rg'],
        (string) $row['nome_genitora'],
        (string) $row['data_nascimento'],
        (string) $row['telefone'],
        (string) $row['email'],
        (string) $row['convenio'],
    );
}
}
