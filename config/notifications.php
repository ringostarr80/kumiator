<?php

declare(strict_types=1);

return [

    /*
     * Aufbewahrung im Postfach (Art. 5 Abs. 1 lit. e DSGVO, Speicherbegrenzung).
     *
     * Ein Hinweis verweist nur auf Daten, die im Fachmodul stehen, und ist nach drei Monaten erledigt oder
     * überholt (ADR-0009).
     */
    'prune_after_days' => (int) env('NOTIFICATIONS_PRUNE_AFTER_DAYS', 90),
];
