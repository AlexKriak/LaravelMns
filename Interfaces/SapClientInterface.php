<?php

namespace App\MnsTraceability\Interfaces;

use App\MnsTraceability\DataTransferObjects\SapDocumentDataDto;

interface SapClientInterface
{
    public function getOutInvoice(string $bukrs, string $invoiceNumber, int $year): ?SapDocumentDataDto;
}