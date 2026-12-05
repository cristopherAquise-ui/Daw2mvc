<?php
require_once __DIR__ . '/../config/DataBase.php';
require_once __DIR__ . '/../dao/ProductoDAO.php';
require_once __DIR__ . '/../dao/CategoriaDAO.php';
require_once __DIR__ . '/../dao/IngredienteDAO.php';
require_once __DIR__ . '/../dao/OfertaDAO.php';
require_once __DIR__ . '/../dao/PedidoDAO.php';
require_once __DIR__ . '/../dao/UsuarioDAO.php';

class ApiController
{
    private static $bodyCache = null;

    public function index()
    {
        $this->error('Indica una acción de la API.', 404);
    }

    public function loginAdmin()
    {
        $this->requirePostJson();

        $datos = $this->body();
        $email = $datos['email'] ?? null;
        $password = $datos['password'] ?? null;

        if (
            !is_string($email) ||
            !filter_var(trim($email), FILTER_VALIDATE_EMAIL) ||
            !is_string($password) ||
            $password === ''
        ) {
            $this->error('Introduce un correo y una contraseña válidos.', 422);
        }

        $usuario = UsuarioDAO::getByEmail(trim($email));

        if (!$usuario || !password_verify($password, $usuario->getPassword())) {
            $this->error('El correo o la contraseña no son correctos.', 401);
        }

        if (!$usuario->estaActivo() || !$usuario->esAdmin()) {
            $this->error('Esta cuenta no puede acceder a administración.', 403);
        }

        if (!session_regenerate_id(true)) {
            $this->error('No se pudo iniciar la sesión.', 500);
        }

        $_SESSION['admin_id'] = (int) $usuario->getId();
        $this->ok($this->datosSesionAdmin($usuario));
    }

    public function sesion()
    {
        if ($this->method() !== 'GET') {
            header('Allow: GET');
            $this->error('Método no permitido.', 405);
        }

        $this->ok($this->datosSesionAdmin($this->requireAdmin()));
    }

    public function logoutAdmin()
    {
        $this->requirePostJson();

        unset($_SESSION['admin_id']);
        $this->ok();
    }

    public function resumen()
    {
        $this->requireAdmin();

        $conexion = DataBase::connect();

        $productos = (int) $conexion->query("SELECT COUNT(*) FROM productos WHERE activo = 1")->fetch_row()[0];
        $pedidos = (int) $conexion->query("SELECT COUNT(*) FROM pedidos")->fetch_row()[0];
        $usuarios = (int) $conexion->query("SELECT COUNT(*) FROM usuarios WHERE activo = 1")->fetch_row()[0];
        $ofertas = (int) $conexion->query("SELECT COUNT(*) FROM ofertas WHERE activa = 1")->fetch_row()[0];
        $ventas = (float) $conexion->query("SELECT COALESCE(SUM(total), 0) FROM pedidos WHERE estado <> 'cancelado'")->fetch_row()[0];
        $pendientes = (int) $conexion->query("SELECT COUNT(*) FROM pedidos WHERE estado = 'pendiente'")->fetch_row()[0];

        $conexion->close();

        $this->ok([
            'productos' => $productos,
            'pedidos' => $pedidos,
            'usuarios' => $usuarios,
            'ofertas' => $ofertas,
            'ventas' => $ventas,
            'pendientes' => $pendientes,
        ]);
    }

    public function productos()
    {
        $this->requireAdmin();
        $metodo = $this->method();

        if ($metodo === 'GET') {
            $this->ok(ProductoDAO::getAllJson($_GET));
        }


        if ($metodo === 'POST') {
            $datos = $this->body();
            $this->validarProducto($datos);

            $id = ProductoDAO::insert($datos);
            $this->ok(['id' => $id], 201);
        }

        if ($metodo === 'PUT') {
            $id = $this->id();
            $actual = $id > 0 ? ProductoDAO::getById($id) : null;

            if (!$actual) {
                $this->error('Producto no encontrado.', 404);
            }

            $datos = array_merge(ProductoDAO::toArray($actual), $this->body());
            $this->validarProducto($datos);

            ProductoDAO::update($id, $datos);
            $this->ok(ProductoDAO::toArray(ProductoDAO::getById($id)));
        }

        if ($metodo === 'DELETE') {
            $id = $this->id();

            if ($id <= 0 || !ProductoDAO::delete($id)) {
                $this->error('No se ha podido desactivar el producto.', 404);
            }

            $this->ok(['id' => $id, 'activo' => 0]);
        }

        $this->error('Método no permitido.', 405);
    }

    public function categorias()
    {
        $this->requireAdmin();
        $metodo = $this->method();

        if ($metodo === 'GET') {
            $this->ok(CategoriaDAO::getAllJson());
        }


        if ($metodo === 'POST') {
            $datos = $this->body();
            if (empty($datos['nombre'])) {
                $this->error('El nombre de la categoría es obligatorio.', 422);
            }
            $id = CategoriaDAO::insert($datos);
            $this->ok(['id' => $id], 201);
        }

        if ($metodo === 'PUT') {
            $id = $this->id();
            $actual = $id > 0 ? CategoriaDAO::getById($id) : null;

            if (!$actual) {
                $this->error('Categoría no encontrada.', 404);
            }

            $datos = array_merge(CategoriaDAO::toArray($actual), $this->body());
            if (empty($datos['nombre'])) {
                $this->error('El nombre de la categoría es obligatorio.', 422);
            }

            CategoriaDAO::update($id, $datos);
            $this->ok(CategoriaDAO::toArray(CategoriaDAO::getById($id)));
        }

        if ($metodo === 'DELETE') {
            $id = $this->id();
            if ($id <= 0 || !CategoriaDAO::delete($id)) {
                $this->error('No se ha podido desactivar la categoría.', 404);
            }
            $this->ok(['id' => $id, 'activa' => 0]);
        }

        $this->error('Método no permitido.', 405);
    }

    public function ingredientes()
    {
        $this->requireAdmin();
        $metodo = $this->method();

        if ($metodo === 'GET') {
            $this->ok(IngredienteDAO::getAllJson($_GET));
        }


        if ($metodo === 'POST') {
            $datos = $this->body();
            if (empty($datos['nombre'])) {
                $this->error('El nombre del ingrediente es obligatorio.', 422);
            }
            $id = IngredienteDAO::insert($datos);
            $this->ok(['id' => $id], 201);
        }

        if ($metodo === 'PUT') {
            $id = $this->id();
            $actual = $id > 0 ? IngredienteDAO::getById($id) : null;

            if (!$actual) {
                $this->error('Ingrediente no encontrado.', 404);
            }

            $datos = array_merge(IngredienteDAO::toArray($actual), $this->body());
            if (empty($datos['nombre'])) {
                $this->error('El nombre del ingrediente es obligatorio.', 422);
            }

            IngredienteDAO::update($id, $datos);
            $this->ok(IngredienteDAO::toArray(IngredienteDAO::getById($id)));
        }

        if ($metodo === 'DELETE') {
            $id = $this->id();
            if ($id <= 0 || !IngredienteDAO::delete($id)) {
                $this->error('No se ha podido desactivar el ingrediente.', 404);
            }
            $this->ok(['id' => $id, 'activo' => 0]);
        }

        $this->error('Método no permitido.', 405);
    }

    public function ofertas()
    {
        $this->requireAdmin();
        $metodo = $this->method();

        if ($metodo === 'GET') {
            $this->ok(OfertaDAO::getAllJson($_GET));
        }


        if ($metodo === 'POST') {
            $datos = $this->body();
            if (empty($datos['nombre'])) {
                $this->error('El nombre de la oferta es obligatorio.', 422);
            }
            $id = OfertaDAO::insert($datos);
            $this->ok(['id' => $id], 201);
        }

        if ($metodo === 'PUT') {
            $id = $this->id();
            $actual = $id > 0 ? OfertaDAO::getById($id) : null;

            if (!$actual) {
                $this->error('Oferta no encontrada.', 404);
            }

            $datos = array_merge(OfertaDAO::toArray($actual), $this->body());
            if (empty($datos['nombre'])) {
                $this->error('El nombre de la oferta es obligatorio.', 422);
            }

            OfertaDAO::update($id, $datos);
            $this->ok(OfertaDAO::toArray(OfertaDAO::getById($id)));
        }

        if ($metodo === 'DELETE') {
            $id = $this->id();
            if ($id <= 0 || !OfertaDAO::delete($id)) {
                $this->error('No se ha podido desactivar la oferta.', 404);
            }
            $this->ok(['id' => $id, 'activa' => 0]);
        }

        $this->error('Método no permitido.', 405);
    }

    public function pedidos()
    {
        $this->requireAdmin();
        $metodo = $this->method();

        if ($metodo === 'GET') {
            $this->ok(PedidoDAO::getAllJson($_GET));
        }


        if ($metodo === 'PUT') {
            $id = $this->id();
            $actual = $id > 0 ? PedidoDAO::getById($id) : null;

            if (!$actual) {
                $this->error('Pedido no encontrado.', 404);
            }

            $datos = $this->body();

            $estados = ['pendiente', 'confirmado', 'preparando', 'enviado', 'entregado', 'cancelado'];
            $estadosPago = ['pendiente', 'pagado', 'fallido', 'reembolsado'];

            $estado = in_array($datos['estado'] ?? '', $estados, true) ? $datos['estado'] : $actual->getEstado();
            $estadoPago = in_array($datos['estado_pago'] ?? '', $estadosPago, true) ? $datos['estado_pago'] : $actual->getEstadoPago();

            PedidoDAO::updateEstado($id, $estado, $estadoPago);

            // Ajuste manual del descuento o del total final.
            if (array_key_exists('descuento', $datos) || array_key_exists('total', $datos)) {
                $subtotal = (float) $actual->getSubtotal();
                $descuento = array_key_exists('descuento', $datos) ? (float) $datos['descuento'] : (float) $actual->getDescuento();
                $total = array_key_exists('total', $datos) ? (float) $datos['total'] : max(0, $subtotal - $descuento);

                $baseActual = (float) $actual->getBaseImponible();
                $ivaActual = (float) $actual->getIva();
                $tipoIva = $baseActual > 0 ? ($ivaActual / $baseActual) : 0.10;
                $base = $total / (1 + $tipoIva);
                $iva = $total - $base;

                PedidoDAO::updateTotales($id, $subtotal, $descuento, $base, $iva, $total);
            }

            $this->ok(PedidoDAO::toArray(PedidoDAO::getById($id)));
        }

        if ($metodo === 'DELETE') {
            $this->error('Los pedidos no se borran: cambia su estado a "cancelado".', 405);
        }

        $this->error('Método no permitido.', 405);
    }

    public function pedidoDetalle()
    {
        $this->requireAdmin();
        $metodo = $this->method();

        if ($metodo === 'GET') {
            $pedido_id = isset($_GET['pedido_id']) ? (int) $_GET['pedido_id'] : 0;

            if ($pedido_id <= 0) {
                $this->error('Indica pedido_id.', 422);
            }

            $this->ok($this->detalleJson($pedido_id));
        }



        if ($metodo === 'POST') {
            $datos = $this->body();
            $pedido_id = (int) ($datos['pedido_id'] ?? 0);
            $producto_id = (int) ($datos['producto_id'] ?? 0);
            $cantidad = filter_var(
                $datos['cantidad'] ?? 1,
                FILTER_VALIDATE_INT
            );

            // validar pedido
            if ($pedido_id <= 0 || !PedidoDAO::getById($pedido_id)) {
                $this->error('Pedido no encontrado.', 404);
            }

            // validar producto
            $producto = ProductoDAO::getById($producto_id);

            if (!$producto || !$producto->getActivo()) {
                $this->error('Producto no disponible.', 422);
            }

            // validar cantidad
            if ($cantidad === false || $cantidad < 1 || $cantidad > 99) {
                $this->error('Cantidad no válida.', 422);
            }

            $precio = (float) $producto->getPrecio();
            $iva = (float) $producto->getIvaPorcentaje();

            // insertar producto
            $linea_id = PedidoDAO::insertDetalle([
                'pedido_id' => $pedido_id,
                'producto_id' => $producto_id,
                'oferta_id' => null,
                'nombre_producto' => $producto->getNombre(),
                'precio_unitario' => $precio,
                'cantidad' => $cantidad,
                'descuento' => 0,
                'subtotal' => $precio * $cantidad,
                'iva_porcentaje' => $iva
            ]);

            // recalcular pedido
            $totales = PedidoDAO::recalcular($pedido_id);

            $this->ok([
                'id' => $linea_id,
                'totales' => $totales
            ], 201);
        }



        if ($metodo === 'PUT') {
            $id = $this->id();
            $linea = $id > 0 ? PedidoDAO::getDetalleById($id) : null;

            if (!$linea) {
                $this->error('Línea de pedido no encontrada.', 404);
            }

            $datos = $this->body();

            $cantidad = filter_var(
                $datos['cantidad'] ?? $linea->getCantidad(),
                FILTER_VALIDATE_INT
            );

            $precio = filter_var(
                $datos['precio_unitario'] ?? $linea->getPrecioUnitario(),
                FILTER_VALIDATE_FLOAT
            );

            $descuentoAnterior = max(0, round(
                ($linea->getPrecioUnitario() * $linea->getCantidad())
                - $linea->getSubtotal(),
                2
            ));

            $descuento = filter_var(
                $datos['descuento'] ?? $descuentoAnterior,
                FILTER_VALIDATE_FLOAT
            );

            // validar cantidad
            if ($cantidad === false || $cantidad < 1 || $cantidad > 99) {
                $this->error('Cantidad no válida.', 422);
            }

            // validar precio
            if ($precio === false || !is_finite($precio) || $precio < 0) {
                $this->error('Precio no válido.', 422);
            }

            // validar descuento
            if ($descuento === false || !is_finite($descuento) || $descuento < 0) {
                $this->error('Descuento no válido.', 422);
            }

            $precio = round($precio, 2);
            $descuento = round($descuento, 2);
            $importe = round($precio * $cantidad, 2);

            if ($importe > 99999999.99) {
                $this->error('Importe demasiado elevado.', 422);
            }

            if ($descuento > $importe) {
                $this->error('El descuento supera el importe del producto.', 422);
            }

            $iva = (float) $linea->getIvaPorcentaje();
            $subtotal = round($importe - $descuento, 2);

            // actualizar linea
            PedidoDAO::updateDetalle(
                $id,
                $cantidad,
                $precio,
                $descuento,
                $subtotal,
                $iva
            );

            // recalcular pedido
            $totales = PedidoDAO::recalcular($linea->getPedidoId());

            $this->ok(['totales' => $totales]);
        }


        if ($metodo === 'DELETE') {
            $id = $this->id();
            $linea = $id > 0 ? PedidoDAO::getDetalleById($id) : null;

            if (!$linea) {
                $this->error('Línea de pedido no encontrada.', 404);
            }

            $pedido_id = $linea->getPedidoId();
            PedidoDAO::deleteDetalle($id);
            $totales = PedidoDAO::recalcular($pedido_id);

            $this->ok(['totales' => $totales]);
        }

        $this->error('Método no permitido.', 405);
    }

    public function pedidoTotal()
    {
        $this->requireAdmin();

        if ($this->method() !== 'PUT') {
            $this->error('Método no permitido.', 405);
        }


        $id = $this->id();

        if ($id <= 0 || !PedidoDAO::getById($id)) {
            $this->error('Pedido no encontrado.', 404);
        }

        $this->ok(PedidoDAO::recalcular($id));
    }

    public function usuarios()
    {
        $adminId = (int) $this->requireAdmin()->getId();
        $metodo = $this->method();

        if ($metodo === 'GET') {
            $this->ok(UsuarioDAO::getAllJson($_GET));
        }


        if ($metodo === 'PUT') {
            $id = $this->id();
            $actual = $id > 0 ? UsuarioDAO::getById($id) : null;

            if (!$actual) {
                $this->error('Usuario no encontrado.', 404);
            }

            $datos = $this->body();
            $rol = in_array($datos['rol'] ?? '', ['usuario', 'admin'], true) ? $datos['rol'] : $actual->getRol();
            $activo = array_key_exists('activo', $datos) ? (int) $datos['activo'] : (int) $actual->getActivo();
            $activo = $activo === 1 ? 1 : 0;

            if ($id === $adminId && ($activo === 0 || $rol !== 'admin')) {
                $this->error('No puedes desactivar tu propia cuenta ni quitarte el rol de administrador.', 409);
            }

            UsuarioDAO::setRol($id, $rol);
            UsuarioDAO::setActivo($id, $activo);

            $this->ok(UsuarioDAO::toArray(UsuarioDAO::getById($id)));
        }

        if ($metodo === 'DELETE') {
            $id = $this->id();

            if ($id === $adminId) {
                $this->error('No puedes desactivar tu propia cuenta.', 409);
            }

            if ($id <= 0 || !UsuarioDAO::setActivo($id, 0)) {
                $this->error('No se ha podido desactivar el usuario.', 404);
            }

            $this->ok(['id' => $id, 'activo' => 0]);
        }

        $this->error('Método no permitido.', 405);
    }

    public function usuarioPedidos()
    {
        $this->requireAdmin();

        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

        if ($id <= 0) {
            $this->error('Indica el id del usuario.', 422);
        }

        $pedidos = PedidoDAO::getByUsuario($id);
        $this->ok(array_map([PedidoDAO::class, 'toArray'], $pedidos));
    }

    private function detalleJson($pedido_id): array
    {
        $lineas = PedidoDAO::getDetalleCompleto($pedido_id);
        $datos = [];

        foreach ($lineas as $fila) {
            $linea = $fila['linea'];

            $datos[] = [
                'id' => (int) $linea->getId(),
                'pedido_id' => (int) $linea->getPedidoId(),
                'producto_id' => $linea->getProductoId() !== null ? (int) $linea->getProductoId() : null,
                'oferta_id' => $linea->getOfertaId() !== null ? (int) $linea->getOfertaId() : null,
                'nombre_producto' => $linea->getNombreProducto(),
                'precio_unitario' => (float) $linea->getPrecioUnitario(),
                'cantidad' => (int) $linea->getCantidad(),
                'descuento' => (float) $linea->getDescuento(),
                'subtotal' => (float) $linea->getSubtotal(),
                'iva_porcentaje' => (float) $linea->getIvaPorcentaje(),
                'mods' => $fila['mods'],
            ];
        }

        return $datos;
    }

    private function validarProducto(array $datos): void
    {
        if (empty($datos['nombre'])) {
            $this->error('El nombre del producto es obligatorio.', 422);
        }

        if (empty($datos['categoria_id'])) {
            $this->error('La categoría es obligatoria.', 422);
        }

        if (!isset($datos['precio']) || (float) $datos['precio'] < 0) {
            $this->error('El precio debe ser un número mayor o igual que cero.', 422);
        }
    }

    private function datosSesionAdmin(Usuario $usuario): array
    {
        return [
            'usuario' => [
                'id' => (int) $usuario->getId(),
                'nombre' => $usuario->getNombre(),
            ],
        ];
    }

    private function requireAdmin(): Usuario
    {
        $id = (int) ($_SESSION['admin_id'] ?? 0);

        if ($id <= 0) {
            $this->error('No autenticado.', 401);
        }

        $usuario = UsuarioDAO::getById($id);

        if (!$usuario || !$usuario->estaActivo() || !$usuario->esAdmin()) {
            unset($_SESSION['admin_id']);
            $this->error('Esta cuenta no puede acceder a administración.', 403);
        }

        if (in_array($this->method(), ['POST', 'PUT', 'DELETE'], true)) {
            $this->requireJson();
        }

        return $usuario;
    }

    private function requirePostJson(): void
    {
        if ($this->method() !== 'POST') {
            header('Allow: POST');
            $this->error('Método no permitido.', 405);
        }

        $this->requireJson();
    }

    private function requireJson(): void
    {
        $tipo = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));

        if ($tipo !== 'application/json') {
            $this->error('Envía los datos en JSON.', 415);
        }
    }

    private function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    private function id(): int
    {
        if (isset($_GET['id'])) {
            return (int) $_GET['id'];
        }

        $body = $this->body();
        return (int) ($body['id'] ?? 0);
    }

    private function body(): array
    {
        if (self::$bodyCache === null) {
            self::$bodyCache = $this->leerBody();
        }

        return self::$bodyCache;
    }

    /**
     * Lee el cuerpo JSON de una petición (POST/PUT/DELETE).
     */
    private function leerBody(): array
    {
        $raw = file_get_contents('php://input');

        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $datos = json_decode($raw, true);
        return is_array($datos) ? $datos : [];
    }

    private function ok($datos = null, int $codigo = 200): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true, 'data' => $datos], JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function error(string $mensaje, int $codigo = 400): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => $mensaje], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
