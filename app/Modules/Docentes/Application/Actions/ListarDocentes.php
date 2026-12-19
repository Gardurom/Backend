<?php

declare(strict_types=1);

namespace App\Modules\Docentes\Application\Actions;

use App\Modules\Docentes\Application\Contracts\DocentesRepository;

final readonly class ListarDocentes
{
    public function __construct(
        private DocentesRepository $repository
    ) {
    }

    public function execute(
        string $search,
        int $page,
        int $perPage
    ): array {
        return $this->repository->listar(
            trim($search),
            $page,
            $perPage
        );
    }
}
