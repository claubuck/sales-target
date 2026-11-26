<?php

return [
    /*
     * Precios ponderados especiales por puerta y marca (tabla door_weighted_prices).
     * Apagado: la sección no se muestra, sus rutas responden 404 y el cálculo
     * usa solo el precio de la marca. Para habilitarlo: FEATURE_DOOR_PRICES=true
     * en .env y después php artisan optimize.
     */
    'door_prices' => (bool) env('FEATURE_DOOR_PRICES', false),
];
