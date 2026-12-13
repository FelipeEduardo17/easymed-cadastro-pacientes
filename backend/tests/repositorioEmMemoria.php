<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/autoload.php';

use App\Domain\Paciente;
use App\Repository\PacienteRepository;

/**
 * A segunda implementação de PacienteRepository: a mesma coleção, sem SQL.
 *
 * Vive junto dos testes porque é um dublê, e existe para provar que as seis
 * promessas da interface não dependem do banco (cap. 9, LSP). As duas coisas
 * que copiamos do SQLite são as que a interface já promete: todos() ordena por
 * nome sem diferenciar maiúsculas (id como desempate) e cpf é único. Sem isso
 * o dublê seria mais permissivo que o original, e um dublê permissivo esconde
 * falha em vez de revelar.
 */
final class PacienteRepositoryEmMemoria implements PacienteRepository
{
    /** @var array<int, Paciente> */
    private array $pacientes = [];

    private int $proximoId = 1;

    public function todos(): array
    {
        $pacientes = array_values($this->pacientes);

        usort($pacientes, static function (Paciente $a, Paciente $b): int {
            $porNome = strcasecmp($a->nome(), $b->nome());

            return $porNome !== 0 ? $porNome : (int) $a->id() <=> (int) $b->id();
        });

        return $pacientes;
    }

    public function buscar(int $id): ?Paciente
    {
        return $this->pacientes[$id] ?? null;
    }

    public function buscarPorCpf(string $cpf): ?Paciente
    {
        foreach ($this->pacientes as $paciente) {
            if ($paciente->cpf()->digitos() === $cpf) {
                return $paciente;
            }
        }

        return null;
    }

    public function criar(Paciente $paciente): Paciente
    {
        $this->recusarCpfRepetido($paciente->cpf()->digitos());

        $gravada = $paciente->comId($this->proximoId++);
        $this->pacientes[(int) $gravada->id()] = $gravada;

        return $gravada;
    }

    public function atualizar(Paciente $paciente): bool
    {
        $id = (int) $paciente->id();

        if (!isset($this->pacientes[$id])) {
            return false;
        }

        $this->recusarCpfRepetido($paciente->cpf()->digitos(), $id);
        $this->pacientes[$id] = $paciente;

        return true;
    }

    public function remover(int $id): bool
    {
        if (!isset($this->pacientes[$id])) {
            return false;
        }

        unset($this->pacientes[$id]);

        return true;
    }

    /**
     * A única promessa que não vem da interface, e sim do esquema: cpf UNIQUE.
     * Lança o mesmo tipo de erro do PDO para que o contrato valha nos dois.
     */
    private function recusarCpfRepetido(string $cpf, int $ignorarId = 0): void
    {
        $existente = $this->buscarPorCpf($cpf);

        if ($existente !== null && (int) $existente->id() !== $ignorarId) {
            throw new PDOException('UNIQUE constraint failed: pacientes.cpf', 23000);
        }
    }
}
