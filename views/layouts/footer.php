    <!-- Toast Notifications Container (ToastifyPro White Aesthetic) -->
    <div id="toastProContainer" class="toast-pro-container bottom-right no-print" aria-live="polite" aria-atomic="false"></div>

    <!-- Legacy Toast Container (para compatibilidad de librerías de terceros si existieran) -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3 no-print d-none" style="z-index: 1050;">
        <div id="liveToast" class="toast align-items-center text-white bg-primary border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body fs-6" id="toastMessage">Operación realizada exitosamente.</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <!-- Modal Global de Confirmación de Acciones (estética: header rojo, sombra, footer light) -->
    <div class="modal fade" id="modalConfirmarAccion" tabindex="-1" aria-labelledby="modalConfirmarAccionLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold" id="modalConfirmarAccionLabel">
                        <i class="bi bi-trash3 me-1"></i> Confirmar Acción
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div id="modalConfirmarAccionMensaje" class="text-muted mb-0"></div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger fw-bold" id="modalConfirmarAccionBoton">Sí, continuar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle JS Local -->
    <script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    
    <!-- Script Principal de la Aplicación -->
    <script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/../../assets/js/app.js') ?>"></script>
</body>
</html>
