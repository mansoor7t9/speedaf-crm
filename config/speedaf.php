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
     * Air shipment — CRM status flow (App\Models\Order):
     *   pending -> shipment_inbound -> clearance_in_process -> delivery_to_airport
     *   -> flight_departed -> flight_arrived -> customs -> khi_warehouse
     *   -> payment_received -> departed_for_tcs -> delivered
     *
     * Speedaf drives only the middle of that flow: from "CN Clearance" up to "KHI WH".
     * Inbound is CPLE's own date, and everything after KHI WH (Payment, Last Mile,
     * Delivered) is updated by hand — Speedaf is not checked any more once a parcel
     * reaches KHI WH.
     *
     * 1) The wording of Speedaf's scan is read first (air_text_rules, first match wins),
     * 2) the numeric action code (air_action_map) is the fallback.
     */
    'air_text_rules' => [
        '/customs\s+declaration\s+in\s+progress/i' => 'clearance_in_process', // CN Clearance
        '/handover\s+(is\s+)?complet/i'             => 'delivery_to_airport',  // CN Airport
        '/flight\s+depart/i'                         => 'flight_departed',      // Departed
        '/flight\s+arriv/i'                          => 'flight_arrived',       // Cargo Flight Arrived
        '/customs\s+clearance\s+start/i'            => 'customs',              // PK Customs
        // Speedaf also writes just "Customs Clearance in Progress" for BOTH the China and the Pakistan
        // side — the sync decides which one by the scan's place, else by whether the flight has gone.
        '/customs\s+clearance/i'                     => 'customs_auto',
        '/arriv\w*.{0,40}(karachi|khi)/i'            => 'khi_warehouse',        // Arrived at Karachi warehouse
    ],

    'air_action_map' => [
        '402'  => 'customs_auto',         // customs processing — China or Pakistan (decided from the scan's place / flight)
        '191'  => 'delivery_to_airport',  // CN handover completed / to airport
        '220'  => 'flight_departed',      // cargo flight departed
        '230'  => 'flight_arrived',       // cargo flight arrived
        '360'  => 'customs_auto',         // customs processing — China or Pakistan (same rule)
        '370'  => 'customs',              // PK clearance finished — still in the customs phase
        '375'  => 'customs',              // on the way to the KHI warehouse — not arrived yet
        '3'    => 'khi_warehouse',        // arrived at the Karachi DC / warehouse
        '3001' => 'khi_warehouse',        // same (sub-code)
        // Last Mile (1, 2, 2002) and Delivered (5) are deliberately NOT mapped: updated by hand.
    ],

    // Air parcels in these statuses are no longer checked on Speedaf.
    'air_stop_statuses' => ['khi_warehouse', 'payment_received', 'departed_for_tcs', 'delivered', 'cancelled'],

    // Canonical forward order for air — the sync never moves a status BACKWARD.
    'air_status_order' => [
        'pending', 'shipment_inbound', 'clearance_in_process', 'delivery_to_airport',
        'flight_departed', 'flight_arrived', 'customs', 'khi_warehouse', 'payment_received', 'departed_for_tcs', 'delivered',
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
