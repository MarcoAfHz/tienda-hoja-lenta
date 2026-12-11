<?php

namespace App\Tienda;

/**
 * Regla de gastos de envío de la tienda (península, IVA incluido).
 */
final class GastosEnvio
{
    public const TARIFA_CENTIMOS = 395;
    public const GRATIS_DESDE_CENTIMOS = 3500;

    public static function para(int $subtotalCentimos): int
    {
        if ($subtotalCentimos <= 0 || $subtotalCentimos >= self::GRATIS_DESDE_CENTIMOS) {
            return 0;
        }

        return self::TARIFA_CENTIMOS;
    }

    // Lo que le falta al cliente para no pagar envío (0 si ya no paga).
    public static function faltaParaGratis(int $subtotalCentimos): int
    {
        return max(0, self::GRATIS_DESDE_CENTIMOS - $subtotalCentimos);
    }
}
