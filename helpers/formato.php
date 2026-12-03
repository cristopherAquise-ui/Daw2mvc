<?php
/**
 * Helpers de formato y escape.
 */

// Da formato a un precio: 12.5 -> 12,50 €
function precio($valor): string
{
    return number_format((float) $valor, 2, ',', '.') . ' €';
}

// Escapa un texto para mostrarlo en HTML.
function texto($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

// Como texto(), pero muestra una raya si el valor está vacío.
function dato($valor): string
{
    return ($valor === null || $valor === '') ? '—' : texto($valor);
}

// Da formato a una fecha: '2026-11-14 18:30:00' -> 14/11/2026
function fecha($valor, string $formato = 'd/m/Y'): string
{
    $marca = strtotime((string) $valor);
    return $marca ? date($formato, $marca) : '—';
}

function fechaHora($valor): string
{
    return fecha($valor, 'd/m/Y H:i');
}

// Mes y año en español: '2026-09-03' -> septiembre de 2026
function mesAnio($valor): string
{
    $meses = [
        'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
        'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
    ];

    $marca = strtotime((string) $valor);
    return $marca ? $meses[(int) date('n', $marca) - 1] . ' de ' . date('Y', $marca) : '';
}

// Devuelve el estado de un pedido con la primera letra en mayúscula.
function estadoPedido($estado): string
{
    return ucfirst((string) $estado);
}
