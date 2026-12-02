<?php

declare(strict_types=1);

namespace Sangho\Resource;

/**
 * `$client->invoices->settings` — réglages de facturation de l'application (numérotation, délais, page de
 * paiement personnalisable, relances automatiques).
 */
class InvoiceSettings extends AbstractResource
{
    protected string $path = '/invoices/settings/';

    /** @return array<string, mixed> */
    public function retrieve(): array
    {
        $this->http->assertSecretKey('invoices.settings.retrieve');
        return $this->http->get($this->path);
    }

    /**
     * Champs modifiables : `number_prefix`, `next_number`, `default_due_days`, `default_tax_rate`,
     * `default_terms`, `default_notes`, `auto_send_on_create`, `payment_link_enabled`, `show_qr_code`,
     * `payment_session_ttl_minutes`, `success_url`, `cancel_url`, `custom_payment_url` (page de paiement
     * personnalisée, variables `{invoice_id} {invoice_number} {reference} {amount} {currency} {token}` ;
     * vide = page Sangho), `allow_payment_after_due`, `late_payment_grace_days`, `reminders_enabled`,
     * `reminder_days_before`, `reminder_days_after` (listes de jours).
     *
     * @return array<string, mixed>
     */
    public function update(array $p): array
    {
        $this->http->assertSecretKey('invoices.settings.update');
        return $this->http->patch($this->path, $p);
    }
}
