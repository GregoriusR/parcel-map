<?php

declare(strict_types=1);

namespace App\Import;

enum ImportStatus: string
{
    case Imported = 'imported';
    case Unchanged = 'unchanged';
    case Failed = 'failed';
}
