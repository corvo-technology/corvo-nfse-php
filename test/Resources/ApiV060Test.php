<?php

declare(strict_types=1);

namespace CorvoNfse\Tests\Resources;

use CorvoNfse\Client;
use CorvoNfse\Result;
use CorvoNfse\Tests\Support\MockApi;
use CorvoNfse\Types\Certificate;
use CorvoNfse\Types\CnpjProfile;
use CorvoNfse\Types\Company;
use CorvoNfse\Types\CompanyBatchResult;
use CorvoNfse\Types\Invoice;
use CorvoNfse\Types\MeiLimit;
use CorvoNfse\Types\NfeAccepted;
use CorvoNfse\Types\NfeIntermediary;
use CorvoNfse\Types\NfeMarketplace;
use CorvoNfse\Types\NfeValidation;
use CorvoNfse\Types\ProxyCertificate;
use CorvoNfse\Types\SavedCustomer;
use CorvoNfse\Types\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Behavior added by contracts 0.5.0 and 0.6.0: each new method (request, answer and API error) and the
 * new fields of the wire types. All data here is made up.
 */
final class ApiV060Test extends TestCase
{
    private const MARKETPLACE = ['name' => 'Loja Exemplo', 'cnpj' => '11222333000181', 'storeId' => 'minha-loja'];

    /**
     * @return iterable<string, array{callable(Client): Result<mixed>, string, string, string, array<mixed>|null, array<mixed>|null, string}>
     *         call, method, path, query, JSON body (null: not JSON), answer `data` (null: 204), error code.
     */
    public static function newMethods(): iterable
    {
        $certificate = ['id' => 'K1', 'purpose' => 'proxy'];
        $page = ['limit' => '5', 'cursor' => 'cur'];
        $mei = ['applicable' => true, 'year' => 2026];
        $settings = ['proxyMode' => true, 'defaultDpsSeries' => null];

        yield 'certificates.listOffice' => [fn (Client $c) => $c->certificates->listOffice(5, 'cur'), 'GET', '/v1/certificates', http_build_query($page), null, [$certificate], 'ERROR_FORBIDDEN'];
        yield 'certificates.uploadOffice' => [fn (Client $c) => $c->certificates->uploadOffice('x', 'y'), 'POST', '/v1/certificates', '', null, $certificate, 'ERROR_CERTIFICATE_ALREADY_EXISTS'];
        yield 'certificates.replaceOffice' => [fn (Client $c) => $c->certificates->replaceOffice('a/b', 'x', 'y'), 'POST', '/v1/certificates/a%2Fb/replace', '', null, $certificate, 'ERROR_CERTIFICATE_NOT_ACTIVE'];
        yield 'certificates.removeOffice' => [fn (Client $c) => $c->certificates->removeOffice('K1'), 'DELETE', '/v1/certificates/K1', '', null, null, 'ERROR_CERTIFICATE_IN_USE'];
        yield 'companies.createBatch' => [fn (Client $c) => $c->companies->createBatch([['cnpj' => '11222333000181']]), 'POST', '/v1/companies/batch', '', ['items' => [['cnpj' => '11222333000181']]], ['results' => [], 'created' => 0, 'exists' => 0, 'errors' => 0], 'ERROR_BATCH_TOO_LARGE'];
        yield 'meiLimit.get' => [fn (Client $c) => $c->meiLimit->get('C1'), 'GET', '/v1/companies/C1/mei-limit', '', null, $mei, 'ERROR_NOT_FOUND'];
        yield 'meiLimit.setManualRevenue' => [fn (Client $c) => $c->meiLimit->setManualRevenue('C1', 2026, 0), 'PUT', '/v1/companies/C1/mei-limit/manual-revenue', '', ['year' => 2026, 'amount' => 0], $mei, 'ERROR_VALIDATION'];
        yield 'nfeMarketplaces.list' => [fn (Client $c) => $c->nfeMarketplaces->list('C1'), 'GET', '/v1/companies/C1/nfe-marketplaces', '', null, [self::MARKETPLACE], 'ERROR_NOT_FOUND'];
        yield 'nfeMarketplaces.save' => [fn (Client $c) => $c->nfeMarketplaces->save('C1', self::MARKETPLACE), 'POST', '/v1/companies/C1/nfe-marketplaces', '', self::MARKETPLACE, self::MARKETPLACE, 'ERROR_MARKETPLACES_LIMIT'];
        yield 'nfeMarketplaces.remove' => [fn (Client $c) => $c->nfeMarketplaces->remove('C1', 'M1'), 'DELETE', '/v1/companies/C1/nfe-marketplaces/M1', '', null, ['deleted' => true], 'ERROR_MARKETPLACE_NOT_FOUND'];
        yield 'settings.get' => [fn (Client $c) => $c->settings->get(), 'GET', '/v1/settings', '', null, $settings, 'ERROR_FORBIDDEN'];
        yield 'settings.update' => [fn (Client $c) => $c->settings->update($settings), 'PATCH', '/v1/settings', '', $settings, $settings, 'ERROR_PROXY_MODE_IN_USE'];
    }

    /**
     * @param callable(Client): Result<mixed> $call
     * @param array<mixed>|null $body
     * @param array<mixed>|null $data
     */
    #[DataProvider('newMethods')]
    public function testNewMethod(callable $call, string $method, string $path, string $query, ?array $body, ?array $data, string $code): void
    {
        $paged = $path === '/v1/certificates' && $method === 'GET';
        $pagination = ['limit' => 5, 'hasMore' => false, 'nextCursor' => null];
        $success = match (true) {
            $data === null => MockApi::json([], 204),
            $paged => MockApi::json(['data' => $data, 'pagination' => $pagination]),
            default => MockApi::json(['data' => $data]),
        };
        [$client, $mock] = MockApi::client([
            $success,
            MockApi::json(['statusCode' => 409, 'code' => $code, 'message' => 'recusado', 'requestId' => 'req_1'], 409),
        ]);

        $ok = $call($client);
        $request = $mock->getLastRequest();
        self::assertNotNull($request);
        self::assertSame($method, $request->getMethod());
        self::assertSame($path, $request->getUri()->getPath());
        self::assertSame($query, $request->getUri()->getQuery());
        if ($body !== null) {
            self::assertEquals($body, json_decode((string) $request->getBody(), true));
        } elseif (!str_starts_with($request->getHeaderLine('Content-Type'), 'multipart/')) {
            self::assertSame('', (string) $request->getBody());
        }
        self::assertNull($ok->error);
        self::assertSame($paged ? ['data' => $data, 'pagination' => $pagination] : $data, $ok->data);

        $failed = $call($client);
        self::assertNull($failed->data);
        self::assertSame(409, $failed->error?->status);
        self::assertSame($code, $failed->error->code);
        self::assertSame('req_1', $failed->error->requestId);
    }

    public function testIterateOfficeWalksEveryPage(): void
    {
        [$client, $mock] = MockApi::client([
            MockApi::json(['data' => [['id' => 'K1']], 'pagination' => ['limit' => 1, 'hasMore' => true, 'nextCursor' => 'n']]),
            MockApi::json(['data' => [['id' => 'K2']], 'pagination' => ['limit' => 1, 'hasMore' => false, 'nextCursor' => null]]),
        ]);

        $ids = array_column(iterator_to_array($client->certificates->iterateOffice(['limit' => 1]), false), 'id');

        self::assertSame(['K1', 'K2'], $ids);
        self::assertSame('limit=1&cursor=n', $mock->getLastRequest()?->getUri()->getQuery());
    }

    public function testDpsSequenceSetSendsOnlyWhatWasGiven(): void
    {
        $answer = MockApi::json(['data' => ['series' => '2', 'lastNumber' => 0]]);
        [$client, $mock] = MockApi::client([$answer, $answer]);

        $client->dpsSequence->set('C1', series: '2');
        self::assertSame('{"series":"2"}', (string) $mock->getLastRequest()?->getBody());

        $client->dpsSequence->set('C1', 10, '3');
        self::assertSame('{"lastNumber":10,"series":"3"}', (string) $mock->getLastRequest()?->getBody());
    }

    public function testNewWireTypes(): void
    {
        $certificate = ProxyCertificate::fromArray(['id' => 'K1', 'purpose' => 'proxy', 'holderKind' => 'cnpj', 'companiesCount' => 3]);
        self::assertSame(3, $certificate->companiesCount);
        self::assertNull($certificate->movedCompanies);
        self::assertTrue(ProxyCertificate::fromArray(['movedCompanies' => 2, 'holderChanged' => true])->holderChanged);

        self::assertSame('minha-loja', NfeMarketplace::fromArray(self::MARKETPLACE)->storeId);
        self::assertSame(['cnpj' => '11222333000181', 'id' => 'minha-loja'], (new NfeIntermediary('11222333000181', 'minha-loja'))->toArray());

        $settings = Settings::fromArray(['proxyMode' => true, 'proxyModeAvailable' => true, 'defaultDpsSeries' => null, 'effectiveDefaultDpsSeries' => '2']);
        self::assertNull($settings->defaultDpsSeries);
        self::assertSame('2', $settings->effectiveDefaultDpsSeries);

        $batch = CompanyBatchResult::fromArray(['results' => [['cnpj' => '11222333000181', 'status' => 'error', 'code' => 'A_NEW_CODE']], 'created' => 0, 'exists' => 0, 'errors' => 1]);
        self::assertSame(1, $batch->errors);
        self::assertSame('A_NEW_CODE', $batch->results[0]['code']);

        $notMei = MeiLimit::fromArray(['applicable' => false, 'year' => 2026]);
        self::assertFalse($notMei->applicable);
        self::assertNull($notMei->limit);
        $mei = MeiLimit::fromArray(['applicable' => true, 'year' => 2026, 'limit' => 81000, 'percentUsed' => 85.1, 'status' => 'near', 'revenue' => ['total' => 68931]]);
        self::assertSame(81000.0, $mei->limit);
        self::assertSame(68931, $mei->revenue['total'] ?? null);
    }

    public function testNewFieldsOfExistingTypes(): void
    {
        $company = Company::fromArray(['certificateId' => 'K1', 'dpsSeries' => '2', 'proxyStatus' => 'a_new_status', 'proxyLastError' => 'x', 'openingDate' => '2024-03-15']);
        self::assertSame('K1', $company->certificateId);
        self::assertSame('2', $company->dpsSeries);
        self::assertSame('a_new_status', $company->proxyStatus);
        self::assertSame('2024-03-15', $company->openingDate);
        self::assertNull($company->proxyCheckedAt);

        $office = Certificate::fromArray(['id' => 'K1', 'companyId' => null, 'purpose' => 'proxy']);
        self::assertSame('proxy', $office->purpose);
        self::assertSame('', $office->companyId);

        $abroad = SavedCustomer::fromArray(['id' => 'U1', 'taxId' => null, 'foreign' => ['country' => 'PT'], 'indIeDest' => null]);
        self::assertSame('U1', $abroad->id);
        self::assertSame('', $abroad->taxId);
        self::assertSame('PT', $abroad->foreign['country'] ?? null);
        self::assertNull($abroad->indIeDest);

        $invoice = Invoice::fromArray(['certificate' => ['id' => 'K1'], 'authorizedBy' => ['type' => 'api_key', 'label' => 'Chave de API'], 'warnings' => [['code' => 'MEI_LIMIT_EXCEEDED', 'message' => 'x']]]);
        self::assertSame(['id' => 'K1'], $invoice->certificate);
        self::assertSame('api_key', $invoice->authorizedBy['type'] ?? null);
        self::assertCount(1, $invoice->warnings);
        self::assertNull(Invoice::fromArray([])->certificate);

        self::assertCount(1, NfeAccepted::fromArray(['warnings' => [['code' => 'X']]])->warnings);
        self::assertSame([], NfeValidation::fromArray(['valid' => true])->warnings);
        self::assertSame('2024-03-15', CnpjProfile::fromArray(['openingDate' => '2024-03-15'])->openingDate);
    }
}
