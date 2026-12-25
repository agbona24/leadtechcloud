<?php

namespace App\ResellersPanel;

interface Api
{
    /**
     * Run several commands in one request.
     *
     * @param  array<array-key, array{0: string, 1: string, 2?: array}>  $commands  [section, command, parameters]
     * @return array<array-key, array> raw results under the same keys, including error_code
     */
    public function many(array $commands): array;

    /** Run one command, throwing ApiException when error_code is not 0. */
    public function command(string $section, string $command, array $parameters = []): array;
}
