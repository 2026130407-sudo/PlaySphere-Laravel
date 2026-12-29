<?php

namespace App\Exceptions;

use RuntimeException;

/** An uploaded ZIP file that is not a safe HTML5 game. The problems are written for the administrator. */
class PackageRefused extends RuntimeException
{
    public const SHOWN = 12;

    /** @var string[] */
    public readonly array $problems;

    public function __construct(string ...$problems)
    {
        $more = count($problems) - self::SHOWN;
        $this->problems = $more > 0 ? [...array_slice($problems, 0, self::SHOWN), "… and $more more problems."] : array_values($problems);
        parent::__construct($this->problems[0]);
    }
}
