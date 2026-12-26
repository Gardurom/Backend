<?php

declare(strict_types=1);

namespace App\Modules\AltaCuenta\Application\PublicApi;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use WeakMap;

final class AcademicAccountCreationScope
{
    private static ?WeakMap $active = null;

    private array $confirmed = [];

    private function __construct(
        private readonly object $request,
        private readonly string $flow,
        private readonly int $actorId,
        private readonly string $cohortId
    ) {}

    private static function reject(): never
    {
        throw new AuthorizationException(
            'La incorporacion academica no acredita esta alta.'
        );
    }

    private static function key(string $value): string
    {
        return strtolower(trim($value));
    }

    public static function fromConfirmation(
        object $request,
        string $flow,
        int $actorId,
        string $cohortId,
        array $confirmation
    ): self {
        $rows = $confirmation['incorporaciones'] ?? null;

        if (
            !in_array($flow, ['INDIVIDUAL', 'EXCEL'], true)
            || $actorId < 1
            || trim($cohortId) === ''
            || !is_array($rows)
            || $rows === []
            || !array_is_list($rows)
            || ($confirmation['total'] ?? null) !== count($rows)
            || ($flow === 'INDIVIDUAL' && count($rows) !== 1)
        ) {
            self::reject();
        }

        $scope = new self(
            $request,
            $flow,
            $actorId,
            self::key($cohortId)
        );

        $incorporations = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                self::reject();
            }

            foreach ([
                'id_persona',
                'id_grupo',
                'id_incorporacion',
                'matricula',
            ] as $field) {
                if (
                    !isset($row[$field])
                    || !is_string($row[$field])
                    || trim($row[$field]) === ''
                ) {
                    self::reject();
                }
            }

            $person = self::key($row['id_persona']);
            $group = self::key($row['id_grupo']);
            $incorporation = self::key($row['id_incorporacion']);

            if (
                isset($scope->confirmed[$person])
                || isset($incorporations[$incorporation])
            ) {
                self::reject();
            }

            $scope->confirmed[$person] = $group;
            $incorporations[$incorporation] = true;
        }

        return $scope;
    }

    public function run(
        string $personId,
        string $groupId,
        Closure $operation
    ): mixed {
        $person = self::key($personId);
        $group = self::key($groupId);

        if (
            $person === ''
            || $group === ''
            || ($this->confirmed[$person] ?? null) !== $group
        ) {
            self::reject();
        }

        self::$active ??= new WeakMap();

        if (isset(self::$active[$this->request])) {
            self::reject();
        }

        unset($this->confirmed[$person]);

        self::$active[$this->request] = [
            'flow' => $this->flow,
            'actor' => $this->actorId,
            'cohort' => $this->cohortId,
            'person' => $person,
            'group' => $group,
            'used' => false,
        ];

        try {
            $result = $operation();

            $state = self::$active[$this->request] ?? null;

            if (!is_array($state) || $state['used'] !== true) {
                self::reject();
            }

            return $result;
        } finally {
            unset(self::$active[$this->request]);
        }
    }

    public static function consume(
        object $request,
        string $flow,
        int $actorId,
        string $personId,
        mixed $cohortId,
        mixed $groupId = null
    ): void {
        $state = self::$active[$request] ?? null;

        if (
            !is_array($state)
            || $state['used'] !== false
            || $state['flow'] !== $flow
            || $state['actor'] !== $actorId
            || $state['person'] !== self::key($personId)
            || !is_string($cohortId)
            || $state['cohort'] !== self::key($cohortId)
        ) {
            self::reject();
        }

        if (
            $flow === 'INDIVIDUAL'
            && (
                !is_string($groupId)
                || $state['group'] !== self::key($groupId)
            )
        ) {
            self::reject();
        }

        $state['used'] = true;
        self::$active[$request] = $state;
    }
}
