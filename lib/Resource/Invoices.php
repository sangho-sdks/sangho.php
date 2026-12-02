<?php

declare(strict_types=1);

namespace Sangho\Resource;

class Invoices extends AbstractResource
{
    protected string $path = '/invoices/';
    public readonly InvoiceSettings $settings;

    public function __construct(\Sangho\HttpClient $http)
    {
        parent::__construct($http);
        $this->settings = new InvoiceSettings($http);
    }

    public function list(array $c = []): array
    {
        $this->http->assertSecretKey('invoices.list');
        return $this->http->get($this->path, $c);
    }
    public function retrieve(string $id): array
    {
        $this->http->assertSecretKey('invoices.retrieve');
        return $this->http->get("{$this->path}{$id}/");
    }
    public function create(array $p, ?string $idempotencyKey = null): array
    {
        $this->http->assertSecretKey('invoices.create');
        return $this->http->post($this->path, $p, $idempotencyKey);
    }
    public function update(string $id, array $p): array
    {
        $this->http->assertSecretKey('invoices.update');
        return $this->http->patch("{$this->path}{$id}/", $p);
    }
    public function delete(string $id): void
    {
        $this->http->assertSecretKey('invoices.delete');
        $this->http->delete("{$this->path}{$id}/");
    }
    /** Enregistre un règlement hors ligne (total ou partiel). Sans `amount` : solde restant. */
    public function pay(string $id, array $p = []): array
    {
        $this->http->assertSecretKey('invoices.pay');
        return $this->http->post("{$this->path}{$id}/pay/", $p);
    }
    public function void(string $id): array
    {
        $this->http->assertSecretKey('invoices.void');
        return $this->http->post("{$this->path}{$id}/void/");
    }
    public function markUncollectible(string $id): array
    {
        $this->http->assertSecretKey('invoices.markUncollectible');
        return $this->http->post("{$this->path}{$id}/mark-uncollectible/");
    }
    /** Ouvre la facture (draft -> open) et l'envoie par e-mail. `$to` : destinataire (défaut : e-mail du client). */
    public function send(string $id, ?string $to = null): array
    {
        $this->http->assertSecretKey('invoices.send');
        return $this->http->post("{$this->path}{$id}/send/", $to ? ['to' => $to] : []);
    }
    /** Relance manuelle par e-mail. `$to` : destinataire (défaut : e-mail du client). */
    public function remind(string $id, ?string $to = null): array
    {
        $this->http->assertSecretKey('invoices.remind');
        return $this->http->post("{$this->path}{$id}/remind/", $to ? ['to' => $to] : []);
    }
    /** Copie la facture en brouillon. */
    public function duplicate(string $id): array
    {
        $this->http->assertSecretKey('invoices.duplicate');
        return $this->http->post("{$this->path}{$id}/duplicate/");
    }
    /** Régénère le lien de paiement / QR code Sangho de la facture ; l'ancien cesse de fonctionner. */
    public function rotateLink(string $id): array
    {
        $this->http->assertSecretKey('invoices.rotateLink');
        return $this->http->post("{$this->path}{$id}/rotate-link/");
    }
    public function getPdfUrl(string $id): array
    {
        $this->http->assertSecretKey('invoices.getPdfUrl');
        return $this->http->get("{$this->path}{$id}/pdf/");
    }
    public function options(): array
    {
        return $this->http->options($this->path);
    }
}
