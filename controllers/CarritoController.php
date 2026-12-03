<?php
require_once __DIR__ . '/../dao/CarritoDAO.php';
require_once __DIR__ . '/../dao/ProductoDAO.php';
require_once __DIR__ . '/../dao/PedidoDAO.php';
require_once __DIR__ . '/../dao/OfertaDAO.php';
require_once __DIR__ . '/../dao/UsuarioDAO.php';

class CarritoController
{
    public function index()
    {
        $items   = CarritoDAO::obtenerContenido();
        $totales = CarritoDAO::totales($items);
        $cupon   = $this->datosCupon($items, $totales);

        $codigoCupon       = $cupon['codigo'];
        $cuponValido       = $cupon['valido'];
        $mensajeCupon      = $cupon['mensaje'];
        $descuentoCupon    = $cupon['descuento'];
        $totalConCupon     = $cupon['total'];
        $baseConCupon      = $cupon['base'];
        $ivaConCupon       = $cupon['iva'];

        $vista = __DIR__ . '/../views/carrito/index.php';
        include __DIR__ . '/../views/main.php';
    }

    /**
     * Aplica un cupón guardado en la sesión y devuelve los importes
     * recalculados. Si el cupón deja de ser válido, se elimina.
     */
    private function datosCupon(array $items, array $totales): array
    {
        $codigo    = strtoupper(trim((string) ($_SESSION['cupon'] ?? '')));
        $resultado = [
            'codigo'    => $codigo,
            'valido'    => false,
            'descuento' => 0.0,
            'mensaje'   => '',
            'oferta'    => null,
            'total'     => (float) $totales['total'],
            'base'      => (float) $totales['base_imponible'],
            'iva'       => (float) $totales['iva'],
        ];

        if ($codigo === '') {
            return $resultado;
        }

        $lineas = [];
        foreach ($items as $item) {
            $lineas[] = [
                'precio_unitario' => (float) ($item['precio_unitario_con_extras'] ?? 0),
                'cantidad'        => (int) ($item['cantidad'] ?? 0),
            ];
        }

        $validacion = Oferta::descuentoCodigo($codigo, (float) $totales['total'], $lineas);

        $resultado['valido']    = (bool) $validacion['valido'];
        $resultado['descuento'] = (float) $validacion['descuento'];
        $resultado['mensaje']   = (string) $validacion['mensaje'];
        $resultado['oferta']    = $validacion['oferta'];

        if (!$resultado['valido']) {
            unset($_SESSION['cupon']);
            $resultado['codigo'] = '';
            return $resultado;
        }

        $total  = max(0, (float) $totales['total'] - $resultado['descuento']);
        $factor = (float) $totales['total'] > 0 ? ($total / (float) $totales['total']) : 1;

        $resultado['total'] = $total;
        $resultado['base']  = (float) $totales['base_imponible'] * $factor;
        $resultado['iva']   = (float) $totales['iva'] * $factor;

        return $resultado;
    }

    /**
     * Guarda el cupón introducido en el carrito.
     */
    public function aplicarCupon()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url . '?controller=carrito');
            exit;
        }

        $codigo = strtoupper(trim((string) ($_POST['codigo'] ?? '')));

        if ($codigo === '') {
            unset($_SESSION['cupon']);
            $_SESSION['aviso'] = 'Escribe un código de descuento.';
            header('Location: ' . url . '?controller=carrito');
            exit;
        }

        $items   = CarritoDAO::obtenerContenido();
        $totales = CarritoDAO::totales($items);

        if (count($items) === 0) {
            $_SESSION['aviso'] = 'Añade algún producto antes de aplicar un cupón.';
            header('Location: ' . url . '?controller=carrito');
            exit;
        }

        $lineas = [];
        foreach ($items as $item) {
            $lineas[] = [
                'precio_unitario' => (float) ($item['precio_unitario_con_extras'] ?? 0),
                'cantidad'        => (int) ($item['cantidad'] ?? 0),
            ];
        }

        $validacion = Oferta::descuentoCodigo($codigo, (float) $totales['total'], $lineas);

        if (!$validacion['valido']) {
            unset($_SESSION['cupon']);
            $_SESSION['aviso'] = (string) $validacion['mensaje'];
            header('Location: ' . url . '?controller=carrito');
            exit;
        }

        $_SESSION['cupon'] = $codigo;
        $_SESSION['aviso'] = (string) $validacion['mensaje'];

        header('Location: ' . url . '?controller=carrito');
        exit;
    }

    /**
     * Quita el cupón aplicado al carrito.
     */
    public function quitarCupon()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url . '?controller=carrito');
            exit;
        }

        unset($_SESSION['cupon']);
        $_SESSION['aviso'] = 'Cupón eliminado del carrito.';

        header('Location: ' . url . '?controller=carrito');
        exit;
    }

    public function add()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url . '?controller=carta');
            exit;
        }

        $producto_id = isset($_POST['producto_id']) ? (int) $_POST['producto_id'] : 0;
        $extras      = isset($_POST['extras']) && is_array($_POST['extras']) ? $_POST['extras'] : [];
        $quitados    = isset($_POST['quitados']) && is_array($_POST['quitados']) ? $_POST['quitados'] : [];

        $producto = $producto_id > 0 ? ProductoDAO::getById($producto_id) : null;

        if (!$producto) {
            $_SESSION['aviso'] = 'El producto no existe o ya no está disponible.';
            header('Location: ' . url . '?controller=carta');
            exit;
        }

        $ok = CarritoDAO::agregarProducto($producto_id, $extras, $quitados);

        if ($ok) {
            $_SESSION['aviso'] = 'Producto añadido al carrito.';
        } else {
            $_SESSION['aviso'] = 'No se ha podido añadir el producto.';
        }

        $volver = $_SERVER['HTTP_REFERER'] ?? '';
        if (strpos($volver, url) !== 0) {
            $volver = url . '?controller=carta';
        }

        header('Location: ' . $volver);
        exit;
    }

    public function cantidad()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url . '?controller=carrito');
            exit;
        }

        $id    = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $op    = $_POST['op'] ?? '';
        $delta = $op === 'sumar' ? 1 : -1;

        if ($id > 0) {
            CarritoDAO::cambiarCantidad($id, $delta);
        }

        header('Location: ' . url . '?controller=carrito');
        exit;
    }

    public function eliminar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url . '?controller=carrito');
            exit;
        }

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

        if ($id > 0) {
            CarritoDAO::eliminarItem($id);
            $_SESSION['aviso'] = 'Producto eliminado del carrito.';
        }

        header('Location: ' . url . '?controller=carrito');
        exit;
    }

    public function pago()
    {
        $usuario = $this->usuarioActual();
        $items   = CarritoDAO::obtenerContenido();

        if (count($items) === 0) {
            $_SESSION['aviso'] = 'Tu carrito está vacío.';
            header('Location: ' . url . '?controller=carrito');
            exit;
        }

        $totales = CarritoDAO::totales($items);
        $cupon   = $this->datosCupon($items, $totales);

        $codigoCupon    = $cupon['codigo'];
        $cuponValido    = $cupon['valido'];
        $mensajeCupon   = $cupon['mensaje'];
        $descuentoCupon = $cupon['descuento'];
        $totalConCupon  = $cupon['total'];
        $baseConCupon   = $cupon['base'];
        $ivaConCupon    = $cupon['iva'];

        $metodosPago = [
            'simulado'      => 'Pago simulado (recomendado para la demo)',
            'tarjeta'       => 'Tarjeta',
            'efectivo'      => 'Efectivo al recibir',
            'paypal'        => 'PayPal',
            'transferencia' => 'Transferencia bancaria',
        ];

        $vista = __DIR__ . '/../views/carrito/pago.php';
        include __DIR__ . '/../views/main.php';
    }

    public function confirmar()
    {
        $usuario = $this->usuarioActual();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . url . '?controller=carrito&action=pago');
            exit;
        }

        $datos = [
            'metodo_pago'       => (string) ($_POST['metodo_pago'] ?? 'simulado'),
            'codigo'            => strtoupper(trim((string) ($_SESSION['cupon'] ?? ''))),
            'direccion_entrega' => trim((string) ($_POST['direccion_entrega'] ?? '')),
            'telefono_contacto' => trim((string) ($_POST['telefono_contacto'] ?? '')),
            'notas'             => trim((string) ($_POST['notas'] ?? '')),
        ];

        try {
            $pedido_id = PedidoDAO::confirmar($usuario->getId(), $datos);
        } catch (Throwable $e) {
            $_SESSION['aviso'] = $e->getMessage();
            header('Location: ' . url . '?controller=carrito&action=pago');
            exit;
        }

        // El cupón se consume al cerrar el pedido.
        unset($_SESSION['cupon']);

        header('Location: ' . url . '?controller=carrito&action=confirmacion&id=' . $pedido_id);
        exit;
    }

    public function confirmacion()
    {
        $usuario = $this->usuarioActual();
        $id      = isset($_GET['id']) ? (int) $_GET['id'] : 0;

        if ($id <= 0 && !empty($_SESSION['ultimo_pedido_id'])) {
            $id = (int) $_SESSION['ultimo_pedido_id'];
        }

        $pedido = $id > 0 ? PedidoDAO::getById($id) : null;

        if (!$pedido) {
            $_SESSION['aviso'] = 'No hay ningún pedido que mostrar.';
            header('Location: ' . url . '?controller=inicio');
            exit;
        }

        if (!$usuario->esAdmin() && (int) $pedido->getUsuarioId() !== (int) $usuario->getId()) {
            http_response_code(403);
            $codigoError  = 403;
            $mensajeError = 'No tienes acceso a este pedido.';
            $vista        = __DIR__ . '/../views/error.php';
            include __DIR__ . '/../views/main.php';
            return;
        }

        $detalles = PedidoDAO::getDetalleCompleto($pedido->getId());

        $vista = __DIR__ . '/../views/carrito/confirmacion.php';
        include __DIR__ . '/../views/main.php';
    }

    private function usuarioActual()
    {
        if (empty($_SESSION['usuario'])) {
            $_SESSION['aviso'] = 'Inicia sesión para continuar.';
            header('Location: ' . url . '?controller=usuario&action=login');
            exit;
        }

        $usuario = UsuarioDAO::getById((int) $_SESSION['usuario']['id']);

        if (!$usuario || !$usuario->estaActivo()) {
            $_SESSION = [];
            session_destroy();
            $_SESSION['aviso'] = 'Tu cuenta ya no está disponible.';
            header('Location: ' . url . '?controller=usuario&action=login');
            exit;
        }

        $_SESSION['usuario'] = [
            'id'     => (int) $usuario->getId(),
            'nombre' => $usuario->getNombre(),
            'rol'    => $usuario->getRol(),
        ];
        return $usuario;
    }
}
