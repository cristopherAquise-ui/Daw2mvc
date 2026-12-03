<?php
require_once __DIR__ . '/../dao/ProductoDAO.php';
require_once __DIR__ . '/../dao/CategoriaDAO.php';

class CartaController
{
    public function index()
    {
        $productos  = ProductoDAO::getAll();
        $categorias = CategoriaDAO::getActivas();

        $vista = __DIR__ . '/../views/carta.php';
        include __DIR__ . '/../views/main.php';
    }
}
