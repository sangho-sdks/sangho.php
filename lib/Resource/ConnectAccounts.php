<?php

declare(strict_types=1);

namespace Sangho\Resource;

class ConnectAccounts extends AbstractResource
{
    protected string $path = '/connect/accounts/';

    /**
     * Crée (ou retrouve) le compte d'un vendeur — IDEMPOTENT par `external_id` ; la réponse a la même forme que le
     * compte existe déjà ou non (anti-énumération).
     *
     * `email` est obligatoire en mode réclamation (`managed` absent ou `false`, sinon `422 email_required`) et
     * facultatif en mode compte géré (`managed: true` : le vendeur n'est jamais contacté par Sangho — le mode doit
     * être accordé par Sangho, sinon `422 managed_not_enabled`).
     *
     * `claim_token` n'est renvoyé QU'À la création d'un compte en mode réclamation : transmettez-le au vendeur par
     * e-mail, sans le stocker ni le journaliser (`reissueClaimToken` en émet un nouveau).
     *
     * @param array{external_id: string, email?: string, business_name?: string, phone?: string, managed?: bool} $p
     * @return array<string, mixed>
     */
    public function create(array $p, ?string $idempotencyKey = null): array
    {
        $this->http->assertSecretKey('connect.accounts.create');
        return $this->http->post($this->path, $p, $idempotencyKey) ?? [];
    }

    /**
     * Lit un compte : statut, capacités et niveau KYC (resynchronisation, mode dégradé).
     *
     * @return array<string, mixed>
     */
    public function retrieve(string $id): array
    {
        $this->http->assertSecretKey('connect.accounts.retrieve');
        return $this->http->get("{$this->path}{$id}/");
    }

    /**
     * Liste les comptes de la plateforme (`['object' => 'list', 'data' => [...]]`, non paginée).
     *
     * @return array<string, mixed>
     */
    public function list(): array
    {
        $this->http->assertSecretKey('connect.accounts.list');
        return $this->http->get($this->path);
    }

    /**
     * Réémet le jeton de réclamation d'un compte encore `pending_claim` ; l'ancien est invalidé.
     *
     * @return array{id: string, claim_token: string}
     */
    public function reissueClaimToken(string $id): array
    {
        $this->http->assertSecretKey('connect.accounts.reissueClaimToken');
        /** @var array{id: string, claim_token: string} */
        return $this->http->post("{$this->path}{$id}/claim-token/") ?? [];
    }

    /**
     * Lance le KYC hébergé par Sangho ; redirigez le vendeur vers `$session['url']` (valable environ une heure).
     *
     * Le compte doit avoir été réclamé (sinon `SanghoConflictException`, code `account_not_claimed`) ; les adresses
     * doivent être en https. Le résultat revient par les événements `kyc.updated` / `account.updated`.
     *
     * @return array{object: string, url: string, expires_at: int, account: string}
     */
    public function createKycSession(
        string $id,
        string $returnUrl,
        ?string $refreshUrl = null,
        ?string $idempotencyKey = null,
    ): array {
        $this->http->assertSecretKey('connect.accounts.createKycSession');
        $body = ['return_url' => $returnUrl];
        if ($refreshUrl !== null && $refreshUrl !== '') {
            $body['refresh_url'] = $refreshUrl;
        }
        /** @var array{object: string, url: string, expires_at: int, account: string} */
        return $this->http->post("{$this->path}{$id}/kyc-session/", $body, $idempotencyKey) ?? [];
    }

    /**
     * Soldes du compte : `available`, `held`, `frozen`, `reserve`, `negative`, `paid_out` (chaînes décimales) —
     * source de vérité pour l'affichage de la plateforme.
     *
     * @return array<string, mixed>
     */
    public function balance(string $id): array
    {
        $this->http->assertSecretKey('connect.accounts.balance');
        return $this->http->get("{$this->path}{$id}/balance/");
    }

    /**
     * Retrait vers Mobile Money / banque : limité au disponible POSITIF (refus `negative_balance`,
     * `insufficient_available` ou KYC incomplet). La clé d'idempotence est OBLIGATOIRE.
     *
     * @param int|float|string $amount
     * @return array<string, mixed>
     */
    public function createPayout(string $id, $amount, string $destination, string $idempotencyKey): array
    {
        $this->http->assertSecretKey('connect.accounts.createPayout');
        $key = ConnectPayments::requireKey('connect.accounts.createPayout', $idempotencyKey);
        return $this->http->post("{$this->path}{$id}/payouts/", ['amount' => $amount, 'destination' => $destination], $key) ?? [];
    }

    /**
     * Retraits du compte (`['object' => 'list', 'data' => [...]]`).
     *
     * @return array<string, mixed>
     */
    public function listPayouts(string $id): array
    {
        $this->http->assertSecretKey('connect.accounts.listPayouts');
        return $this->http->get("{$this->path}{$id}/payouts/");
    }

    /**
     * Compte géré uniquement — atteste le niveau de KYC (0 à 2) fait par la plateforme.
     *
     * `reference` est OPAQUE (`[A-Za-z0-9_.:-]`, 100 car. max) et sert de clé d'idempotence : rejouer la même
     * référence ne change rien. `attestedAt` est une date ISO 8601. Compte en mode réclamation :
     * `SanghoConflictException` (`not_applicable`).
     *
     * @return array<string, mixed>
     */
    public function kycAttestation(string $id, int $level, string $reference, string $attestedAt): array
    {
        $this->http->assertSecretKey('connect.accounts.kycAttestation');
        $body = ['level' => $level, 'reference' => $reference, 'attested_at' => $attestedAt];
        return $this->http->post("{$this->path}{$id}/kyc-attestation/", $body) ?? [];
    }

    /** Compte géré uniquement — gèle le marchand (encaissements et retraits bloqués). Idempotent. */
    public function suspend(string $id, ?string $reason = null): array
    {
        $this->http->assertSecretKey('connect.accounts.suspend');
        return $this->http->post("{$this->path}{$id}/suspend/", $reason ? ['reason' => $reason] : []) ?? [];
    }

    /** Compte géré uniquement — lève le gel posé par `suspend`. */
    public function resume(string $id): array
    {
        $this->http->assertSecretKey('connect.accounts.resume');
        return $this->http->post("{$this->path}{$id}/resume/") ?? [];
    }

    /**
     * Chiffres agrégés d'un compte (encaissé, retenu, disponible, commissions, retraits). `$since`/`$until` :
     * dates `AAAA-MM-JJ` (bornes incluses, facultatives). Lecture seule, aucune donnée de payeur.
     *
     * @return array<string, mixed>
     */
    public function stats(string $id, ?string $since = null, ?string $until = null): array
    {
        $this->http->assertSecretKey('connect.accounts.stats');
        return $this->http->get("{$this->path}{$id}/stats/", ['from' => $since, 'to' => $until]);
    }

    /**
     * Destinations de retrait enregistrées pour ce compte (`['object' => 'list', 'data' => [...]]`).
     *
     * @return array<string, mixed>
     */
    public function listDestinations(string $id): array
    {
        $this->http->assertSecretKey('connect.accounts.listDestinations');
        return $this->http->get("{$this->path}{$id}/destinations/");
    }

    /**
     * Ajoute (ou remplace) la destination de retrait de ce type pour le compte. Mobile Money : `phone_number`
     * au format international (ex. `+24106000000`). Carte : uniquement le jeton du processeur (`card_token`), le
     * titulaire et les 4 derniers chiffres — jamais un numéro complet ni un cryptogramme (refusé côté backend).
     *
     * @param array{kind: string, phone_number?: string, card_token?: string, card_holder?: string, card_last4?: string, is_default?: bool} $p
     * @return array<string, mixed>
     */
    public function createDestination(string $id, array $p): array
    {
        $this->http->assertSecretKey('connect.accounts.createDestination');
        return $this->http->post("{$this->path}{$id}/destinations/", $p) ?? [];
    }

    /** Retire une destination de retrait (`$destinationId` au format `dst_…`). */
    public function deleteDestination(string $id, string $destinationId): void
    {
        $this->http->assertSecretKey('connect.accounts.deleteDestination');
        $this->http->delete("{$this->path}{$id}/destinations/{$destinationId}/");
    }
}
