<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Seasonal Christmas Theme (Buyer-Side Only)
    |--------------------------------------------------------------------------
    | Set CHRISTMAS_THEME=false in .env to disable all Christmas theme effects
    | across the storefront without modifying any templates or stylesheets.
    */
    'christmas_enabled' => filter_var(env('CHRISTMAS_THEME', true), FILTER_VALIDATE_BOOLEAN),
];
