<?php

namespace App\MnsTraceability\Services;

use App\MnsTraceability\DataTransferObjects\TraceabilityDocumentDto;
use DOMDocument;
use DOMElement;

/**
 * Генерирует XML LetterTraceabilityImport
 */
class XmlGeneratorService
{
    /**
     * Генерация XML из DTO.
     *
     * @param TraceabilityDocumentDto $dto
     * @return string XML
     */
    public function generate(TraceabilityDocumentDto $dto): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $root = $dom->createElementNS($dto->xmlns, 'LetterTraceabilityImport');
        $root->setAttribute('version', (string)$dto->version);
        $root->setAttribute('type', $dto->type); // LETTERTRACEABILITYIMPORT
        $root->setAttribute('rectification', $dto->rectification ? 'true' : 'false');
        $root->setAttribute('kodIMNS', $dto->imnsCode);
        $root->setAttribute('UNP', $dto->unp);
        $root->setAttribute('year', (string)$dto->year);

        // === f001, f001A ===
        $this->appendText($root, 'LetterTraceabilityImport_v1_f001', $dto->districtName);
        $this->appendText($root, 'LetterTraceabilityImport_v1_f001A', $dto->districtShortName);

        // === f002 (header fields) ===
        $f002 = $dom->createElement('LetterTraceabilityImport_v1_f002');

        $this->appendText($f002, 'LetterTraceabilityImport_v1_f002_s1', $dto->documentNumber);
        $this->appendText($f002, 'LetterTraceabilityImport_v1_f002_s2', $dto->documentDate->format('Y-m-dP'));
        $this->appendText($f002, 'LetterTraceabilityImport_v1_f002_s3', $dto->legalName);
        $this->appendText($f002, 'LetterTraceabilityImport_v1_f002_s4', $dto->shipperCountryCode);
        $this->appendText($f002, 'LetterTraceabilityImport_v1_f002_s5', $dto->shipperCountryName);
        $this->appendText($f002, 'LetterTraceabilityImport_v1_f002_s7', $dto->docName);
        $this->appendText($f002, 'LetterTraceabilityImport_v1_f002_s8', $dto->docDate->format('Y-m-dP'));
        $this->appendText($f002, 'LetterTraceabilityImport_v1_f002_s9', $dto->shipperInn);
        $this->appendText($f002, 'LetterTraceabilityImport_v1_f002_s10', $dto->shipperName);
        $this->appendText($f002, 'LetterTraceabilityImport_v1_f002_s11', $dto->docNumber);
        $this->appendText($f002, 'LetterTraceabilityImport_v1_f002_s12', $dto->authorizedPerson);
        $this->appendText($f002, 'LetterTraceabilityImport_v1_f002_s13', $dto->sellerCountryCode);
        $this->appendText($f002, 'LetterTraceabilityImport_v1_f002_s14', $dto->sellerCountryName);
        $this->appendText($f002, 'LetterTraceabilityImport_v1_f002_s15', $dto->sellerInn);
        $this->appendText($f002, 'LetterTraceabilityImport_v1_f002_s16', $dto->sellerName);

        $root->appendChild($f002);

        // === t001_ri (items) ===
        $t001 = $dom->createElement('LetterTraceabilityImport_v1_t001');
        foreach ($dto->items as $item) {
            $ri = $dom->createElement('LetterTraceabilityImport_v1_t001_ri');

            $this->appendText($ri, 'LetterTraceabilityImport_v1_t001_ric1', $item['lineNumber']);
            $this->appendText($ri, 'LetterTraceabilityImport_v1_t001_ric2', $item['customsCode']);
            $this->appendText($ri, 'LetterTraceabilityImport_v1_t001_ric2a', $item['additionalCode']);
            $this->appendText($ri, 'LetterTraceabilityImport_v1_t001_ric2b', $item['gtin']);
            $this->appendText($ri, 'LetterTraceabilityImport_v1_t001_ric3', $item['name']);
            $this->appendText($ri, 'LetterTraceabilityImport_v1_t001_ric4', $item['unitOfAccounting']);
            $this->appendText($ri, 'LetterTraceabilityImport_v1_t001_ric5', number_format($item['quantityAccounting'], 6, '.', ''));
            $this->appendText($ri, 'LetterTraceabilityImport_v1_t001_ric6', $item['unitForInvoice']);
            $this->appendText($ri, 'LetterTraceabilityImport_v1_t001_ric7', number_format($item['quantityForInvoice'], 3, '.', ''));
            $this->appendText($ri, 'LetterTraceabilityImport_v1_t001_ric8', number_format($item['price'], 2, '.', ''));
            $this->appendText($ri, 'LetterTraceabilityImport_v1_t001_ric9', number_format($item['totalCost'], 2, '.', ''));
            if (!empty($item['batchNumber'])) {
                $this->appendText($ri, 'LetterTraceabilityImport_v1_t001_ric10', $item['batchNumber']);
            }

            $t001->appendChild($ri);
        }
        $root->appendChild($t001);

        $dom->appendChild($root);
        return $dom->saveXML();
    }

    /**
     * Добавление дочерних элементов
     */
    private function appendText(DOMElement $parent, string $tag, string $value): void
    {
        $el = $parent->ownerDocument->createElement($tag, htmlspecialchars($value));
        $parent->appendChild($el);
    }
}