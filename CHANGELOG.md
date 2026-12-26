# Changelog

## 0.7.0

Follows the public API contract 0.7.0 ([openapi.json](https://corvo.tech/openapi.json), 128 operations): workspaces, one for each company or client of your system, all using your plan. No method was removed or renamed, and a client without a workspace sends the same requests as before.

### Added

- `workspaces->create/list/iterate/get/update/usage`. `create` needs an active paid plan and never creates an API key. In `update`, leave `monthlyLimit` out to keep it, send `null` to remove it.
- The `Corvo-Workspace` header: the client option `workspace_id` (or `workspaceId`), `Client::withWorkspace($id)`, `Client::withoutWorkspace()` and an optional last argument `workspaceId` on every method whose operation takes the header. `workspaces`, `plans` and `health` never send it. An empty or blank string throws `InvalidArgumentException`.
- Types: `Workspace`, `WorkspaceUsageReport`, `WebhookEvent` (with `workspaceId`).
- Fields: `WebhookDelivery` (`workspaceId`), `QuotaStatus` (`shared`, and the reason `workspace_limit_reached`). `CreditTransaction::$source` can be `shared`.
- Error codes, passed through like every other: `ERROR_WORKSPACE_NOT_FOUND`, `ERROR_WORKSPACE_KEY_NOT_ALLOWED`, `ERROR_WORKSPACE_HEADER_NOT_ALLOWED`, `ERROR_WORKSPACE_PLAN_REQUIRED`, `ERROR_WORKSPACE_PLAN_SHARED`, `ERROR_WORKSPACE_EXTERNAL_ID_TAKEN`, `ERROR_WORKSPACE_PENDING_DELETION`, `ERROR_WORKSPACE_SHARING_UNAVAILABLE`, `ERROR_WORKSPACE_LIMIT_REACHED` and `ERROR_ACCOUNT_DELETION_PENDING`.

### Changed (compatible)

- Resource and `Transport` methods, and the constructors of `Client`, `QuotaStatus` and `WebhookDelivery`, gained an optional last parameter.

## 0.6.0

Follows the public API contract 0.6.0 ([openapi.json](https://corvo.tech/openapi.json), 123 operations), which includes 0.5.0 and the additions not yet versioned. There is no 0.5.0 of the SDK. No method was removed or renamed, and new parameters are optional and last.

### Added

- Office mode: `settings->get/update`, `certificates->listOffice/iterateOffice/uploadOffice/replaceOffice/removeOffice` and `companies->createBatch` (up to 100 CNPJs).
- NF-e marketplaces: `nfeMarketplaces->list/save/remove`, and `indPres` and `intermediary` in the NF-e body (`Types\NfeIntermediary`).
- MEI yearly limit: `meiLimit->get/setManualRevenue`.
- Types: `Settings`, `ProxyCertificate`, `NfeMarketplace`, `MeiLimit`, `CompanyBatchResult`, `NfeIntermediary`.
- Fields: `Company` (`certificateId`, `dpsSeries`, `proxyStatus`, `proxyCheckedAt`, `proxyLastError`, `openingDate`), `Certificate` (`purpose`), `SavedCustomer` (`id`, `foreign`, `address`, `indIeDest`, `stateRegistration`), `Invoice` (`certificate`, `authorizedBy`, `warnings`), `NfeAccepted` and `NfeValidation` (`warnings`), `CnpjProfile` (`openingDate`).

### Changed (compatible)

- `companies->list()` takes `proxyStatus`; `companies->iterate()` accepts it too.
- `dpsSequence->set($companyId, $lastNumber, $series)` takes the series, and `lastNumber` is now optional.
- Passed through in the request arrays: `certificateId`, `openingDate` and `dpsSeries` (companies), `service.foreignTrade` and the new customer address fields (invoices), `pisCofinsCst` and `approximateTaxRates` (service tax profiles), `simplesApuracao: 'ISS_MUNICIPAL'` (fiscal profiles).
- Answers returned as is gain fields: `invoices->list(['type' => 'all'])` (`customerName`, `description`, `itemCount`, `scheduledFor`, `portalFlag`, `errorCode`, `errorMessage`) and `integrationOperations->get()` (`remembersCustomer`).
- The alphanumeric CNPJ is accepted wherever a CNPJ is; `customers->get/update/remove` also take the `id` of a customer abroad.

### Note

- `Certificate::$companyId` is an empty string for an office certificate, and `SavedCustomer::$taxId` for a customer abroad (the API sends null; the PHP types did not change).

## 0.4.0

Follows the public API contract 0.4.0 ([openapi.json](https://corvo.tech/openapi.json), 111 operations): the NF-e (model 55) and the NFC-e (model 65) join the NFS-e on `/v1/invoices`. The vendored `spec/openapi.json` is the new contract and the coverage test now checks 111 operations. Nothing breaks: every method of 0.3.0 keeps its signature, and the new parameters are optional and last.

### Final contract

The bundled `spec/openapi.json` is the final 0.4.0 contract. `getByExternalId` on a `409` `EXTERNAL_ID_AMBIGUOUS` now exposes the matches as `error->details`, a list of `{id, type, status, createdAt}`. `calculate` returns the product calculation (`items`, `totals`, `warnings`) as is.

### Added

- NF-e and NFC-e on `invoices`: `validate` (dry-run, optional `includeXml`), `cancelNfe` (cancel with a justification), `correct` (correction letter, NF-e only), `resubmit` (fix a rejected note, `PUT`), `discard`, `sync`, `getByExternalId` (exact match; `404`, or `409` `EXTERNAL_ID_AMBIGUOUS`), `numberGaps`, `createInutilization` (takes an idempotency key) and `listInutilizations`. `create`, `calculate` and `get` take and answer the NF-e/NFC-e shapes by `type`.
- `companies->getNfeSettings()` (with `check: 'sefaz'`) and `updateNfeSettings()`.
- `dpsSequence->check()` and `confirm()` (numbering checked with the government).
- `integrationOperations`: `listPending`, `get`, `ignore` and `resolve`.
- Types: `Nfe`, `NfeAccepted`, `NfeEvent`, `NfeInutilization`, `NfeNumberGap`, `NfeValidation`, `NfeSettings`, `DpsNumberingCheck`, and `InvoiceDocument::fromArray()` for the `Invoice` or `Nfe` union. Request helpers `NfeItem` (ncm, cfop, csosn, pCredSN, discount, freight, insurance, other), `NfePayment` (tPag, amount, card), `NfeRecipient` (taxId, indIeDest) and `NfeAddress`, each with `toArray()`.
- `Webhooks::WEBHOOK_EVENTS` has the 42 events of the contract: the `nfe.document.*`, `nfce.document.*`, `*.inutilization.*` and contingency ones.

### Changed (compatible)

- `invoices->list()` takes `type` (`nfse`, `nfe`, `nfce`, `all`) and `origin`; `externalId` filters every type.
- `invoices->pdf($id, $layout)` takes the NFC-e cupom paper (`80mm` or `a4`).
- `serviceFavorites->list($companyId, $kind)` and `create()` handle products (`kind: 'product'`); `Types\ServiceFavorite` gained `kind` and the product fields.
- `schedules->list()` and `listRuns()` take `type` (`nfse` or `nfe`).
- `webhooks->deliveries->list()` takes `invoiceId`, `documentId`, `eventType` and `status`, after the old parameters.

## 0.3.0

Follows the public API contract 0.3.0 ([openapi.json](https://corvo.tech/openapi.json), 94 operations). The contract is vendored at `spec/openapi.json` and a test checks that every operation has an SDK method.

### Breaking

- **Plan slugs.** `developer`, `growth`, `scale` and `volume` are gone. The slugs are now `free`, `solo`, `equipe`, `empresa` and `escala` (plus `self-hosted` on a self-hosted instance). Treat the slug as an open string.
- **`invoices->create()` with `options.type` `SCHEDULE`** answers with the schedule that was created (snake_case fields), not an invoice. `RECURRING` is new and behaves the same way. Use `Types\Schedule::isSchedule($result->data)` to tell the two answers apart, and `schedules->listRuns()` to follow the runs.
- **`credits->balance()`** no longer has `overageUnits` and `overageAmountCents` (there is no overage billing). New fields: `planRemaining` and `avulsoBalance`; `balance` includes the loose notes. `Types\CreditBalance` lost `tenantId`, `overageUnits` and `overageAmountCents` and gained `planRemaining` and `avulsoBalance`; `balance` and `hardLimit` are now `int`.
- **`billing->plan()`**: `usage.overage_units` and `usage.overage_amount_cents` are gone; new `usage.avulso_balance` and `subscription.stripe_portal_available`, `stripe_subscription`, `pix_subscription`. A workspace without a plan gets a 404 with `code: "NO_PLAN_ASSIGNED"`.
- **Credit purchase preview** is now `GET /credits/purchase/preview?units=N`: `credits->previewPurchase($units)`.
- **Webhooks and environments.** A webhook created with a key belongs to that key's environment. A `corvo_test_` key can no longer reach live webhooks, and webhook URLs that resolve to private networks are refused by the API.
- **`invoicePackage->summary()`**: `total` is a decimal string such as `"1234.50"` (was a number); `Types\PackageSummary::$total` is now `string`.
- **`companies->update()`**: `taxId` is no longer accepted (the CNPJ cannot be changed).
- **`invoices->sendEmail()`** has a new last parameter, `$email`, to send to another address. Positional calls keep working.

### Contract details

- Nullable fields: company `tradeName`, address fields, `municipalReg`, `defaultServiceCode` and tax rates; invoice `emailStatus`, `lastEmailStatus`, `cancellationReason`, `portalFlag`; `classification`, `applicability` and `calculation` of `invoices->calculate()`.
- `invoices->createBatch()`: `results[].error.details` is a list of issues or an object.
- `nfseNumber`, `dpsNumber` and `DpsSequence::$lastNumber` are integers (int64, at least 1).
- `invoices->sendEmail()` and `imports->emit()` send no body when called without parameters.
- `billing->plan()`: `stripe_subscription` is a boolean and `pix_subscription` an object or null.

### Added

- Public plans catalog (no API key needed): `plans->list()` and `plans->get()` answer `PlanPrice` and take an optional `$cycle` (`monthly` or `annual`).
- Customers: `customers->search/iterate/get/update/remove`, `cnpj->lookup`, `serviceFavorites->list/create/remove`.
- Accountant package: `accountantPackage->get/update/send/listSends`, `invoicePackage->summary/download` (monthly ZIP).
- Invoices: `substitute` (with idempotency key), `overview`, `review`, `list` filter `customerTaxId`, `sendEmail` to another address.
- Schedules: `schedules->list/iterate/get/update/pause/resume/cancel/listRuns`.
- Imports: `imports->start` (multipart), `list`, `get`, `emit`, `listRows`, `iterateRows`, `updateRow`, `discard`, `downloadTemplate`, `downloadErrors`.
- Company setup: `fiscalProfiles->list/upsert/approve`, `serviceTaxProfiles->list/create/update/remove/approve`, `dpsSequence->get/set`.
- Integrations: `integrations->listProviders`, `integrationConnections->*` (create, list, get, validate, updateCredentials, activate, pause, disconnect, listRules, replaceRules, listEvents, listOperations), `integrationOperations->completeCustomer/retry`.
- `credits->previewPurchase`, `fiscalPortal->status`.
- Wire types: `SavedCustomer`, `CnpjProfile`, `ServiceFavorite`, `AccountantSettings`, `AccountantSend`, `PackageSummary`, `DpsSequence`, `PurchasePreview`, `PortalStatus`, `ImportJob`, `ImportRow`, `Schedule`, `ScheduleRun`.
- Webhook event `nfse.invoice.taker_rejected` (12 events, same as the contract).
- `User-Agent: corvo-nfse-php/<version>` on every request.
- Release workflow: a `v*` tag runs the checks and creates the GitHub release.

### Changed

- `Types\Invoice` has `substitutesInvoiceId`, `substitutionDescription` and `portalFlag`; `Types\InvoiceEvent` has `source`, `portalEvent` and `portalNsu`; `Types\Webhook` has `environment`.
- Documentation of the invoice fields: `documentsReadyAt`, `documentsStatus`, `emailStatus`, `stage`, `lastEmailStatus`, `lastEmailSentAt`. The ten invoice statuses are the ones of the contract.
- Tests: every operation of the contract is called against a mocked HTTP layer (method, path, query, body, `x-api-key`, `Idempotency-Key`).

## 0.2.0

First version.
