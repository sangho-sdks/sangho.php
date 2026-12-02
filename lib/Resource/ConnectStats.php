<?php

declare(strict_types=1);

namespace Sangho\Resource;

/** `$client->connect->stats` — chiffres agrégés de TOUTE la plateforme (lecture seule, sans donnée de payeur). */
class ConnectStats extends AbstractResource
{
    /** `$since`/`$until` : dates `AAAA-MM-JJ` (bornes incluses, facultatives). @return array<string, mixed> */
    public function retrieve(?string $since = null, ?string $until = null): array
    {
        $this->http->assertSecretKey('connect.stats.retrieve');
        return $this->http->get('/connect/stats/', ['from' => $since, 'to' => $until]);
    }
}
