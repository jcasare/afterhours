<?php

namespace App\Domains\Identity\Exceptions;

use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

final class CodeCooldown extends TooManyRequestsHttpException
{
    public function __construct(int $retryAfter)
    {
        parent::__construct($retryAfter, "Please wait {$retryAfter} seconds before requesting another code.");
    }
}
