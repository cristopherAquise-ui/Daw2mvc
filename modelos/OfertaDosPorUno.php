
<?php
require_once __DIR__ . '/Oferta.php';

class OfertaDosPorUno extends Oferta
{
    public function calcularDescuento(float $subtotal, array $lineas = []): float
    {
        $productos = [];
        $descuento = 0.0;

        // agrupar productos
        foreach ($lineas as $linea) {
            $id = (int) ($linea['producto_id'] ?? 0);
            $cantidad = (int) ($linea['cantidad'] ?? 0);
            $precio = (float) ($linea['precio_unitario'] ?? 0);

            if ($id <= 0 || $cantidad <= 0 || $precio <= 0) {
                continue;
            }

            for ($i = 0; $i < $cantidad; $i++) {
                $productos[$id][] = $precio;
            }
        }

        // calcular unidades gratis
        foreach ($productos as $precios) {
            sort($precios);
            $gratis = intdiv(count($precios), 2);

            for ($i = 0; $i < $gratis; $i++) {
                $descuento += $precios[$i];
            }
        }

        return round(min($subtotal, $descuento), 2);
    }

    public function etiqueta(): string
    {
        return '2x1';
    }
}
