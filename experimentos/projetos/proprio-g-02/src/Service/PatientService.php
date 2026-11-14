<?php

declare(strict_types=1);

namespace Clinica\Service;

use Clinica\Entity\Patient;
use Clinica\Infra\Cache;
use Clinica\Repository\PatientRepository;
use Clinica\Support\Cpf;
use Clinica\Support\Validator;
use DomainException;

final class PatientService
{
    private const SEARCH_LIMIT = 40;

    private PatientRepository $patients;

    private AuditService $audit;

    private Cache $cache;

    public function __construct(PatientRepository $patients, AuditService $audit, Cache $cache)
    {
        $this->patients = $patients;
        $this->audit = $audit;
        $this->cache = $cache;
    }

    public function get(int $id): Patient
    {
        $patient = $this->patients->findById($id);

        if ($patient === null) {
            throw new DomainException('Paciente não encontrado.');
        }

        return $patient;
    }

    public function search(string $term): array
    {
        $term = trim($term);

        if (mb_strlen($term) < 2) {
            return [];
        }

        $digits = Cpf::digits($term);
        if (strlen($digits) === 11 && Cpf::isValid($digits)) {
            $patient = $this->patients->findByCpf($digits);

            return $patient === null ? [] : [$patient];
        }

        return $this->patients->searchByName($term, self::SEARCH_LIMIT);
    }

    public function recent(int $limit = 10): array
    {
        return $this->patients->recent($limit);
    }

    public function totalActive(): int
    {
        return (int) $this->cache->remember('pacientes.total', 300, fn (): int => $this->patients->countActive());
    }

    public function register(array $data, int $userId): int
    {
        $validator = $this->validate($data);
        if (!$validator->passes()) {
            throw new DomainException((string) $validator->firstError());
        }

        $data['cpf'] = Cpf::digits($data['cpf']);
        if ($this->patients->findByCpf($data['cpf']) !== null) {
            throw new DomainException('Já existe um paciente com este CPF.');
        }

        $id = $this->patients->create($data);
        $this->audit->log($userId, 'criar', 'paciente', $id, ['nome' => $data['nome']]);
        $this->cache->forget('pacientes.total');

        return $id;
    }

    public function update(int $id, array $data, int $userId): void
    {
        $this->get($id);

        $validator = $this->validate($data, false);
        if (!$validator->passes()) {
            throw new DomainException((string) $validator->firstError());
        }

        $this->patients->update($id, $data);
        $this->audit->log($userId, 'editar', 'paciente', $id, array_keys($data));
    }

    public function remove(int $id, int $userId): void
    {
        $this->get($id);
        $this->patients->softDelete($id);
        $this->audit->log($userId, 'excluir', 'paciente', $id, []);
        $this->cache->forget('pacientes.total');
    }

    public function birthdaysToday(): array
    {
        return $this->patients->birthdaysOf(date('m-d'));
    }

    private function validate(array $data, bool $requireCpf = true): Validator
    {
        $validator = (new Validator($data))
            ->required('nome', 'Nome')
            ->maxLength('nome', 120, 'Nome')
            ->required('data_nascimento', 'Data de nascimento')
            ->date('data_nascimento', 'Data de nascimento')
            ->oneOf('sexo', ['F', 'M', 'N'], 'Sexo')
            ->email('email', 'E-mail')
            ->phone('telefone', 'Telefone');

        if ($requireCpf) {
            $validator->required('cpf', 'CPF')->cpf('cpf', 'CPF');
        }

        return $validator;
    }
}
