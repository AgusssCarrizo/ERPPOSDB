<?php

namespace App\Enums;

use Illuminate\Support\Str;

/**
 * De dónde llegó una visita a la tienda.
 */
enum VisitSource: string
{
    case Instagram = 'instagram';
    case WhatsApp = 'whatsapp';
    case Facebook = 'facebook';
    case Google = 'google';
    case Other = 'other';
    case Direct = 'direct';

    public function label(): string
    {
        return match ($this) {
            self::Instagram => 'Instagram',
            self::WhatsApp => 'WhatsApp',
            self::Facebook => 'Facebook',
            self::Google => 'Google',
            self::Other => 'Otras páginas',
            self::Direct => 'Directo o sin datos',
        };
    }

    /**
     * Primero manda la etiqueta del link (?utm_source=instagram); si no hay, la página desde la que vino.
     * El navegador de Instagram y Facebook a veces no dice de dónde viene, pero se reconoce por su nombre.
     */
    public static function detect(?string $tag, ?string $referrer, ?string $userAgent, string $shopHost): self
    {
        $host = Str::lower((string) parse_url((string) $referrer, PHP_URL_HOST));

        return self::fromText(Str::lower((string) $tag))
            ?? self::fromText($host)
            ?? match (true) {
                Str::contains((string) $userAgent, 'Instagram') => self::Instagram,
                Str::contains((string) $userAgent, ['FBAN', 'FBAV']) => self::Facebook,
                filled($tag) || ($host !== '' && $host !== $shopHost) => self::Other,
                default => self::Direct,
            };
    }

    private static function fromText(string $text): ?self
    {
        return match (true) {
            Str::contains($text, 'instagram') || $text === 'ig' => self::Instagram,
            Str::contains($text, ['whatsapp', 'wa.me']) => self::WhatsApp,
            Str::contains($text, 'facebook') || $text === 'fb' => self::Facebook,
            Str::contains($text, 'google') => self::Google,
            default => null,
        };
    }
}
