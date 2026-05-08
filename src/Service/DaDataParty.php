<?php

namespace App\Service;

final class DaDataParty
{
    public function __construct(
        public readonly string $inn,
        public readonly string $name,
        public readonly bool $active,
        public readonly ?string $okvedCode,
        public readonly ?string $okvedName,
    ) {
    }
}
