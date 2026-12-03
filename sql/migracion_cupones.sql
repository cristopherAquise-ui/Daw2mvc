-- ============================================================
-- MIGRACIÓN: CUPONES DE DESCUENTO
--
-- Sustituye las ofertas automáticas por tres cupones que se
-- introducen desde el carrito:
--   GALAXIA10  -> 10% de descuento en el pedido
--   ORBITA2X1  -> 2x1 (dos unidades del mismo producto)
--   NEBULOSA15 -> 15% de descuento en el pedido
--
-- Se reutiliza la tabla `ofertas`: los cupones son ofertas de
-- ámbito `pedido` con un `codigo` único.
-- ============================================================

-- 1. Desactivar cualquier oferta automática anterior.
UPDATE `ofertas` SET `activa` = 0;

-- 2. Insertar los cupones que aún no existan.
INSERT INTO `ofertas`
    (`nombre`, `descripcion`, `tipo`, `ambito`, `categoria_id`, `valor`,
     `codigo`, `cantidad_minima`, `importe_minimo`, `fecha_inicio`, `fecha_fin`, `activa`)
SELECT 'Cupón 10% de descuento',
       'Código de bienvenida: 10% de descuento en todo el pedido.',
       'descuento', 'pedido', NULL, 10.00,
       'GALAXIA10', 1, 0.00,
       '2026-01-01 00:00:00', '2026-12-31 23:59:59', 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `ofertas` WHERE `codigo` = 'GALAXIA10');

INSERT INTO `ofertas`
    (`nombre`, `descripcion`, `tipo`, `ambito`, `categoria_id`, `valor`,
     `codigo`, `cantidad_minima`, `importe_minimo`, `fecha_inicio`, `fecha_fin`, `activa`)
SELECT 'Cupón 2x1',
       'Dos unidades del mismo producto al precio de una.',
       '2x1', 'pedido', NULL, NULL,
       'ORBITA2X1', 2, 0.00,
       '2026-01-01 00:00:00', '2026-12-31 23:59:59', 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `ofertas` WHERE `codigo` = 'ORBITA2X1');

INSERT INTO `ofertas`
    (`nombre`, `descripcion`, `tipo`, `ambito`, `categoria_id`, `valor`,
     `codigo`, `cantidad_minima`, `importe_minimo`, `fecha_inicio`, `fecha_fin`, `activa`)
SELECT 'Cupón 15% de descuento',
       '15% de descuento en todo el pedido.',
       'descuento', 'pedido', NULL, 15.00,
       'NEBULOSA15', 1, 0.00,
       '2026-01-01 00:00:00', '2026-12-31 23:59:59', 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `ofertas` WHERE `codigo` = 'NEBULOSA15');

-- 3. Normalizar y reactivar los tres cupones (por si ya existían).
UPDATE `ofertas`
SET `nombre`          = 'Cupón 10% de descuento',
    `descripcion`     = 'Código de bienvenida: 10% de descuento en todo el pedido.',
    `tipo`            = 'descuento',
    `ambito`          = 'pedido',
    `categoria_id`    = NULL,
    `valor`           = 10.00,
    `cantidad_minima` = 1,
    `importe_minimo`  = 0.00,
    `fecha_inicio`    = '2026-01-01 00:00:00',
    `fecha_fin`       = '2026-12-31 23:59:59',
    `activa`          = 1
WHERE `codigo` = 'GALAXIA10';

UPDATE `ofertas`
SET `nombre`          = 'Cupón 2x1',
    `descripcion`     = 'Dos unidades del mismo producto al precio de una.',
    `tipo`            = '2x1',
    `ambito`          = 'pedido',
    `categoria_id`    = NULL,
    `valor`           = NULL,
    `cantidad_minima` = 2,
    `importe_minimo`  = 0.00,
    `fecha_inicio`    = '2026-01-01 00:00:00',
    `fecha_fin`       = '2026-12-31 23:59:59',
    `activa`          = 1
WHERE `codigo` = 'ORBITA2X1';

UPDATE `ofertas`
SET `nombre`          = 'Cupón 15% de descuento',
    `descripcion`     = '15% de descuento en todo el pedido.',
    `tipo`            = 'descuento',
    `ambito`          = 'pedido',
    `categoria_id`    = NULL,
    `valor`           = 15.00,
    `cantidad_minima` = 1,
    `importe_minimo`  = 0.00,
    `fecha_inicio`    = '2026-01-01 00:00:00',
    `fecha_fin`       = '2026-12-31 23:59:59',
    `activa`          = 1
WHERE `codigo` = 'NEBULOSA15';
