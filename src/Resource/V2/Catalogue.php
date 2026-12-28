<?php

namespace Starmile\PartnerSdk\Resource\V2;

use Starmile\PartnerSdk\Resource\AbstractResource;

/**
 * Read-only catalogue on /api/v2 (scope: `catalogue:read`). Services and rates
 * have the same shapes as v1; the PUDO point directory is v2-only.
 */
final class Catalogue extends AbstractResource
{
    /**
     * The Services the partner is contracted for.
     *
     * @return array<int, array<string, mixed>>
     */
    public function services()
    {
        $response = $this->connection->get('/api/v2/services');

        return isset($response['data']) ? $response['data'] : array();
    }

    /**
     * The Rates bound to the credential's partner.
     *
     * @return array<int, array<string, mixed>>
     */
    public function rates()
    {
        $response = $this->connection->get('/api/v2/rates');

        return isset($response['data']) ? $response['data'] : array();
    }

    /**
     * The PUDO points you may send as `pudo_id` with a Pudo Delivery service:
     * the active points of your contracted Pudo Delivery services' destinations
     * that are shown to you. Send a point's numeric `id` or its `code`
     * (`CMX-P…`) — both are accepted.
     *
     * Each point carries `id`, `code`, `name`, `kind` (`pudo` | `locker`),
     * `operated_by` (`own` | `partner`), `country`, `region`, `address`,
     * `latitude`, `longitude`, `phone`, `business_hours`, `storage_days` and
     * `service_ids` (the services it is valid for).
     *
     * @param int|null    $serviceId narrow to one of your Pudo Delivery services
     *                               (any other service id is a 422)
     * @param string|null $kind      `pudo` or `locker`
     * @return array<int, array<string, mixed>>
     */
    public function pudoPoints($serviceId = null, $kind = null)
    {
        $query = array();

        if ($serviceId !== null) {
            $query['service_id'] = (int) $serviceId;
        }

        if ($kind !== null) {
            $query['kind'] = (string) $kind;
        }

        $response = $this->connection->get('/api/v2/pudo-points', $query);

        return isset($response['data']) ? $response['data'] : array();
    }
}
