<?php

namespace App\Services;

use App\Enums\StoreSection;
use App\Models\Product;
use GdImage;
use Illuminate\Support\Facades\Storage;

/**
 * Genera la historia de Instagram (1080x1920) de un producto: una tarjeta blanca con la foto,
 * el nombre y el logo de Selah sobre un fondo de ambiente, y el precio en una etiqueta colgante.
 *
 * Los fondos, la etiqueta y la sombra son imágenes de resources/story. La tarjeta se adapta al
 * alto de la foto. Abajo queda libre para pegar el sticker de enlace de Instagram.
 */
class ProductStoryImage
{
    private const WIDTH = 1080;

    private const TITLE_FONT = 'fonts/PlayfairDisplay-Regular.ttf';

    private const PRICE_FONT = 'fonts/PlusJakartaSans-Bold.ttf';

    private const TEXT_COLOR = [0x46, 0x38, 0x2F];

    /** La tarjeta se centra en esta franja: arriba y abajo Instagram tapa con sus botones. */
    private const CARD_AREA = ['top' => 190, 'bottom' => 1520];

    private const CARD_X = 150;

    private const CARD_WIDTH = 780;

    private const CARD_PADDING = 45;

    /** La foto entra completa en esta caja. Las muy apaisadas dejan aire para que entre la etiqueta. */
    private const PHOTO_MAX = ['width' => 690, 'height' => 930];

    private const PHOTO_MIN_HEIGHT = 560;

    /** Alto de la parte de abajo de la tarjeta (nombre y logo). */
    private const CAPTION_HEIGHT = 355;

    private const TITLE_MAX_WIDTH = 680;

    private const TITLE_MAX_LINES = 2;

    private const TITLE_SIZE = 43;          // pt

    private const TITLE_MIN_SIZE = 30;      // si no entra, se achica hasta acá y después se corta con "…"

    private const TITLE_LINE_HEIGHT = 1.12;

    private const LOGO_WIDTH = 210;

    /** Etiqueta: posición en la historia y, dentro de etiqueta.png, el centro del precio. */
    private const TAG_X = 688;

    private const TAG_PRICE_CENTER = ['x' => 213, 'y' => 317];

    private const TAG_ANGLE = -8;           // grados, la misma inclinación que etiqueta.png

    private const PRICE_SIZE = 49;

    private const PRICE_MAX_WIDTH = 240;

    /** sombra.png está a media resolución y tiene este margen (en px reales) alrededor de la tarjeta. */
    private const SHADOW_MARGIN = 100;

    /**
     * Devuelve la imagen como PNG (binario), con la foto de esa ruta del disco público (null = "Sin imagen").
     */
    public function render(Product $product, ?string $photoPath): string
    {
        $image = imagecreatefromjpeg(resource_path($this->backgroundFor($product)));
        imagealphablending($image, true);

        $photo = $this->loadPhoto($photoPath);
        [$photoWidth, $photoHeight] = $this->photoSize($photo);
        $photoAreaHeight = max($photoHeight, self::PHOTO_MIN_HEIGHT);

        $cardHeight = self::CARD_PADDING + $photoAreaHeight + self::CAPTION_HEIGHT;
        $cardTop = self::CARD_AREA['top'] + intdiv(self::CARD_AREA['bottom'] - self::CARD_AREA['top'] - $cardHeight, 2);
        $photoTop = $cardTop + self::CARD_PADDING;
        $captionTop = $photoTop + $photoAreaHeight;

        $this->drawCard($image, $cardTop, $cardHeight);
        $this->drawPhoto($image, $photo, $photoWidth, $photoHeight, $photoTop + intdiv($photoAreaHeight - $photoHeight, 2));
        $this->drawTitle($image, $product->shop_name, $captionTop);
        $this->drawLogo($image, self::WIDTH / 2, $captionTop + 220, self::LOGO_WIDTH);
        $this->drawTag($image, $this->formatPrice($product->final_price), $captionTop);

        ob_start();
        imagepng($image, null, 6);

        return ob_get_clean();
    }

    /**
     * Precio como en la tienda y en los posts de Instagram: $45.000
     */
    public function formatPrice(float|string $price): string
    {
        return shop_price($price);
    }

    /**
     * La cocina solo queda bien con cosas de bazar; el resto va sobre una pared clara, que sirve para todo.
     */
    public function backgroundFor(Product $product): string
    {
        return $product->category?->section === StoreSection::Bazaar
            ? 'story/fondo-bazar.jpg'
            : 'story/fondo-blanqueria.jpg';
    }

    private function drawCard(GdImage $image, int $top, int $height): void
    {
        $shadow = imagecreatefrompng(resource_path('story/sombra.png'));
        $margin = self::SHADOW_MARGIN;

        imagecopyresampled($image, $shadow, self::CARD_X - $margin, $top - $margin, 0, 0,
            self::CARD_WIDTH + 2 * $margin, $height + 2 * $margin, imagesx($shadow), imagesy($shadow));

        imagefilledrectangle($image, self::CARD_X, $top, self::CARD_X + self::CARD_WIDTH - 1, $top + $height - 1,
            $this->color($image, [255, 255, 255]));
    }

    /**
     * Tamaño con el que la foto entra completa en su caja, sin deformarse.
     *
     * @return array{int, int}
     */
    private function photoSize(?GdImage $photo): array
    {
        if (! $photo) {
            return [self::PHOTO_MAX['width'], self::PHOTO_MAX['width']];
        }

        $scale = min(self::PHOTO_MAX['width'] / imagesx($photo), self::PHOTO_MAX['height'] / imagesy($photo));

        return [(int) round(imagesx($photo) * $scale), (int) round(imagesy($photo) * $scale)];
    }

    private function drawPhoto(GdImage $image, ?GdImage $photo, int $width, int $height, int $y): void
    {
        $x = intdiv(self::WIDTH - $width, 2);

        if ($photo) {
            imagecopyresampled($image, $photo, $x, $y, 0, 0, $width, $height, imagesx($photo), imagesy($photo));

            return;
        }

        // Sin foto: un recuadro crema con el texto, para que se note que falta.
        imagefilledrectangle($image, $x, $y, $x + $width, $y + $height, $this->color($image, [0xF4, 0xED, 0xE2]));
        $this->drawCentered($image, 'Sin imagen', 30, $y + $height / 2, [0xA8, 0x94, 0x80]);
    }

    private function drawTitle(GdImage $image, string $title, int $captionTop): void
    {
        // Busca el tamaño más grande con el que el nombre entra en las líneas disponibles.
        $size = self::TITLE_SIZE;
        $lines = $this->wrap($title, $size);

        while ($size > self::TITLE_MIN_SIZE && count($lines) > self::TITLE_MAX_LINES) {
            $size--;
            $lines = $this->wrap($title, $size);
        }

        // Si ni achicando entra, la última línea termina en "…".
        if (count($lines) > self::TITLE_MAX_LINES) {
            $rest = implode(' ', array_slice($lines, self::TITLE_MAX_LINES - 1));
            $lines = [...array_slice($lines, 0, self::TITLE_MAX_LINES - 1), $this->ellipsize($rest, $size)];
        }

        $lines = $this->balance($lines, $size);

        $lineHeight = $size * 4 / 3 * self::TITLE_LINE_HEIGHT;   // pt -> px
        $capHeight = $this->inkHeight('H', $size, resource_path(self::TITLE_FONT));

        // Centra el bloque de líneas en el espacio entre la foto y el logo.
        $baseline = $captionTop + 122 + ($capHeight - $lineHeight * (count($lines) - 1)) / 2;

        foreach ($lines as $line) {
            // Una palabra sola más ancha que la tarjeta se achica solo en su línea.
            $lineSize = $size;
            while ($lineSize > 12 && $this->textWidth($line, $lineSize, resource_path(self::TITLE_FONT)) > self::TITLE_MAX_WIDTH) {
                $lineSize--;
            }

            $this->drawCentered($image, $line, $lineSize, $baseline, self::TEXT_COLOR);
            $baseline += $lineHeight;
        }
    }

    private function drawLogo(GdImage $image, float $centerX, float $top, int $width): void
    {
        $logo = imagecreatefrompng(public_path('images/logo-selah.png'));
        $height = (int) round(imagesy($logo) * $width / imagesx($logo));

        imagecopyresampled($image, $logo, (int) round($centerX - $width / 2), (int) $top, 0, 0,
            $width, $height, imagesx($logo), imagesy($logo));
    }

    /**
     * La etiqueta cuelga sobre la esquina de abajo de la foto, sin tapar el nombre.
     */
    private function drawTag(GdImage $image, string $price, int $captionTop): void
    {
        $tag = imagecreatefrompng(resource_path('story/etiqueta.png'));
        $top = $captionTop - 480;

        imagecopy($image, $tag, self::TAG_X, $top, 0, 0, imagesx($tag), imagesy($tag));

        $font = resource_path(self::PRICE_FONT);
        $size = self::PRICE_SIZE;

        while ($size > 20 && $this->textWidth($price, $size, $font) > self::PRICE_MAX_WIDTH) {
            $size--;
        }

        // Centra la tinta del texto ya inclinado: la caja trae las 4 esquinas (x, y).
        $box = imagettfbbox($size, self::TAG_ANGLE, $font, $price);
        $x = self::TAG_X + self::TAG_PRICE_CENTER['x'] - ($box[0] + $box[2] + $box[4] + $box[6]) / 4;
        $y = $top + self::TAG_PRICE_CENTER['y'] - ($box[1] + $box[3] + $box[5] + $box[7]) / 4;

        imagettftext($image, $size, self::TAG_ANGLE, (int) round($x), (int) round($y),
            $this->color($image, self::TEXT_COLOR), $font, $price);
    }

    private function loadPhoto(?string $path): ?GdImage
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $photo = @imagecreatefromstring(Storage::disk('public')->get($path));

        return $photo ?: null;
    }

    /**
     * Parte el texto en líneas que entren en TITLE_MAX_WIDTH.
     *
     * @return list<string>
     */
    private function wrap(string $text, int $size): array
    {
        $font = resource_path(self::TITLE_FONT);
        $lines = [];
        $current = '';

        foreach (preg_split('/\s+/', trim($text)) as $word) {
            $candidate = $current === '' ? $word : "{$current} {$word}";

            if ($current !== '' && $this->textWidth($candidate, $size, $font) > self::TITLE_MAX_WIDTH) {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }

        $lines[] = $current;

        return $lines;
    }

    /**
     * Con dos líneas, elige el corte que las deja más parejas ("de 16 / piezas" queda feo).
     *
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function balance(array $lines, int $size): array
    {
        if (count($lines) !== 2) {
            return $lines;
        }

        $font = resource_path(self::TITLE_FONT);
        $words = explode(' ', implode(' ', $lines));
        $best = $lines;
        $bestWidth = max(array_map(fn (string $line) => $this->textWidth($line, $size, $font), $lines));

        for ($cut = 1; $cut < count($words); $cut++) {
            $candidate = [implode(' ', array_slice($words, 0, $cut)), implode(' ', array_slice($words, $cut))];
            $width = max(array_map(fn (string $line) => $this->textWidth($line, $size, $font), $candidate));

            if ($width < $bestWidth) {
                [$best, $bestWidth] = [$candidate, $width];
            }
        }

        return $best;
    }

    /**
     * Recorta el texto (por palabras) hasta que entre con "…" al final.
     */
    private function ellipsize(string $text, int $size): string
    {
        $font = resource_path(self::TITLE_FONT);

        while (mb_strlen($text) > 1 && $this->textWidth($text.'…', $size, $font) > self::TITLE_MAX_WIDTH) {
            $text = str_contains($text, ' ')
                ? mb_substr($text, 0, mb_strrpos($text, ' '))
                : mb_substr($text, 0, -1);
        }

        return rtrim($text, ' ,.-').'…';
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    private function drawCentered(GdImage $image, string $text, int $size, float $baseline, array $rgb): void
    {
        $font = resource_path(self::TITLE_FONT);
        $x = (self::WIDTH - $this->textWidth($text, $size, $font)) / 2;

        imagettftext($image, $size, 0, (int) round($x), (int) round($baseline), $this->color($image, $rgb), $font, $text);
    }

    private function textWidth(string $text, int $size, string $font): float
    {
        $box = imagettfbbox($size, 0, $font, $text);

        return $box[2] - $box[0];
    }

    private function inkHeight(string $text, int $size, string $font): float
    {
        $box = imagettfbbox($size, 0, $font, $text);

        return $box[1] - $box[7];
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    private function color(GdImage $image, array $rgb): int
    {
        return imagecolorallocate($image, ...$rgb);
    }
}
