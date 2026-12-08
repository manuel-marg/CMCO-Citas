# MEMORY.md - Memoria Evolutiva y Reglas del Dominio

Este documento almacena el conocimiento acumulado sobre el funcionamiento del centro médico, el análisis forense realizado sobre la hoja de cálculo de Excel original, las decisiones técnicas tomadas y las lecciones aprendidas para garantizar la continuidad del proyecto.

---

## 1. Contexto del Negocio: Centro Médico Comunitario OscaryAnny (CMCO / ADH)
* **Entidad:** Centro Médico Comunitario OscaryAnny, adscrito a ADH.
* **Flujo Operativo Original:** Durante un año completo, el centro utilizó un libro de cálculo Excel de gran escala (`Centro Médico Comunitario OscaryAnny - CONTROL DE CITAS Sistema.xlsx`) con hojas mensuales (`Septiembre`, `Octubre`, `Noviembre`) y una hoja central `Base de Datos`.
* **Capacidad Instalada:**
  * **3 Consultorios en simultáneo:** Consultorio N° 1, Consultorio N° 2, Consultorio N° 3.
  * **Jornada de atención:** 13 bloques horarios de 1 hora cada uno, de **08:00 a 20:00** (8:00 AM a 8:00 PM).
  * **Capacidad máxima teórica diaria:** 39 citas por día (13 citas × 3 consultorios).

---

## 2. Catálogo de Estados y Semáforo de Citas
El personal de recepción y caja está acostumbrado a una nomenclatura de estados basada en emojis/íconos visuales:
1. 📌 **Agendada:** Cita reservada para el paciente en el horario respectivo.
2. 📞 **Sin confirmar:** La recepcionista aún no ha podido contactar al paciente.
3. ✔️ **Confirmado:** Paciente confirmó asistencia a la cita.
4. ✅ **Atendido:** El médico atendió al paciente en el consultorio (antes denominado Completado).
5. 🚫 **No asistió:** El paciente faltó al turno.
6. 💲 **Pagado:** El paciente canceló en recepción pero la factura formal está en proceso.
7. 📦 **Facturado:** Cita formalmente facturada y asentada en el libro de ingresos.

> **Regla de Conteo:** Las citas que se consideran formalmente efectivas para honorarios médicos son aquellas en estado **💲 (Pagado)** y **📦 (Facturado)** (y en estadísticas de asistencia se incluye **✅ Atendido / Completado**).

---

## 3. Modelo Matemático de Liquidación de Honorarios Médicos

El análisis de las fórmulas de las columnas `AE` a `AL` del Excel original reveló la **lógica financiera exacta de reparto**:

### Esquema General
* **Precio Base:** Fijado en **Dólares Americanos ($ USD)**.
* **Reparto Estándar:** **50% para el Centro Médico (ADH)** y **50% para el Médico Especialista**.

### Reglas Específicas por Tipo de Consulta (`Tipo`):
1. **Particular (Estándar):**
   * Paciente paga: **100%** del precio.
   * Cobrado: 100%.
   * Reparto: **50% ADH** / **50% Médico**.
2. **Empleado (Beneficio de Empleado del Mes):**
   * Paciente paga: **$0** (Exoneración al 100% de la consulta base).
   * Centro Médico (ADH): Exonera su cuota (**$0** para ADH).
   * Médico: **Recibe su 50% de honorario**, el cual es asumido y pagado directamente por el Centro Médico como beneficio laboral.
   * **Procedimientos Adicionales (Rayos X, Férulas):** Si el empleado requiere insumos o estudios extras, se cobran en el modal de cobro:
     - El empleado paga el 100% del adicional en caja.
     - Si hay costo de laboratorio o proveedor externo, se descuenta íntegramente para liquidar a terceros.
     - El neto restante se reparte en partes iguales (50% Médico / 50% Centro Médico ADH).
3. **Participante ADH:**
   * Paciente paga: **$0**.
   * Centro Médico (ADH): Recibe **$0**.
   * Médico: **Recibe su 50% de honorario**, financiado por ADH.
4. **Familiar (Familiar Directo - 50% Descuento):**
   * Paciente paga: **50%** del precio de la consulta.
   * Centro Médico (ADH): Exonera su ganancia (**$0** para ADH).
   * Médico: **Recibe el 100% de lo cobrado** (que equivale a su 50% habitual).
5. **Exonerado ADH:**
   * El Centro Médico exonera su margen (**$0** para ADH).
   * El paciente abona el 50% destinado al Médico (**50% Médico**).
6. **Exonerado Doctor:**
   * El Médico decide no cobrar sus honorarios (**$0** para el Médico).
   * El paciente abona el 50% que ingresa al Centro Médico (**50% ADH**).

### Procedimientos e Insumos Adicionales (Rayos X, Férulas, Laboratorio, Citología):
* **Campos en base de datos (`citas`):** `adicional_concepto` (VARCHAR), `adicional_monto` (DECIMAL), `costo_laboratorio` (DECIMAL), `adicional_reparto` (VARCHAR: `'compartido'` o `'centro'`).
* **Monto Cobrado:** $\text{Base Cobrada} + \text{adicional\_monto}$.
* **Deducción de Laboratorio:** `costo_laboratorio` se reserva para pago directo a proveedores externos (sin comisión institucional ni médica).
* **Neto Excedente a Repartir:** $\text{Neto} = \max(0, \text{adicional\_monto} - \text{costo\_laboratorio})$.
* **Reglas de Reparto según Especialidad / Procedimiento:**
  1. **Procedimientos Habituales (Odontología, Traumatología, Otorrinolaringología, Férulas, Rayos X, etc. - `adicional_reparto = 'compartido'`):**
     - $\text{Médico} = \text{Neto} \times (\% \text{Honorario} / 100)$ (por defecto 50%).
     - $\text{ADH} = \text{Neto} \times ((100 - \% \text{Honorario}) / 100)$ (por defecto 50%).
  2. **Caso Especial Citología en Ginecología (`adicional_reparto = 'centro'`):**
     - Ejemplo: Cobro $10.00, Laboratorio $8.00 $\rightarrow$ Neto $2.00.
     - **$\text{ADH} = 100\%$ del Neto** ($2.00 para el centro).
     - **$\text{Médico} = \$0.00$** (el especialista no recibe porcentaje del estudio de citología).
     - La consulta médica base de ginecología (ej: $50.00) se reparte de forma normal (50% Médico = $25.00, 50% ADH = $25.00). Total cita: $60.00 (Lab $8, ADH $27, Médico $25).

### Fórmulas Algebraicas de las Columnas del Reporte
* **Total Bruto (AI):** $\sum \text{Precio}$ para citas en estado `💲` o `📦`.
* **Monto Cobrado (AJ):** Total cobrado en caja física/banco:
  $$\text{Cobrado} = \text{Particular} + 0.5 \times \text{Familiar} + 0.5 \times \text{Exonerado ADH} + 0.5 \times \text{Exonerado Doctor}$$
* **Monto ADH (AK):**
  $$\text{Monto ADH} = 0.5 \times \text{Particular} + 0.5 \times \text{Exonerado Doctor}$$
* **Monto Médico (AL):**
  $$\text{Monto Médico} = 0.5 \times (\text{Particular} + \text{Familiar} + \text{Participante} + \text{Empleado} + \text{Exonerado ADH})$$

---

## 4. Pagos y Tasa Cambiaria (BCV)
* **Tasa Oficial:** Se utiliza la tasa del Banco Central de Venezuela (`https://www.bcv.org.ve/`), redondeada y formateada a **2 decimales** (ej: Bs. 888,89) para mayor comodidad del usuario en caja y visualización.
* **Fecha Valor:** Fecha en la cual entra en vigencia la tasa de cambio publicada.
* **Formas de Pago Registradas en el Sistema:**
  * `Efectivo ($)`
  * `Punto de venta` (en Bolívares)
  * `Pago Movil Mercantil` (en Bolívares)
  * `Tran. BNC ($)`
  * `Tran. Mercantil (Bs)`
  * `Zelle` ($)
* **Pagos Divididos (Mixtos):** Cada cita admite simultáneamente `Forma 1 + Monto 1` y `Forma 2 + Monto 2` para liquidar consultas con combinaciones (ej. $10 en efectivo + saldo en punto de venta).

---

## 5. Decisiones Técnicas Acordadas
1. **Despliegue Local en XAMPP:**
   * Alojar el sistema en `c:\xampp\htdocs\CMCO-Citas`.
   * Base de datos MySQL `cmco_citas_db`.
   * El acceso se realiza desde el navegador web de la PC principal y desde las demás terminales de la red local (mediante la IP privada de la PC servidora, ej: `http://192.168.1.50/CMCO-Citas`).
2. **Interfaz Fiel a la Experiencia de Usuario con Soporte Multi-Vista:**
   * **Vista Diaria:** Mantiene la matriz de los 3 consultorios en simultáneo (Consultorios 1, 2 y 3) de 08:00 a 20:00.
   * **Vista Semanal:** Despliega 7 columnas (Lunes a Domingo) con tarjetas ordenadas por hora, badges diferenciados por consultorio (`C1`, `C2`, `C3`) y acceso directo para agendar en cualquier día.
   * **Vista Mensual:** Cuadrícula de calendario mensual interactiva con chips de citas por día y salto instantáneo a la vista diaria al hacer clic en cualquier fecha.
   * Filtros dinámicos y métricas del período integrados en un panel desplegable bajo demanda con el botón `[ Filtrar ]`, ahorrando el máximo espacio vertical en la pantalla de la agenda.
3. **Migración Histórica:**
   * La hoja `Base de Datos` cuenta con **628 pacientes** y 68 empleados/beneficiarios. Todos migrados a la tabla `pacientes` conservando su nombre, cédula, teléfono, representante y tipo de beneficiario.
   * Catálogo de médicos inicial:
     * Dr. Carlos Eduardo Márquez
     * Dr. Jorge Valeri
     * Dra. Conchita Sánchez
     * Dra. Evelyn Tranchino
     * Dra. Gabriela Berbis
     * Dra. Gerlly Mendoza
     * Dra. Ma.Auxiliadora Aguilera
     * Dra. Maribel Guilarte
     * Dra. Mónica Porras
     * Dra. Rosanny García
     * Luzmir Fagúndez
     * Odo. Geraldine Cabrera

---

## 6. Lecciones Aprendidas y Puntos de Atención
* **Disponibilidad Offline:** Las clínicas a veces sufren micro-cortes de internet. Si el BCV no responde, el sistema debe permitir ingresar o mantener la última tasa BCV registrada en la base de datos sin trabar el cobro de la recepción.
* **Cédulas Duplicadas:** En Venezuela es común que los menores de edad no tengan cédula propia y se registre la del representante, o bien `0` o `S/C`. El campo cédula no debe ser `UNIQUE` estricto a nivel de base de datos para no bloquear el registro de niños que comparten cédula de su representante.
* **Codificación UTF-8 e Integridad de Nombres:** En Windows, el pipe estándar de PowerShell hacia `mysql.exe` procesa la entrada en codificación ANSI si no se especifica expresamente UTF-8, lo que provocaba que vocales con tilde (`á`, `é`, `í`, `ó`, `ú`, `ñ`) se convirtieran en signos de interrogación `?`. Para garantizar la integridad ortográfica del catálogo de pacientes y citas, se debe ejecutar la carga a través de conexiones PDO (`utf8mb4`) o usando el script automatizado [`database/repair_utf8.php`](file:///c:/xampp/htdocs/CMCO-Citas/database/repair_utf8.php).

---

## 7. Decisiones de Interfaz, Identidad Visual y Experiencia de Usuario (UI/UX)
* **Logotipo Institucional:** Reemplazo del emoji genérico `🏥` por el logotipo oficial de CMCO descargado desde `https://cmcoscaryanny.netlify.app/img/favicon.png` y alojado localmente en `assets/img/logo.png` y `assets/img/favicon.png`.
* **Contraste de Navbar:** Como el logo PNG tiene fondo transparente, se colocó dentro de un contenedor blanco estilizado (`.navbar-logo-box`) de **58×48px** con esquinas redondeadas (`border-radius: 8px`), borde blanco nítido (`border: 2px solid rgba(255,255,255,0.85)`) y padding ajustado para que la imagen aproveche al máximo el espacio interior (~47×41px) con excelente contraste y legibilidad sobre el degradado azul del navbar.
* **Barra de Navegación Compacta:** Pestañas simplificadas a una sola palabra clave ("Agenda", "Médicos", "Beneficios", "Pacientes").
* **Tasa BCV:** Extraída en vivo desde el sitio oficial `bcv.org.ve` (`#dolar strong`) y formateada estrictamente a 2 decimales para claridad operativa.
* **Filtros Plegables:** Controles de búsqueda y filtros agrupados bajo un botón colapsable `[ Filtrar ]` para maximizar el área visible de la matriz de consultorios.
* **Degradado del Navbar:** Configurado con un degradado armónico corporativo `linear-gradient(135deg, #1d4353 0%, #387387 50%, #4f90a5 100%)`, pasando de un tono petróleo profundo a la izquierda (que maximiza el contraste del logo y texto blanco) hasta el color corporativo `#4f90a5` hacia la derecha.
* **Paleta de Color Primario Institucional:** Sustitución global del azul genérico `#0d6efd` por el tono corporativo azul petróleo/verde azulado `#4f90a5` (RGB: 79, 144, 165), alineado con el escudo del centro médico. Afecta a botones primarios (`.btn-primary`), botones outline (`.btn-outline-primary`), insignias (`.badge.bg-primary`), bordes de tarjetas de citas agendadas y acentos activos en toda la interfaz.
* **Formato de Horas (12h con AM/PM):** Visualización universal en formato de 12 horas (`08:00 AM` a `08:00 PM`) en la columna de turnos de la vista diaria, tarjetas semanales, calendario mensual y modales operativos, corrigiendo cualquier concatenación híbrida (como `13 PM`).
* **Chips del Calendario Mensual (UI Compacta):** Presentación compacta `[Hora] [Emoji Estado] [Nombre Paciente]` donde el nombre se acorta inteligentemente a sus primeras 2 palabras (ej. "María Auxiliadora") para prevenir desbordes en las cuadrículas diarias, preservando en el atributo `title` accesible el nombre completo y el médico tratante.

---

## 8. Generación y Exportación de Reportes en PDF (Liquidación Consolidada y Beneficios)
* **Generador Nativo:** Integración local de **FPDF** en `assets/vendor/fpdf/fpdf.php` para generar archivos binarios `.pdf` ultra rápidos (<50ms) sin depender de librerías externas pesadas ni de internet (100% offline).
* **Orientación Horizontal (Landscape):** Diseñado en formato apaisado (Letter horizontal: 279.4 × 215.9 mm) con márgenes de 10 mm y ancho útil de 259.4 mm, permitiendo que las columnas numéricas y de texto quepan holgadamente sin desbordar ni cortarse.
* **Liquidación Mensual Consolidada Integral (`api/liquidacion_pdf.php`):**
  * **Sección 1 (Honorarios Médicos):** Desglose completo de cada especialista (Total Citas, Citas Pagadas, Total Bruto, Monto Cobrado, Monto ADH y Monto Médico) con cabeceras en azul corporativo (`#4f90a5`) y fila de totales destacada (`#1d4353`).
  * **Sección 2 (Auditoría de Beneficios Sociales y Exoneraciones):** En página independiente, 4 tablas detalladas:
    1. *Empleados del Mes* (Beneficio 100% exonerado).
    2. *Familiares Directos 50%* (con desglose de precio base y 50% efectivamente cobrado en caja).
    3. *Participantes ADH* (beneficio financiado por la institución).
    4. *Exoneraciones Especiales* (Exonerado ADH y Exonerado Doctor).
  * **Balance y Conciliación Final:** Doble tarjeta ejecutiva que resume el impacto social (consultas beneficiadas y valoración) frente a la conciliación financiera (recaudación en caja, honorarios liquidados y margen institucional neto ADH).
  * **Gestión Dinámica de Cabeceras:** El generador FPDF detecta la tabla en curso si ocurre un salto de página por volumen de datos, reimprimiendo automáticamente la cabecera correspondiente para máxima legibilidad.
* **Acceso Dual:**
  1. **Botón "Exportar a PDF (Liquidación Mensual)":** Abre directamente `api/liquidacion_pdf.php?mes=YYYY-MM` en una pestaña nueva con el archivo `.pdf` consolidado.
  2. **Impresión Web (@media print):** Reglas CSS con `@page { size: landscape; margin: 1cm; }` que ocultan navbar, footer y selectores, mostrando un membrete limpio con el mes seleccionado.

---

## 9. Modularización de la Base de Datos para Despliegues en Hosting / Servidores
Para facilitar la instalación y migración del sistema en cualquier servidor o hosting:
1. **`database/schema.sql` (Esquema DDL y Catálogos Maestros):** Crea la base de datos `cmco_citas_db`, sus 7 tablas relacionales, índices y las semillas iniciales imprescindibles (3 consultorios, 12 médicos especialistas y usuario administrador).
2. **`database/pacientes.sql` (Catálogo Completo de Pacientes):** Archivo SQL independiente que contiene las 620 inserciones de pacientes con ID explícito y cláusula `ON DUPLICATE KEY UPDATE` para garantizar idempotencia total y preservar la integridad referencial de las citas.
3. **`database/import_pacientes.php` (Script PHP de Carga Segura):** Automatiza la inyección de `pacientes.sql` a través de PDO para evitar que consolas ANSI en Windows corrompan los acentos.

---

## 10. Directorio de Pacientes, Paginación y Búsqueda Reactiva
* **Paginación Dinámica:** Para optimizar la velocidad y el rendimiento del navegador frente a catálogos de cientos o miles de pacientes, el backend (`api/pacientes.php`) utiliza paginación por defecto a 50 registros por página, configurable por el usuario a 25, 50, 100 o "Ver Todos" (`limit=all`).
* **Controles de UI y Resumen:** El directorio cuenta con botones de navegación con elipsis dinámica (`« 1 2 3 ... 13 »`), selector de límite por página, badge indicador con el total de pacientes registrados y leyenda contextual (`Mostrando X - Y de Z pacientes`).
* **Búsqueda Multicriterio Desacoplada:** Permite filtrar instantáneamente por nombre, cédula o representante sin romper la estructura de paginación ni provocar fallos de ejecución en colecciones JavaScript.
* **Autocompletado en Citas:** Adaptado para soportar respuestas paginadas u objetos estructurados del endpoint `api/pacientes.php?q=...` sin generar errores de tipo en la agenda.

---

## 11. Sistema de Colores por Médico y Personalización Visual de la Agenda
* **Identidad Visual por Especialista:** En el sistema anterior (Google Sheets), cada doctor tenía un color distintivo. Este comportamiento se digitalizó completamente para que el personal mantenga la misma familiaridad visual sin choques operativos.
* **Borde Izquierdo de Tarjetas:** En las vistas de Día (`.cita-card`), Semana (`.week-cita-item`) y Mes (`.cal-cita-chip`), el borde izquierdo resalta con el color configurado del médico (`border-left-color: ${medico_color} !important;`), mientras que el ícono/badge del estado sigue identificando si la cita está Agendada, Atendida, Pagada o Facturada.
* **Base de Datos y Backend:**
  * Columna `color VARCHAR(20) DEFAULT '#4f90a5'` en la tabla `medicos`.
  * `api/medicos.php` expone el color en GET y permite guardarlo/actualizarlo en POST.
  * `api/citas.php` vincula `m.color AS medico_color` en todas las consultas de citas.
* **Gestor de Doctores y Paletas Preconfiguradas:**
  * En la vista de Médicos (`views/medicos/index.php`), la tabla muestra una columna con la muestra de color y su código hexadecimal.
  * Al registrar o editar un doctor (`#modalGuardarMedico`), se dispone de:
    1. **Color Picker Nativo + Input HEX:** Permite cualquier color hexadecimal personalizado.
    2. **Paleta del Sistema Anterior:** 18 colores exactos extraídos de la regla de validación de Google Sheets (Dra. Rosanny García `#e6e6e6`, Dra. Maribel Guilarte `#ffcbc1`, Dra. Ma.Auxiliadora Aguilera `#ffe699`, Dr. Jorge Valeri `#d0edb7`, Dra. Conchita Sánchez `#e6cbf4`, Dr. Carlos Eduardo Márquez `#3c3c3c`, Odo. Geraldine Cabrera `#b90602`, Dra. Evelyn Tranchino `#175b68`, Laboratorio `#0f714a`, etc.).
    3. **Paleta de Colores Adicionales:** 16 colores modernos y contrastados para nuevos profesionales.
* **Retroalimentación en Agendamiento y Detalle:** Al seleccionar un doctor en el modal de Agendar Cita (`#agendar_medico_id`) o en el modal de Detalle/Edición (`#det_medico_id`), se visualiza instantáneamente una pastilla con el color del médico para confirmación visual inmediata.

---

## 12. Módulo de Productos, Stock y Ventas (100% Centro ADH)
* **Alcance:** Catálogo de productos del centro (maní, velas, etc.) con CRUD, control de inventario y registro de ventas por fecha. Módulo independiente de la agenda y de los honorarios por médico.
* **Regla Financiera Clave:** Los ingresos por venta de productos pertenecen **100% al Centro ADH**. No otorgan porcentaje al médico ni modifican las columnas `Monto ADH` / `Monto Médico` de la liquidación por especialista. Se informan como un bloque separado en Honorarios y en el Balance Consolidado.
* **Tablas:**
  * `productos`: nombre único, descripción, `precio_usd` y `costo_usd` (`DECIMAL(10,2)`), `stock`, `stock_minimo`, `activo`.
  * `ventas_productos`: guarda `producto_nombre` como **snapshot histórico** (renombrar o eliminar un producto no altera reportes pasados), cantidad, precio unitario, total, fecha, tasa BCV aplicada, `anulada`, motivo y nota.
  * `pagos_ventas`: espejo de `pagos_citas` para soportar **pago simple o mixto** (`numero_pago` 1 y 2) con monto USD, monto Bs, tasa y referencia.
* **Stock Automático:**
  * Al registrar una venta se valida y descuenta stock dentro de una transacción con `SELECT ... FOR UPDATE`; si no alcanza, la venta se rechaza con mensaje claro.
  * Al anular una venta, las unidades **se devuelven** al stock y la venta queda con `anulada = 1` (nunca se borra físicamente).
  * **Eliminación definitiva:** el action `eliminar` (método DELETE en `api/ventas_productos.php`) **borra definitivamente** el registro de la venta y sus pagos (`DELETE FROM ventas_productos` / `DELETE FROM pagos_ventas`). Si la venta estaba activa, el stock se devuelve al inventario. Es la vía operativa para retirar un registro de venta erróneo sin dejarlo visible en el listado (la anulación se reserva para trazabilidad/conservación).
  * Editar una venta no está permitido: se anula y se registra de nuevo para conservar trazabilidad.
  * Eliminar un producto con ventas lo **desactiva** (`activo = 0`); solo se borra si nunca tuvo ventas.
* **Estados de Stock en el Catálogo:** `Disponible` (verde), `Bajo mínimo` (amarillo, `stock <= stock_minimo`) y `Agotado` (rojo, `stock <= 0`).
* **Navegación en Dos Submódulos:** El navbar muestra **Productos** como menú desplegable con:
  * **Ventas:** fecha de trabajo, registro de ventas (pago simple o mixto), listado y anulación del día. Permite filtrar consultas por **Día / Semana / Mes** completo (controles `btnPeriodoHoy/Semana/Mes` + navegación `cambiarPeriodoVentas`), con la tabla cargando el rango `desde`/`hasta` correspondiente.
  * **Inventario:** catálogo, búsqueda, alta/edición de productos, precios, costos, stock y estado.
  * Dentro de la vista también hay pestañas equivalentes. El submódulo activo se conserva en `AppState.productosVista` y el título de impresión cambia según la vista.
* **API:**
  * `api/productos.php`: GET catálogo (con métricas de stock), POST crear/editar, POST `action=eliminar` (borra o desactiva según historial).
  * `api/ventas_productos.php`: GET por fecha o rango con totales, POST registrar venta (transacción + descuento de stock + 1 o 2 pagos), PATCH/DELETE anular con devolución de stock, DELETE `action=eliminar` (borrado definitivo + devolución de stock si estaba activa).
* **Integración en Reportes:**
  * `api/liquidacion.php` agrega la clave `ventas_productos` (`cantidad`, `unidades`, `total_usd`, `total_bs`, `detalle`) sin tocar la matemática por médico.
  * `api/liquidacion_pdf.php`: nueva Sección 3 "Ventas de Productos" y filas de balance `Ventas de Productos (100% Centro)` y `TOTAL INGRESOS CENTRO (ADH + Productos)`.
  * `api/reporte_semanal_pdf.php`: los productos se suman en la Sección 1.b (por método de pago), en el consolidado por moneda (Sección 2) y en la nueva Sección 4 de detalle semanal.
* **Defensa ante migración pendiente:** todas las consultas de productos están envueltas en `try/catch`; si las tablas no existen, los reportes devuelven 0 y la aplicación sigue operando con normalidad.
* **Migración:** `database/updates/003_productos_ventas.sql` (idempotente), aplicada por `database/actualizar_bd.php` y registrada en `sistema_migraciones`. Las mismas tablas están en `database/schema.sql` para instalaciones nuevas.
