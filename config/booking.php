<?php

return [
    // Share of the total paid online as down payment; the rest is paid at the studio.
    'dp_percent' => (int) env('BOOKING_DP_PERCENT', 30),

    // DP amounts are rounded up to this many rupiah.
    'dp_rounding' => 1000,
];
