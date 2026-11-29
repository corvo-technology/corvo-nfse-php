<?php

declare(strict_types=1);

namespace CorvoNfse\Tests\Resources;

use CorvoNfse\Tests\Support\MockApi;
use CorvoNfse\Types\DpsNumberingCheck;
use CorvoNfse\Types\Invoice;
use CorvoNfse\Types\InvoiceDocument;
use CorvoNfse\Types\Nfe;
use CorvoNfse\Types\NfeAccepted;
use CorvoNfse\Types\NfeAddress;
use CorvoNfse\Types\NfeEvent;
use CorvoNfse\Types\NfeInutilization;
use CorvoNfse\Types\NfeItem;
use CorvoNfse\Types\NfeNumberGap;
use CorvoNfse\Types\NfePayment;
use CorvoNfse\Types\NfeRecipient;
use CorvoNfse\Types\NfeSettings;
use CorvoNfse\Types\NfeValidation;
use CorvoNfse\Types\ServiceFavorite;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Behavior added by contract 0.4.0: NF-e and NFC-e (request shape of every operation is covered by OperationsTest).
 */
final class ApiV040Test extends TestCase
{
    /** @return array<string, mixed> */
    private static function nfe(string $type = 'nfe'): array
    {
        return [
            'type' => $type,
            'id' => 'd_1',
            'companyId' => 'c_1',
            'environment' => 'test',
            'model' => $type === 'nfe' ? 55 : 65,
            'status' => 'authorized',
            'series' => 1,
            'number' => 7,
            'accessKey' => str_repeat('1', 44),
            'issuedAt' => '2026-11-28T10:00:00Z',
            'authorizedAt' => '2026-11-28T10:00:05Z',
            'protocol' => '135260000000001',
            'cStat' => '100',
            'xMotivo' => 'Autorizado o uso da NF-e',
            'natOp' => 'Venda de mercadoria',
            'recipient' => ['taxId' => '52998224725', 'name' => 'Ana'],
            'items' => [['code' => '1', 'description' => 'Camiseta']],
            'totals' => ['vProd' => '10.00', 'vDesc' => '0.00', 'vFrete' => '0.00', 'vSeg' => '0.00', 'vOutro' => '0.00', 'vNF' => '10.00'],
            'payment' => ['payments' => [['tPag' => '01', 'amount' => '10.00']], 'change' => '0.00'],
            'additionalInfo' => null,
            'externalId' => 'pedido_1',
            'cancelReason' => null,
            'cancelRequestedAt' => null,
            'documentsReady' => true,
            'documentsReadyAt' => '2026-11-28T10:00:09Z',
            'documentsStatus' => 'ready',
            'stage' => 'done',
            'emailStatus' => null,
            'emailSentAt' => null,
            'attempt' => 1,
            'lastError' => null,
            'nextCheckAt' => null,
            'createdAt' => '2026-11-28T10:00:00Z',
            'updatedAt' => '2026-11-28T10:00:09Z',
            'fiscalEvents' => [
                ['id' => 'e_1', 'documentId' => 'd_1', 'type' => 'correction', 'tpEvento' => '110110', 'sequence' => 2, 'status' => 'registered', 'text' => 'Corrigir', 'protocol' => '1', 'cStat' => '135', 'xMotivo' => 'Evento registrado', 'createdAt' => '2026-11-28T11:00:00Z', 'updatedAt' => '2026-11-28T11:00:01Z'],
            ],
        ];
    }

    public function testNfeTypeMirrorsTheWireFields(): void
    {
        $nfe = Nfe::fromArray(self::nfe());

        self::assertSame('nfe', $nfe->type);
        self::assertSame(55, $nfe->model);
        self::assertSame(7, $nfe->number);
        self::assertSame('10.00', $nfe->totals['vNF']);
        self::assertSame('Ana', $nfe->recipient['name'] ?? null);
        self::assertTrue($nfe->documentsReady);
        self::assertNull($nfe->lastError);
        self::assertNull($nfe->contingencyAt);
        self::assertCount(1, $nfe->fiscalEvents);
        self::assertSame(2, $nfe->fiscalEvents[0]->sequence);
        self::assertTrue((new \ReflectionClass($nfe))->isReadOnly());
    }

    public function testNfceWithoutRecipientAndMissingFieldsUseSafeDefaults(): void
    {
        $nfce = Nfe::fromArray(['type' => 'nfce', 'id' => 'd_2', 'recipient' => null, 'qrCode' => 'https://x', 'urlChave' => 'https://y']);

        self::assertSame('nfce', $nfce->type);
        self::assertNull($nfce->recipient);
        self::assertSame([], $nfce->items);
        self::assertSame('https://x', $nfce->qrCode);
        self::assertFalse($nfce->documentsReady);
    }

    public function testInvoiceUnionIsToldApartByType(): void
    {
        self::assertInstanceOf(Nfe::class, InvoiceDocument::fromArray(self::nfe('nfe')));
        self::assertInstanceOf(Nfe::class, InvoiceDocument::fromArray(self::nfe('nfce')));
        self::assertInstanceOf(Invoice::class, InvoiceDocument::fromArray(['type' => 'nfse', 'id' => 'i_1']));
        self::assertInstanceOf(Invoice::class, InvoiceDocument::fromArray(['id' => 'i_1']));
        self::assertTrue(InvoiceDocument::isNfe(['type' => 'nfce']));
        self::assertFalse(InvoiceDocument::isNfe(['type' => 'nfse']));
    }

    public function testSmallWireTypes(): void
    {
        $accepted = NfeAccepted::fromArray(['type' => 'nfce', 'id' => 'd_1', 'status' => 'queued', 'replayed' => true]);
        self::assertSame('queued', $accepted->status);
        self::assertTrue($accepted->replayed);

        $event = NfeEvent::fromArray(['id' => 'e', 'documentId' => 'd', 'type' => 'cancellation', 'tpEvento' => '110111', 'sequence' => 1, 'status' => 'pending_check', 'text' => null, 'protocol' => null, 'cStat' => null, 'xMotivo' => null, 'createdAt' => 'a', 'updatedAt' => 'b']);
        self::assertSame('110111', $event->tpEvento);
        self::assertNull($event->text);

        $inut = NfeInutilization::fromArray(['id' => 'i', 'companyId' => 'c', 'environment' => 'test', 'model' => 65, 'series' => 1, 'start' => 10, 'end' => 12, 'justification' => 'x', 'status' => 'homologada', 'protocol' => 'p', 'cStat' => '102', 'xMotivo' => 'ok', 'createdAt' => 'a', 'updatedAt' => 'b']);
        self::assertSame(65, $inut->model);
        self::assertSame(12, $inut->end);
        self::assertFalse($inut->replayed);

        $gap = NfeNumberGap::fromArray(['companyId' => 'c', 'series' => 1, 'start' => 5, 'end' => 5]);
        self::assertSame($gap->start, $gap->end);

        $valid = NfeValidation::fromArray(['valid' => true, 'accessKeyPreview' => str_repeat('2', 44)]);
        self::assertTrue($valid->valid);
        self::assertNull($valid->xml);

        $check = DpsNumberingCheck::fromArray(['series' => '00001', 'nextNumber' => 5, 'usedNumbers' => [5, 6], 'suggestedNext' => 7, 'moreMayBeUsed' => false, 'checkedAt' => null]);
        self::assertSame([5, 6], $check->usedNumbers);
        self::assertSame(7, $check->suggestedNext);
    }

    public function testNfeSettingsType(): void
    {
        $settings = NfeSettings::fromArray([
            'companyId' => 'c_1', 'stateRegistration' => '123', 'crt' => 1, 'defaultSeries' => 1, 'nfceDefaultSeries' => 2,
            'defaultNatOp' => 'Venda de mercadoria', 'defaultCsosn' => '101', 'pCredSN' => 1.25, 'defaultOrigin' => 0,
            'defaultPisCst' => '49', 'defaultCofinsCst' => '49', 'enabledAt' => null, 'missing' => ['address_zip', 'crt'],
            'registrationWarning' => null, 'readiness' => null,
        ]);

        self::assertSame('101', $settings->defaultCsosn);
        self::assertSame(1.25, $settings->pCredSN);
        self::assertSame(['address_zip', 'crt'], $settings->missing);
        self::assertNull($settings->readiness);
    }

    public function testServiceFavoriteReadsProductFields(): void
    {
        $product = ServiceFavorite::fromArray([
            'id' => 'f1', 'tenantId' => 't', 'companyId' => 'c', 'kind' => 'product', 'label' => 'Camiseta', 'description' => 'Camiseta',
            'serviceCode' => null, 'amountCents' => null, 'municipalityCode' => null, 'ncm' => '61091000', 'cfop' => '5102',
            'unitPrice' => '49.9', 'csosn' => '102', 'origin' => 0, 'createdAt' => 'x',
        ]);

        self::assertSame('product', $product->kind);
        self::assertSame('61091000', $product->ncm);
        self::assertSame(49.9, $product->unitPrice);
        self::assertSame('service', ServiceFavorite::fromArray(['id' => 'f2'])->kind);
    }

    public function testRequestModelsBuildTheWireBody(): void
    {
        $item = new NfeItem('A1', 'Camiseta', '61091000', '5102', 'UN', 2, 25.5, csosn: '101', pCredSN: 1.5, discount: 1.0, freight: 2.0, insurance: 0.5, other: 0.25);
        self::assertSame([
            'code' => 'A1', 'description' => 'Camiseta', 'ncm' => '61091000', 'cfop' => '5102', 'unit' => 'UN',
            'quantity' => 2.0, 'unitPrice' => 25.5, 'discount' => 1.0, 'freight' => 2.0, 'insurance' => 0.5, 'other' => 0.25,
            'tax' => ['csosn' => '101', 'pCredSN' => 1.5],
        ], $item->toArray());
        self::assertArrayNotHasKey('tax', (new NfeItem('A', 'B', '61091000', '5102', 'UN', 1, 1))->toArray());

        $recipient = new NfeRecipient('52998224725', 'Ana', 9, new NfeAddress('Rua A', '10', 'Centro', '38400000', '3170206', 'Uberlandia', 'MG'), email: 'ana@example.com');
        self::assertSame(9, $recipient->toArray()['indIeDest']);
        self::assertSame('3170206', $recipient->toArray()['address']['cityCode']);
        self::assertArrayNotHasKey('complement', $recipient->toArray()['address']);
        self::assertArrayNotHasKey('stateRegistration', $recipient->toArray());

        self::assertSame(['tPag' => '17', 'amount' => 10.0, 'card' => ['tpIntegra' => 2]], (new NfePayment('17', 10.0, ['tpIntegra' => 2]))->toArray());
        self::assertSame(['tPag' => '01', 'amount' => 10.0], (new NfePayment('01', 10.0))->toArray());
    }

    public function testCalculateAndValidateSendTheNfeBodyBuiltFromTheModels(): void
    {
        $body = [
            'type' => 'nfce',
            'companyId' => 'c_1',
            'items' => [(new NfeItem('A1', 'Camiseta', '61091000', '5102', 'UN', 1, 10.0))->toArray()],
            'payments' => [(new NfePayment('01', 10.0))->toArray()],
        ];
        [$client, $mock] = MockApi::client([
            MockApi::json(['data' => ['status' => 'ready', 'warnings' => [['code' => 'NCM_UNKNOWN', 'message' => 'x', 'step' => 'classification']]]]),
            MockApi::json(['data' => ['valid' => true, 'accessKeyPreview' => str_repeat('3', 44)]]),
        ]);

        $estimate = $client->invoices->calculate($body);
        self::assertNull($estimate->error);
        self::assertIsArray($estimate->data);
        self::assertSame('NCM_UNKNOWN', $estimate->data['warnings'][0]['code']);
        self::assertEquals($body, json_decode((string) $mock->getLastRequest()?->getBody(), true));

        $validation = $client->invoices->validate($body);
        self::assertIsArray($validation->data);
        self::assertTrue(NfeValidation::fromArray($validation->data)->valid);
        self::assertSame('', $mock->getLastRequest()?->getUri()->getQuery());
    }

    public function testCancelNfeSendsTheJustification(): void
    {
        [$client, $mock] = MockApi::client([MockApi::json(['data' => self::nfe() + ['status' => 'cancelling']], 202)]);

        $result = $client->invoices->cancelNfe('d_1', 'Pedido cancelado pelo cliente');

        self::assertNull($result->error);
        $request = $mock->getLastRequest();
        self::assertSame('/v1/invoices/d_1/cancel', $request?->getUri()->getPath());
        self::assertSame(['justification' => 'Pedido cancelado pelo cliente'], json_decode((string) $request?->getBody(), true));
    }

    public function testListFiltersByTypeAndExternalId(): void
    {
        [$client, $mock] = MockApi::client([MockApi::json(['data' => [self::nfe()], 'pagination' => ['limit' => 10, 'hasMore' => false, 'nextCursor' => null]])]);

        $result = $client->invoices->list(['type' => 'nfe', 'origin' => 'api', 'externalId' => 'pedido_1']);

        self::assertNull($result->error);
        parse_str($mock->getLastRequest()?->getUri()->getQuery() ?? '', $query);
        self::assertSame(['type' => 'nfe', 'origin' => 'api', 'externalId' => 'pedido_1'], $query);
    }

    public function testGetByExternalIdAnswersTheExactNoteOrTheApiErrors(): void
    {
        [$client] = MockApi::client([
            MockApi::json(['data' => self::nfe('nfce')]),
            MockApi::json(['code' => 'INVOICE_NOT_FOUND', 'message' => 'not found'], 404),
            MockApi::json([
                'code' => 'EXTERNAL_ID_AMBIGUOUS',
                'message' => 'more than one',
                'details' => [
                    ['id' => 'd_1', 'type' => 'nfe', 'status' => 'homologada', 'createdAt' => '2026-11-01T10:00:00.000Z'],
                    ['id' => 'd_2', 'type' => 'nfse', 'status' => 'authorized', 'createdAt' => '2026-11-02T10:00:00.000Z'],
                ],
            ], 409),
        ]);

        $found = $client->invoices->getByExternalId('pedido_1');
        self::assertIsArray($found->data);
        self::assertInstanceOf(Nfe::class, InvoiceDocument::fromArray($found->data));

        $missing = $client->invoices->getByExternalId('nope');
        self::assertNull($missing->data);
        self::assertSame(404, $missing->error?->status);

        $ambiguous = $client->invoices->getByExternalId('dup');
        self::assertSame(409, $ambiguous->error?->status);
        self::assertSame('EXTERNAL_ID_AMBIGUOUS', $ambiguous->error->code);
        self::assertCount(2, $ambiguous->error->details);
        self::assertSame('d_1', $ambiguous->error->details[0]['id']);
        self::assertSame('nfse', $ambiguous->error->details[1]['type']);
    }

    public function testNumberGapsRejectsAnUnknownType(): void
    {
        [$client] = MockApi::client([]);

        $this->expectException(InvalidArgumentException::class);
        $client->invoices->numberGaps('nfse');
    }

    public function testPdfCanAskTheA4LayoutOfTheCupom(): void
    {
        [$client, $mock] = MockApi::client([
            new Response(200, ['Content-Type' => 'application/pdf'], 'PDF'),
            new Response(200, ['Content-Type' => 'application/pdf'], 'PDF'),
        ]);

        $client->invoices->pdf('d_1', 'a4');
        self::assertSame('layout=a4', $mock->getLastRequest()?->getUri()->getQuery());

        $client->invoices->pdf('d_1');
        self::assertSame('', $mock->getLastRequest()?->getUri()->getQuery());
    }

    public function testListInutilizationsIsPaginated(): void
    {
        [$client] = MockApi::client([MockApi::json(['data' => [['id' => 'i1']], 'pagination' => ['limit' => 1, 'hasMore' => false, 'nextCursor' => null]])]);

        $result = $client->invoices->listInutilizations(['type' => 'nfce']);

        self::assertNull($result->error);
        self::assertIsArray($result->data);
        self::assertCount(1, $result->data['data']);
    }

    public function testDpsConfirmWithoutNumberSendsNoBody(): void
    {
        [$client, $mock] = MockApi::client([MockApi::json(['data' => ['series' => '00001', 'lastNumber' => 3]])]);

        $client->dpsSequence->confirm('C1');

        self::assertSame('', (string) $mock->getLastRequest()?->getBody());
    }

    public function testNfeSettingsCheckSefazAddsTheQuery(): void
    {
        [$client, $mock] = MockApi::client([MockApi::json(['data' => ['companyId' => 'C1']])]);

        $client->companies->getNfeSettings('C1', 'sefaz');

        self::assertSame('check=sefaz', $mock->getLastRequest()?->getUri()->getQuery());
    }

    public function testDeliveriesFilterByInvoiceDocumentEventAndStatus(): void
    {
        [$client, $mock] = MockApi::client([MockApi::json(['data' => [], 'pagination' => ['limit' => 5, 'hasMore' => false, 'nextCursor' => null]])]);

        $client->webhooks->deliveries->list(invoiceId: 'v1', documentId: 'd1', eventType: 'nfe.document.authorized', status: 'failed');

        parse_str($mock->getLastRequest()?->getUri()->getQuery() ?? '', $query);
        self::assertSame(['invoice_id' => 'v1', 'document_id' => 'd1', 'event_type' => 'nfe.document.authorized', 'status' => 'failed'], $query);
    }

    public function testProductFavoritesAndScheduleTypeFilters(): void
    {
        [$client, $mock] = MockApi::client([
            MockApi::json(['data' => []]),
            MockApi::json(['data' => [], 'pagination' => ['limit' => 5, 'hasMore' => false, 'nextCursor' => null]]),
            MockApi::json(['data' => [], 'pagination' => ['limit' => 5, 'hasMore' => false, 'nextCursor' => null]]),
        ]);

        $client->serviceFavorites->list('C1', 'product');
        self::assertSame('kind=product', $mock->getLastRequest()?->getUri()->getQuery());

        $client->schedules->list(['type' => 'nfe']);
        self::assertSame('type=nfe', $mock->getLastRequest()?->getUri()->getQuery());

        $client->schedules->listRuns('S1', ['type' => 'nfe']);
        self::assertSame('type=nfe', $mock->getLastRequest()?->getUri()->getQuery());
    }
}
