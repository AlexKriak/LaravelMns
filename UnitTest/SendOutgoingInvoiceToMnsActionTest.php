<?php

namespace Tests\Unit;

use App\MnsTraceability\Actions\SendOutgoingInvoiceToMnsAction;
use App\MnsTraceability\DataTransferObjects\SapDocumentDataDto;
use App\MnsTraceability\DataTransferObjects\TraceabilityDocumentDto;
use App\MnsTraceability\DataTransferObjects\TraceabilityItemDto;
use App\MnsTraceability\Exceptions\MnsValidationException;
use App\MnsTraceability\Interfaces\{
    EdiDocumentRepositoryInterface,
    MnsApiClientInterface,
    SapClientInterface
};
use App\MnsTraceability\Services\SigningService;
use App\MnsTraceability\Services\XmlGeneratorService;
use Illuminate\Support\Carbon;
use Mockery;
use PHPUnit\Framework\TestCase;

class SendOutgoingInvoiceToMnsActionTest extends TestCase
{
    private $sapClientMock;
    private $xmlGeneratorMock;
    private $signingServiceMock;
    private $mnsApiClientMock;
    private $ediRepoMock;

    private SendOutgoingInvoiceToMnsAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sapClientMock = Mockery::mock(SapClientInterface::class);
        $this->xmlGeneratorMock = Mockery::mock(XmlGeneratorService::class);
        $this->signingServiceMock = Mockery::mock(SigningService::class);
        $this->mnsApiClientMock = Mockery::mock(MnsApiClientInterface::class);
        $this->ediRepoMock = Mockery::mock(EdiDocumentRepositoryInterface::class);

        $this->action = new SendOutgoingInvoiceToMnsAction(
            $this->sapClientMock,
            $this->xmlGeneratorMock,
            $this->signingServiceMock,
            $this->mnsApiClientMock,
            $this->ediRepoMock
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_processes_invoice_successfully(): void
    {
        $invoiceNumber = '2030044247';
        $year = 2025;

        $this->ediRepoMock
            ->shouldReceive('markAsProcessing')
            ->once()
            ->with($invoiceNumber)
            ->andReturn(true);

        $sapData = new SapDocumentDataDto(
            invoiceNumber: $invoiceNumber,
            year: $year,
            unp: '123456789',
            legalName: 'ООО "Ромашка"',
            districtName: 'Московский район',
            districtShortName: 'Московский',
            shipperInn: '1234567890',
            shipperName: 'ООО "Поставщик"',
            sellerInn: '0987654321',
            sellerName: 'ООО "Продавец"',
            deliveryDate: Carbon::now(),
            authorizedPerson: 'Директор Иванов И.И.',
            docNumber: 'ДОК-001',
            docDate: Carbon::now(),
            docName: 'ТН',
            items: [
                new TraceabilityItemDto(
                    lineNumber: '1',
                    customsCode: '1234567890',
                    additionalCode: 'ABC',
                    gtin: '4811159123456',
                    name: 'Тестовый товар',
                    unitOfAccounting: 'PCE',
                    quantityAccounting: 10.0,
                    unitForInvoice: 'PCE',
                    quantityForInvoice: 10.0,
                    price: 100.0,
                    totalCost: 1000.0,
                )
            ]
        );

        $this->sapClientMock
            ->shouldReceive('getOutInvoice')
            ->once()
            ->with('BSTP', $invoiceNumber, $year)
            ->andReturn($sapData);

        $dto = new TraceabilityDocumentDto(
            xmlns: 'http://mns/edeclaration/xml/letters/traceabilityimport/ver1',
            version: 1,
            type: 'LETTERTRACEABILITYIMPORT',
            rectification: false,
            imnsCode: '104',
            unp: '123456789',
            year: $year,
            districtName: 'Московский район',
            districtShortName: 'Московский',
            documentNumber: $invoiceNumber,
            documentDate: Carbon::now()->addDay(),
            legalName: 'ООО "Ромашка"',
            shipperCountryCode: 'RU',
            shipperCountryName: 'Российская Федерация',
            sellerCountryCode: 'RU',
            sellerCountryName: 'Российская Федерация',
            shipperInn: '1234567890',
            shipperName: 'ООО "Поставщик"',
            authorizedPerson: 'Директор Иванов И.И.',
            sellerInn: '0987654321',
            sellerName: 'ООО "Продавец"',
            docNumber: 'ДОК-001',
            docDate: Carbon::now(),
            docName: 'ТН',
            items: [
                new TraceabilityItemDto(
                    lineNumber: '1',
                    customsCode: '1234567890',
                    additionalCode: 'ABC',
                    gtin: '4811159123456',
                    name: 'Тестовый товар',
                    unitOfAccounting: 'PCE',
                    quantityAccounting: 10.0,
                    unitForInvoice: 'PCE',
                    quantityForInvoice: 10.0,
                    price: 100.0,
                    totalCost: 1000.0,
                )
            ]
        );

        $xmlContent = '<xml>...</xml>';
        $signature = 'base64_signature_data';

        $this->xmlGeneratorMock
            ->shouldReceive('generate')
            ->once()
            ->with($dto)
            ->andReturn($xmlContent);

        $this->signingServiceMock
            ->shouldReceive('signOutBase64')
            ->once()
            ->with($xmlContent)
            ->andReturn($signature);

        $payload = [
            'originalDocument' => base64_encode($xmlContent),
            'documentId' => \Ramsey\Uuid\Uuid::uuid4()->toString(),
            'documentNumber' => $invoiceNumber,
            'VATRegistrationNumber' => '123456789',
            'IMNS' => '104',
            'documentDate' => Carbon::now()->addDay()->format('Ymd'),
            'documentName' => 'Сведения о ввозе',
            'creationDateTime' => now()->format('Y-m-d H:i:s.v'),
            'items' => [
                [
                    'lineItemNumber' => '1',
                    'itemCustomCode' => '1234567890',
                    'itemAdditionalCode' => 'ABC',
                    'gtinCode' => '4811159123456',
                    'productName' => 'Тестовый товар',
                    'unitOfAccounting' => 'PCE',
                    'quantityAccounting' => 10.000000,
                    'unitForInvoice' => 'PCE',
                    'quantityForInvoice' => 10.000,
                    'price' => 100.00,
                    'totalCost' => 1000.00,
                ]
            ],
            'originalDocumentSign' => $signature,
        ];

        $mnsResponse = ['StatusCode' => 6, 'RecordId' => '12345'];

        $this->mnsApiClientMock
            ->shouldReceive('importDocument')
            ->once()
            ->with($payload)
            ->andReturn($mnsResponse);

        $this->ediRepoMock
            ->shouldReceive('create')
            ->once()
            ->with(Mockery::subset([
                'document_number' => $invoiceNumber,
                'status' => 'success',
                'response_json' => $mnsResponse,
            ]));

        $result = $this->action->execute($invoiceNumber, $year);
        $this->assertTrue($result);
    }

    public function test_it_throws_exception_if_no_sap_data(): void
    {
        $invoiceNumber = '2030044248';
        $year = 2025;

        $this->ediRepoMock
            ->shouldReceive('markAsProcessing')
            ->once()
            ->with($invoiceNumber)
            ->andReturn(true);

        $this->sapClientMock
            ->shouldReceive('getOutInvoice')
            ->once()
            ->with('BSTP', $invoiceNumber, $year)
            ->andReturn(null);

        $this->expectException(MnsValidationException::class);
        $this->expectExceptionMessage("Failed to fetch data from SAP for invoice: $invoiceNumber");

        $this->action->execute($invoiceNumber, $year);
    }

    public function test_it_returns_false_if_no_traceable_items(): void
    {
        $invoiceNumber = '2030044249';
        $year = 2025;

        $this->ediRepoMock
            ->shouldReceive('markAsProcessing')
            ->once()
            ->with($invoiceNumber)
            ->andReturn(true);

        $sapData = new SapDocumentDataDto(
            invoiceNumber: $invoiceNumber,
            year: $year,
            unp: '123456789',
            legalName: 'ООО "Ромашка"',
            districtName: 'Московский район',
            districtShortName: 'Московский',
            shipperInn: '1234567890',
            shipperName: 'ООО "Поставщик"',
            sellerInn: '0987654321',
            sellerName: 'ООО "Продавец"',
            deliveryDate: Carbon::now(),
            authorizedPerson: 'Директор Иванов И.И.',
            docNumber: 'ДОК-001',
            docDate: Carbon::now(),
            docName: 'ТН',
            items: [
                new TraceabilityItemDto(
                    lineNumber: '1',
                    customsCode: '1234567890',
                    additionalCode: 'ABC',
                    gtin: '1234567890123',          // Не отслеживаемый GTIN
                    name: 'Тестовый товар',
                    unitOfAccounting: 'PCE',
                    quantityAccounting: 10.0,
                    unitForInvoice: 'PCE',
                    quantityForInvoice: 10.0,
                    price: 100.0,
                    totalCost: 1000.0,
                )
            ]
        );

        $this->sapClientMock
            ->shouldReceive('getOutInvoice')
            ->once()
            ->with('BSTP', $invoiceNumber, $year)
            ->andReturn($sapData);

        $result = $this->action->execute($invoiceNumber, $year);
        $this->assertFalse($result);
    }

    public function test_it_returns_false_if_already_processing(): void
    {
        $invoiceNumber = '2030044250';
        $year = 2025;

        $this->ediRepoMock
            ->shouldReceive('markAsProcessing')
            ->once()
            ->with($invoiceNumber)
            ->andReturn(false);             // Уже в процессе

        $result = $this->action->execute($invoiceNumber, $year);
        $this->assertFalse($result);
    }
}