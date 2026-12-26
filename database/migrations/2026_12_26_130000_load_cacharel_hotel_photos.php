<?php

use App\Services\ProductPhotoLoader;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    private const DESCRIPTION = <<<'TEXT'
        Juego de sábanas Cacharel, colección Hotel, en percal americano de 200 hilos. Estampado de flores silvestres sobre fondo crudo, con vista lisa en rosa.

        Composición: 100% algodón.

        La foto de la cama es ilustrativa: no incluye almohadas, manta ni acolchado.
        TEXT;

    public function up(): void
    {
        app(ProductPhotoLoader::class)->load('DB-00202', 'sabanas-cacharel-hotel', ['paquete', 'cama', 'local'], self::DESCRIPTION);
    }

    public function down(): void
    {
        // Es contenido, no estructura: se cambia o se borra desde el ERP.
    }
};
