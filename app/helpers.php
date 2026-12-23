<?php

if (! function_exists('money')) {
    /**
     * Formatea un importe en pesos argentinos: $ 1.234,56
     */
    function money(float|int|string|null $amount): string
    {
        return '$ '.number_format((float) $amount, 2, ',', '.');
    }
}

if (! function_exists('percent')) {
    /**
     * Formatea un porcentaje sin ceros de más: 21 -> 21%, 10.5 -> 10,5%
     */
    function percent(float|int|string|null $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',').'%';
    }
}

if (! function_exists('shop_price')) {
    /**
     * Precio en la tienda online, las historias de Instagram y el catálogo, sin centavos: $12.500
     */
    function shop_price(float|int|string|null $amount): string
    {
        return '$'.number_format(round((float) $amount), 0, ',', '.');
    }
}
