// js/caja.js

document.addEventListener('DOMContentLoaded', function() {
    
    // ========== PESTAÑAS PRINCIPALES ==========
    const tabs = document.querySelectorAll('.tab-btn');
    const contenidos = document.querySelectorAll('.tab-contenido');
    
    function mostrarTab(tabId) {
        contenidos.forEach(contenido => contenido.classList.remove('active'));
        tabs.forEach(tab => tab.classList.remove('active'));
        
        const tabActivo = document.getElementById(`tab-${tabId}`);
        if (tabActivo) tabActivo.classList.add('active');
        
        const btnActivo = document.querySelector(`.tab-btn[data-tab="${tabId}"]`);
        if (btnActivo) btnActivo.classList.add('active');
    }
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const tabId = this.getAttribute('data-tab');
            if (tabId) mostrarTab(tabId);
        });
    });
    
    // ========== VER DETALLES DE VENTA ==========
    const modal = document.getElementById('modal-detalles');
    const detallesContenido = document.getElementById('detalles-contenido');
    
    function verDetalles(ventaId) {
        fetch(`../php/obtener_detalles_venta.php?venta_id=${ventaId}`)
            .then(response => response.json())
            .then(data => {
                let html = '<table class="tabla-detalles"><thead><tr><th>Producto</th><th>Talla</th><th>Cantidad</th><th>Precio</th><th>Subtotal</th></tr></thead><tbody>';
                data.forEach(item => {
                    html += `<tr>
                                <td>${item.producto_nombre}</td>
                                <td>${item.talla_nombre}</td>
                                <td>${item.cantidad}</td>
                                <td>${parseFloat(item.precio_unitario).toFixed(2)} €</td
                                <td>${(item.cantidad * item.precio_unitario).toFixed(2)} €</td
                             </tr>`;
                });
                html += '</tbody></table>';
                detallesContenido.innerHTML = html;
                modal.style.display = 'flex';
            })
            .catch(error => {
                detallesContenido.innerHTML = '<p class="error">Error al cargar los detalles</p>';
                modal.style.display = 'flex';
            });
    }
    
    // Delegación de eventos para botones Ver
    document.body.addEventListener('click', function(e) {
        if (e.target.classList.contains('ver-detalles')) {
            const ventaId = e.target.getAttribute('data-id');
            if (ventaId) verDetalles(ventaId);
        }
    });
    
    function cerrarModal() {
        modal.style.display = 'none';
    }
    
    const cerrarModalBtn = document.getElementById('cerrar-modal-btn');
    const cerrarModalFooter = document.getElementById('cerrar-modal-footer');
    if (cerrarModalBtn) cerrarModalBtn.addEventListener('click', cerrarModal);
    if (cerrarModalFooter) cerrarModalFooter.addEventListener('click', cerrarModal);
    
    window.addEventListener('click', function(e) {
        if (e.target === modal) cerrarModal();
    });
    
    // ========== BUSCAR POR DÍA ==========
    const btnBuscar = document.getElementById('btn-buscar');
    const fechaBuscar = document.getElementById('fecha_buscar');
    const resultadoDia = document.getElementById('resultado-dia');
    
    if (btnBuscar && fechaBuscar) {
        btnBuscar.addEventListener('click', function() {
            const fecha = fechaBuscar.value;
            if (!fecha) {
                alert('Selecciona una fecha');
                return;
            }
            
            resultadoDia.innerHTML = '<div class="cargando">Cargando...</div>';
            
            fetch(`buscar_por_dia.php?fecha=${fecha}`)
                .then(response => response.text())
                .then(html => {
                    resultadoDia.innerHTML = html;
                    document.querySelectorAll('#resultado-dia .ver-detalles').forEach(btn => {
                        btn.addEventListener('click', function() {
                            const ventaId = this.getAttribute('data-id');
                            if (ventaId) verDetalles(ventaId);
                        });
                    });
                })
                .catch(error => {
                    resultadoDia.innerHTML = '<p class="error">Error al cargar</p>';
                });
        });
    }
    
    // ========== CIERRE DE CAJA ==========
    const efectivoInicial = document.getElementById('efectivo_inicial');
    const efectivoFinal = document.getElementById('efectivo_final');
    const diferenciaSpan = document.getElementById('diferencia');
    const efectivoEsperadoSpan = document.getElementById('efectivo-esperado');
    
    let ventasEfectivo = 0;
    const efectivoElement = document.querySelector('.resumen-card.efectivo .resumen-valor');
    if (efectivoElement) {
        ventasEfectivo = parseFloat(efectivoElement.textContent.replace('€', '').trim()) || 0;
    }
    
    function calcularDiferencia() {
        const inicial = parseFloat(efectivoInicial?.value) || 0;
        const final = parseFloat(efectivoFinal?.value) || 0;
        const esperado = inicial + ventasEfectivo;
        
        if (efectivoEsperadoSpan) {
            efectivoEsperadoSpan.textContent = esperado.toFixed(2) + ' €';
        }
        
        if (efectivoInicial?.value && efectivoFinal?.value && diferenciaSpan) {
            const diferencia = final - esperado;
            if (Math.abs(diferencia) < 0.01) {
                diferenciaSpan.innerHTML = `✅ Caja cuadrada: ${diferencia.toFixed(2)} €`;
                diferenciaSpan.style.color = 'green';
            } else if (diferencia > 0) {
                diferenciaSpan.innerHTML = `⚠️ Sobrante: +${diferencia.toFixed(2)} €`;
                diferenciaSpan.style.color = 'orange';
            } else {
                diferenciaSpan.innerHTML = `❌ Faltante: ${diferencia.toFixed(2)} €`;
                diferenciaSpan.style.color = 'red';
            }
        }
    }
    
    if (efectivoInicial && efectivoFinal) {
        efectivoInicial.addEventListener('input', calcularDiferencia);
        efectivoFinal.addEventListener('input', calcularDiferencia);
    }
    
    const formCierre = document.getElementById('form-cierre-caja');
    if (formCierre) {
        formCierre.addEventListener('submit', function(e) {
            const inicial = parseFloat(efectivoInicial?.value) || 0;
            const final = parseFloat(efectivoFinal?.value) || 0;
            if (inicial < 0 || final < 0) {
                e.preventDefault();
                alert('Los valores no pueden ser negativos');
                return false;
            }
            return confirm('¿Confirmar cierre de caja? Esta acción registrará el estado actual.');
        });
    }
});