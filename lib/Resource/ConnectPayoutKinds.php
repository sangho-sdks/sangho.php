<?php

declare(strict_types=1);

namespace Sangho\Resource;

/** `$client->connect->payoutKinds` — types de retrait proposés par Sangho et leur disponibilité. */
class ConnectPayoutKinds extends AbstractResource
{
    /** @return array<string, mixed> */
    public function list(): array
    {
        $this->http->assertSecretKey('connect.payoutKinds.list');
        return $this->http->get('/connect/payout-kinds/');
    }
}
