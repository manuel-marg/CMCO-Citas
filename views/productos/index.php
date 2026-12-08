<!-- SECCIÓN: PRODUCTOS Y VENTAS -->
<section id="section-productos" class="py-3 d-none">
    <div class="container-fluid px-4">

        <!-- Encabezado exclusivo para impresión -->
        <div class="d-none d-print-block mb-3 print-header-productos">
            <div class="d-flex align-items-center justify-content-between border-bottom pb-2">
                <div class="d-flex align-items-center gap-3">
                    <img src="assets/img/logo.png" alt="CMCO" style="height: 38px;">
                    <div>
                        <h3 class="h4 fw-bold text-dark mb-0" id="print_prod_titulo">Ventas de Productos</h3>
                        <small class="text-muted">Centro Médico Comunitario OscaryAnny (CMCO / ADH)</small>
                    </div>
                </div>
                <div class="text-end text-muted small">
                    <span id="print_prod_fecha"></span>
                </div>
            </div>
        </div>

        <!-- Submódulos: Ventas e Inventario -->
        <ul class="nav nav-pills gap-2 mb-3 no-print" id="productos_subtabs">
            <li class="nav-item">
                <button type="button" class="nav-link active fw-bold" id="prod_subtab_ventas" onclick="mostrarProductosVista('ventas')">
                    <i class="bi bi-cart3 me-1"></i> Ventas
                </button>
            </li>
            <li class="nav-item">
                <button type="button" class="nav-link fw-bold" id="prod_subtab_inventario" onclick="mostrarProductosVista('inventario')">
                    <i class="bi bi-box-seam me-1"></i> Inventario
                </button>
            </li>
        </ul>

        <!-- Submódulo: Ventas -->
        <div id="productos_pane_ventas">
            <!-- Barra de Control de Ventas -->
            <div class="agenda-bar mb-3 no-print">
                <div class="row g-3 align-items-center">
                    <div class="col-xl-5 col-lg-5 col-md-12">
                        <h4 class="fw-bold mb-1 text-primary">
                            <i class="bi bi-cart3 me-1"></i> Ventas de Productos
                        </h4>
                        <p class="small text-muted mb-0">
                            Registre ventas con pago simple o mixto y consulte el historial del período.
                        </p>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-6 d-flex align-items-center gap-2">
                        <label class="form-label mb-0 fw-bold small text-muted">Fecha ventas:</label>
                        <input type="date" class="form-control fw-bold border-primary" id="prod_fecha_ventas" onchange="onCambiarFechaVentas(this.value)">
                        <button class="btn btn-primary" onclick="cargarProductos()" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Recargar productos y ventas">
                            <i class="bi bi-arrow-repeat"></i>
                        </button>
                    </div>
                    <div class="col-xl-3 col-lg-3 col-md-6 text-md-end d-flex align-items-center justify-content-md-end gap-2">
                        <button type="button" class="btn btn-outline-primary shadow-sm" onclick="toggleFiltroPeriodoVentas()" title="Mostrar u ocultar filtros de período">
                            <i class="bi bi-funnel"></i> Filtro
                        </button>
                        <button class="btn btn-success fw-bold shadow-sm" onclick="abrirModalVentaProducto()">
                            <i class="bi bi-cart-plus me-1"></i> + Registrar Venta
                        </button>
                    </div>
                </div>
            </div>

            <!-- Controles de Período de Ventas (Día / Semana / Mes) -->
            <div class="agenda-bar mb-3 d-none" id="divControlesPeriodoVentas">
                <div class="row g-3 align-items-center">
                    <!-- Selector de Tipo de Vista (Día / Semana / Mes) -->
                    <div class="col-xl-4 col-lg-5 col-md-12">
                        <div class="btn-group w-100 shadow-sm" role="group" aria-label="Selector de Vista de Ventas">
                            <button type="button" class="btn btn-outline-primary active fw-bold" id="prod_btn_vista_dia" onclick="seleccionarPeriodoVentas('dia')">
                                <i class="bi bi-view-list me-1"></i> Día
                            </button>
                            <button type="button" class="btn btn-outline-primary fw-bold" id="prod_btn_vista_semana" onclick="seleccionarPeriodoVentas('semana')">
                                <i class="bi bi-calendar-week me-1"></i> Semana
                            </button>
                            <button type="button" class="btn btn-outline-primary fw-bold" id="prod_btn_vista_mes" onclick="seleccionarPeriodoVentas('mes')">
                                <i class="bi bi-calendar3 me-1"></i> Mes
                            </button>
                        </div>
                    </div>

                    <!-- Controles de Navegación Temporal -->
                    <div class="col-xl-8 col-lg-7 col-md-12 d-flex align-items-center gap-2">
                        <button class="btn btn-outline-primary" onclick="cambiarPeriodoVentas(-1)" title="Período Anterior">
                            <i class="bi bi-chevron-left"></i>
                        </button>

                        <div id="wrapper_nav_semana_ventas" class="flex-grow-1 d-none text-center">
                            <div class="badge bg-light text-primary border border-primary px-3 py-2 fs-6 w-100 text-truncate" id="prod_label_periodo_semana">
                                Cargando semana...
                            </div>
                        </div>

                        <div id="wrapper_nav_mes_ventas" class="flex-grow-1 d-none">
                            <input type="month" class="form-control fw-bold text-center border-primary" id="prod_mes_selector" onchange="onCambiarMesVentas(this.value)">
                        </div>

                        <button class="btn btn-outline-primary" onclick="cambiarPeriodoVentas(1)" title="Período Siguiente">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                        <button class="btn btn-primary fw-bold" onclick="seleccionarPeriodoVentas('dia')" title="Ir al día de hoy">Hoy</button>
                    </div>
                </div>
            </div>

            <!-- Ventas del día seleccionado -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-dark small">
                        <i class="bi bi-receipt text-primary me-1"></i> Ventas Registradas
                    </span>
                    <span class="badge bg-primary" id="prod_badge_total_ventas">$0.00</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped align-middle mb-0 text-center" id="tabla_ventas_productos">
                            <thead class="table-dark">
                                <tr>
                                    <th>Fecha</th>
                                    <th class="text-start ps-3">Producto</th>
                                    <th>Cant.</th>
                                    <th>P. Unit. ($)</th>
                                    <th>Total ($)</th>
                                    <th>Total (Bs.)</th>
                                    <th>Forma de Pago</th>
                                    <th class="no-print">Acción</th>
                                </tr>
                            </thead>
                            <tbody id="tbody_ventas_productos">
                                <tr><td colspan="8" class="py-4 text-muted">Cargando ventas...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white py-1 px-3 text-muted small" style="font-size: 0.72rem;">
                    <i class="bi bi-info-circle me-1"></i> Las ventas anuladas se muestran en gris, no suman a los totales y devuelven las unidades al inventario.
                </div>
            </div>
        </div>

        <!-- Submódulo: Inventario -->
        <div id="productos_pane_inventario" class="d-none">
            <!-- Barra de Control de Inventario -->
            <div class="agenda-bar mb-3 no-print">
                <div class="row g-3 align-items-center">
                    <div class="col-xl-8 col-lg-8 col-md-12">
                        <h4 class="fw-bold mb-1 text-primary">
                            <i class="bi bi-box-seam me-1"></i> Inventario de Productos
                        </h4>
                        <p class="small text-muted mb-0">
                            Gestione el catálogo, precios, costos y existencias del centro.
                        </p>
                    </div>
                    <div class="col-xl-4 col-lg-4 col-md-12 text-md-end">
                        <button class="btn btn-primary fw-bold shadow-sm" onclick="abrirModalNuevoProducto()">
                            <i class="bi bi-plus-square me-1"></i> + Nuevo Producto
                        </button>
                    </div>
                </div>
            </div>

            <!-- Catálogo de productos -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="fw-bold text-dark small">
                        <i class="bi bi-box-seam text-primary me-1"></i> Catálogo e Inventario
                    </span>
                    <div class="input-group input-group-sm" style="max-width: 320px;">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" class="form-control" id="prod_search_input" placeholder="Buscar producto..." oninput="filtrarCatalogoProductos(this.value)">
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped align-middle mb-0 text-center" id="tabla_productos_catalogo">
                            <thead class="table-dark">
                                <tr>
                                    <th class="text-start ps-3">Producto</th>
                                    <th>Descripción</th>
                                    <th>Precio ($)</th>
                                    <th>Costo ($)</th>
                                    <th>Margen ($)</th>
                                    <th>Stock</th>
                                    <th>Estado</th>
                                    <th class="no-print">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tbody_productos_catalogo">
                                <tr><td colspan="8" class="py-4 text-muted">Cargando catálogo de productos...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- Modal Registrar / Editar Producto -->
<div class="modal fade" id="modalGuardarProducto" tabindex="-1" aria-labelledby="modalGuardarProductoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-2 px-3">
                <h6 class="modal-title fw-bold" id="modalGuardarProductoLabel">
                    <i class="bi bi-box-seam me-1"></i> Registrar Producto
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="form_guardar_producto" onsubmit="guardarProducto(event)">
                <div class="modal-body p-3">
                    <input type="hidden" id="prod_form_id" value="0">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-bold small mb-1">Nombre del Producto <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="prod_nombre" maxlength="120" required placeholder="Ej: Maní tostado, Velas artesanales...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small mb-1">Estado</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="prod_activo" checked>
                                <label class="form-check-label small fw-semibold" for="prod_activo">Producto activo</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold small mb-1">Descripción</label>
                            <input type="text" class="form-control" id="prod_descripcion" maxlength="255" placeholder="Detalle breve del producto (opcional)">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small mb-1">Precio de Venta ($) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control fw-bold text-success" id="prod_precio" value="0.00" required oninput="actualizarMargenProducto()">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small mb-1">Costo ($)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="prod_costo" placeholder="Opcional" oninput="actualizarMargenProducto()">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small mb-1">Margen estimado</label>
                            <input type="text" class="form-control bg-light fw-bold text-end" id="prod_margen_display" readonly value="$0.00">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small mb-1">Stock Actual <span class="text-danger">*</span></label>
                            <input type="number" step="1" min="0" class="form-control fw-bold" id="prod_stock" value="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small mb-1">Stock Mínimo (alerta)</label>
                            <input type="number" step="1" min="0" class="form-control" id="prod_stock_minimo" value="0">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold">
                        <i class="bi bi-check-circle me-1"></i> Guardar Producto
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Registrar Venta de Producto -->
<div class="modal fade" id="modalVentaProducto" tabindex="-1" aria-labelledby="modalVentaProductoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white py-2 px-3">
                <h6 class="modal-title fw-bold" id="modalVentaProductoLabel">
                    <i class="bi bi-cart-plus me-1"></i> Registrar Venta de Producto
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="form_venta_producto" onsubmit="guardarVentaProducto(event)">
                <div class="modal-body p-3">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label fw-bold small mb-1">Producto <span class="text-danger">*</span></label>
                            <select class="form-select" id="venta_producto_id" required onchange="alCambiarProductoVenta()">
                                <option value="">Seleccione un producto...</option>
                            </select>
                            <div class="form-text small" id="venta_stock_info">Stock disponible: -</div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold small mb-1">Cantidad <span class="text-danger">*</span></label>
                            <input type="number" step="1" min="1" class="form-control fw-bold" id="venta_cantidad" value="1" required oninput="recalcularVentaProducto()">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold small mb-1">Fecha <span class="text-danger">*</span></label>
                            <input type="date" class="form-control fw-bold" id="venta_fecha" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small mb-1">Precio Unitario ($) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control fw-bold" id="venta_precio_unitario" required oninput="recalcularVentaProducto()">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small mb-1">Total de la Venta</label>
                            <input type="text" class="form-control bg-light fw-bold text-end fs-6 text-success" id="venta_total_display" readonly value="$0.00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small mb-1">Tasa BCV (Bs/$) <span class="text-danger">*</span></label>
                            <input type="number" step="0.0001" min="0.0001" class="form-control fw-bold" id="venta_tasa_bcv" required oninput="recalcularVentaProducto()">
                        </div>
                    </div>

                    <hr class="my-3">

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-dark mb-0"><i class="bi bi-wallet2 text-success me-1"></i> Formas de Pago</h6>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="venta_check_pago_mixto" onchange="togglePagoMixtoVenta()">
                            <label class="form-check-label fw-bold small text-primary" for="venta_check_pago_mixto">Pago Mixto / Dividido</label>
                        </div>
                    </div>

                    <div class="row g-3 p-3 mb-2 bg-white rounded-3 border">
                        <div class="col-md-5">
                            <label class="form-label small text-muted mb-1">Forma de Pago 1 <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" id="venta_forma_1" required>
                                <option value="">Seleccione...</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted mb-1">Monto ($ USD) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm fw-bold" id="venta_monto_1" value="0.00" required oninput="recalcularVentaProducto()">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small text-muted mb-1">Equivalente en Bs</label>
                            <input type="text" class="form-control form-control-sm bg-light fw-bold text-end" id="venta_monto_bs_1" readonly>
                        </div>
                        <div class="col-12">
                            <input type="text" class="form-control form-control-sm" id="venta_referencia_1" maxlength="100" placeholder="Referencia / N° Lote / Teléfono (opcional)">
                        </div>
                    </div>

                    <div id="venta_container_pago_2" class="row g-3 p-3 mb-2 bg-white rounded-3 border border-primary d-none">
                        <div class="col-md-5">
                            <label class="form-label small text-muted mb-1">Forma de Pago 2</label>
                            <select class="form-select form-select-sm" id="venta_forma_2">
                                <option value="">Seleccione...</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted mb-1">Monto ($ USD)</label>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm fw-bold" id="venta_monto_2" value="0.00" oninput="recalcularVentaProducto()">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small text-muted mb-1">Equivalente en Bs</label>
                            <input type="text" class="form-control form-control-sm bg-light fw-bold text-end" id="venta_monto_bs_2" readonly>
                        </div>
                        <div class="col-12">
                            <input type="text" class="form-control form-control-sm" id="venta_referencia_2" maxlength="100" placeholder="Referencia / N° Lote / Teléfono (opcional)">
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-12">
                            <label class="form-label small text-muted mb-1">Nota</label>
                            <input type="text" class="form-control form-control-sm" id="venta_nota" maxlength="255" placeholder="Observación opcional de la venta">
                        </div>
                    </div>

                    <div class="alert alert-info py-2 px-3 mt-3 mb-0 small d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-cash-coin me-1"></i> Total a cobrar:</span>
                        <strong class="fs-6" id="venta_total_cobrar_display">$0.00 / Bs. 0,00</strong>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold">
                        <i class="bi bi-check-circle me-1"></i> Confirmar Venta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
