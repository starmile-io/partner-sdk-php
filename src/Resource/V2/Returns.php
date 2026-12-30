<?php

namespace Starmile\PartnerSdk\Resource\V2;

use Starmile\PartnerSdk\Resource\AbstractResource;

/**
 * Domestic return requests on /api/v2 (scope: `orders:create`).
 *
 * Ask Starmile to collect a box from your customer's door and bring it to the
 * central hub. A courier is assigned, collects the box (or records why not —
 * two attempts), and carries it to the hub, directly from the city or through a
 * regional transfer warehouse. Follow it on `$starmile->v2()->statusPool()`
 * under your `return_id` (the pool's `order_id`).
 */
final class Returns extends AbstractResource
{
    /**
     * Create a return request. Idempotent on your `return_id`: re-sending one
     * you already used replays the original request with HTTP 200 and
     * `duplicate` = true. `return_id` shares one namespace with your order
     * `order_id`s — a code one of your orders already holds is refused (422).
     *
     * @param array<string, mixed> $return `return_id`, `customer_first_name`,
     *        `customer_last_name`, `customer_phone`, `pickup_address`, `region`,
     *        `parent_region`, `products[]` (`name`, `quantity`) — plus optional
     *        `customer_email`, `pickup_address_second`, `zip`, `notes`,
     *        `original_tracking_number`
     * @return array{tracking_number: string, return_id: string, status: string, duplicate: bool, region_status: string, original_tracking_number: ?string, return_tracking_number: ?string}
     */
    public function create(array $return)
    {
        $response = $this->connection->post('/api/v2/returns', $return);

        return isset($response['data']) && is_array($response['data']) ? $response['data'] : $response;
    }
}
