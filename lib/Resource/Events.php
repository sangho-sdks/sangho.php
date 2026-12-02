<?php

declare(strict_types=1);

namespace Sangho\Resource;

/**
 * `$client->events` — flux durable et ordonné des événements de la plateforme (Connect), clé secrète,
 * Partenaire Plateforme. Les webhooks ne sont qu'une notification best-effort : après une panne, relisez
 * ce flux depuis votre dernier curseur pour rattraper exactement ce qui a été manqué, sans rien perdre ni
 * dupliquer.
 */
class Events extends AbstractResource
{
    protected string $path = '/events/';

    /**
     * `$since` : curseur opaque reçu dans `next_cursor` d'un appel précédent (absent au premier appel).
     * `$limit` : nombre maximum d'événements à renvoyer (défaut raisonnable, plafonné côté serveur). La
     * réponse porte `data` (liste d'enveloppes, même format que les webhooks), `next_cursor` (à renvoyer tel
     * quel à l'appel suivant) et `has_more`.
     *
     * @return array<string, mixed>
     */
    public function list(?string $since = null, ?int $limit = null): array
    {
        $this->http->assertSecretKey('events.list');
        return $this->http->get($this->path, ['since' => $since, 'limit' => $limit]);
    }
}
