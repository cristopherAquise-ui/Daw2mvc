<?php
class AdminController
{
    public function index()
    {
        $vista = __DIR__ . '/../views/admin/panel.php';
        include __DIR__ . '/../views/main.php';
    }
}
