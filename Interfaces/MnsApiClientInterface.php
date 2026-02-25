<?php

namespace App\MnsTraceability\Interfaces;

interface MnsApiClientInterface
{
    public function importDocument(array $payload): array;
}