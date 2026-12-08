<?php
/**
 * API REST para el Registro de Ventas de Productos
 * Centro Médico Comunitario OscaryAnny (CMCO / ADH)
 *
 * - GET:   lista ventas por fecha o rango, con totales.
 * - POST:  registra una venta (descuenta stock) o anula una venta (devuelve stock).
 * - PATCH: anula una venta indicando motivo.
 * - DELETE: elimina definitivamente una venta (borrado de registro + pagos, ajuste de stock si estaba activa).
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];

// -------------------------------------------------------------------------
// GET: Consulta de ventas
// -------------------------------------------------------------------------
if ($method === 'GET') {
    $fecha = trim($_GET['fecha'] ?? '');
    $desde = trim($_GET['desde'] ?? '');
    $hasta = trim($_GET['hasta'] ?? '');

    $hoy = date('Y-m-d');

    if ($desde === '' && $hasta === '') {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            $fecha = $hoy;
        }
        $desde = $fecha;
        $hasta = $fecha;
    } else {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
            $desde = $hoy;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
            $hasta = $desde;
        }
        if ($desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }
    }

    $stmt = $pdo->prepare("
        SELECT
            v.id,
            v.producto_id,
            v.producto_nombre,
            v.cantidad,
            v.precio_unitario_usd,
            v.total_usd,
            v.fecha,
            v.tasa_bcv_aplicada,
            v.anulada,
            v.motivo_anulacion,
            v.nota,
            v.created_at,
            COALESCE(SUM(pv.monto_bs), 0) AS total_bs,
            GROUP_CONCAT(pv.forma_pago ORDER BY pv.numero_pago ASC SEPARATOR ' + ') AS formas_pago,
            GROUP_CONCAT(pv.referencia ORDER BY pv.numero_pago ASC SEPARATOR ' | ') AS referencias,
            MAX(pv.numero_pago) AS total_formas
        FROM ventas_productos v
        LEFT JOIN pagos_ventas pv ON pv.venta_id = v.id
        WHERE v.fecha BETWEEN :fini AND :ffin
        GROUP BY
            v.id, v.producto_id, v.producto_nombre, v.cantidad, v.precio_unitario_usd,
            v.total_usd, v.fecha, v.tasa_bcv_aplicada, v.anulada, v.motivo_anulacion,
            v.nota, v.created_at
        ORDER BY v.fecha DESC, v.id DESC
    ");
    $stmt->execute([':fini' => $desde, ':ffin' => $hasta]);
    $ventas = $stmt->fetchAll();

    $totales = [
        'cantidad_ventas' => 0,
        'unidades'        => 0,
        'total_usd'       => 0.0,
        'total_bs'        => 0.0,
        'anuladas'        => 0
    ];

    foreach ($ventas as $v) {
        if ((int)$v['anulada'] === 1) {
            $totales['anuladas']++;
            continue;
        }
        $totales['cantidad_ventas']++;
        $totales['unidades']  += (int)$v['cantidad'];
        $totales['total_usd'] += (float)$v['total_usd'];
        $totales['total_bs']  += (float)$v['total_bs'];
    }

    $totales['total_usd'] = round($totales['total_usd'], 2);
    $totales['total_bs']  = round($totales['total_bs'], 2);

    sendJsonResponse(true, [
        'ventas'      => $ventas,
        'totales'     => $totales,
        'desde'       => $desde,
        'hasta'       => $hasta,
        'formas_pago' => FORMAS_PAGO
    ]);
}

// -------------------------------------------------------------------------
// POST / PATCH: Registrar o anular venta
// -------------------------------------------------------------------------
if ($method === 'POST' || $method === 'PATCH' || $method === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $action = trim($input['action'] ?? '');

    // Eliminación definitiva de una venta (borrado del registro + pagos, con ajuste de stock si estaba activa)
    if ($action === 'eliminar') {
        $ventaId = (int)($input['id'] ?? ($_GET['id'] ?? 0));

        if ($ventaId <= 0) {
            sendJsonResponse(false, null, 'ID de venta no válido', 400);
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM ventas_productos WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $ventaId]);
            $venta = $stmt->fetch();

            if (!$venta) {
                $pdo->rollBack();
                sendJsonResponse(false, null, 'La venta indicada no existe', 404);
            }

            if ((int)$venta['anulada'] === 0) {
                if (!empty($venta['producto_id'])) {
                    $upStock = $pdo->prepare("UPDATE productos SET stock = stock + :cantidad WHERE id = :pid");
                    $upStock->execute([':cantidad' => (int)$venta['cantidad'], ':pid' => (int)$venta['producto_id']]);
                }
            }

            $delPagos = $pdo->prepare("DELETE FROM pagos_ventas WHERE venta_id = :vid");
            $delPagos->execute([':vid' => $ventaId]);

            $delVenta = $pdo->prepare("DELETE FROM ventas_productos WHERE id = :id");
            $delVenta->execute([':id' => $ventaId]);

            $pdo->commit();

            sendJsonResponse(true, ['id' => $ventaId], 'Venta eliminada definitivamente del registro', 200);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            sendJsonResponse(false, null, 'Error al eliminar la venta: ' . $e->getMessage(), 500);
        }
    }

    // Anulación de venta
    if ($method === 'PATCH' || $method === 'DELETE' || $action === 'anular') {
        $ventaId = (int)($input['id'] ?? ($_GET['id'] ?? 0));
        $motivo = trim($input['motivo'] ?? '') ?: null;

        if ($ventaId <= 0) {
            sendJsonResponse(false, null, 'ID de venta no válido', 400);
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM ventas_productos WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $ventaId]);
            $venta = $stmt->fetch();

            if (!$venta) {
                $pdo->rollBack();
                sendJsonResponse(false, null, 'La venta indicada no existe', 404);
            }

            if ((int)$venta['anulada'] === 1) {
                $pdo->rollBack();
                sendJsonResponse(false, null, 'La venta ya se encuentra anulada', 400);
            }

            $upVenta = $pdo->prepare("
                UPDATE ventas_productos
                SET anulada = 1, motivo_anulacion = :motivo
                WHERE id = :id
            ");
            $upVenta->execute([':motivo' => $motivo, ':id' => $ventaId]);

            $stockRestante = null;
            if (!empty($venta['producto_id'])) {
                $upStock = $pdo->prepare("
                    UPDATE productos
                    SET stock = stock + :cantidad
                    WHERE id = :pid
                ");
                $upStock->execute([
                    ':cantidad' => (int)$venta['cantidad'],
                    ':pid' => (int)$venta['producto_id']
                ]);

                $stStock = $pdo->prepare("SELECT stock FROM productos WHERE id = :pid");
                $stStock->execute([':pid' => (int)$venta['producto_id']]);
                $stockRestante = (int)$stStock->fetchColumn();
            }

            $pdo->commit();

            sendJsonResponse(true, [
                'id' => $ventaId,
                'stock_restante' => $stockRestante
            ], 'Venta anulada y stock restituido correctamente');
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            sendJsonResponse(false, null, 'Error al anular la venta: ' . $e->getMessage(), 500);
        }
    }

    // Registro de venta
    $productoId = (int)($input['producto_id'] ?? 0);
    $cantidad = (int)($input['cantidad'] ?? 0);
    $fecha = trim($input['fecha'] ?? '');
    $tasaBcv = isset($input['tasa_bcv']) ? (float)$input['tasa_bcv'] : 0.0;
    $precioInput = (isset($input['precio_unitario_usd']) && $input['precio_unitario_usd'] !== '')
        ? (float)$input['precio_unitario_usd']
        : null;
    $nota = trim($input['nota'] ?? '') ?: null;

    $forma1 = trim($input['forma_1'] ?? '');
    $monto1 = (float)($input['monto_1'] ?? 0.0);
    $ref1 = trim($input['referencia_1'] ?? '') ?: null;
    $forma2 = trim($input['forma_2'] ?? '');
    $monto2 = (float)($input['monto_2'] ?? 0.0);
    $ref2 = trim($input['referencia_2'] ?? '') ?: null;

    if ($productoId <= 0) {
        sendJsonResponse(false, null, 'Debe seleccionar un producto válido', 400);
    }

    if ($cantidad <= 0) {
        sendJsonResponse(false, null, 'La cantidad debe ser mayor a cero', 400);
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        $fecha = date('Y-m-d');
    }

    if ($tasaBcv <= 0) {
        sendJsonResponse(false, null, 'La tasa BCV debe ser mayor a cero', 400);
    }

    if ($forma1 === '' || $monto1 <= 0) {
        sendJsonResponse(false, null, 'Debe indicar la primera forma de pago y su monto', 400);
    }

    if ($forma2 !== '' && $monto2 <= 0) {
        sendJsonResponse(false, null, 'La segunda forma de pago requiere un monto mayor a cero', 400);
    }

    $pdo->beginTransaction();
    try {
        $stmtProd = $pdo->prepare("SELECT * FROM productos WHERE id = :id FOR UPDATE");
        $stmtProd->execute([':id' => $productoId]);
        $producto = $stmtProd->fetch();

        if (!$producto) {
            $pdo->rollBack();
            sendJsonResponse(false, null, 'El producto indicado no existe', 404);
        }

        if ((int)$producto['activo'] !== 1) {
            $pdo->rollBack();
            sendJsonResponse(false, null, "El producto '{$producto['nombre']}' está desactivado y no puede venderse", 400);
        }

        $stockActual = (int)$producto['stock'];
        if ($stockActual < $cantidad) {
            $pdo->rollBack();
            sendJsonResponse(false, null, "Stock insuficiente de '{$producto['nombre']}'. Disponible: {$stockActual}, solicitado: {$cantidad}", 400);
        }

        $precio = $precioInput !== null ? $precioInput : (float)$producto['precio_usd'];
        if ($precio < 0) {
            $pdo->rollBack();
            sendJsonResponse(false, null, 'El precio unitario no puede ser negativo', 400);
        }

        $total = round($precio * $cantidad, 2);

        $sumaPagos = round($monto1 + ($forma2 !== '' ? $monto2 : 0.0), 2);
        if (abs($sumaPagos - $total) > 0.01) {
            $pdo->rollBack();
            sendJsonResponse(false, null, 'Los montos de pago ($' . number_format($sumaPagos, 2) . ') no coinciden con el total de la venta ($' . number_format($total, 2) . ')', 400);
        }

        $insVenta = $pdo->prepare("
            INSERT INTO ventas_productos
                (producto_id, producto_nombre, cantidad, precio_unitario_usd, total_usd, fecha, tasa_bcv_aplicada, nota)
            VALUES
                (:producto_id, :producto_nombre, :cantidad, :precio, :total, :fecha, :tasa, :nota)
        ");
        $insVenta->execute([
            ':producto_id'     => $productoId,
            ':producto_nombre' => $producto['nombre'],
            ':cantidad'        => $cantidad,
            ':precio'          => $precio,
            ':total'           => $total,
            ':fecha'           => $fecha,
            ':tasa'            => $tasaBcv,
            ':nota'            => $nota
        ]);
        $ventaId = (int)$pdo->lastInsertId();

        $insPago = $pdo->prepare("
            INSERT INTO pagos_ventas
                (venta_id, numero_pago, forma_pago, monto_usd, monto_bs, tasa_cambio, referencia)
            VALUES
                (:venta_id, :num, :forma, :musd, :mbs, :tasa, :ref)
        ");

        $insPago->execute([
            ':venta_id' => $ventaId,
            ':num'      => 1,
            ':forma'    => $forma1,
            ':musd'     => $monto1,
            ':mbs'      => round($monto1 * $tasaBcv, 2),
            ':tasa'     => $tasaBcv,
            ':ref'      => $ref1
        ]);

        if ($forma2 !== '' && $monto2 > 0) {
            $insPago->execute([
                ':venta_id' => $ventaId,
                ':num'      => 2,
                ':forma'    => $forma2,
                ':musd'     => $monto2,
                ':mbs'      => round($monto2 * $tasaBcv, 2),
                ':tasa'     => $tasaBcv,
                ':ref'      => $ref2
            ]);
        }

        $upStock = $pdo->prepare("UPDATE productos SET stock = stock - :cantidad WHERE id = :id");
        $upStock->execute([':cantidad' => $cantidad, ':id' => $productoId]);

        $stStock = $pdo->prepare("SELECT stock FROM productos WHERE id = :id");
        $stStock->execute([':id' => $productoId]);
        $stockRestante = (int)$stStock->fetchColumn();

        $pdo->commit();

        sendJsonResponse(true, [
            'id' => $ventaId,
            'total_usd' => $total,
            'total_bs' => round($total * $tasaBcv, 2),
            'stock_restante' => $stockRestante
        ], 'Venta registrada exitosamente', 201);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        sendJsonResponse(false, null, 'Error al registrar la venta: ' . $e->getMessage(), 500);
    }
}

sendJsonResponse(false, null, 'Método no permitido', 405);
