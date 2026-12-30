<?php

namespace Starmile\PartnerSdk\Enum;

/**
 * The status values a package may carry in the status pool (the `status` /
 * `previous_status` fields of GET /api/v1/partner/changes). Provided as constants
 * so integrations can compare against names instead of magic strings.
 *
 * Values mirror the server vocabulary VERBATIM — including the hyphen in
 * `dispatched-from_hub`. Do not "correct" it.
 */
final class OrderStatus
{
    const WAITING_FOR_ARRIVAL = 'waiting_for_arrival';
    const WAITING_FOR_PICKUP = 'waiting_for_pickup';
    const WAITING_FOR_DROP_OFF = 'waiting_for_drop_off';
    const PICKUP_FAILED = 'pickup_failed';
    const DROPOFF_CANCELLED = 'dropoff_cancelled';
    const CANCELLED = 'cancelled';
    const RETURNED = 'returned';
    const ORDER_CREATED = 'order_created';
    const PAYMENT_CONFIRMED = 'payment_confirmed';
    const ORDER_CANCELLED = 'order_cancelled';
    const RECEIVED_AT_HUB = 'received_at_hub';
    const MATCHED = 'matched';
    const CUSTOMER_INFO_REQUESTED = 'customer_info_requested';
    const CUSTOMER_INFO_CONFIRMED = 'customer_info_confirmed';
    const CONSOLIDATION_RACKED = 'consolidation_racked';
    const CONSOLIDATION_STUFFED = 'consolidation_stuffed';
    const CONSOLIDATION_READY = 'consolidation_ready';
    const CONSOLIDATION_PICKED = 'consolidation_picked';
    const CONSOLIDATED = 'consolidated';
    const ACCEPTED_AT_HUB = 'accepted_at_hub';
    const DECLARATION_PUSHED = 'declaration_pushed';
    const DECLARATION_CONFIRMED = 'declaration_confirmed';
    const SORTED = 'sorted';
    const BATCH_CREATED = 'batch_created';
    const BAG_CREATED = 'bag_created';
    const BAG_STUFFED = 'bag_stuffed';
    const BAG_CLOSED = 'bag_closed';
    const BATCH_CLOSED = 'batch_closed';
    const SHIPMENT_CREATED = 'shipment_created';
    const SHIPMENT_STUFFED = 'shipment_stuffed';
    const READY_FOR_DISPATCH = 'ready_for_dispatch';
    const PARCEL_RACKED_AT_HUB = 'parcel_racked_at_hub';
    const PARCEL_STUFFED_AT_HUB = 'parcel_stuffed_at_hub';
    const DISPATCHED_FROM_HUB = 'dispatched-from_hub';
    const LOADING_IN_PROGRESS = 'loading_in_progress';
    const IN_TRANSIT = 'in_transit';
    const DISCHARGING = 'discharging';
    const PICKED_UP = 'picked_up';
    const OUT_FOR_DELIVERY = 'out_for_delivery';
    const DELIVERED = 'delivered';
    const DELIVERY_FAILED = 'delivery_failed';
    const FORWARDED_TO_DESTINATION = 'forwarded_to_destination';
    const HANDED_OVER_TO_PUDO = 'handed_over_to_pudo';
    const ARRIVED_AT_TERMINAL = 'arrived_at_terminal';
    const CUSTOMS_IN_PROGRESS = 'customs_in_progress';
    const CUSTOMS_COMPLETED = 'customs_completed';
    const TRANSPORT_DOCUMENT_ENTERED = 'transport_document_entered';
    const CUSTOMS_RELEASED = 'customs_released';
    const DEPARTED = 'departed';
    // Road line-haul across borders, confirmed by the truck driver at each post
    // (SuratKargo's TR → GE → AZ trucks today).
    const DEPARTED_EXPORT_CUSTOMS = 'departed_export_customs';
    const ARRIVED_TRANSIT_CUSTOMS = 'arrived_transit_customs';
    const DEPARTED_TRANSIT_CUSTOMS = 'departed_transit_customs';
    const ARRIVED_DESTINATION_BORDER = 'arrived_destination_border';
    const CROSSED_DESTINATION_BORDER = 'crossed_destination_border';
    const CUSTOMS_HOLD = 'customs_hold';
    const CUSTOMS_HOLD_RESOLVED = 'customs_hold_resolved';
    const RECEIVED_AT_PUDO = 'received_at_pudo';
    const DISPATCHED_FROM_PUDO = 'dispatched_from_pudo';
    const ACCEPTED_AT_PUDO = 'accepted_at_pudo';
    const PARCEL_RACKED_AT_PUDO = 'parcel_racked_at_pudo';
    const PARCEL_STUFFED_AT_PUDO = 'parcel_stuffed_at_pudo';
    const UNDELIVERED = 'undelivered';

    // Domestic return requests (v2 — POST /api/v2/returns). PICKUP_FAILED above
    // is reused for a failed collection attempt.
    const RETURN_REQUESTED = 'return_requested';
    const COURIER_ASSIGNED = 'courier_assigned';
    const OUT_FOR_PICKUP = 'out_for_pickup';
    const PICKED_UP_RETURN = 'picked_up_return';
    const IN_TRANSIT_TO_HUB_RETURNS = 'in_transit_to_hub_returns';
    const IN_TRANSIT_TO_TRANSFER_HUB_RETURN = 'in_transit_to_transfer_hub_return';
    const RECEIVED_AT_TRANSFER_HUB_RETURN = 'received_at_transfer_hub_return';
    const DISPATCHED_FROM_TRANSFER_HUB_RETURN = 'dispatched_from_transfer_hub_return';
    const RECEIVED_BY_TMS_RETURN = 'received_by_tms_return';
    const IN_TRANSIT_TO_DESTINATION_HUB_RETURNS = 'in_transit_to_destination_hub_returns';
    const RECEIVED_AT_DESTINATION_HUB_RETURN = 'received_at_destination_hub_return';
}
