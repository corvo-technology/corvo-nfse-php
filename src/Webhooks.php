<?php

declare(strict_types=1);

namespace CorvoNfse;

/**
 * Webhook helpers: signature verification and the supported event catalog.
 */
final class Webhooks
{
    /**
     * All events a webhook endpoint can subscribe to.
     *
     * @var list<string>
     */
    public const WEBHOOK_EVENTS = [
        'nfse.invoice.authorized',
        'nfse.invoice.rejected',
        'nfse.invoice.failed',
        'nfse.invoice.reconciliation_required',
        'nfse.invoice.manual_review',
        'nfse.invoice.documents_ready',
        'nfse.invoice.email_sent',
        'nfse.invoice.email_failed',
        'nfse.invoice.fiscal_discrepancy',
        'nfse.invoice.cancelled',
        'nfse.invoice.cancellation_rejected',
        'nfse.invoice.taker_rejected',
        'nfe.document.authorized',
        'nfe.document.rejected',
        'nfe.document.denied',
        'nfe.document.failed',
        'nfe.document.reconciliation_required',
        'nfe.document.manual_review',
        'nfe.document.documents_ready',
        'nfe.document.email_sent',
        'nfe.document.email_failed',
        'nfe.document.cancelled',
        'nfe.document.cancellation_rejected',
        'nfe.document.corrected',
        'nfe.inutilization.completed',
        'nfe.inutilization.rejected',
        'nfce.document.authorized',
        'nfce.document.rejected',
        'nfce.document.denied',
        'nfce.document.failed',
        'nfce.document.reconciliation_required',
        'nfce.document.manual_review',
        'nfce.document.documents_ready',
        'nfce.document.email_sent',
        'nfce.document.email_failed',
        'nfce.document.cancelled',
        'nfce.document.cancellation_rejected',
        'nfce.inutilization.completed',
        'nfce.inutilization.rejected',
        'nfce.contingency.deadline_near',
        'nfe.contingency.entered',
        'nfe.contingency.exited',
    ];

    private function __construct()
    {
    }

    /**
     * Verify an `X-Corvo-Signature`-style header (`sha256=<hex>`) against the
     * RAW request body using HMAC-SHA256. Comparison is constant-time.
     *
     * Use the raw bytes the server sent — re-serialized JSON will never match.
     */
    public static function verifySignature(string $rawBody, ?string $signatureHeader, string $secret): bool
    {
        if ($signatureHeader === null || $secret === '') {
            return false;
        }

        if (preg_match('/^sha256=([0-9a-f]{64})$/', trim($signatureHeader), $matches) !== 1) {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $matches[1]);
    }
}
