<?php

declare(strict_types=1);

namespace CorvoNfse\Resources;

use CorvoNfse\Result;
use CorvoNfse\Transport;

/**
 * A1 certificates attached to a company (multipart upload).
 */
final class Certificates
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * POST /v1/companies/{companyId}/certificates — multipart upload of a .p12 file.
     *
     * @param string $file raw bytes of the certificate file.
     * @param string $password certificate password.
     *
     * @return Result<mixed>
     */
    public function upload(string $companyId, string $file, string $password, ?string $fileName = null, ?string $workspaceId = null): Result
    {
        return $this->http->requestMultipart(
            'POST',
            '/companies/' . rawurlencode($companyId) . '/certificates',
            self::parts($file, $password, $fileName),
            workspaceId: $workspaceId,
        );
    }

    /**
     * GET /v1/companies/{companyId}/certificates
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>}
     */
    public function list(string $companyId, ?int $limit = null, ?string $cursor = null, ?string $workspaceId = null): Result
    {
        return $this->http->list(
            '/companies/' . rawurlencode($companyId) . '/certificates',
            ['limit' => $limit, 'cursor' => $cursor],
            static fn (mixed $item): mixed => $item,
            workspaceId: $workspaceId,
        );
    }

    /**
     * DELETE /v1/companies/{companyId}/certificates/{certId} — 204 yields null data.
     *
     * @return Result<mixed>
     */
    public function remove(string $companyId, string $certId, ?string $workspaceId = null): Result
    {
        return $this->http->request(
            'DELETE',
            '/companies/' . rawurlencode($companyId) . '/certificates/' . rawurlencode($certId),
            workspaceId: $workspaceId,
        );
    }

    /**
     * GET /v1/certificates — the office certificates (office mode), cursor-paginated.
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>} of `ProxyCertificate`.
     */
    public function listOffice(?int $limit = null, ?string $cursor = null, ?string $workspaceId = null): Result
    {
        return $this->http->list(
            '/certificates',
            ['limit' => $limit, 'cursor' => $cursor],
            static fn (mixed $item): mixed => $item,
            workspaceId: $workspaceId,
        );
    }

    /**
     * Walk every page of GET /v1/certificates.
     *
     * @param array{limit?: int, cursor?: string} $params
     *
     * @throws \CorvoNfse\CorvoApiError on a page failure.
     *
     * @return \Generator<int, mixed>
     */
    public function iterateOffice(array $params = [], ?string $workspaceId = null): \Generator
    {
        return $this->http->iterate('/certificates', $params, static fn (mixed $item): mixed => $item, workspaceId: $workspaceId);
    }

    /**
     * POST /v1/certificates — multipart upload of an office certificate (`.pfx` or `.p12`, up to 50 KB).
     *
     * @param string $file raw bytes of the certificate file.
     * @param string $password certificate password.
     *
     * @return Result<mixed> `ProxyCertificate`.
     */
    public function uploadOffice(string $file, string $password, ?string $fileName = null, ?string $workspaceId = null): Result
    {
        return $this->http->requestMultipart('POST', '/certificates', self::parts($file, $password, $fileName), workspaceId: $workspaceId);
    }

    /**
     * POST /v1/certificates/{id}/replace — upload the new office certificate; the companies move to it.
     *
     * @return Result<mixed> `ProxyCertificate` with `movedCompanies` and `holderChanged` (when true, check that
     *         the power of attorney also covers the new holder).
     */
    public function replaceOffice(string $id, string $file, string $password, ?string $fileName = null, ?string $workspaceId = null): Result
    {
        return $this->http->requestMultipart(
            'POST',
            '/certificates/' . rawurlencode($id) . '/replace',
            self::parts($file, $password, $fileName),
            workspaceId: $workspaceId,
        );
    }

    /**
     * DELETE /v1/certificates/{id} — remove an office certificate (204: null data). Error
     * `ERROR_CERTIFICATE_IN_USE` while companies issue with it.
     *
     * @return Result<mixed>
     */
    public function removeOffice(string $id, ?string $workspaceId = null): Result
    {
        return $this->http->request('DELETE', '/certificates/' . rawurlencode($id), workspaceId: $workspaceId);
    }

    /** @return array<int, array<string, mixed>> */
    private static function parts(string $file, string $password, ?string $fileName): array
    {
        return [
            [
                'name' => 'file',
                'contents' => $file,
                'filename' => $fileName ?? 'certificate.p12',
                'headers' => ['Content-Type' => 'application/x-pkcs12'],
            ],
            [
                'name' => 'password',
                'contents' => $password,
            ],
        ];
    }
}
