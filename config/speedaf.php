<?php

/**
 * Speedaf public tracking lookup + status-sync configuration.
 *
 * The endpoint is Speedaf's own public tracking widget API (speedaf.com/track
 * calls it directly, no login/API key) — discovered via browser network
 * inspection, not documented by Speedaf. If it ever stops working, the sync
 * command fails soft (logs + skips) rather than breaking the CRM.
 *
 * ── Status mapping ──────────────────────────────────────────────────────
 * Speedaf's scan events carry a numeric "action" code. These were mapped by
 * pulling a real, delivered PK shipment's full tracking history and reading
 * its event sequence — the AIR map below is confirmed against a real
 * shipment. The SEA map is inferred by analogy (same underlying action-code
 * system) since sea "loading" (container/vessel handoff) is a CPLE-side
 * manual event that Speedaf's public tracking won't show — sea sync only
 * auto-advances customs / khi_warehouse / last_mile / delivered. Verify
 * against a real in-transit sea shipment's tracking history and adjust here
 * if needed — no code changes required.
 */

return [

    'endpoint' => env('SPEEDAF_TRACK_ENDPOINT', 'https://speedaf.com/publicservice/v1/api/express/track/listExpressTrack'),

    // How many tracking numbers to send in a single API call.
    'batch_size' => 40,

    // HTTP timeout (seconds) per batch call.
    'timeout' => 15,

    /*
     * Air shipment: Speedaf action code => CPLE Order.status key.
     * Order of CPLE statuses (for reference, see App\Models\Order):
     * pending -> shipment_inbound -> clearance_in_process -> delivery_to_airport
     * -> flight_departed -> customs -> khi_warehouse -> payment_received (manual only)
     * -> departed_for_tcs -> delivered
     */
    'air_action_map' => [
        '402'  => 'clearance_in_process', // China export customs declaration in progress
        '360'  => 'clearance_in_process', // same code reused for PK import declaration-in-progress; safe because status never moves backward
        '191'  => 'delivery_to_airport',  // domestic handover complete / delivered to airport
        '220'  => 'flight_departed',      // cargo flight departed
        '230'  => 'flight_departed',      // cargo flight arrived — still "in flight" phase until PK customs scan appears
        '370'  => 'khi_warehouse',        // PK clearance finished -> heading to KHI warehouse
        '375'  => 'khi_warehouse',        // delivering to KHI central warehouse
        '3'    => 'khi_warehouse',        // DC arrival
        '3001' => 'khi_warehouse',        // DC arrival (sub-code)
        '1'    => 'departed_for_tcs',     // picked up by local courier
        '2'    => 'departed_for_tcs',     // site departure (local leg)
        '2002' => 'departed_for_tcs',     // site departure (sub-code)
        '5'    => 'delivered',            // collected / signed for
    ],

    // Canonical forward order for air — used to make sure the sync command
    // never moves a status BACKWARD even if Speedaf sends an out-of-order
    // or ambiguous code. payment_received is a manual/COD-only status and is
    // intentionally excluded — the sync job never sets or unsets it.
    'air_status_order' => [
        'pending', 'shipment_inbound', 'clearance_in_process', 'delivery_to_airport',
        // payment_received must be listed, otherwise an order at Payment Received was treated as
        // "unknown" and a later Speedaf KHI scan could move it backwards to khi_warehouse.
        'flight_departed', 'customs', 'khi_warehouse', 'payment_received', 'departed_for_tcs', 'delivered',
    ],

    /*
     * Sea shipment: Speedaf action code => CPLE Order.sea_status key.
     * (INFERRED — not yet verified against a real sea shipment, see note above.)
     */
    'sea_action_map' => [
        '402'  => 'customs',
        '360'  => 'customs',
        '370'  => 'khi_warehouse',
        '375'  => 'khi_warehouse',
        '3'    => 'khi_warehouse',
        '3001' => 'khi_warehouse',
        '1'    => 'last_mile',
        '2'    => 'last_mile',
        '2002' => 'last_mile',
        '5'    => 'delivered',
    ],

    // Canonical forward order for sea_status (payment_received excluded — manual/COD only).
    'sea_status_order' => [
        'pending', 'inbound', 'loading', 'customs', 'khi_warehouse', 'payment_received', 'last_mile', 'delivered',
    ],
];
