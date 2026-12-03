<div class="container my-5">
    <div class="pagina-cabecera text-center">
        <h1 class="pagina-titulo h2 mb-3">Finalizar pedido</h1>

        <ol class="pasos">
            <li class="paso"><span class="paso__numero">1</span> Carrito</li>
            <li class="paso activo"><span class="paso__numero">2</span> Pago</li>
            <li class="paso"><span class="paso__numero">3</span> Confirmación</li>
        </ol>
    </div>

    <form action="<?= url ?>?controller=carrito&action=confirmar" method="POST" novalidate>

        <div class="row g-4">
            <div class="col-12 col-lg-7">
                <div class="tarjeta-formulario mb-4">
                    <h2 class="h5 mb-3">Datos de entrega</h2>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="telefono_contacto" class="form-label text-light texto-pequeno mb-1">Teléfono *</label>
                            <input type="tel" class="form-control campo-contacto" id="telefono_contacto"
                                   name="telefono_contacto" value="<?= texto($usuario->getTelefono()) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="direccion_entrega" class="form-label text-light texto-pequeno mb-1">Dirección *</label>
                            <input type="text" class="form-control campo-contacto" id="direccion_entrega"
                                   name="direccion_entrega" value="<?= texto($usuario->getDireccion()) ?>" required>
                        </div>

                        <div class="col-12">
                            <label for="notas" class="form-label text-light texto-pequeno mb-1">Notas para el restaurante</label>
                            <textarea class="form-control campo-contacto" id="notas" name="notas" rows="3"
                                      placeholder="Alergias, indicaciones de entrega..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="tarjeta-formulario">
                    <h2 class="h5 mb-3">Método de pago</h2>

                    <?php foreach ($metodosPago as $clave => $etiqueta): ?>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="metodo_pago"
                                   id="metodo_<?= texto($clave) ?>" value="<?= texto($clave) ?>"
                                   <?= $clave === 'simulado' ? 'checked' : '' ?>>
                            <label class="form-check-label text-light" for="metodo_<?= texto($clave) ?>">
                                <?= texto($etiqueta) ?>
                            </label>
                        </div>
                    <?php endforeach; ?>

                    <p class="form-texto mb-0">
                        El pago es simulado: no se cobra ninguna tarjeta real. Los pedidos en efectivo o
                        transferencia quedan pendientes de pago.
                    </p>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="tarjeta-resumen mb-4">
                    <h2 class="h5 mb-3">Tu pedido</h2>

                    <?php foreach ($items as $item): ?>
                        <div class="pedido-linea">
                            <span class="text-light">
                                <?= (int) $item['cantidad'] ?> × <?= texto($item['nombre_producto']) ?>
                            </span>
                            <span class="text-white"><?= precio($item['subtotal']) ?></span>
                        </div>
                    <?php endforeach; ?>

                    <div class="resumen-fila mt-3">
                        <span>Subtotal</span>
                        <span><?= precio($totales['subtotal']) ?></span>
                    </div>

                    <?php if ($totales['descuento'] > 0): ?>
                        <div class="resumen-fila">
                            <span>Descuentos aplicados</span>
                            <span>-<?= precio($totales['descuento']) ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($descuentoCupon > 0): ?>
                        <div class="resumen-fila resumen-fila--cupon">
                            <span>Cupón <?= texto($codigoCupon) ?></span>
                            <span>-<?= precio($descuentoCupon) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="resumen-fila">
                        <span>Base imponible</span>
                        <span><?= precio($baseConCupon) ?></span>
                    </div>

                    <div class="resumen-fila">
                        <span>IVA incluido</span>
                        <span><?= precio($ivaConCupon) ?></span>
                    </div>

                    <div class="resumen-fila resumen-fila--total">
                        <span>TOTAL</span>
                        <span class="precio-carrito"><?= precio($totalConCupon) ?></span>
                    </div>
                </div>

                <div class="tarjeta-resumen mb-4">
                    <h2 class="h6 mb-2">Cupón de descuento</h2>

                    <?php if ($codigoCupon !== ''): ?>
                        <div class="cupon-aplicado">
                            <div>
                                <span class="cupon-aplicado__codigo"><?= texto($codigoCupon) ?></span>
                                <?php if ($mensajeCupon !== ''): ?>
                                    <p class="cupon-aplicado__texto"><?= texto($mensajeCupon) ?></p>
                                <?php endif; ?>
                            </div>
                            <span class="cupon-aplicado__estado">Aplicado</span>
                        </div>
                        <a href="<?= url ?>?controller=carrito" class="enlace-amarillo small d-block mt-2">
                            Cambiar o quitar el cupón en el carrito
                        </a>
                    <?php else: ?>
                        <?php if ($mensajeCupon !== ''): ?>
                            <p class="cupon-error"><?= texto($mensajeCupon) ?></p>
                        <?php endif; ?>
                        <p class="form-texto mb-0">
                            ¿Tienes un código? Aplícalo desde el carrito antes de pagar.
                        </p>
                        <a href="<?= url ?>?controller=carrito" class="enlace-amarillo small d-block mt-2">
                            Volver al carrito para aplicar un cupón
                        </a>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn boton-amarillo w-100">CONFIRMAR Y PAGAR</button>
                <a href="<?= url ?>?controller=carrito" class="enlace-amarillo d-block text-center mt-3">
                    Volver al carrito
                </a>
            </div>
        </div>
    </form>
</div>
