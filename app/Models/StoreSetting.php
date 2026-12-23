<?php

namespace App\Models;

use App\Enums\StoreSection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'announcement',
    'hero_title', 'hero_highlight', 'hero_text', 'hero_button_label', 'hero_image_path',
    'promo_product_id', 'promo_eyebrow', 'promo_title', 'promo_highlight', 'promo_text',
    'promo_button_label', 'promo_badge_title', 'promo_badge_text',
    'benefits', 'shipping_policy', 'returns_policy', 'about_text', 'address', 'instagram', 'whatsapp',
    'about_story', 'about_hero_image_path', 'about_story_image_path', 'about_curation_image_path',
    'blanqueria_image_path', 'bazar_image_path',
])]
class StoreSetting extends Model
{
    /**
     * Nombre con el que los clientes ven la tienda (el del logo). El ERP y el POS siguen como Deco Bazar.
     */
    public const SHOP_NAME = 'Selah Casa & Deco';

    /**
     * Valores con los que arranca la tienda (los del diseño). Se cambian desde ERP → Tienda online.
     */
    public const DEFAULTS = [
        'announcement' => 'Envíos a todo el país por Correo Argentino • Gratis en compras desde $150.000',
        'hero_title' => 'Momentos que',
        'hero_highlight' => 'inspiran.',
        'hero_text' => 'Descubrí nuestra nueva colección de vajilla y organización diseñada para elevar cada rincón de tu hogar.',
        'hero_button_label' => 'Ver catálogo',
        'promo_eyebrow' => 'Especial momentos',
        'promo_title' => 'Combo Momento',
        'promo_highlight' => 'Gourmet.',
        'promo_text' => 'Hacé que tus mañanas sean un mimo diario.',
        'promo_button_label' => 'Quiero el mío',
        'promo_badge_title' => 'Súper vendido',
        'promo_badge_text' => 'Ideal para regalar o darte un gusto.',
        'benefits' => [
            ['title' => 'Envíos a todo el país', 'text' => 'Tu pedido llega seguro a cualquier rincón de Argentina.'],
            ['title' => 'Compra protegida', 'text' => 'Pagos 100% seguros con tarjetas, transferencia o QR.'],
            ['title' => 'Cambios fáciles', 'text' => 'Si no estás conforme, gestionamos tu cambio sin vueltas.'],
        ],
        'shipping_policy' => "Enviamos a todo el país por Correo Argentino.\n\nEl envío es gratis en compras desde \$150.000. Si tu compra es menor, el envío corre por tu cuenta: te pasamos el costo por WhatsApp antes de cerrar el pedido.",
        'returns_policy' => "Tenés 7 días desde que recibís el producto para pedir un cambio.\n\nEscribinos por WhatsApp con tu número de pedido y lo coordinamos.",
        'about_text' => 'Organización y bazar para tu hogar. Creamos espacios que inspiran bienestar y orden.',
        'address' => 'Int. Alvear, La Pampa, Argentina',
        'instagram' => 'decobazar.db',
        'whatsapp' => '+54 9 3388 458046',
    ];

    /**
     * Íconos fijos de los tres beneficios, en orden.
     */
    public const BENEFIT_ICONS = ['truck', 'shield-check', 'arrow-path'];

    /**
     * Foto de la portada si no se subió otra desde el ERP.
     */
    public const DEFAULT_HERO_IMAGE = 'images/imagen-momentos.jpg';

    /**
     * Fotos que se suben desde ERP → Tienda online (cada una se guarda en su columna {nombre}_path).
     */
    public const IMAGES = ['hero_image', 'about_hero_image', 'about_story_image', 'about_curation_image', 'blanqueria_image', 'bazar_image'];

    /**
     * Historia de "Sobre nosotros" mientras no se escriba otra. Una línea en blanco separa los párrafos.
     */
    public const DEFAULT_ABOUT_STORY = <<<'TEXT'
        Selah nació de un sueño simple: transformar lo cotidiano en algo especial a través del orden y la estética.

        Desde nuestra tienda en Intendente Alvear elegimos cada pieza pensando en cómo puede facilitarte la vida y, al mismo tiempo, embellecer tu casa.

        No creemos solo en vender objetos, sino en acercarte lo que necesitás para armar el hogar que siempre imaginaste.
        TEXT;

    protected function casts(): array
    {
        return [
            'benefits' => 'array',
        ];
    }

    /**
     * La única fila de configuración. Si todavía no existe, se crea con los valores del diseño.
     * once(): se busca una sola vez por pedido aunque la usen el layout y cada tarjeta de producto.
     */
    public static function current(): self
    {
        return once(fn () => static::query()->firstOrCreate([], self::DEFAULTS));
    }

    public function promoProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'promo_product_id');
    }

    protected function heroImageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->hero_image_path
            ? Storage::disk('public')->url($this->hero_image_path)
            : asset(self::DEFAULT_HERO_IMAGE));
    }

    protected function aboutHeroImageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->uploadedImageUrl('about_hero_image'));
    }

    protected function aboutStoryImageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->uploadedImageUrl('about_story_image'));
    }

    protected function aboutCurationImageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->uploadedImageUrl('about_curation_image'));
    }

    /**
     * Foto del acceso a una sección en la portada: la subida, o la de su primera categoría que tenga foto.
     */
    public function sectionImageUrl(StoreSection $section): ?string
    {
        $path = $this->{"{$section->value}_image_path"};

        return $path
            ? Storage::disk('public')->url($path)
            : Category::inStore()->ordered()->where('section', $section)->whereNotNull('image_path')->first()?->image_url;
    }

    /**
     * Foto subida de "Sobre nosotros", o la de la cocina si todavía no hay.
     */
    private function uploadedImageUrl(string $image): string
    {
        $path = $this->{"{$image}_path"};

        return $path ? Storage::disk('public')->url($path) : asset(self::DEFAULT_HERO_IMAGE);
    }

    /**
     * Preguntas frecuentes. Pagos, envíos y cambios salen de los textos que se editan en ERP → Tienda online,
     * para que la tienda no diga una cosa en "Envíos y cambios" y otra acá.
     *
     * @return list<array{id: string, question: string, answer: string}>
     */
    public function faqs(): array
    {
        [$shipping, $payment, $exchanges] = array_column($this->benefits, 'text');

        return [
            [
                'id' => 'como-comprar',
                'question' => '¿Cómo compro?',
                'answer' => 'Agregá los productos al carrito, completá tu nombre y teléfono y tocá “Comprar por WhatsApp”. Te armamos el mensaje con el detalle del pedido y por ahí coordinamos el pago y la entrega.',
            ],
            [
                'id' => 'pagos',
                'question' => '¿Cómo puedo pagar?',
                'answer' => "{$payment} En la tienda no se cobra nada: el pago se coordina por WhatsApp.",
            ],
            [
                'id' => 'envios',
                'question' => '¿Hacen envíos?',
                'answer' => $this->shipping_policy ?: $shipping,
            ],
            [
                'id' => 'cambios',
                'question' => '¿Puedo cambiar un producto?',
                'answer' => $this->returns_policy ?: $exchanges,
            ],
            [
                'id' => 'stock',
                'question' => '¿Los productos que veo están disponibles?',
                'answer' => 'Sí, en el catálogo mostramos solo lo que tiene stock. Lo confirmamos cuando nos llega tu pedido.',
            ],
        ];
    }

    /**
     * Link para chatear: wa.me solo acepta dígitos (5493388458046).
     */
    public function whatsappUrl(?string $message = null): ?string
    {
        $number = preg_replace('/\D/', '', (string) $this->whatsapp);

        if ($number === '') {
            return null;
        }

        return 'https://wa.me/'.$number.($message ? '?text='.rawurlencode($message) : '');
    }

    /**
     * Chat para consultar por un producto (la compra va por el carrito): nombre, precio final y link a la ficha.
     */
    public function productWhatsappUrl(Product $product): ?string
    {
        return $this->whatsappUrl("¡Hola! Te consulto por: {$product->shop_name} (".shop_price($product->final_price).') '.route('shop.products.show', $product));
    }

    public function instagramUrl(): ?string
    {
        $user = ltrim((string) $this->instagram, '@');

        return $user === '' ? null : "https://instagram.com/{$user}";
    }
}
