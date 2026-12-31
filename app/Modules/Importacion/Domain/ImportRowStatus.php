<?php

namespace App\Modules\Importacion\Domain;

enum ImportRowStatus: string
{
    case PENDING = 'PENDING';
    case VALID = 'VALID';
    case INVALID = 'INVALID';
    case PROCESSED = 'PROCESSED';
    case FAILED = 'FAILED';
    case SKIPPED = 'SKIPPED';
}
