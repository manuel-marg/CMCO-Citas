-- Purga definitiva de ventas anuladas en el módulo de Productos.
-- Los pagos asociados se borran automáticamente por la FOREIGN KEY ON DELETE CASCADE de pagos_ventas.

DELETE FROM ventas_productos WHERE anulada = 1;
