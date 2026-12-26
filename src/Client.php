<?php

declare(strict_types=1);

namespace CorvoNfse;

use CorvoNfse\Resources\AccountantPackage;
use CorvoNfse\Resources\Billing;
use CorvoNfse\Resources\Certificates;
use CorvoNfse\Resources\Cnpj;
use CorvoNfse\Resources\Companies;
use CorvoNfse\Resources\Credits;
use CorvoNfse\Resources\Customers;
use CorvoNfse\Resources\DpsSequence;
use CorvoNfse\Resources\FiscalPortal;
use CorvoNfse\Resources\FiscalProfiles;
use CorvoNfse\Resources\Health;
use CorvoNfse\Resources\Imports;
use CorvoNfse\Resources\IntegrationConnections;
use CorvoNfse\Resources\IntegrationOperations;
use CorvoNfse\Resources\Integrations;
use CorvoNfse\Resources\InvoicePackage;
use CorvoNfse\Resources\Invoices;
use CorvoNfse\Resources\MeiLimit;
use CorvoNfse\Resources\NfeMarketplaces;
use CorvoNfse\Resources\Plans;
use CorvoNfse\Resources\Schedules;
use CorvoNfse\Resources\ServiceFavorites;
use CorvoNfse\Resources\ServiceTaxProfiles;
use CorvoNfse\Resources\Settings;
use CorvoNfse\Resources\Webhooks;
use CorvoNfse\Resources\Workspaces;
use GuzzleHttp\ClientInterface;
use InvalidArgumentException;

/**
 * Entry point of the Corvo NFS-e SDK.
 *
 * ```php
 * $corvo = new CorvoNfse\Client(['api_key' => 'corvo_live_xxx']);
 * $result = $corvo->companies->list(limit: 10);
 * if ($result->error !== null) {
 *     // $result->error is a CorvoApiError: status, code, requestId, details, retryAfter
 * }
 * ```
 */
final class Client
{
    public const DEFAULT_BASE_URL = 'https://api.corvo.tech';

    public readonly Transport $transport;
    public readonly AccountantPackage $accountantPackage;
    public readonly Billing $billing;
    public readonly Certificates $certificates;
    public readonly Cnpj $cnpj;
    public readonly Companies $companies;
    public readonly Credits $credits;
    public readonly Customers $customers;
    public readonly DpsSequence $dpsSequence;
    public readonly FiscalPortal $fiscalPortal;
    public readonly FiscalProfiles $fiscalProfiles;
    public readonly Health $health;
    public readonly Imports $imports;
    public readonly IntegrationConnections $integrationConnections;
    public readonly IntegrationOperations $integrationOperations;
    public readonly Integrations $integrations;
    public readonly InvoicePackage $invoicePackage;
    public readonly Invoices $invoices;
    public readonly MeiLimit $meiLimit;
    public readonly NfeMarketplaces $nfeMarketplaces;
    public readonly Plans $plans;
    public readonly Schedules $schedules;
    public readonly ServiceFavorites $serviceFavorites;
    public readonly ServiceTaxProfiles $serviceTaxProfiles;
    public readonly Settings $settings;
    public readonly Webhooks $webhooks;
    public readonly Workspaces $workspaces;

    /**
     * @param array{
     *     api_key?: string,
     *     base_url?: string,
     *     prefix?: string,
     *     timeout?: float|int,
     *     allow_insecure_http?: bool,
     *     http_client?: ClientInterface,
     *     workspace_id?: string|null,
     *     workspaceId?: string|null
     * } $options `workspace_id` (or `workspaceId`): default `Corvo-Workspace` of every call that takes it.
     * @param Transport|null $transport internal, used by {@see withWorkspace()} and {@see withoutWorkspace()}: `$options` are then ignored.
     *
     * @throws InvalidArgumentException on missing api key, invalid base URL or empty or blank workspace id.
     */
    public function __construct(array $options = [], ?Transport $transport = null)
    {
        $transport ??= self::transportFrom($options);
        $this->transport = $transport;
        $this->accountantPackage = new AccountantPackage($transport);
        $this->billing = new Billing($transport);
        $this->certificates = new Certificates($transport);
        $this->cnpj = new Cnpj($transport);
        $this->companies = new Companies($transport);
        $this->credits = new Credits($transport);
        $this->customers = new Customers($transport);
        $this->dpsSequence = new DpsSequence($transport);
        $this->fiscalPortal = new FiscalPortal($transport);
        $this->fiscalProfiles = new FiscalProfiles($transport);
        $this->health = new Health($transport);
        $this->imports = new Imports($transport);
        $this->integrationConnections = new IntegrationConnections($transport);
        $this->integrationOperations = new IntegrationOperations($transport);
        $this->integrations = new Integrations($transport);
        $this->invoicePackage = new InvoicePackage($transport);
        $this->invoices = new Invoices($transport);
        $this->meiLimit = new MeiLimit($transport);
        $this->nfeMarketplaces = new NfeMarketplaces($transport);
        $this->plans = new Plans($transport);
        $this->schedules = new Schedules($transport);
        $this->serviceFavorites = new ServiceFavorites($transport);
        $this->serviceTaxProfiles = new ServiceTaxProfiles($transport);
        $this->settings = new Settings($transport);
        $this->webhooks = new Webhooks($transport);
        $this->workspaces = new Workspaces($transport);
    }

    /**
     * A client bound to one workspace: every call that takes the `Corvo-Workspace` header sends
     * `$workspaceId` (a per-call `workspaceId` still wins). It shares the API key and the HTTP client;
     * this client is not changed. To go back to the workspace of the key, use {@see withoutWorkspace()}.
     *
     * @throws InvalidArgumentException on an empty or blank id.
     */
    public function withWorkspace(string $workspaceId): self
    {
        return new self(transport: $this->transport->withWorkspace($workspaceId));
    }

    /**
     * A client that sends no `Corvo-Workspace` header, so its calls use the workspace of the API key
     * (a per-call `workspaceId` still wins). This client is not changed.
     */
    public function withoutWorkspace(): self
    {
        return new self(transport: $this->transport->withoutWorkspace());
    }

    /**
     * @param array<string, mixed> $options see the constructor.
     */
    private static function transportFrom(array $options): Transport
    {
        $apiKey = isset($options['api_key']) && is_string($options['api_key']) && $options['api_key'] !== ''
            ? $options['api_key']
            : self::env('CORVO_API_KEY');
        if ($apiKey === '') {
            throw new InvalidArgumentException(
                'Corvo: api_key is required — pass api_key or set CORVO_API_KEY',
            );
        }

        $baseUrl = isset($options['base_url']) && is_string($options['base_url']) && $options['base_url'] !== ''
            ? $options['base_url']
            : self::env('CORVO_BASE_URL');
        if ($baseUrl === '') {
            $baseUrl = self::DEFAULT_BASE_URL;
        }

        return new Transport([
            'api_key' => $apiKey,
            'base_url' => $baseUrl,
            'prefix' => $options['prefix'] ?? null,
            'timeout' => $options['timeout'] ?? null,
            'allow_insecure_http' => $options['allow_insecure_http'] ?? false,
            'http_client' => $options['http_client'] ?? null,
            'workspace_id' => $options['workspace_id'] ?? $options['workspaceId'] ?? null,
        ]);
    }

    private static function env(string $name): string
    {
        $value = getenv($name);

        return is_string($value) ? $value : '';
    }
}
