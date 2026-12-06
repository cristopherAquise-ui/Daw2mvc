<?php
require_once __DIR__ . '/../dao/ProductoDAO.php';
require_once __DIR__ . '/../dao/IngredienteDAO.php';
require_once __DIR__ . '/../dao/CategoriaDAO.php';

class ProductoController
{
    public function index()
    {
        if (isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '') {
            $productos = ProductoDAO::getByCategoria((int) $_GET['categoria_id']);
        } else {
            $productos = ProductoDAO::getAll();
        }

        $vista = __DIR__ . '/../views/productos/listado.php';
        include __DIR__ . '/../views/main.php';
    }

    public function detalle()
    {
        $id       = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $producto = $id > 0 ? ProductoDAO::getById($id) : null;

        if (!$producto || !$producto->getActivo()) {
            header('Location: ' . url . '?controller=carta');
            exit;
        }

        $base      = IngredienteDAO::getBaseByProducto($id);
        $extras    = IngredienteDAO::getExtrasByProducto($id);
        $categoria = CategoriaDAO::getById($producto->getCategoriaId());
        $precioCalculado = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
        $extrasIds = is_array($_POST['extras'] ?? null) ? $_POST['extras'] : [];
        $quitados = is_array($_POST['quitados'] ?? null) ? $_POST['quitados'] : [];
        $quitadosIds = array_map('intval', array_filter($quitados, 'is_scalar'));
        $personalizacion = $producto->personalizar($extras, $extrasIds);

        $vista = __DIR__ . '/../views/productos/detalle.php';
        include __DIR__ . '/../views/main.php';
    }
}
