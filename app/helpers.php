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

if (! function_exists('whatsapp_url')) {
    /**
     * Link para escribirle a alguien por WhatsApp. El teléfono puede estar escrito de cualquier forma
     * ("03388 458046", "+54 9 3388…"): wa.me necesita solo dígitos con el 549 de Argentina adelante.
     */
    function whatsapp_url(?string $phone, ?string $message = null): ?string
    {
        $number = ltrim((string) preg_replace('/\D/', '', (string) $phone), '0');

        if ($number === '') {
            return null;
        }

        return 'https://wa.me/'.(str_starts_with($number, '54') ? $number : "549{$number}")
            .($message ? '?text='.rawurlencode($message) : '');
    }
}
