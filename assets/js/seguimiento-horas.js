/**
 * Seguimiento de Horas — módulo frontend
 * Modelo: RegistroHoras pertenece a una Asignación (asignacionId).
 * Persistencia demostrativa en localStorage; no sustituye un backend.
 */
(function () {
  'use strict';

  const META_HORAS = 240;
  const ASIGNACION_ID = 1;
  const STORAGE_KEY = 'ug_registro_horas_asg_1_v1';
  const $ = id => document.getElementById(id);
  const hoy = new Date();
  const fechaLocal = date => {
    const d = new Date(date);
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
    return d.toISOString().slice(0, 10);
  };
  const fechaInicial = (dia) => fechaLocal(new Date(hoy.getFullYear(), hoy.getMonth(), dia));
  const datosDemo = [
    {id:1,asignacionId:ASIGNACION_ID,fecha:fechaInicial(3),horas:6,actividad:'Inducción al área de trabajo y revisión de procesos internos.',estado:'Aprobado',observacionTutor:'Actividades acordes al plan de prácticas.',fechaRevision:fechaLocal(hoy)},
    {id:2,asignacionId:ASIGNACION_ID,fecha:fechaInicial(6),horas:7,actividad:'Actualización de base de datos de clientes y validación de información.',estado:'Pendiente',observacionTutor:'',fechaRevision:null},
    {id:3,asignacionId:ASIGNACION_ID,fecha:fechaInicial(9),horas:5,actividad:'Elaboración de informe de seguimiento de inventario.',estado:'Rechazado',observacionTutor:'Detallar los resultados y corregir la descripción de la actividad.',fechaRevision:fechaLocal(hoy)}
  ];

  let registros;
  try {
    const guardados = localStorage.getItem(STORAGE_KEY);
    registros = guardados ? JSON.parse(guardados) : datosDemo;
    if (!Array.isArray(registros)) registros = datosDemo;
  } catch (error) {
    registros = datosDemo;
  }

  let mesVisible = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
  let fechaCalendarioSeleccionada = '';
  const modalRegistro = bootstrap.Modal.getOrCreateInstance($('modalRegistro'));
  const modalRevision = bootstrap.Modal.getOrCreateInstance($('modalRevisionHoras'));

  function guardar() {
    try { localStorage.setItem(STORAGE_KEY, JSON.stringify(registros)); }
    catch (error) { mostrarToast('No se pudo guardar en este navegador.'); }
  }

  function escapar(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, caracter => ({
      '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
    })[caracter]);
  }

  function mostrarToast(mensaje) {
    $('toastHorasTexto').textContent = mensaje;
    bootstrap.Toast.getOrCreateInstance($('toastHoras')).show();
  }

  function sumarPorEstado(estado) {
    return registros.filter(r => r.estado === estado)
      .reduce((total, r) => total + Number(r.horas), 0);
  }

  function actualizarResumen() {
    const aprobadas = sumarPorEstado('Aprobado');
    const pendientes = sumarPorEstado('Pendiente');
    const rechazados = registros.filter(r => r.estado === 'Rechazado').length;
    const porcentaje = Math.min(100, aprobadas / META_HORAS * 100);

    $('horasAprobadas').textContent = `${aprobadas} h`;
    $('horasPendientes').textContent = `${pendientes} h`;
    $('totalRechazados').textContent = rechazados;
    $('porcentajeMeta').textContent = `${porcentaje.toFixed(1)}% completado`;
    $('progresoTexto').textContent = `${aprobadas} / ${META_HORAS} h`;
    $('barraProgreso').style.width = `${porcentaje}%`;
    $('barraProgreso').setAttribute('aria-valuenow', aprobadas);
  }

  function badgeEstado(estado) {
    const clase = estado === 'Aprobado' ? 'success' : estado === 'Rechazado' ? 'danger' : 'warning text-dark';
    const icono = estado === 'Aprobado' ? 'check-circle-fill' : estado === 'Rechazado' ? 'x-circle-fill' : 'hourglass-split';
    return `<span class="badge rounded-pill bg-${clase}"><i class="bi bi-${icono} me-1"></i>${estado}</span>`;
  }

  function renderTabla() {
    const texto = $('buscarHoras').value.trim().toLowerCase();
    const estado = $('filtroEstadoHoras').value;
    const fecha = $('filtroFechaHoras').value;
    const lista = registros.filter(r => {
      const coincideTexto = !texto || `${r.actividad} ${r.observacionTutor || ''}`.toLowerCase().includes(texto);
      return coincideTexto && (!estado || r.estado === estado) &&
        (!fecha || r.fecha === fecha) &&
        (!fechaCalendarioSeleccionada || r.fecha === fechaCalendarioSeleccionada);
    }).sort((a,b) => b.fecha.localeCompare(a.fecha));

    $('cuerpoRegistroHoras').innerHTML = lista.map(r => {
      const acciones = r.estado === 'Pendiente'
        ? `<button class="btn btn-sm btn-outline-success me-1" type="button" data-action="review" data-id="${r.id}" title="Revisar"><i class="bi bi-clipboard-check"></i></button>`
        : '';
      const editar = r.estado !== 'Aprobado'
        ? `<button class="btn btn-sm btn-outline-primary me-1" type="button" data-action="edit" data-id="${r.id}" title="Editar"><i class="bi bi-pencil"></i></button>`
        : '';
      return `<tr>
        <td class="text-nowrap fw-semibold">${escapar(r.fecha)}</td>
        <td class="fw-bold text-nowrap">${Number(r.horas)} h</td>
        <td class="activity-cell">${escapar(r.actividad)}</td>
        <td>${badgeEstado(r.estado)}</td>
        <td class="observation-cell">${r.observacionTutor ? `<span class="${r.estado === 'Rechazado' ? 'text-danger' : 'text-muted'}">${escapar(r.observacionTutor)}</span>` : '<span class="text-muted">—</span>'}</td>
        <td class="text-end text-nowrap">${editar}${acciones}</td>
      </tr>`;
    }).join('');

    $('sinRegistrosHoras').classList.toggle('d-none', lista.length !== 0);
    $('tablaRegistroHoras').classList.toggle('d-none', lista.length === 0);
  }

  function renderCalendario() {
    const year = mesVisible.getFullYear();
    const month = mesVisible.getMonth();
    $('mesActual').textContent = new Intl.DateTimeFormat('es-EC', {month:'long', year:'numeric'}).format(mesVisible);
    const nombres = ['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'];
    let html = nombres.map(nombre => `<div class="calendar-day-name">${nombre}</div>`).join('');
    const primerDia = new Date(year, month, 1);
    const offset = (primerDia.getDay() + 6) % 7;
    const totalDias = new Date(year, month + 1, 0).getDate();

    for (let i = 0; i < offset; i++) html += '<div class="calendar-day other-month"></div>';
    for (let dia = 1; dia <= totalDias; dia++) {
      const fecha = fechaLocal(new Date(year, month, dia));
      const horas = registros.filter(r => r.fecha === fecha).reduce((s,r) => s + Number(r.horas), 0);
      const clases = ['calendar-day'];
      if (fecha === fechaLocal(hoy)) clases.push('today');
      if (fecha === fechaCalendarioSeleccionada) clases.push('selected');
      html += `<button type="button" class="${clases.join(' ')}" data-calendar-date="${fecha}">
        ${dia}${horas ? `<span class="day-hours"><i class="bi bi-clock me-1"></i>${horas} h</span>` : ''}
      </button>`;
    }
    $('calendarioHoras').innerHTML = html;
  }

  function actualizarVista() {
    actualizarResumen();
    renderTabla();
    renderCalendario();
  }

  function abrirEdicion(id) {
    const registro = registros.find(r => r.id === id);
    if (!registro || registro.estado === 'Aprobado') return;
    $('tituloModalRegistro').textContent = 'Editar registro';
    $('registroHorasId').value = registro.id;
    $('fechaHoras').value = registro.fecha;
    $('cantidadHoras').value = registro.horas;
    $('actividadHoras').value = registro.actividad;
    modalRegistro.show();
  }

  function abrirRevision(id) {
    const registro = registros.find(r => r.id === id);
    if (!registro || registro.estado !== 'Pendiente') return;
    $('revisionHorasId').value = registro.id;
    $('resumenRevisionHoras').textContent = `${registro.fecha} · ${registro.horas} horas · ${registro.actividad}`;
    $('decisionHoras').value = 'Aprobado';
    $('observacionHoras').value = '';
    modalRevision.show();
  }

  $('formRegistroHoras').addEventListener('submit', event => {
    event.preventDefault();
    const id = Number($('registroHorasId').value);
    const fecha = $('fechaHoras').value;
    const horas = Number($('cantidadHoras').value);
    const actividad = $('actividadHoras').value.trim();

    if (!fecha || !actividad || !Number.isFinite(horas) || horas < .5 || horas > 12) {
      mostrarToast('Verifica la fecha, actividad y cantidad de horas (0.5 a 12).');
      return;
    }
    const duplicado = registros.find(r => r.fecha === fecha && r.id !== id && r.estado !== 'Rechazado');
    if (duplicado) {
      mostrarToast('Ya existe un registro activo para esa fecha. Edita el registro existente.');
      return;
    }

    if (id) {
      const registro = registros.find(r => r.id === id);
      if (!registro) return;
      Object.assign(registro, {fecha, horas, actividad, estado:'Pendiente', observacionTutor:'', fechaRevision:null});
    } else {
      registros.push({id:Date.now(), asignacionId:ASIGNACION_ID, fecha, horas, actividad, estado:'Pendiente', observacionTutor:'', fechaRevision:null});
    }
    guardar();
    modalRegistro.hide();
    $('formRegistroHoras').reset();
    $('registroHorasId').value = '';
    $('tituloModalRegistro').textContent = 'Registrar horas';
    actualizarVista();
    mostrarToast('Registro guardado y enviado a revisión.');
  });

  $('formRevisionHoras').addEventListener('submit', event => {
    event.preventDefault();
    const registro = registros.find(r => r.id === Number($('revisionHorasId').value));
    if (!registro) return;
    const decision = $('decisionHoras').value;
    const observacion = $('observacionHoras').value.trim();
    if (decision === 'Rechazado' && !observacion) {
      mostrarToast('Debes escribir una observación para rechazar el registro.');
      $('observacionHoras').focus();
      return;
    }
    Object.assign(registro, {
      estado:decision,
      observacionTutor:observacion || 'Registro aprobado.',
      fechaRevision:fechaLocal(new Date())
    });
    guardar();
    modalRevision.hide();
    actualizarVista();
    mostrarToast(decision === 'Aprobado' ? 'Registro aprobado correctamente.' : 'Registro rechazado con observación.');
  });

  $('cuerpoRegistroHoras').addEventListener('click', event => {
    const button = event.target.closest('button[data-action]');
    if (!button) return;
    const id = Number(button.dataset.id);
    if (button.dataset.action === 'edit') abrirEdicion(id);
    if (button.dataset.action === 'review') abrirRevision(id);
  });

  $('calendarioHoras').addEventListener('click', event => {
    const button = event.target.closest('[data-calendar-date]');
    if (!button) return;
    const fecha = button.dataset.calendarDate;
    fechaCalendarioSeleccionada = fechaCalendarioSeleccionada === fecha ? '' : fecha;
    actualizarVista();
  });

  ['buscarHoras'].forEach(id => $(id).addEventListener('input', renderTabla));
  ['filtroEstadoHoras','filtroFechaHoras'].forEach(id => $(id).addEventListener('change', renderTabla));
  $('limpiarFiltrosHoras').addEventListener('click', () => {
    $('buscarHoras').value = '';
    $('filtroEstadoHoras').value = '';
    $('filtroFechaHoras').value = '';
    fechaCalendarioSeleccionada = '';
    actualizarVista();
  });
  $('mesAnterior').addEventListener('click', () => { mesVisible.setMonth(mesVisible.getMonth() - 1); renderCalendario(); });
  $('mesSiguiente').addEventListener('click', () => { mesVisible.setMonth(mesVisible.getMonth() + 1); renderCalendario(); });

  $('modalRegistro').addEventListener('show.bs.modal', () => {
    if (!$('registroHorasId').value) $('fechaHoras').value = fechaLocal(new Date());
  });
  $('modalRegistro').addEventListener('hidden.bs.modal', () => {
    $('formRegistroHoras').reset();
    $('registroHorasId').value = '';
    $('tituloModalRegistro').textContent = 'Registrar horas';
  });

  actualizarVista();
})();
