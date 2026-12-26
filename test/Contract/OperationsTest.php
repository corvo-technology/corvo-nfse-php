<?php

declare(strict_types=1);

namespace CorvoNfse\Tests\Contract;

use CorvoNfse\Client;
use CorvoNfse\DownloadedFile;
use CorvoNfse\Result;
use CorvoNfse\Tests\Support\MockApi;
use CorvoNfse\Version;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Contract coverage: `spec/openapi.json` (contract 0.7.0) is the source of truth.
 *
 * Every operationId of the contract must have an entry in {@see operations()} (and no entry may
 * be missing from the contract), and every entry is called against a mocked HTTP layer to check
 * that the SDK sends the HTTP method and path the contract declares, the query string, the body,
 * the `x-api-key` header and (when the contract lists it) `Idempotency-Key`. `Corvo-Workspace` is checked
 * for every operation too: sent (from the client or from the call) exactly when the contract lists it.
 *
 * When the API changes: replace `spec/openapi.json`, run the tests, and add the new operations.
 */
final class OperationsTest extends TestCase
{
    private const SPEC = __DIR__ . '/../../spec/openapi.json';

    /** Operations that answer with the file itself instead of `{data}`. */
    private const RAW = [
        'invoices_downloadPdf',
        'invoices_downloadXml',
        'invoicePackage_download',
        'imports_downloadTemplate',
        'imports_downloadErrors',
    ];

    /** Operations that answer with `{data, pagination}`. */
    private const PAGED = [
        'companies_list',
        'certificates_list',
        'certificates_listOffice',
        'credits_listHistory',
        'credits_listPlans',
        'customers_search',
        'imports_listRows',
        'plans_list',
        'invoices_list',
        'invoices_listEvents',
        'invoices_listInutilizations',
        'schedules_list',
        'schedules_listRuns',
        'webhooks_list',
        'webhookDeliveries_list',
        'workspaces_list',
    ];

    /** @return array<string, mixed> */
    private static function spec(): array
    {
        $decoded = json_decode((string) file_get_contents(self::SPEC), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    /**
     * operationId => [call, path parameter values in order, expected query, expected JSON body
     * (null: no body), sends Idempotency-Key].
     *
     * @return array<string, array{0: callable(Client, ?string=): mixed, 1: list<string>, 2: array<string, string>, 3: array<mixed>|null, 4?: bool}>
     */
    private static function operations(): array
    {
        $invoice = ['companyTaxId' => '11222333000181', 'amount' => 10, 'competenceDate' => '2026-11-25', 'service' => ['description' => 'x']];

        $nfe = ['type' => 'nfe', 'companyId' => 'C1', 'items' => [['ncm' => '61091000', 'cfop' => '5102', 'quantity' => 1, 'unitPrice' => 10]], 'payments' => [['tPag' => '01', 'amount' => 10]]];
        $inutilization = ['type' => 'nfe', 'companyId' => 'C1', 'series' => 1, 'start' => 10, 'end' => 12, 'justification' => 'Numeracao pulada por falha'];

        $marketplace = ['name' => 'Loja Exemplo', 'cnpj' => '11222333000181', 'storeId' => 'minha-loja'];

        $workspace = ['name' => 'Cliente Exemplo', 'externalId' => 'cli-1', 'monthlyLimit' => 50];

        return [
            'workspaces_create' => [fn (Client $c) => $c->workspaces->create($workspace, 'idem-5'), [], [], $workspace, true],
            'workspaces_list' => [fn (Client $c) => $c->workspaces->list(['externalId' => 'cli-1', 'limit' => 5, 'cursor' => 'cur']), [], ['externalId' => 'cli-1', 'limit' => '5', 'cursor' => 'cur'], null],
            'workspaces_get' => [fn (Client $c) => $c->workspaces->get('S1'), ['S1'], [], null],
            'workspaces_update' => [fn (Client $c) => $c->workspaces->update('S1', ['monthlyLimit' => null]), ['S1'], [], ['monthlyLimit' => null]],
            'workspaces_usage' => [fn (Client $c) => $c->workspaces->usage(), [], [], null],
            'certificates_listOffice' => [fn (Client $c, ?string $w = null) => $c->certificates->listOffice(5, 'cur', workspaceId: $w), [], ['limit' => '5', 'cursor' => 'cur'], null],
            'certificates_uploadOffice' => [fn (Client $c, ?string $w = null) => $c->certificates->uploadOffice('bytes', 'pw', workspaceId: $w), [], [], null],
            'certificates_replaceOffice' => [fn (Client $c, ?string $w = null) => $c->certificates->replaceOffice('K1', 'bytes', 'pw', workspaceId: $w), ['K1'], [], null],
            'certificates_removeOffice' => [fn (Client $c, ?string $w = null) => $c->certificates->removeOffice('K1', workspaceId: $w), ['K1'], [], null],
            'companies_createBatch' => [fn (Client $c, ?string $w = null) => $c->companies->createBatch([['cnpj' => '11222333000181']], 'K1', workspaceId: $w), [], [], ['items' => [['cnpj' => '11222333000181']], 'certificateId' => 'K1']],
            'meiLimit_get' => [fn (Client $c, ?string $w = null) => $c->meiLimit->get('C1', 2026, workspaceId: $w), ['C1'], ['year' => '2026'], null],
            'meiLimit_setManualRevenue' => [fn (Client $c, ?string $w = null) => $c->meiLimit->setManualRevenue('C1', 2026, 12500.5, workspaceId: $w), ['C1'], [], ['year' => 2026, 'amount' => 12500.5]],
            'nfeMarketplaces_list' => [fn (Client $c, ?string $w = null) => $c->nfeMarketplaces->list('C1', workspaceId: $w), ['C1'], [], null],
            'nfeMarketplaces_save' => [fn (Client $c, ?string $w = null) => $c->nfeMarketplaces->save('C1', $marketplace, workspaceId: $w), ['C1'], [], $marketplace],
            'nfeMarketplaces_delete' => [fn (Client $c, ?string $w = null) => $c->nfeMarketplaces->remove('C1', 'M1', workspaceId: $w), ['C1', 'M1'], [], null],
            'settings_get' => [fn (Client $c, ?string $w = null) => $c->settings->get(workspaceId: $w), [], [], null],
            'settings_update' => [fn (Client $c, ?string $w = null) => $c->settings->update(['proxyMode' => true, 'defaultDpsSeries' => null], workspaceId: $w), [], [], ['proxyMode' => true, 'defaultDpsSeries' => null]],
            'companies_getNfeSettings' => [fn (Client $c, ?string $w = null) => $c->companies->getNfeSettings('C1', 'sefaz', workspaceId: $w), ['C1'], ['check' => 'sefaz'], null],
            'companies_updateNfeSettings' => [fn (Client $c, ?string $w = null) => $c->companies->updateNfeSettings('C1', ['defaultCsosn' => '101', 'pCredSN' => 1.5], workspaceId: $w), ['C1'], [], ['defaultCsosn' => '101', 'pCredSN' => 1.5]],
            'dpsSequence_check' => [fn (Client $c, ?string $w = null) => $c->dpsSequence->check('C1', workspaceId: $w), ['C1'], [], null],
            'dpsSequence_confirm' => [fn (Client $c, ?string $w = null) => $c->dpsSequence->confirm('C1', 120, workspaceId: $w), ['C1'], [], ['lastNumber' => 120]],
            'integrationOperations_listPending' => [fn (Client $c, ?string $w = null) => $c->integrationOperations->listPending('test', 5, workspaceId: $w), [], ['environment' => 'test', 'limit' => '5'], null],
            'integrationOperations_get' => [fn (Client $c, ?string $w = null) => $c->integrationOperations->get('O1', workspaceId: $w), ['O1'], [], null],
            'integrationOperations_ignore' => [fn (Client $c, ?string $w = null) => $c->integrationOperations->ignore('O1', 'venda sem nota', workspaceId: $w), ['O1'], [], ['reason' => 'venda sem nota']],
            'integrationOperations_resolve' => [fn (Client $c, ?string $w = null) => $c->integrationOperations->resolve('O1', ['sendEmail' => true], workspaceId: $w), ['O1'], [], ['sendEmail' => true]],
            'invoices_getByExternalId' => [fn (Client $c, ?string $w = null) => $c->invoices->getByExternalId('pedido/1', workspaceId: $w), ['pedido/1'], [], null],
            'invoices_listInutilizations' => [fn (Client $c, ?string $w = null) => $c->invoices->listInutilizations(['type' => 'nfe', 'companyId' => 'C1', 'status' => 'pending', 'limit' => 5, 'cursor' => 'cur'], workspaceId: $w), [], ['type' => 'nfe', 'companyId' => 'C1', 'status' => 'pending', 'limit' => '5', 'cursor' => 'cur'], null],
            'invoices_createInutilization' => [fn (Client $c, ?string $w = null) => $c->invoices->createInutilization($inutilization, 'idem-4', workspaceId: $w), [], [], $inutilization, true],
            'invoices_numberGaps' => [fn (Client $c, ?string $w = null) => $c->invoices->numberGaps('nfce', 'C1', workspaceId: $w), [], ['type' => 'nfce', 'companyId' => 'C1'], null],
            'invoices_validate' => [fn (Client $c, ?string $w = null) => $c->invoices->validate($nfe, true, workspaceId: $w), [], ['includeXml' => 'true'], $nfe],
            'invoices_correct' => [fn (Client $c, ?string $w = null) => $c->invoices->correct('V1', 'Corrigir o endereco de entrega', workspaceId: $w), ['V1'], [], ['correction' => 'Corrigir o endereco de entrega']],
            'invoices_resubmit' => [fn (Client $c, ?string $w = null) => $c->invoices->resubmit('V1', $nfe, workspaceId: $w), ['V1'], [], $nfe],
            'invoices_discard' => [fn (Client $c, ?string $w = null) => $c->invoices->discard('V1', workspaceId: $w), ['V1'], [], null],
            'invoices_sync' => [fn (Client $c, ?string $w = null) => $c->invoices->sync('V1', workspaceId: $w), ['V1'], [], null],
            'accountantPackage_get' => [fn (Client $c, ?string $w = null) => $c->accountantPackage->get('C1', workspaceId: $w), ['C1'], [], null],
            'accountantPackage_update' => [fn (Client $c, ?string $w = null) => $c->accountantPackage->update('C1', 'contador@example.com', workspaceId: $w), ['C1'], [], ['accountantEmail' => 'contador@example.com']],
            'accountantPackage_send' => [fn (Client $c, ?string $w = null) => $c->accountantPackage->send('C1', '2026-10', workspaceId: $w), ['C1'], [], ['month' => '2026-10']],
            'accountantPackage_listSends' => [fn (Client $c, ?string $w = null) => $c->accountantPackage->listSends('C1', workspaceId: $w), ['C1'], [], null],
            'billing_getPlan' => [fn (Client $c, ?string $w = null) => $c->billing->plan(workspaceId: $w), [], [], null],
            'billing_getUsage' => [fn (Client $c, ?string $w = null) => $c->billing->usage(workspaceId: $w), [], [], null],
            'certificates_list' => [fn (Client $c, ?string $w = null) => $c->certificates->list('C1', 5, 'cur', workspaceId: $w), ['C1'], ['limit' => '5', 'cursor' => 'cur'], null],
            'certificates_revoke' => [fn (Client $c, ?string $w = null) => $c->certificates->remove('C1', 'K1', workspaceId: $w), ['C1', 'K1'], [], null],
            'certificates_upload' => [fn (Client $c, ?string $w = null) => $c->certificates->upload('C1', 'bytes', 'pw', workspaceId: $w), ['C1'], [], null],
            'cnpj_lookup' => [fn (Client $c, ?string $w = null) => $c->cnpj->lookup('11222333000181', workspaceId: $w), ['11222333000181'], [], null],
            'companies_create' => [fn (Client $c, ?string $w = null) => $c->companies->create(['legalName' => 'X'], workspaceId: $w), [], [], ['legalName' => 'X']],
            'companies_delete' => [fn (Client $c, ?string $w = null) => $c->companies->remove('C1', workspaceId: $w), ['C1'], [], null],
            'companies_get' => [fn (Client $c, ?string $w = null) => $c->companies->get('C1', workspaceId: $w), ['C1'], [], null],
            'companies_list' => [fn (Client $c, ?string $w = null) => $c->companies->list(5, 'cur', 'problem', workspaceId: $w), [], ['limit' => '5', 'cursor' => 'cur', 'proxyStatus' => 'problem'], null],
            'companies_update' => [fn (Client $c, ?string $w = null) => $c->companies->update('C1', ['tradeName' => 'Y'], workspaceId: $w), ['C1'], [], ['tradeName' => 'Y']],
            'credits_getBalance' => [fn (Client $c, ?string $w = null) => $c->credits->balance(workspaceId: $w), [], [], null],
            'credits_listHistory' => [fn (Client $c, ?string $w = null) => $c->credits->history(5, 'cur', workspaceId: $w), [], ['limit' => '5', 'cursor' => 'cur'], null],
            'credits_listPlans' => [fn (Client $c, ?string $w = null) => $c->credits->plans(5, 'cur', workspaceId: $w), [], ['limit' => '5', 'cursor' => 'cur'], null],
            'credits_previewPurchase' => [fn (Client $c, ?string $w = null) => $c->credits->previewPurchase(10, workspaceId: $w), [], ['units' => '10'], null],
            'customers_delete' => [fn (Client $c, ?string $w = null) => $c->customers->remove('52998224725', workspaceId: $w), ['52998224725'], [], null],
            'customers_get' => [fn (Client $c, ?string $w = null) => $c->customers->get('52998224725', workspaceId: $w), ['52998224725'], [], null],
            'customers_search' => [fn (Client $c, ?string $w = null) => $c->customers->search(['search' => 'ana', 'limit' => 5, 'cursor' => '20'], workspaceId: $w), [], ['search' => 'ana', 'limit' => '5', 'cursor' => '20'], null],
            'customers_update' => [fn (Client $c, ?string $w = null) => $c->customers->update('52998224725', ['name' => 'Ana'], workspaceId: $w), ['52998224725'], [], ['name' => 'Ana']],
            'dpsSequence_get' => [fn (Client $c, ?string $w = null) => $c->dpsSequence->get('C1', workspaceId: $w), ['C1'], [], null],
            'dpsSequence_set' => [fn (Client $c, ?string $w = null) => $c->dpsSequence->set('C1', 120, workspaceId: $w), ['C1'], [], ['lastNumber' => 120]],
            'fiscalPortal_status' => [fn (Client $c, ?string $w = null) => $c->fiscalPortal->status(workspaceId: $w), [], [], null],
            'fiscalProfiles_approve' => [fn (Client $c, ?string $w = null) => $c->fiscalProfiles->approve('C1', 'P1', workspaceId: $w), ['C1', 'P1'], [], null],
            'fiscalProfiles_list' => [fn (Client $c, ?string $w = null) => $c->fiscalProfiles->list('C1', workspaceId: $w), ['C1'], [], null],
            'fiscalProfiles_upsert' => [fn (Client $c, ?string $w = null) => $c->fiscalProfiles->upsert('C1', ['taxRegime' => 'MEI'], workspaceId: $w), ['C1'], [], ['taxRegime' => 'MEI']],
            'health_live' => [fn (Client $c) => $c->health->live(), [], [], null],
            'imports_discard' => [fn (Client $c, ?string $w = null) => $c->imports->discard('I1', workspaceId: $w), ['I1'], [], null],
            'imports_downloadErrors' => [fn (Client $c, ?string $w = null) => $c->imports->downloadErrors('I1', workspaceId: $w), ['I1'], [], null],
            'imports_downloadTemplate' => [fn (Client $c, ?string $w = null) => $c->imports->downloadTemplate(workspaceId: $w), [], [], null],
            'imports_emit' => [fn (Client $c, ?string $w = null) => $c->imports->emit('I1', true, workspaceId: $w), ['I1'], [], ['sendEmail' => true]],
            'imports_get' => [fn (Client $c, ?string $w = null) => $c->imports->get('I1', workspaceId: $w), ['I1'], [], null],
            'imports_list' => [fn (Client $c, ?string $w = null) => $c->imports->list(10, workspaceId: $w), [], ['limit' => '10'], null],
            'imports_listRows' => [fn (Client $c, ?string $w = null) => $c->imports->listRows('I1', ['status' => 'invalid', 'limit' => 20, 'cursor' => 'cur'], workspaceId: $w), ['I1'], ['status' => 'invalid', 'limit' => '20', 'cursor' => 'cur'], null],
            'imports_start' => [fn (Client $c, ?string $w = null) => $c->imports->start("a,b\n1,2", 'C1', 'nfse.csv', workspaceId: $w), [], [], null],
            'imports_updateRow' => [fn (Client $c, ?string $w = null) => $c->imports->updateRow('I1', 7, ['amount' => '10'], workspaceId: $w), ['I1', '7'], [], ['item' => ['amount' => '10']]],
            'integrationConnections_activate' => [fn (Client $c, ?string $w = null) => $c->integrationConnections->activate('N1', workspaceId: $w), ['N1'], [], null],
            'integrationConnections_create' => [fn (Client $c, ?string $w = null) => $c->integrationConnections->create(['provider' => 'p', 'companyId' => 'C1', 'credentials' => ['k' => 'v']], workspaceId: $w), [], [], ['provider' => 'p', 'companyId' => 'C1', 'credentials' => ['k' => 'v']]],
            'integrationConnections_disconnect' => [fn (Client $c, ?string $w = null) => $c->integrationConnections->disconnect('N1', workspaceId: $w), ['N1'], [], null],
            'integrationConnections_get' => [fn (Client $c, ?string $w = null) => $c->integrationConnections->get('N1', workspaceId: $w), ['N1'], [], null],
            'integrationConnections_list' => [fn (Client $c, ?string $w = null) => $c->integrationConnections->list(workspaceId: $w), [], [], null],
            'integrationConnections_listEvents' => [fn (Client $c, ?string $w = null) => $c->integrationConnections->listEvents('N1', 5, workspaceId: $w), ['N1'], ['limit' => '5'], null],
            'integrationConnections_listOperations' => [fn (Client $c, ?string $w = null) => $c->integrationConnections->listOperations('N1', 5, workspaceId: $w), ['N1'], ['limit' => '5'], null],
            'integrationConnections_listRules' => [fn (Client $c, ?string $w = null) => $c->integrationConnections->listRules('N1', workspaceId: $w), ['N1'], [], null],
            'integrationConnections_pause' => [fn (Client $c, ?string $w = null) => $c->integrationConnections->pause('N1', workspaceId: $w), ['N1'], [], null],
            'integrationConnections_replaceRules' => [fn (Client $c, ?string $w = null) => $c->integrationConnections->replaceRules('N1', [['sendEmail' => true, 'service' => ['description' => 'x']]], workspaceId: $w), ['N1'], [], ['rules' => [['sendEmail' => true, 'service' => ['description' => 'x']]]]],
            'integrationConnections_updateCredentials' => [fn (Client $c, ?string $w = null) => $c->integrationConnections->updateCredentials('N1', ['k' => 'v2'], workspaceId: $w), ['N1'], [], ['credentials' => ['k' => 'v2']]],
            'integrationConnections_validate' => [fn (Client $c, ?string $w = null) => $c->integrationConnections->validate('N1', workspaceId: $w), ['N1'], [], null],
            'integrationOperations_completeCustomer' => [fn (Client $c, ?string $w = null) => $c->integrationOperations->completeCustomer('O1', ['taxId' => '52998224725'], workspaceId: $w), ['O1'], [], ['taxId' => '52998224725']],
            'integrationOperations_retry' => [fn (Client $c, ?string $w = null) => $c->integrationOperations->retry('O1', workspaceId: $w), ['O1'], [], null],
            'integrations_listProviders' => [fn (Client $c, ?string $w = null) => $c->integrations->listProviders(workspaceId: $w), [], [], null],
            'invoicePackage_download' => [fn (Client $c, ?string $w = null) => $c->invoicePackage->download('C1', '2026-10', 'xml,pdf', workspaceId: $w), ['C1'], ['month' => '2026-10', 'include' => 'xml,pdf'], null],
            'invoicePackage_summary' => [fn (Client $c, ?string $w = null) => $c->invoicePackage->summary('C1', '2026-10', workspaceId: $w), ['C1'], ['month' => '2026-10'], null],
            'invoices_calculate' => [fn (Client $c, ?string $w = null) => $c->invoices->calculate($invoice, workspaceId: $w), [], [], $invoice],
            'invoices_cancel' => [fn (Client $c, ?string $w = null) => $c->invoices->cancel('V1', 'other', 'descricao com mais de quinze', workspaceId: $w), ['V1'], [], ['reason' => 'other', 'description' => 'descricao com mais de quinze']],
            'invoices_create' => [fn (Client $c, ?string $w = null) => $c->invoices->create($invoice, 'idem-1', workspaceId: $w), [], [], $invoice, true],
            'invoices_createBatch' => [fn (Client $c, ?string $w = null) => $c->invoices->createBatch([$invoice], workspaceId: $w), [], [], ['invoices' => [$invoice]]],
            'invoices_createDownloadUrl' => [fn (Client $c, ?string $w = null) => $c->invoices->downloadUrl('V1', 'pdf', workspaceId: $w), ['V1'], [], ['format' => 'pdf']],
            'invoices_downloadPdf' => [fn (Client $c, ?string $w = null) => $c->invoices->pdf('V1', 'a4', workspaceId: $w), ['V1'], ['layout' => 'a4'], null],
            'invoices_downloadXml' => [fn (Client $c, ?string $w = null) => $c->invoices->xml('V1', workspaceId: $w), ['V1'], [], null],
            'invoices_get' => [fn (Client $c, ?string $w = null) => $c->invoices->get('V1', workspaceId: $w), ['V1'], [], null],
            'invoices_list' => [fn (Client $c, ?string $w = null) => $c->invoices->list(['type' => 'all', 'origin' => 'import', 'companyId' => 'C1', 'status' => 'authorized', 'from' => '2026-12-01', 'to' => '2026-12-31', 'externalId' => 'pedido_1', 'customerTaxId' => '12ABC34501DE35', 'limit' => 5, 'cursor' => 'cur'], workspaceId: $w), [], ['type' => 'all', 'origin' => 'import', 'companyId' => 'C1', 'status' => 'authorized', 'from' => '2026-12-01', 'to' => '2026-12-31', 'externalId' => 'pedido_1', 'customerTaxId' => '12ABC34501DE35', 'limit' => '5', 'cursor' => 'cur'], null],
            'invoices_listEvents' => [fn (Client $c, ?string $w = null) => $c->invoices->events('V1', ['limit' => 5, 'cursor' => 'cur'], workspaceId: $w), ['V1'], ['limit' => '5', 'cursor' => 'cur'], null],
            'invoices_overview' => [fn (Client $c, ?string $w = null) => $c->invoices->overview('30d', workspaceId: $w), [], ['period' => '30d'], null],
            'invoices_review' => [fn (Client $c, ?string $w = null) => $c->invoices->review('retry', ['V1', 'V2'], workspaceId: $w), [], [], ['action' => 'retry', 'invoiceIds' => ['V1', 'V2']]],
            'invoices_sendEmail' => [fn (Client $c, ?string $w = null) => $c->invoices->sendEmail('V1', 'idem-2', 'outro@example.com', workspaceId: $w), ['V1'], [], ['email' => 'outro@example.com'], true],
            'invoices_substitute' => [fn (Client $c, ?string $w = null) => $c->invoices->substitute('V1', ['description' => 'corrigir descricao do servico'], 'idem-3', workspaceId: $w), ['V1'], [], ['description' => 'corrigir descricao do servico'], true],
            'plans_get' => [fn (Client $c) => $c->plans->get('equipe', 'annual'), ['equipe'], ['cycle' => 'annual'], null],
            'plans_list' => [fn (Client $c) => $c->plans->list(5, 'cur', 'annual'), [], ['limit' => '5', 'cursor' => 'cur', 'cycle' => 'annual'], null],
            'schedules_cancel' => [fn (Client $c, ?string $w = null) => $c->schedules->cancel('S1', workspaceId: $w), ['S1'], [], null],
            'schedules_get' => [fn (Client $c, ?string $w = null) => $c->schedules->get('S1', workspaceId: $w), ['S1'], [], null],
            'schedules_list' => [fn (Client $c, ?string $w = null) => $c->schedules->list(['type' => 'nfe', 'status' => 'active', 'companyId' => 'C1', 'limit' => 5, 'cursor' => '10'], workspaceId: $w), [], ['type' => 'nfe', 'status' => 'active', 'companyId' => 'C1', 'limit' => '5', 'cursor' => '10'], null],
            'schedules_listRuns' => [fn (Client $c, ?string $w = null) => $c->schedules->listRuns('S1', ['type' => 'nfe', 'limit' => 5, 'cursor' => 'cur'], workspaceId: $w), ['S1'], ['type' => 'nfe', 'limit' => '5', 'cursor' => 'cur'], null],
            'schedules_pause' => [fn (Client $c, ?string $w = null) => $c->schedules->pause('S1', workspaceId: $w), ['S1'], [], null],
            'schedules_resume' => [fn (Client $c, ?string $w = null) => $c->schedules->resume('S1', workspaceId: $w), ['S1'], [], null],
            'schedules_update' => [fn (Client $c, ?string $w = null) => $c->schedules->update('S1', ['frequency' => 'MONTHLY'], workspaceId: $w), ['S1'], [], ['frequency' => 'MONTHLY']],
            'serviceFavorites_create' => [fn (Client $c, ?string $w = null) => $c->serviceFavorites->create('C1', ['label' => 'a', 'description' => 'b', 'serviceCode' => '010101'], workspaceId: $w), ['C1'], [], ['label' => 'a', 'description' => 'b', 'serviceCode' => '010101']],
            'serviceFavorites_delete' => [fn (Client $c, ?string $w = null) => $c->serviceFavorites->remove('C1', 'F1', workspaceId: $w), ['C1', 'F1'], [], null],
            'serviceFavorites_list' => [fn (Client $c, ?string $w = null) => $c->serviceFavorites->list('C1', 'product', workspaceId: $w), ['C1'], ['kind' => 'product'], null],
            'serviceTaxProfiles_approve' => [fn (Client $c, ?string $w = null) => $c->serviceTaxProfiles->approve('C1', 'T1', workspaceId: $w), ['C1', 'T1'], [], null],
            'serviceTaxProfiles_create' => [fn (Client $c, ?string $w = null) => $c->serviceTaxProfiles->create('C1', ['name' => 'a', 'serviceCode' => '010101', 'effectiveFrom' => '2026-01-01'], workspaceId: $w), ['C1'], [], ['name' => 'a', 'serviceCode' => '010101', 'effectiveFrom' => '2026-01-01']],
            'serviceTaxProfiles_delete' => [fn (Client $c, ?string $w = null) => $c->serviceTaxProfiles->remove('C1', 'T1', workspaceId: $w), ['C1', 'T1'], [], null],
            'serviceTaxProfiles_list' => [fn (Client $c, ?string $w = null) => $c->serviceTaxProfiles->list('C1', '2026-11-24', workspaceId: $w), ['C1'], ['date' => '2026-11-24'], null],
            'serviceTaxProfiles_update' => [fn (Client $c, ?string $w = null) => $c->serviceTaxProfiles->update('C1', 'T1', ['name' => 'b'], workspaceId: $w), ['C1', 'T1'], [], ['name' => 'b']],
            'webhookDeliveries_list' => [fn (Client $c, ?string $w = null) => $c->webhooks->deliveries->list(24, 'test', 5, 'cur', 'V1', 'D1', 'nfe.document.authorized', 'failed', workspaceId: $w), [], ['hours' => '24', 'environment' => 'test', 'limit' => '5', 'cursor' => 'cur', 'invoice_id' => 'V1', 'document_id' => 'D1', 'event_type' => 'nfe.document.authorized', 'status' => 'failed'], null],
            'webhookDeliveries_retry' => [fn (Client $c, ?string $w = null) => $c->webhooks->deliveries->retry('D1', workspaceId: $w), ['D1'], [], null],
            'webhookDeliveries_stats' => [fn (Client $c, ?string $w = null) => $c->webhooks->deliveries->stats(24, 'live', workspaceId: $w), [], ['hours' => '24', 'environment' => 'live'], null],
            'webhooks_create' => [fn (Client $c, ?string $w = null) => $c->webhooks->create(['url' => 'https://example.com/h', 'events' => ['nfse.invoice.taker_rejected']], workspaceId: $w), [], [], ['url' => 'https://example.com/h', 'events' => ['nfse.invoice.taker_rejected']]],
            'webhooks_delete' => [fn (Client $c, ?string $w = null) => $c->webhooks->remove('W1', workspaceId: $w), ['W1'], [], null],
            'webhooks_list' => [fn (Client $c, ?string $w = null) => $c->webhooks->list(['limit' => 5, 'cursor' => 'cur'], workspaceId: $w), [], ['limit' => '5', 'cursor' => 'cur'], null],
            'webhooks_test' => [fn (Client $c, ?string $w = null) => $c->webhooks->test('W1', workspaceId: $w), ['W1'], [], null],
        ];
    }

    /** @return array<string, array{string, string, string}> operationId => [METHOD, path template, content type] */
    public static function contractOperations(): array
    {
        $out = [];
        foreach (self::spec()['paths'] as $path => $item) {
            foreach ($item as $method => $operation) {
                if (!in_array($method, ['get', 'post', 'put', 'patch', 'delete'], true)) {
                    continue;
                }
                $out[$operation['operationId']] = [strtoupper($method), (string) $path, (string) $operation['operationId']];
            }
        }

        return $out;
    }

    public function testContractIsVersion070With128Operations(): void
    {
        $spec = self::spec();

        self::assertSame('0.7.0', $spec['info']['version']);
        self::assertCount(128, self::contractOperations());
    }

    public function testEveryContractOperationIsImplementedAndNothingElseIsMapped(): void
    {
        $contract = array_keys(self::contractOperations());
        $mapped = array_keys(self::operations());
        sort($contract);
        sort($mapped);

        self::assertSame([], array_values(array_diff($contract, $mapped)), 'operations of the contract with no SDK method');
        self::assertSame([], array_values(array_diff($mapped, $contract)), 'mapped operations that are not in the contract');
    }

    /** @return iterable<string, array{string}> */
    public static function operationIds(): iterable
    {
        foreach (array_keys(self::operations()) as $operationId) {
            yield $operationId => [$operationId];
        }
    }

    #[DataProvider('operationIds')]
    public function testOperationSendsTheRequestTheContractDeclares(string $operationId): void
    {
        [$call, $pathValues, $query, $body, $idempotent] = self::operations()[$operationId] + [4 => false];
        [$method, $template] = self::contractOperations()[$operationId];

        $spec = self::spec()['paths'][$template][strtolower($method)];
        $declaresIdempotency = false;
        foreach ($spec['parameters'] ?? [] as $parameter) {
            if (($parameter['$ref'] ?? '') === '#/components/parameters/IdempotencyKey' || ($parameter['name'] ?? '') === 'Idempotency-Key') {
                $declaresIdempotency = true;
            }
        }
        self::assertSame($declaresIdempotency, $idempotent, 'Idempotency-Key must be sent exactly when the contract declares it');

        $expectedPath = $template;
        foreach ($pathValues as $value) {
            $expectedPath = (string) preg_replace('/\{[^}]+\}/', rawurlencode($value), $expectedPath, 1);
        }
        self::assertStringNotContainsString('{', $expectedPath, 'path parameters were not all supplied');

        if (in_array($operationId, self::RAW, true)) {
            $response = new Response(200, ['Content-Type' => 'application/octet-stream', 'Content-Disposition' => 'attachment; filename="f.bin"'], 'BYTES');
        } elseif (in_array($operationId, self::PAGED, true)) {
            $response = MockApi::json(['data' => [['id' => 'x']], 'pagination' => ['limit' => 5, 'hasMore' => false, 'nextCursor' => null]]);
        } else {
            $response = MockApi::json(['data' => ['id' => 'x']]);
        }

        [$client, $mock] = MockApi::client([$response]);
        $result = $call($client);

        self::assertInstanceOf(Result::class, $result);
        self::assertNull($result->error, $operationId . ' returned an error');

        $request = $mock->getLastRequest();
        self::assertNotNull($request);
        self::assertSame($method, $request->getMethod());
        self::assertSame('/v1' . $expectedPath, $request->getUri()->getPath());
        self::assertSame(MockApi::API_KEY, $request->getHeaderLine('x-api-key'));
        self::assertStringStartsWith('corvo-nfse-php/' . Version::VERSION, $request->getHeaderLine('User-Agent'));

        parse_str($request->getUri()->getQuery(), $actualQuery);
        self::assertEquals($query, $actualQuery);

        if ($idempotent) {
            self::assertStringStartsWith('idem-', $request->getHeaderLine('Idempotency-Key'));
        } else {
            self::assertFalse($request->hasHeader('Idempotency-Key'));
        }

        if ($body !== null) {
            self::assertSame($body, json_decode((string) $request->getBody(), true));
        }

        if (in_array($operationId, self::RAW, true)) {
            self::assertInstanceOf(DownloadedFile::class, $result->data);
            self::assertSame('BYTES', $result->data->content);
        }
    }

    #[DataProvider('operationIds')]
    public function testWorkspaceHeaderIsSentExactlyWhereTheContractListsIt(string $operationId): void
    {
        [$call] = self::operations()[$operationId];
        [$method, $template] = self::contractOperations()[$operationId];
        $listed = false;
        foreach (self::spec()['paths'][$template][strtolower($method)]['parameters'] ?? [] as $parameter) {
            if (($parameter['$ref'] ?? '') === '#/components/parameters/CorvoWorkspace') {
                $listed = true;
            }
        }

        // client option, override per call, per call only, bound client, and none at all
        $sent = function (array $options, ?string $perCall, ?string $bound = null) use ($call, $operationId): string {
            $response = match (true) {
                in_array($operationId, self::RAW, true) => new Response(200, [], 'BYTES'),
                default => MockApi::json(['data' => [], 'pagination' => ['limit' => 5, 'hasMore' => false, 'nextCursor' => null]]),
            };
            [$client, $mock] = MockApi::client([$response], $options);
            $client = $bound === null ? $client : $client->withWorkspace($bound);
            self::assertNull($call($client, $perCall)->error);
            $request = $mock->getLastRequest();
            self::assertNotNull($request);

            return $request->getHeaderLine('Corvo-Workspace');
        };

        self::assertSame($listed ? 'ws-client' : '', $sent(['workspace_id' => 'ws-client'], null));
        self::assertSame($listed ? 'ws-bound' : '', $sent([], null, 'ws-bound'));
        self::assertSame('', $sent([], null));
        if ($listed) {
            self::assertSame('ws-call', $sent(['workspace_id' => 'ws-client'], 'ws-call'));
            self::assertSame('ws-call', $sent([], 'ws-call'));
        }
    }

    /** Every query parameter the contract declares must be reachable through the mapped call. */
    #[DataProvider('operationIds')]
    public function testEveryDeclaredQueryParameterIsSent(string $operationId): void
    {
        [$method, $template] = self::contractOperations()[$operationId];
        $declared = [];
        foreach (self::spec()['paths'][$template][strtolower($method)]['parameters'] ?? [] as $parameter) {
            if (($parameter['in'] ?? '') === 'query') {
                $declared[] = $parameter['name'];
            }
        }

        $missing = array_values(array_diff($declared, array_keys(self::operations()[$operationId][2])));

        self::assertSame([], $missing, 'query parameters of the contract that the mapped call does not send');
    }

    public function testMultipartOperationsSendTheDeclaredFields(): void
    {
        [$client, $mock] = MockApi::client([MockApi::json(['data' => ['id' => 'i1', 'status' => 'processing', 'duplicate_of' => null]], 202)]);
        $client->imports->start("a,b\n1,2", 'C1', 'nfse.csv');

        $request = $mock->getLastRequest();
        self::assertNotNull($request);
        self::assertStringStartsWith('multipart/form-data', $request->getHeaderLine('Content-Type'));
        $body = (string) $request->getBody();
        self::assertStringContainsString('name="companyId"', $body);
        self::assertStringContainsString('name="file"; filename="nfse.csv"', $body);
        self::assertStringContainsString("a,b\n1,2", $body);
    }

    public function testOfficeCertificateUploadsSendFileAndPassword(): void
    {
        [$client, $mock] = MockApi::client([
            MockApi::json(['data' => ['id' => 'K1']], 201),
            MockApi::json(['data' => ['id' => 'K2']]),
        ]);

        foreach ([
            fn () => $client->certificates->uploadOffice('PKCS12', 'senha-ficticia', 'escritorio.pfx'),
            fn () => $client->certificates->replaceOffice('K1', 'PKCS12', 'senha-ficticia', 'escritorio.pfx'),
        ] as $call) {
            self::assertNull($call()->error);
            $request = $mock->getLastRequest();
            self::assertNotNull($request);
            self::assertStringStartsWith('multipart/form-data', $request->getHeaderLine('Content-Type'));
            $body = (string) $request->getBody();
            self::assertStringContainsString('name="file"; filename="escritorio.pfx"', $body);
            self::assertStringContainsString('name="password"', $body);
            self::assertStringContainsString('senha-ficticia', $body);
        }
    }
}
