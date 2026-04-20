<?php
// php/funciones.php (AÑADE estas funciones al final)
require_once 'conexion.php';

function obtenerProductos() {
    global $pdo;
    $sql = "SELECT id, codigo, nombre, precio, imagen FROM productos WHERE activo = 1 ORDER BY id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ========== FUNCIONES PARA GESTIÓN DE USUARIOS ==========

// Obtener todos los usuarios (incluyendo estado activo)
function obtenerUsuarios() {
    global $pdo;
    $sql = "SELECT id, nombre, email, rol, fecha_registro, activo FROM usuarios ORDER BY id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Obtener un usuario por ID
function obtenerUsuarioPorId($id) {
    global $pdo;
    $sql = "SELECT id, nombre, email, rol, activo FROM usuarios WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Crear usuario
function crearUsuario($nombre, $email, $password, $rol) {
    global $pdo;
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $sql = "INSERT INTO usuarios (nombre, email, password, rol, activo) VALUES (:nombre, :email, :password, :rol, 1)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        'nombre' => $nombre,
        'email' => $email,
        'password' => $hash,
        'rol' => $rol
    ]);
}

// Actualizar usuario (sin cambiar contraseña ni estado activo)
function actualizarUsuario($id, $nombre, $email, $rol) {
    global $pdo;
    $sql = "UPDATE usuarios SET nombre = :nombre, email = :email, rol = :rol WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        'id' => $id,
        'nombre' => $nombre,
        'email' => $email,
        'rol' => $rol
    ]);
}

// Cambiar contraseña de usuario (solo para el propio usuario)
function cambiarPassword($id, $nueva_password) {
    global $pdo;
    $hash = password_hash($nueva_password, PASSWORD_DEFAULT);
    $sql = "UPDATE usuarios SET password = :password WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute(['id' => $id, 'password' => $hash]);
}

// Inhabilitar usuario (cambiar activo a 0)
function inhabilitarUsuario($id) {
    global $pdo;
    $sql = "UPDATE usuarios SET activo = 0 WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute(['id' => $id]);
}

// Habilitar usuario (cambiar activo a 1)
function habilitarUsuario($id) {
    global $pdo;
    $sql = "UPDATE usuarios SET activo = 1 WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute(['id' => $id]);
}

// Eliminar usuario (solo si no tiene dependencias)
function eliminarUsuario($id) {
    global $pdo;
    
    try {
        // Verificar si tiene pedidos online
        $sql = "SELECT COUNT(*) as total FROM pedidos_online WHERE cliente_id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $pedidos = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($pedidos['total'] > 0) {
            return false;
        }
        
        // Verificar si tiene ventas físicas como vendedor
        $sql = "SELECT COUNT(*) as total FROM ventas_fisicas WHERE vendedor_id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $ventas = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($ventas['total'] > 0) {
            return false;
        }
        
        $sql = "DELETE FROM usuarios WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute(['id' => $id]);
        
    } catch (PDOException $e) {
        return false;
    }
}

// ========== FUNCIONES PARA PRODUCTOS ==========

// Obtener todos los productos con su stock total
function obtenerProductosConStock() {
    global $pdo;
    $sql = "SELECT p.*, SUM(pt.stock) as stock_total 
            FROM productos p
            LEFT JOIN producto_talla pt ON p.id = pt.producto_id
            GROUP BY p.id
            ORDER BY p.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Obtener producto por ID
function obtenerProductoPorId($id) {
    global $pdo;
    $sql = "SELECT * FROM productos WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Crear producto
function crearProducto($codigo, $nombre, $descripcion, $precio, $imagen) {
    global $pdo;
    $sql = "INSERT INTO productos (codigo, nombre, descripcion, precio, imagen, activo) 
            VALUES (:codigo, :nombre, :descripcion, :precio, :imagen, 1)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        'codigo' => $codigo,
        'nombre' => $nombre,
        'descripcion' => $descripcion,
        'precio' => $precio,
        'imagen' => $imagen
    ]);
}
// Actualizar producto
function actualizarProducto($id, $codigo, $nombre, $descripcion, $precio, $activo) {
    global $pdo;
    $sql = "UPDATE productos SET codigo = :codigo, nombre = :nombre, 
            descripcion = :descripcion, precio = :precio, activo = :activo 
            WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        'id' => $id,
        'codigo' => $codigo,
        'nombre' => $nombre,
        'descripcion' => $descripcion,
        'precio' => $precio,
        'activo' => $activo
    ]);
}

// Eliminar producto
function eliminarProducto($id) {
    global $pdo;
    $sql = "DELETE FROM productos WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute(['id' => $id]);
}

function crearProductoConRetorno($codigo, $nombre, $descripcion, $precio, $imagen) {
    global $pdo;
    $sql = "INSERT INTO productos (codigo, nombre, descripcion, precio, imagen, activo) 
            VALUES (:codigo, :nombre, :descripcion, :precio, :imagen, 1)";
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute([
        'codigo' => $codigo,
        'nombre' => $nombre,
        'descripcion' => $descripcion,
        'precio' => $precio,
        'imagen' => $imagen
    ])) {
        return $pdo->lastInsertId();
    }
    return false;
}

// Guardar stock de un producto por talla
function guardarStockProducto($producto_id, $talla_id, $stock) {
    global $pdo;
    $sql = "INSERT INTO producto_talla (producto_id, talla_id, stock) 
            VALUES (:producto_id, :talla_id, :stock)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        'producto_id' => $producto_id,
        'talla_id' => $talla_id,
        'stock' => $stock
    ]);
}

// Actualizar imagen de producto
function actualizarImagenProducto($id, $imagen) {
    global $pdo;
    $sql = "UPDATE productos SET imagen = :imagen WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute(['id' => $id, 'imagen' => $imagen]);
}

// Obtener stock actual de un producto por talla
function obtenerStockPorProducto($producto_id) {
    global $pdo;
    $sql = "SELECT talla_id, stock FROM producto_talla WHERE producto_id = :producto_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['producto_id' => $producto_id]);
    $resultado = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $resultado[$row['talla_id']] = $row['stock'];
    }
    return $resultado;
}

// php/funciones.php - AÑADE ESTA FUNCIÓN al final, antes del cierre

// Obtener el siguiente número para código basado en el último ID
function obtenerSiguienteNumeroCodigo() {
    global $pdo;
    $sql = "SELECT MAX(id) as ultimo_id FROM productos";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    $ultimo_id = $resultado['ultimo_id'] ?? 0;
    return $ultimo_id + 1;
}

// Obtener tallas disponibles con stock para un producto
function obtenerTallasConStock($producto_id) {
    global $pdo;
    $sql = "SELECT t.id as talla_id, t.nombre as talla_nombre, pt.stock
            FROM tallas t
            INNER JOIN producto_talla pt ON t.id = pt.talla_id
            WHERE pt.producto_id = :producto_id AND pt.stock > 0
            ORDER BY t.id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['producto_id' => $producto_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ========== FUNCIONES PARA INVENTARIO ==========

// Obtener stock por producto y talla
function obtenerStockCompleto() {
    global $pdo;
    $sql = "SELECT p.id as producto_id, p.nombre as producto_nombre, p.codigo,
                   t.id as talla_id, t.nombre as talla_nombre, pt.stock
            FROM productos p
            CROSS JOIN tallas t
            LEFT JOIN producto_talla pt ON p.id = pt.producto_id AND t.id = pt.talla_id
            WHERE p.activo = 1
            ORDER BY p.id, t.id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Actualizar stock de una talla específica
function actualizarStock($producto_id, $talla_id, $stock) {
    global $pdo;
    // Verificar si existe la combinación
    $sql = "SELECT id FROM producto_talla WHERE producto_id = :producto_id AND talla_id = :talla_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['producto_id' => $producto_id, 'talla_id' => $talla_id]);
    
    if ($stmt->fetch()) {
        // Actualizar
        $sql = "UPDATE producto_talla SET stock = :stock WHERE producto_id = :producto_id AND talla_id = :talla_id";
    } else {
        // Insertar
        $sql = "INSERT INTO producto_talla (producto_id, talla_id, stock) VALUES (:producto_id, :talla_id, :stock)";
    }
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        'producto_id' => $producto_id,
        'talla_id' => $talla_id,
        'stock' => $stock
    ]);
}

// Obtener todas las tallas
function obtenerTallas() {
    global $pdo;
    $sql = "SELECT * FROM tallas ORDER BY id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

//VENTAS

// php/funciones.php - AÑADE estas funciones

// Obtener talla por ID
function obtenerTallaPorId($id) {
    global $pdo;
    $sql = "SELECT * FROM tallas WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Obtener stock de un producto por talla
function obtenerStockProductoTalla($producto_id, $talla_id) {
    global $pdo;
    $sql = "SELECT stock FROM producto_talla WHERE producto_id = :producto_id AND talla_id = :talla_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['producto_id' => $producto_id, 'talla_id' => $talla_id]);
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    return $resultado ? $resultado['stock'] : 0;
}

// Obtener ID de producto_talla
function obtenerProductoTallaId($producto_id, $talla_id) {
    global $pdo;
    $sql = "SELECT id FROM producto_talla WHERE producto_id = :producto_id AND talla_id = :talla_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['producto_id' => $producto_id, 'talla_id' => $talla_id]);
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    return $resultado ? $resultado['id'] : null;
}

// Crear venta física
function crearVentaFisica($vendedor_id, $total, $metodo_pago) {
    global $pdo;
    $sql = "INSERT INTO ventas_fisicas (vendedor_id, total, metodo_pago, fecha) 
            VALUES (:vendedor_id, :total, :metodo_pago, NOW())";
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute([
        'vendedor_id' => $vendedor_id,
        'total' => $total,
        'metodo_pago' => $metodo_pago
    ])) {
        return $pdo->lastInsertId();
    }
    return false;
}

// Guardar detalle de venta
function guardarDetalleVenta($venta_id, $producto_talla_id, $cantidad, $precio_unitario) {
    global $pdo;
    $sql = "INSERT INTO detalle_venta_fisica (venta_id, producto_talla_id, cantidad, precio_unitario) 
            VALUES (:venta_id, :producto_talla_id, :cantidad, :precio_unitario)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        'venta_id' => $venta_id,
        'producto_talla_id' => $producto_talla_id,
        'cantidad' => $cantidad,
        'precio_unitario' => $precio_unitario
    ]);
}

// Actualizar stock (restar o sumar)
function actualizarStockProducto($producto_id, $talla_id, $cantidad) {
    global $pdo;
    $sql = "UPDATE producto_talla SET stock = stock + :cantidad 
            WHERE producto_id = :producto_id AND talla_id = :talla_id";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        'cantidad' => $cantidad,
        'producto_id' => $producto_id,
        'talla_id' => $talla_id
    ]);
}

// Obtener ventas con detalles
function obtenerVentasConDetalles() {
    global $pdo;
    $sql = "SELECT v.*, u.nombre as vendedor_nombre 
            FROM ventas_fisicas v
            JOIN usuarios u ON v.vendedor_id = u.id
            ORDER BY v.fecha DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Obtener detalles de una venta específica
function obtenerDetallesVenta($venta_id) {
    global $pdo;
    $sql = "SELECT d.*, p.nombre as producto_nombre, t.nombre as talla_nombre
            FROM detalle_venta_fisica d
            JOIN producto_talla pt ON d.producto_talla_id = pt.id
            JOIN productos p ON pt.producto_id = p.id
            JOIN tallas t ON pt.talla_id = t.id
            WHERE d.venta_id = :venta_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['venta_id' => $venta_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ========== FUNCIONES PARA CATEGORÍAS ==========

// Obtener todas las categorías
// ========== FUNCIONES PARA CATEGORÍAS ==========

// Obtener todas las categorías
function obtenerCategoriasBD() {
    global $pdo;
    try {
        $sql = "SELECT * FROM categorias ORDER BY id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error en obtenerCategoriasBD: " . $e->getMessage());
        return [];
    }
}

// Obtener una categoría por ID
function obtenerCategoriaPorId($id) {
    global $pdo;
    try {
        $sql = "SELECT * FROM categorias WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error en obtenerCategoriaPorId: " . $e->getMessage());
        return null;
    }
}

// Obtener una categoría por código
function obtenerCategoriaPorCodigo($codigo) {
    global $pdo;
    try {
        $sql = "SELECT * FROM categorias WHERE codigo = :codigo";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['codigo' => $codigo]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error en obtenerCategoriaPorCodigo: " . $e->getMessage());
        return null;
    }
}

// Contar productos que usan una categoría
function contarProductosPorCategoria($categoria_codigo) {
    global $pdo;
    try {
        $sql = "SELECT COUNT(*) as total FROM productos WHERE codigo LIKE :patron";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['patron' => $categoria_codigo . '-%']);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        return $resultado['total'] ?? 0;
    } catch (PDOException $e) {
        error_log("Error en contarProductosPorCategoria: " . $e->getMessage());
        return 0;
    }
}

// Verificar si un código de categoría ya existe
function existeCategoriaCodigo($codigo, $excluir_id = null) {
    global $pdo;
    try {
        $sql = "SELECT id FROM categorias WHERE codigo = :codigo";
        if ($excluir_id) {
            $sql .= " AND id != :id";
        }
        $stmt = $pdo->prepare($sql);
        $params = ['codigo' => strtoupper($codigo)];
        if ($excluir_id) {
            $params['id'] = $excluir_id;
        }
        $stmt->execute($params);
        return $stmt->fetch() !== false;
    } catch (PDOException $e) {
        error_log("Error en existeCategoriaCodigo: " . $e->getMessage());
        return false;
    }
}

// Crear nueva categoría
function crearCategoria($codigo, $nombre) {
    global $pdo;
    try {
        $sql = "INSERT INTO categorias (codigo, nombre, ultimo_numero, activo) 
                VALUES (:codigo, :nombre, 0, 1)";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            'codigo' => strtoupper(trim($codigo)),
            'nombre' => trim($nombre)
        ]);
    } catch (PDOException $e) {
        error_log("Error en crearCategoria: " . $e->getMessage());
        return false;
    }
}

// Actualizar categoría
function actualizarCategoria($id, $codigo, $nombre, $activo) {
    global $pdo;
    try {
        $sql = "UPDATE categorias SET codigo = :codigo, nombre = :nombre, activo = :activo 
                WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'codigo' => strtoupper(trim($codigo)),
            'nombre' => trim($nombre),
            'activo' => $activo ? 1 : 0
        ]);
    } catch (PDOException $e) {
        error_log("Error en actualizarCategoria: " . $e->getMessage());
        return false;
    }
}

// Eliminar categoría (solo si no tiene productos asociados)
function eliminarCategoria($id) {
    global $pdo;
    try {
        $categoria = obtenerCategoriaPorId($id);
        if (!$categoria) {
            return false;
        }
        
        // Verificar si tiene productos asociados
        $total_productos = contarProductosPorCategoria($categoria['codigo']);
        if ($total_productos > 0) {
            return false; // No se puede eliminar porque tiene productos
        }
        
        $sql = "DELETE FROM categorias WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute(['id' => $id]);
    } catch (PDOException $e) {
        error_log("Error en eliminarCategoria: " . $e->getMessage());
        return false;
    }
}

// Actualizar el último número de una categoría (para sincronización)
function actualizarUltimoNumeroCategoria($categoria_codigo, $nuevo_numero) {
    global $pdo;
    try {
        $sql = "UPDATE categorias SET ultimo_numero = :ultimo_numero WHERE codigo = :codigo";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            'ultimo_numero' => $nuevo_numero,
            'codigo' => $categoria_codigo
        ]);
    } catch (PDOException $e) {
        error_log("Error en actualizarUltimoNumeroCategoria: " . $e->getMessage());
        return false;
    }
}

// Sincronizar todos los últimos números con productos existentes
function sincronizarUltimosNumeros() {
    global $pdo;
    try {
        $categorias = obtenerCategoriasBD();
        foreach ($categorias as $categoria) {
            $sql = "SELECT MAX(CAST(SUBSTRING_INDEX(codigo, '-', -1) AS UNSIGNED)) as max_num
                    FROM productos 
                    WHERE codigo LIKE :patron";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['patron' => $categoria['codigo'] . '-%']);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $max_num = intval($resultado['max_num'] ?? 0);
            
            $sql = "UPDATE categorias SET ultimo_numero = :ultimo_numero WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'ultimo_numero' => $max_num,
                'id' => $categoria['id']
            ]);
        }
        return true;
    } catch (PDOException $e) {
        error_log("Error en sincronizarUltimosNumeros: " . $e->getMessage());
        return false;
    }
}

// Validar si se puede modificar el código de una categoría
function validarCambioCodigoCategoria($id, $nuevo_codigo) {
    $categoria_actual = obtenerCategoriaPorId($id);
    if (!$categoria_actual) {
        return ['error' => 'Categoría no encontrada', 'productos' => 0];
    }
    
    // Si el código no cambia, no hay problema
    if ($categoria_actual['codigo'] === $nuevo_codigo) {
        return ['error' => null, 'productos' => 0];
    }
    
    // Verificar si tiene productos asociados
    $total_productos = contarProductosPorCategoria($categoria_actual['codigo']);
    if ($total_productos > 0) {
        return [
            'error' => "No se puede cambiar el código porque hay {$total_productos} producto(s) asociado(s). Para cambiar el código, primero debes actualizar todos los productos existentes.",
            'productos' => $total_productos
        ];
    }
    
    return ['error' => null, 'productos' => 0];
}

// ========== FUNCIÓN PARA GENERAR CÓDIGOS DE PRODUCTOS ==========

// Generar nuevo código para un producto basado en la categoría
function generarNuevoCodigo($categoria_codigo) {
    global $pdo;
    
    try {
        // Iniciar transacción
        $pdo->beginTransaction();
        
        // Obtener la categoría y bloquearla para actualización
        $sql = "SELECT * FROM categorias WHERE codigo = :codigo FOR UPDATE";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['codigo' => $categoria_codigo]);
        $categoria = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$categoria) {
            $pdo->rollBack();
            return null;
        }
        
        // Incrementar el último número
        $nuevo_numero = $categoria['ultimo_numero'] + 1;
        
        // Actualizar el último número en la BD
        $sql = "UPDATE categorias SET ultimo_numero = :ultimo_numero WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'ultimo_numero' => $nuevo_numero,
            'id' => $categoria['id']
        ]);
        
        // Confirmar transacción
        $pdo->commit();
        
        // Formatear el código (ej: CAM-001, CAM-002)
        return $categoria['codigo'] . '-' . str_pad($nuevo_numero, 3, '0', STR_PAD_LEFT);
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Error en generarNuevoCodigo: " . $e->getMessage());
        return null;
    }
}

// ========== FUNCIONES PARA CAJA (usando PDO) ==========

// Función para obtener ventas del día específico
function obtenerVentasDelDia($fecha) {
    global $pdo;
    try {
        $sql = "SELECT v.*, u.nombre as vendedor_nombre 
                FROM ventas_fisicas v
                JOIN usuarios u ON v.vendedor_id = u.id 
                WHERE DATE(v.fecha) = :fecha 
                ORDER BY v.fecha DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['fecha' => $fecha]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error en obtenerVentasDelDia: " . $e->getMessage());
        return [];
    }
}

// Función para obtener ventas de los últimos 30 días
function obtenerVentasUltimos30Dias() {
    global $pdo;
    try {
        $sql = "SELECT v.*, u.nombre as vendedor_nombre 
                FROM ventas_fisicas v
                JOIN usuarios u ON v.vendedor_id = u.id 
                WHERE v.fecha >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                ORDER BY v.fecha DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error en obtenerVentasUltimos30Dias: " . $e->getMessage());
        return [];
    }
}

// Función para obtener todas las ventas
function obtenerTodasLasVentas() {
    global $pdo;
    try {
        $sql = "SELECT v.*, u.nombre as vendedor_nombre 
                FROM ventas_fisicas v
                JOIN usuarios u ON v.vendedor_id = u.id 
                ORDER BY v.fecha DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error en obtenerTodasLasVentas: " . $e->getMessage());
        return [];
    }
}

// Función para calcular totales de caja
function calcularTotalesCaja($ventas) {
    $totales = [
        'total_general' => 0,
        'total_efectivo' => 0,
        'total_tarjeta' => 0,
        'num_ventas' => count($ventas)
    ];
    
    foreach ($ventas as $venta) {
        $totales['total_general'] += floatval($venta['total']);
        if ($venta['metodo_pago'] == 'efectivo') {
            $totales['total_efectivo'] += floatval($venta['total']);
        } else {
            $totales['total_tarjeta'] += floatval($venta['total']);
        }
    }
    
    return $totales;
}

// Función para verificar si ya se cerró caja en una fecha
function cajaCerradaEnFecha($fecha) {
    global $pdo;
    try {
        $sql = "SELECT id FROM cierres_caja WHERE fecha = :fecha";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['fecha' => $fecha]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log("Error en cajaCerradaEnFecha: " . $e->getMessage());
        return false;
    }
}

// Función para guardar cierre de caja
function guardarCierreCaja($fecha, $usuario_id, $monto_inicial, $monto_final, $total_ventas, $total_facturado, $total_efectivo, $total_tarjeta, $observaciones) {
    global $pdo;
    try {
        $sql = "INSERT INTO cierres_caja (fecha, usuario_id, monto_inicial, monto_final, total_ventas, total_facturado, total_efectivo, total_tarjeta, observaciones, fecha_cierre) 
                VALUES (:fecha, :usuario_id, :monto_inicial, :monto_final, :total_ventas, :total_facturado, :total_efectivo, :total_tarjeta, :observaciones, NOW())";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            'fecha' => $fecha,
            'usuario_id' => $usuario_id,
            'monto_inicial' => $monto_inicial,
            'monto_final' => $monto_final,
            'total_ventas' => $total_ventas,
            'total_facturado' => $total_facturado,
            'total_efectivo' => $total_efectivo,
            'total_tarjeta' => $total_tarjeta,
            'observaciones' => $observaciones
        ]);
    } catch (PDOException $e) {
        error_log("Error en guardarCierreCaja: " . $e->getMessage());
        return false;
    }
}

// Obtener fecha de registro de un usuario
function obtenerFechaRegistroUsuario($id) {
    global $pdo;
    try {
        $sql = "SELECT fecha_registro FROM usuarios WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        return $resultado ? $resultado['fecha_registro'] : date('Y-m-d H:i:s');
    } catch (PDOException $e) {
        error_log("Error en obtenerFechaRegistroUsuario: " . $e->getMessage());
        return date('Y-m-d H:i:s');
    }
}

?>