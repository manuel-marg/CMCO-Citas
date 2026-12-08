<?php
/**
 * API REST para el Catálogo de Productos (maní, velas, etc.)
 * Centro Médico Comunitario OscaryAnny (CMCO / ADH)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $search = trim($_GET['q'] ?? '');
    $filtroActivo = $_GET['activo'] ?? 'all'; // '1', '0' o 'all'

    $where = [];
    $params = [];

    if ($filtroActivo === '1') {
        $where[] = 'p.activo = 1';
    } elseif ($filtroActivo === '0') {
        $where[] = 'p.activo = 0';
    }

    if ($search !== '') {
        $where[] = '(p.nombre LIKE :q1 OR p.descripcion LIKE :q2)';
        $params[':q1'] = "%{$search}%";
        $params[':q2'] = "%{$search}%";
    }

    $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $pdo->prepare("
        SELECT
            p.id,
            p.nombre,
            p.descripcion,
            p.precio_usd,
            p.costo_usd,
            p.stock,
            p.stock_minimo,
            p.activo,
            p.created_at,
            p.updated_at,
            COALESCE((
                SELECT SUM(v.cantidad) FROM ventas_productos v
                WHERE v.producto_id = p.id AND v.anulada = 0
            ), 0) AS unidades_vendidas,
            COALESCE((
                SELECT SUM(v.total_usd) FROM ventas_productos v
                WHERE v.producto_id = p.id AND v.anulada = 0
            ), 0) AS total_vendido_usd
        FROM productos p
        {$whereSql}
        ORDER BY p.activo DESC, p.nombre ASC
    ");
    $stmt->execute($params);

    $productos = $stmt->fetchAll();

    $total = (int)$pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();
    $totalActivos = (int)$pdo->query("SELECT COUNT(*) FROM productos WHERE activo = 1")->fetchColumn();
    $stockBajo = (int)$pdo->query("
        SELECT COUNT(*) FROM productos
        WHERE activo = 1 AND stock <= stock_minimo
    ")->fetchColumn();

    sendJsonResponse(true, [
        'productos'       => $productos,
        'total'           => $total,
        'total_activos'   => $totalActivos,
        'stock_bajo'      => $stockBajo,
        'formas_pago'     => FORMAS_PAGO
    ]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $action = trim($input['action'] ?? '');

    // Eliminar o desactivar producto
    if ($action === 'eliminar') {
        $id = (int)($input['id'] ?? 0);

        if ($id <= 0) {
            sendJsonResponse(false, null, 'ID de producto no válido', 400);
        }

        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM ventas_productos WHERE producto_id = :id");
        $checkStmt->execute([':id' => $id]);
        $ventasCount = (int)$checkStmt->fetchColumn();

        if ($ventasCount > 0) {
            // Desactivación lógica para preservar el historial de ventas
            $updStmt = $pdo->prepare("UPDATE productos SET activo = 0 WHERE id = :id");
            $updStmt->execute([':id' => $id]);

            sendJsonResponse(true, [
                'id' => $id,
                'desactivado' => true,
                'total_ventas' => $ventasCount
            ], "El producto tiene {$ventasCount} ventas registradas. Por integridad histórica fue desactivado en lugar de borrado.");
        }

        $delStmt = $pdo->prepare("DELETE FROM productos WHERE id = :id");
        $delStmt->execute([':id' => $id]);

        sendJsonResponse(true, ['id' => $id, 'eliminado' => true], 'Producto eliminado exitosamente del catálogo.');
    }

    // Crear o editar producto
    $id          = isset($input['id']) ? (int)$input['id'] : 0;
    $nombre      = trim($input['nombre'] ?? '');
    $descripcion = trim($input['descripcion'] ?? '') ?: null;
    $precio      = isset($input['precio_usd']) ? (float)$input['precio_usd'] : 0.0;
    $costo       = (isset($input['costo_usd']) && $input['costo_usd'] !== '' && $input['costo_usd'] !== null)
        ? (float)$input['costo_usd']
        : null;
    $stock       = isset($input['stock']) ? (int)$input['stock'] : 0;
    $stockMinimo = isset($input['stock_minimo']) ? (int)$input['stock_minimo'] : 0;
    $activo      = isset($input['activo']) ? (int)((bool)$input['activo']) : 1;

    if ($nombre === '') {
        sendJsonResponse(false, null, 'El nombre del producto es obligatorio', 400);
    }

    if (mb_strlen($nombre) > 120) {
        sendJsonResponse(false, null, 'El nombre del producto no puede superar los 120 caracteres', 400);
    }

    if ($precio < 0) {
        sendJsonResponse(false, null, 'El precio del producto no puede ser negativo', 400);
    }

    if ($costo !== null && $costo < 0) {
        sendJsonResponse(false, null, 'El costo del producto no puede ser negativo', 400);
    }

    if ($stock < 0) {
        sendJsonResponse(false, null, 'El stock no puede ser negativo', 400);
    }

    if ($stockMinimo < 0) {
        $stockMinimo = 0;
    }

    // Unicidad de nombre (excepto el mismo registro en edición)
    $checkSql = "SELECT id FROM productos WHERE nombre = :nombre" . ($id > 0 ? " AND id != :id" : "");
    $checkParams = [':nombre' => $nombre];
    if ($id > 0) {
        $checkParams[':id'] = $id;
    }

    $stmtCheck = $pdo->prepare($checkSql);
    $stmtCheck->execute($checkParams);
    if ($stmtCheck->fetch()) {
        sendJsonResponse(false, null, "Ya existe un producto registrado con el nombre '{$nombre}'", 400);
    }

    if ($id > 0) {
        $stmt = $pdo->prepare("
            UPDATE productos
            SET nombre = :nombre,
                descripcion = :descripcion,
                precio_usd = :precio,
                costo_usd = :costo,
                stock = :stock,
                stock_minimo = :stock_minimo,
                activo = :activo
            WHERE id = :id
        ");
        $stmt->execute([
            ':nombre'       => $nombre,
            ':descripcion'  => $descripcion,
            ':precio'       => $precio,
            ':costo'        => $costo,
            ':stock'        => $stock,
            ':stock_minimo' => $stockMinimo,
            ':activo'       => $activo,
            ':id'           => $id
        ]);

        sendJsonResponse(true, ['id' => $id, 'nombre' => $nombre], 'Producto actualizado exitosamente');
    }

    $stmt = $pdo->prepare("
        INSERT INTO productos (nombre, descripcion, precio_usd, costo_usd, stock, stock_minimo, activo)
        VALUES (:nombre, :descripcion, :precio, :costo, :stock, :stock_minimo, :activo)
    ");
    $stmt->execute([
        ':nombre'       => $nombre,
        ':descripcion'  => $descripcion,
        ':precio'       => $precio,
        ':costo'        => $costo,
        ':stock'        => $stock,
        ':stock_minimo' => $stockMinimo,
        ':activo'       => $activo
    ]);

    $newId = (int)$pdo->lastInsertId();
    sendJsonResponse(true, ['id' => $newId, 'nombre' => $nombre], 'Producto registrado exitosamente', 201);
}

sendJsonResponse(false, null, 'Método no permitido', 405);
