<?php

declare(strict_types=1);

namespace CorvoNfse\Tests\Resources;

use CorvoNfse\Client;
use CorvoNfse\Result;
use CorvoNfse\Tests\Support\MockApi;
use CorvoNfse\Types\QuotaStatus;
use CorvoNfse\Types\WebhookDelivery;
use CorvoNfse\Types\WebhookEvent;
use CorvoNfse\Types\Workspace;
use CorvoNfse\Types\WorkspaceUsageReport;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * Contract 0.7.0: the `workspaces` resource and the `Corvo-Workspace` header. All data here is made up.
 */
final class WorkspacesTest extends TestCase
{
    private const ID = '00000000-0000-4000-8000-000000000001';
    private const OTHER = '00000000-0000-4000-8000-000000000002';

    /**
     * @return iterable<string, array{callable(Client): Result<mixed>, string, string, string, string, string}>
     *         call, method, path, query, raw JSON body, `Idempotency-Key`.
     */
    public static function methods(): iterable
    {
        $all = ['name' => 'Cliente Exemplo', 'externalId' => 'cli-1', 'monthlyLimit' => 50];
        $path = '/v1/workspaces/' . self::ID;

        yield 'create' => [fn (Client $c) => $c->workspaces->create($all, 'idem-1'), 'POST', '/v1/workspaces', '', '{"name":"Cliente Exemplo","externalId":"cli-1","monthlyLimit":50}', 'idem-1'];
        yield 'create, name only' => [fn (Client $c) => $c->workspaces->create(['name' => 'Cliente Exemplo']), 'POST', '/v1/workspaces', '', '{"name":"Cliente Exemplo"}', ''];
        yield 'list' => [fn (Client $c) => $c->workspaces->list(['externalId' => 'cli 1', 'cursor' => 'cur', 'limit' => 5]), 'GET', '/v1/workspaces', 'externalId=cli%201&cursor=cur&limit=5', '', ''];
        yield 'get' => [fn (Client $c) => $c->workspaces->get('a/b'), 'GET', '/v1/workspaces/a%2Fb', '', '', ''];
        yield 'update, limit unchanged' => [fn (Client $c) => $c->workspaces->update(self::ID, ['name' => 'Outro Nome']), 'PATCH', $path, '', '{"name":"Outro Nome"}', ''];
        yield 'update, limit removed' => [fn (Client $c) => $c->workspaces->update(self::ID, ['monthlyLimit' => null]), 'PATCH', $path, '', '{"monthlyLimit":null}', ''];
        yield 'update, limit set' => [fn (Client $c) => $c->workspaces->update(self::ID, ['monthlyLimit' => 10]), 'PATCH', $path, '', '{"monthlyLimit":10}', ''];
        yield 'usage' => [fn (Client $c) => $c->workspaces->usage(), 'GET', '/v1/workspaces/usage', '', '', ''];
    }

    /** @param callable(Client): Result<mixed> $call */
    #[DataProvider('methods')]
    public function testMethodSendsTheRequestWithoutTheWorkspaceHeader(callable $call, string $method, string $path, string $query, string $body, string $idempotency): void
    {
        $answer = MockApi::json(['data' => ['id' => self::ID]]);
        [$client, $mock] = MockApi::client([$answer], ['workspace_id' => self::OTHER]);

        $call($client->withWorkspace(self::ID));

        $request = $mock->getLastRequest();
        self::assertNotNull($request);
        self::assertSame($method, $request->getMethod());
        self::assertSame($path, $request->getUri()->getPath());
        self::assertSame($query, $request->getUri()->getQuery());
        self::assertSame($body, (string) $request->getBody());
        self::assertSame(MockApi::API_KEY, $request->getHeaderLine('X-API-Key'));
        self::assertSame($body !== '' ? 'application/json' : '', $request->getHeaderLine('Content-Type'));
        self::assertSame($idempotency, $request->getHeaderLine('Idempotency-Key'));
        self::assertFalse($request->hasHeader('Corvo-Workspace'));
    }

    public function testCreateAnswersTheWorkspaceWith201Or200(): void
    {
        $data = ['id' => self::ID, 'name' => 'Cliente Exemplo', 'externalId' => 'cli-1', 'monthlyLimit' => 50, 'used' => 2, 'remaining' => 48, 'createdAt' => '2026-12-25T12:00:00Z'];
        [$client] = MockApi::client([MockApi::json(['data' => $data], 201), MockApi::json(['data' => $data])]);

        foreach ([201, 200] as $ignored) {
            $result = $client->workspaces->create(['name' => 'Cliente Exemplo', 'externalId' => 'cli-1']);
            self::assertNull($result->error);
            self::assertSame($data, $result->data);
        }

        $workspace = Workspace::fromArray($data);
        self::assertSame(self::ID, $workspace->id);
        self::assertSame(48, $workspace->remaining);
        self::assertNull(Workspace::fromArray(['monthlyLimit' => null])->monthlyLimit);
    }

    /** @return iterable<string, array{int, string}> */
    public static function errors(): iterable
    {
        yield 'not found' => [404, 'ERROR_WORKSPACE_NOT_FOUND'];
        yield 'key not allowed' => [403, 'ERROR_WORKSPACE_KEY_NOT_ALLOWED'];
        yield 'header not allowed' => [400, 'ERROR_WORKSPACE_HEADER_NOT_ALLOWED'];
        yield 'plan required' => [403, 'ERROR_WORKSPACE_PLAN_REQUIRED'];
        yield 'plan shared' => [403, 'ERROR_WORKSPACE_PLAN_SHARED'];
        yield 'external id taken' => [409, 'ERROR_WORKSPACE_EXTERNAL_ID_TAKEN'];
        yield 'pending deletion' => [409, 'ERROR_WORKSPACE_PENDING_DELETION'];
        yield 'sharing unavailable' => [400, 'ERROR_WORKSPACE_SHARING_UNAVAILABLE'];
        yield 'limit reached' => [402, 'ERROR_WORKSPACE_LIMIT_REACHED'];
        yield 'account deletion pending' => [409, 'ERROR_ACCOUNT_DELETION_PENDING'];
    }

    #[DataProvider('errors')]
    public function testWorkspaceErrorsReachTheCaller(int $status, string $code): void
    {
        [$client] = MockApi::client([MockApi::json(['code' => $code, 'message' => 'recusado', 'requestId' => 'req_1'], $status)]);

        $error = $client->invoices->create(['amount' => 10], workspaceId: self::ID)->error;

        self::assertSame($status, $error?->status);
        self::assertSame($code, $error->code);
        self::assertSame('req_1', $error->requestId);
    }

    /** @return iterable<string, array{callable(Client, ?string): \Generator<int, mixed>}> */
    public static function iterators(): iterable
    {
        yield 'companies' => [fn (Client $c, ?string $w) => $c->companies->iterate(workspaceId: $w)];
        yield 'certificates (office)' => [fn (Client $c, ?string $w) => $c->certificates->iterateOffice(workspaceId: $w)];
        yield 'credits history' => [fn (Client $c, ?string $w) => $c->credits->iterateHistory(workspaceId: $w)];
        yield 'customers' => [fn (Client $c, ?string $w) => $c->customers->iterate(workspaceId: $w)];
        yield 'import rows' => [fn (Client $c, ?string $w) => $c->imports->iterateRows('I1', workspaceId: $w)];
        yield 'invoices' => [fn (Client $c, ?string $w) => $c->invoices->iterate(workspaceId: $w)];
        yield 'schedules' => [fn (Client $c, ?string $w) => $c->schedules->iterate(workspaceId: $w)];
        yield 'webhooks' => [fn (Client $c, ?string $w) => $c->webhooks->iterate(workspaceId: $w)];
        yield 'webhook deliveries' => [fn (Client $c, ?string $w) => $c->webhooks->deliveries->iterate(workspaceId: $w)];
    }

    /** @param callable(Client, ?string): \Generator<int, mixed> $iterate */
    #[DataProvider('iterators')]
    public function testEveryPageKeepsTheWorkspace(callable $iterate): void
    {
        foreach ([[null, self::OTHER], [self::ID, self::ID]] as [$perCall, $expected]) {
            $headers = [];
            $record = function (string $id, ?string $next) use (&$headers): callable {
                return function (RequestInterface $request) use (&$headers, $id, $next) {
                    $headers[] = $request->getHeaderLine('Corvo-Workspace');

                    return self::page($id, $next);
                };
            };
            [$client] = MockApi::client([$record('a', 'n'), $record('b', null)], ['workspace_id' => self::OTHER]);
            self::assertSame(['a', 'b'], array_column(iterator_to_array($iterate($client, $perCall), false), 'id'));
            self::assertSame([$expected, $expected], $headers);
        }
    }

    public function testWorkspaceListIteratorNeverSendsTheHeader(): void
    {
        [$client, $mock] = MockApi::client([self::page('a', 'n'), self::page('b', null)], ['workspace_id' => self::ID]);

        $ids = array_column(iterator_to_array($client->workspaces->iterate(['externalId' => 'cli-1']), false), 'id');

        self::assertSame(['a', 'b'], $ids);
        self::assertSame('externalId=cli-1&cursor=n', $mock->getLastRequest()?->getUri()->getQuery());
        self::assertFalse($mock->getLastRequest()->hasHeader('Corvo-Workspace'));
    }

    public function testCallingAgainAfterA429KeepsTheWorkspace(): void
    {
        [$client, $mock] = MockApi::client([
            MockApi::json(['code' => 'ERROR_RATE_LIMIT_EXCEEDED'], 429, ['Retry-After' => '1']),
            MockApi::json(['data' => ['id' => 'V1']]),
        ]);
        $bound = $client->withWorkspace(self::ID);

        foreach ([429, null] as $status) {
            self::assertSame($status, $bound->invoices->create(['amount' => 10], 'idem-1')->error?->status);
            self::assertSame(self::ID, $mock->getLastRequest()?->getHeaderLine('Corvo-Workspace'));
        }
    }

    public function testWithWorkspaceDoesNotChangeTheOriginalClient(): void
    {
        $answer = MockApi::json(['data' => []]);
        [$client, $mock] = MockApi::client([$answer, $answer, $answer, $answer], ['workspaceId' => self::OTHER]);
        $bound = $client->withWorkspace(self::ID);

        $bound->webhooks->deliveries->stats();
        self::assertSame(self::ID, $mock->getLastRequest()?->getHeaderLine('Corvo-Workspace'));
        $client->webhooks->deliveries->stats();
        self::assertSame(self::OTHER, $mock->getLastRequest()->getHeaderLine('Corvo-Workspace'));
        $bound->withoutWorkspace()->invoices->get('V1');
        self::assertFalse($mock->getLastRequest()->hasHeader('Corvo-Workspace'));
        $bound->health->ready();
        self::assertFalse($mock->getLastRequest()->hasHeader('Corvo-Workspace'));
    }

    public function testWithoutWorkspaceStillAllowsAPerCallIdAndBindingAgain(): void
    {
        $answer = MockApi::json(['data' => []]);
        [$client, $mock] = MockApi::client([$answer, $answer, $answer], ['workspace_id' => self::OTHER]);
        $keyOwn = $client->withoutWorkspace();

        $keyOwn->invoices->get('V1', workspaceId: self::ID);
        self::assertSame(self::ID, $mock->getLastRequest()?->getHeaderLine('Corvo-Workspace'));
        $keyOwn->withWorkspace(self::ID)->invoices->get('V1');
        self::assertSame(self::ID, $mock->getLastRequest()->getHeaderLine('Corvo-Workspace'));
        $client->invoices->get('V1', workspaceId: null);
        self::assertSame(self::OTHER, $mock->getLastRequest()->getHeaderLine('Corvo-Workspace'));
    }

    public function testNullOrAbsentClientOptionSendsNoHeader(): void
    {
        foreach ([[], ['workspace_id' => null]] as $options) {
            [$client, $mock] = MockApi::client([MockApi::json(['data' => []])], $options);
            $client->invoices->get('V1');
            self::assertFalse($mock->getLastRequest()?->hasHeader('Corvo-Workspace'));
        }
    }

    public function testWithWorkspaceRefusesNull(): void
    {
        $this->expectException(\TypeError::class);
        /** @phpstan-ignore argument.type */
        MockApi::client([])[0]->withWorkspace(null);
    }

    /** @return iterable<string, array{callable(Client, string): mixed}> */
    public static function blankCalls(): iterable
    {
        yield 'withWorkspace' => [fn (Client $c, string $id) => $c->withWorkspace($id)];
        yield 'per call' => [fn (Client $c, string $id) => $c->invoices->create([], workspaceId: $id)];
        yield 'per call, download' => [fn (Client $c, string $id) => $c->invoices->pdf('V1', workspaceId: $id)];
        yield 'per call, upload' => [fn (Client $c, string $id) => $c->imports->start('a,b', workspaceId: $id)];
        yield 'per call, page' => [fn (Client $c, string $id) => $c->companies->list(workspaceId: $id)];
        yield 'per call, iteration' => [fn (Client $c, string $id) => iterator_to_array($c->companies->iterate(workspaceId: $id))];
    }

    /**
     * An empty id (an empty column in your database) must not fall back to the workspace of the key.
     *
     * @param callable(Client, string): mixed $call
     */
    #[DataProvider('blankCalls')]
    public function testBlankWorkspaceIdIsRefusedWithoutARequest(callable $call): void
    {
        foreach (['', '   ', "\t\n"] as $blank) {
            [$client, $mock] = MockApi::client([MockApi::json(['data' => []])], ['workspace_id' => self::OTHER]);
            try {
                $call($client, $blank);
                self::fail('expected InvalidArgumentException');
            } catch (InvalidArgumentException) {
                self::assertNull($mock->getLastRequest());
            }
        }
    }

    public function testBlankClientOptionIsRefused(): void
    {
        foreach (['workspace_id', 'workspaceId'] as $option) {
            foreach (['', '   '] as $blank) {
                try {
                    MockApi::client([], [$option => $blank]);
                    self::fail('expected InvalidArgumentException');
                } catch (InvalidArgumentException $exception) {
                    self::assertStringContainsString('workspaceId', $exception->getMessage());
                }
            }
        }
    }

    /** A new resource method must not forget the per-call option. */
    public function testEveryMethodOfAScopedResourceTakesWorkspaceIdLast(): void
    {
        [$client] = MockApi::client([]);
        $resources = get_object_vars($client);
        $resources['deliveries'] = $client->webhooks->deliveries;
        unset($resources['transport'], $resources['workspaces'], $resources['plans'], $resources['health']);

        foreach ($resources as $name => $resource) {
            foreach ((new \ReflectionClass($resource))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->isConstructor()) {
                    continue;
                }
                $parameters = $method->getParameters();
                $last = end($parameters);
                self::assertNotFalse($last, $name . '->' . $method->getName());
                self::assertSame('workspaceId', $last->getName(), $name . '->' . $method->getName());
                self::assertTrue($last->isOptional());
            }
        }
    }

    public function testNewFieldsAndTypes(): void
    {
        $usage = WorkspaceUsageReport::fromArray(['periodStart' => '2026-12-01T00:00:00Z', 'periodEnd' => '2027-01-01T00:00:00Z', 'included' => null, 'used' => 3, 'remaining' => null, 'workspaces' => [['id' => self::ID, 'used' => 3, 'isPrincipal' => false]]]);
        self::assertNull($usage->included);
        self::assertSame(3, $usage->used);
        self::assertSame(self::ID, $usage->workspaces[0]['id']);

        $body = ['id' => 'E1', 'type' => 'nfse.invoice.authorized', 'environment' => 'test', 'createdAt' => '2026-12-25T12:00:00Z', 'data' => ['invoiceId' => 'V1']];
        self::assertSame(self::ID, WebhookEvent::fromArray($body + ['workspaceId' => self::ID])->workspaceId);
        self::assertNull(WebhookEvent::fromArray($body)->workspaceId);
        self::assertSame(['invoiceId' => 'V1'], WebhookEvent::fromArray($body)->data);

        self::assertSame(self::ID, WebhookDelivery::fromArray(['workspaceId' => self::ID])->workspaceId);
        self::assertNull(WebhookDelivery::fromArray([])->workspaceId);

        $quota = QuotaStatus::fromArray(['reason' => 'workspace_limit_reached', 'shared' => true]);
        self::assertTrue($quota->shared);
        self::assertSame('workspace_limit_reached', $quota->reason);
        self::assertNull(QuotaStatus::fromArray([])->shared);
    }

    private static function page(string $id, ?string $next): \Psr\Http\Message\ResponseInterface
    {
        return MockApi::json(['data' => [['id' => $id]], 'pagination' => ['limit' => 1, 'hasMore' => $next !== null, 'nextCursor' => $next]]);
    }
}
