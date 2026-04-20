<?php
// php/categoria_producto.php

function obtenerCategorias() {
    return [
        'SUD' => 'Sudadera',
        'GOR' => 'Gorro',
        'TOTE' => 'Tote Bag',
        'CAM' => 'Camiseta',
        'TIR' => 'Camiseta de Tirantes',
        'EST' => 'Camiseta Estrecha',
        'PAN' => 'Pantalón',
        'PEG' => 'Pegatina',
        'MEC' => 'Mechero',
        'BUF' => 'Bufanda',
        'JER' => 'Jersey',
        'CHA' => 'Chaqueta',
        'VES' => 'Vestido',
        'FAL' => 'Falda',
        'ZAP' => 'Zapatos',
        'GAF' => 'Gafas',
        'BOL' => 'Bolso',
        'CAL' => 'Calcetines',
        'PIC' => 'Pijama',
        'DEP' => 'Deportivo'
    ];
}

// Obtener el siguiente número para una categoría específica
function obtenerSiguienteNumeroPorCategoria($categoria_codigo) {
    global $pdo;
    
    // Buscar todos los códigos que comiencen con la categoría
    $sql = "SELECT codigo FROM productos WHERE codigo LIKE :patron ORDER BY codigo DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['patron' => $categoria_codigo . '-%']);
    $codigos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $max_numero = 0;
    
    foreach ($codigos as $item) {
        // Extraer el número después del guión
        $partes = explode('-', $item['codigo']);
        if (count($partes) == 2) {
            $numero = intval($partes[1]);
            if ($numero > $max_numero) {
                $max_numero = $numero;
            }
        }
    }
    
    // Devolver el siguiente número (máximo + 1)
    return $max_numero + 1;
}
?>