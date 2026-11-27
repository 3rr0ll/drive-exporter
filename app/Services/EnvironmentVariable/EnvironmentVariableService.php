<?php

namespace App\Services\EnvironmentVariable;

use App\Models\EnvironmentVariable;
use App\Services\Logging\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnvironmentVariableService
{
    private const DEFAULT_ENVIRONMENT = 'Production';

    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * @return Collection<int, EnvironmentVariable>
     */
    public function getAll(): Collection
    {
        return EnvironmentVariable::with('user:id,name')->latest()->orderByDesc('id')->get();
    }

    /**
     * @param  array{key: string, value: string, type: 'secret'|'config', environments?: ?string, note?: ?string}  $data
     */
    public function create(array $data, ?int $userId): EnvironmentVariable
    {
        try {
            $variable = EnvironmentVariable::create([
                'key' => $data['key'],
                'value' => $data['value'],
                'is_secret' => $data['type'] === 'secret',
                'environments' => $data['environments'] ?? self::DEFAULT_ENVIRONMENT,
                'note' => $data['note'] ?? null,
                'user_id' => $userId,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['key' => 'The key has already been taken.']);
        }

        $this->auditLogger->record('environment-variable.created', $variable, ['key' => $variable->key, 'type' => $data['type']]);

        return $variable;
    }

    /**
     * @param  array{key: string, value?: ?string, type: 'secret'|'config', environments?: ?string, note?: ?string}  $data
     */
    public function update(EnvironmentVariable $variable, array $data): EnvironmentVariable
    {
        try {
            $variable = DB::transaction(function () use ($variable, $data): EnvironmentVariable {
                $current = EnvironmentVariable::query()->lockForUpdate()->findOrFail($variable->getKey());
                $isSecret = $data['type'] === 'secret';
                $hasValue = isset($data['value']) && $data['value'] !== '';

                if ($current->is_secret && ! $isSecret && ! $hasValue) {
                    throw ValidationException::withMessages(['value' => 'Enter a new value before changing a secret to config.']);
                }

                $update = [
                    'key' => $data['key'],
                    'is_secret' => $isSecret,
                ];

                if (array_key_exists('value', $data) && (! $current->is_secret || $hasValue)) {
                    $update['value'] = $data['value'];
                }

                if (array_key_exists('environments', $data)) {
                    $update['environments'] = $data['environments'] ?? self::DEFAULT_ENVIRONMENT;
                }

                if (array_key_exists('note', $data)) {
                    $update['note'] = $data['note'];
                }

                $current->update($update);

                return $current;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['key' => 'The key has already been taken.']);
        }

        $this->auditLogger->record('environment-variable.updated', $variable, [
            'key' => $variable->key,
            'changed_fields' => array_keys($variable->getChanges()),
        ]);

        return $variable;
    }

    public function reveal(EnvironmentVariable $variable): ?string
    {
        $this->auditLogger->record('environment-variable.revealed', $variable, ['key' => $variable->key]);

        return $variable->value;
    }

    public function delete(EnvironmentVariable $variable): bool
    {
        $deleted = (bool) $variable->delete();

        if ($deleted) {
            $this->auditLogger->record('environment-variable.deleted', $variable, [
                'key' => $variable->key,
                'type' => $variable->is_secret ? 'secret' : 'config',
            ]);
        }

        return $deleted;
    }
}
