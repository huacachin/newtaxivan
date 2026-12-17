<?php

/**
 * Sorteos. Al cambiar DRAWS_SUNDAYS o DRAWS_LOCK_CHECKS en el .env de
 * producción hay que correr `php artisan config:cache`.
 */
return [
    /*
     * Sorteo opcional de los domingos (DrawService::SUNDAYS_*). La grilla muestra
     * siempre todos los domingos del mes (DrawService::calendarDays):
     *  - off:  no se sortean domingos (el calendario los muestra igual)
     *  - test: se ve el próximo domingo para probarlo hasta la confirmación,
     *          pero el sorteo se rechaza y no se guarda nada
     *  - on:   se sortea normal (el sábado ya se ve el domingo)
     */
    'sundays' => env('DRAWS_SUNDAYS', 'off'),

    /*
     * Casillas de participación de lunes a sábado (DrawService::checksLocked):
     *  - false: cada placa habilitada tiene su casilla y se puede desmarcar
     *  - true:  cerradas para todos los usuarios: entran todas las habilitadas
     *           y nadie desmarca; para sacar una placa hay que bloquearla (con
     *           motivo). El domingo no cambia: ahí se elige quiénes participan
     * También vale on/off.
     */
    'lock_checks' => env('DRAWS_LOCK_CHECKS', false),
];
