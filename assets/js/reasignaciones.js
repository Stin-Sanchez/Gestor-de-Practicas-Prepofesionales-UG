/**
 * reasignaciones.js — Conecta asignacion-reasignacion.html con /api/reasignaciones (3FN)
 */
(function () {
  'use strict';

  const { api, toast, errorTabla, cargandoTabla, esc } = window.AppUI;
  const $ = id => document.getElementById(id);
  const debounce = (fn, ms = 250) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

  function llenar(sel, items, txtFn = i => i.nombre) {
    const ph = sel.querySelector('option[value=""]');
    sel.innerHTML = '';
    if (ph) sel.appendChild(ph);
    items.forEach(i => sel.add(new Option(txtFn(i), i.id)));
  }

  const TIPO_INFO = {
    empresa: ['Cambio de empresa', 'bg-primary-subtle text-primary border-primary-subtle', 'bi-buildings'],
    tutor: ['Cambio de tutor', 'bg-info-subtle text-info-emphasis border-info-subtle', 'bi-person-badge'],
    cancelacion: ['Cancelación', 'bg-danger-subtle text-danger border-danger-subtle', 'bi-x-octagon'],
  };
  const EST_BADGE = {
    Pendiente: ['bg-warning text-dark', 'bi-clock-history'],
    Aprobado: ['bg-success', 'bi-check-circle'],
    Rechazado: ['bg-danger', 'bi-x-circle'],
  };

  let cat = {};
  let asignacionesActivas = [];
  let solicitudes = [];
  let modalId = null;

  document.addEventListener('DOMContentLoaded', async () => {
    const tipoActual = () => document.querySelector('input[name="tipoCambio"]:checked')?.value || 'empresa';

    function actualizarBloques() {
      const t = tipoActual();
      $('bloqueNuevaEmpresa').style.display = t === 'empresa' ? 'block' : 'none';
      $('bloqueNuevoTutor').style.display = t === 'tutor' ? 'block' : 'none';
      $('bloqueCancelacion').style.display = t === 'cancelacion' ? 'block' : 'none';
      $('selectNuevaEmpresa').required = t === 'empresa';
      $('selectTutorEmpNuevo').required = t === 'empresa';
      $('selectModalidadNueva').required = t === 'empresa';
      $('selectNuevoTutor').required = t === 'tutor';
      $('selectCausaCambioTutor').required = t === 'tutor';
      $('selectMotivoCancelacion').required = t === 'cancelacion';
      $('selectDisposicionHoras').required = t === 'cancelacion';
    }
    document.querySelectorAll('input[name="tipoCambio"]').forEach(r => r.addEventListener('change', actualizarBloques));
    actualizarBloques();

    const syncContador = () => {
      const len = $('textareaMotivo').value.trim().length;
      const el = $('contadorMotivo');
      el.textContent = `${len} / 20`;
      el.className = `fw-semibold ${len >= 20 ? 'text-success' : 'text-muted'}`;
    };
    $('textareaMotivo').addEventListener('input', syncContador);
    syncContador();

    function actualizarTutoresEmp() {
      const empId = $('selectNuevaEmpresa').value;
      const lista = empId ? cat.tutoresEmpresariales.filter(t => String(t.empresaId) === String(empId)) : cat.tutoresEmpresariales;
      llenar($('selectTutorEmpNuevo'), lista, t => `${t.nombre} — ${t.cargo}`);
    }
    $('selectNuevaEmpresa').addEventListener('change', actualizarTutoresEmp);

    async function cargarTodo() {
      const [catRes, asigRes] = await Promise.all([
        api('GET', '/api/catalogos'),
        api('GET', '/api/asignaciones?activas=1'),
      ]);
      cat = catRes;
      asignacionesActivas = asigRes.data;

      llenar($('selectEstudiante'), asignacionesActivas, a => `${a.estudiante} — ${a.empresa} (${a.horasCompletadas}/${a.horasRequeridas}h)`);
      llenar($('selectNuevaEmpresa'), cat.empresas.filter(e => e.permiteAsignacion));
      llenar($('selectAreaNueva'), cat.areas);
      llenar($('selectModalidadNueva'), cat.modalidades);
      llenar($('selectNuevoTutor'), cat.tutoresAcademicos, t => `${t.nombre} (${t.facultad})`);
      llenar($('selectCausaCambioTutor'), cat.motivosReasignacion.filter(m => m.tipoCambio === 'tutor'));
      llenar($('selectMotivoCancelacion'), cat.motivosReasignacion.filter(m => m.tipoCambio === 'cancelacion'));
      llenar($('selectDisposicionHoras'), cat.disposicionesHoras);
      llenar($('filtroCarreraSolicitud'), cat.carreras);
      actualizarTutoresEmp();
    }

    async function cargarSolicitudes() {
      cargandoTabla($('tbodyReasignaciones'), 6);
      const p = new URLSearchParams(Object.entries({
        q: $('inputBuscarTabla').value.trim(),
        tipoCambio: $('filtroTipoSolicitud').value,
        estado: $('filtroEstadoSolicitud').value,
        carreraId: $('filtroCarreraSolicitud').value,
      }).filter(([, v]) => v !== ''));
      const res = await api('GET', '/api/reasignaciones' + (p.toString() ? `?${p}` : ''));
      solicitudes = res.data;

      $('statReasPend').textContent = res.meta.pendientes;
      $('statReasEmp').textContent = res.meta.empresa;
      $('statReasTut').textContent = res.meta.tutor;
      $('statReasCanc').textContent = res.meta.cancelacion;
      $('infoReasignaciones').textContent = `Mostrando ${solicitudes.length} solicitud${solicitudes.length === 1 ? '' : 'es'}`;

      const recientes = solicitudes.slice(0, 5);
      $('badgeTimelineCount').textContent = `${recientes.length} registro${recientes.length === 1 ? '' : 's'}`;
      $('timelineReasignaciones').innerHTML = recientes.map(r => {
        const [tipoLbl] = TIPO_INFO[r.tipoCambio] || [r.tipoCambio];
        const [estCls] = EST_BADGE[r.estado] || ['bg-secondary'];
        return `<div class="timeline-item">
          <div class="time"><i class="bi bi-clock me-1"></i>${esc(r.fecha)}</div>
          <h6 class="fw-bold mb-1 mt-1 text-dark">${esc(tipoLbl)}</h6>
          <p class="mb-1 small text-secondary"><strong>${esc(r.estudiante)}</strong><br>${esc(r.detalleMotivo.slice(0, 100))}${r.detalleMotivo.length > 100 ? '…' : ''}</p>
          <span class="badge badge-estado ${estCls}">${esc(r.estado)}</span>
        </div>`;
      }).join('') || '<p class="text-muted small mb-0">Sin cambios registrados.</p>';

      $('tbodyReasignaciones').innerHTML = solicitudes.map(r => {
        const [tipoLbl, tipoCls, tipoIco] = TIPO_INFO[r.tipoCambio] || [r.tipoCambio, 'bg-secondary', 'bi-circle'];
        const [estCls, estIco] = EST_BADGE[r.estado] || ['bg-secondary', 'bi-circle'];
        const ini = r.estudiante.split(' ').slice(0, 2).map(x => x[0] || '').join('').toUpperCase();
        return `<tr>
          <td><div class="d-flex align-items-center gap-2">
            <div class="user-avatar bg-primary text-white" style="width:32px;height:32px;font-size:.75rem;">${esc(ini)}</div>
            <div><div class="fw-semibold text-dark">${esc(r.estudiante)}</div><div class="text-muted small">${esc(r.carrera)} &bull; C.I. ${esc(r.cedula)}</div></div>
          </div></td>
          <td><span class="badge ${tipoCls} border"><i class="bi ${tipoIco} me-1"></i>${esc(tipoLbl)}</span></td>
          <td><div class="text-truncate" style="max-width:260px;">${esc(r.detalleMotivo)}</div></td>
          <td><div class="small">${esc(r.fecha)}</div></td>
          <td><span class="badge badge-estado ${estCls}"><i class="bi ${estIco} me-1"></i>${esc(r.estado)}</span></td>
          <td class="text-end"><div class="d-inline-flex gap-1">
            <button type="button" class="btn btn-light btn-action" data-bs-toggle="modal" data-bs-target="#modalDetalleSolicitud" data-id="${r.id}" title="Ver Detalle"><i class="bi bi-eye text-primary"></i></button>
            ${r.estado === 'Pendiente' ? `
              <button type="button" class="btn btn-light btn-action" data-resolver="${r.id}" data-estado="Aprobado" title="Aprobar"><i class="bi bi-check-lg text-success"></i></button>
              <button type="button" class="btn btn-light btn-action" data-resolver="${r.id}" data-estado="Rechazado" title="Rechazar"><i class="bi bi-x-lg text-danger"></i></button>` : ''}
          </div></td>
        </tr>`;
      }).join('') || '<tr><td colspan="6" class="text-center text-muted py-4">Sin solicitudes registradas</td></tr>';
    }

    $('selectEstudiante').addEventListener('change', () => {
      const a = asignacionesActivas.find(x => String(x.id) === $('selectEstudiante').value);
      if (!a) { $('infoEstudianteBox').style.display = 'none'; return; }
      $('infoEstudianteBox').style.display = 'block';
      $('infoCarrera').textContent = a.carrera;
      $('infoIdentificacion').textContent = a.cedula;
      $('infoEmpresa').textContent = a.empresa;
      $('infoTutor').textContent = a.tutorAcademico;
      $('badgeEstadoPractica').textContent = a.estado;
      $('infoHorasText').textContent = `${a.horasCompletadas} / ${a.horasRequeridas} hrs`;
      $('infoHorasProgreso').style.width = `${a.porcentaje}%`;
    });

    const form = $('formSolicitudCambio');
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const t = tipoActual();
      const fd = new FormData(form);
      if (t === 'tutor') fd.set('motivoId', $('selectCausaCambioTutor').value);
      else if (t === 'cancelacion') fd.set('motivoId', $('selectMotivoCancelacion').value);
      fd.set('declaracion', $('checkDeclaracion').checked ? '1' : '0');

      $('btnGuardarSolicitud').disabled = true;
      try {
        await api('POST', '/api/reasignaciones', fd);
        form.reset();
        $('infoEstudianteBox').style.display = 'none';
        actualizarBloques();
        syncContador();
        toast('Solicitud de cambio registrada exitosamente.', 'success');
        await cargarSolicitudes();
      } catch (err) {
        const det = Object.values(err.detalles || {})[0];
        toast(det ? `${err.message}: ${det}` : err.message);
      } finally {
        $('btnGuardarSolicitud').disabled = false;
      }
    });

    async function resolverSolicitud(id, estado, observacionRevision = '') {
      if (!confirm(`¿Confirma marcar esta solicitud como ${estado}?`)) return;
      try {
        await api('PATCH', `/api/reasignaciones/${id}`, { estado, observacionRevision });
        bootstrap.Modal.getInstance($('modalDetalleSolicitud'))?.hide();
        toast(`Solicitud ${estado.toLowerCase()} correctamente.`, 'success');
        await Promise.all([cargarTodo(), cargarSolicitudes()]);
      } catch (err) {
        toast(err.message);
      }
    }

    $('tbodyReasignaciones').addEventListener('click', e => {
      const btn = e.target.closest('[data-resolver]');
      if (btn) resolverSolicitud(btn.dataset.resolver, btn.dataset.estado);
    });

    $('modalDetalleSolicitud').addEventListener('show.bs.modal', ev => {
      const r = solicitudes.find(x => String(x.id) === ev.relatedTarget?.dataset.id);
      if (!r) return;
      modalId = r.id;
      $('modalEstudiante').textContent = r.estudiante;
      $('modalCarrera').textContent = `${r.carrera} • C.I. ${r.cedula}`;
      $('modalFecha').textContent = r.fecha;
      const [tipoLbl] = TIPO_INFO[r.tipoCambio] || [r.tipoCambio];
      $('modalTipo').textContent = tipoLbl;
      const [estCls] = EST_BADGE[r.estado] || ['bg-secondary'];
      $('modalBadgeEstado').innerHTML = `<span class="badge badge-estado ${estCls}">${esc(r.estado)}</span>`;
      $('modalMotivoTexto').textContent = r.detalleMotivo;
      $('textareaObservacionesCoordinador').value = r.observacionRevision || '';
      $('modalEvidenciaBox').innerHTML = r.tieneEvidencia
        ? `<a href="/api/reasignaciones/${r.id}/evidencia" target="_blank" class="text-decoration-none fw-semibold"><i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i>${esc(r.evidenciaNombre)}</a>`
        : `<span class="text-muted">${esc(r.evidenciaNombre || 'Sin archivo físico')}</span>`;
      $('modalAccionesResolucion').style.display = r.estado === 'Pendiente' ? 'flex' : 'none';
    });

    $('btnModalAprobar').addEventListener('click', () => {
      if (modalId) resolverSolicitud(modalId, 'Aprobado', $('textareaObservacionesCoordinador').value.trim());
    });
    $('btnModalRechazar').addEventListener('click', () => {
      if (modalId) resolverSolicitud(modalId, 'Rechazado', $('textareaObservacionesCoordinador').value.trim());
    });

    ['filtroTipoSolicitud', 'filtroEstadoSolicitud', 'filtroCarreraSolicitud'].forEach(id =>
      $(id).addEventListener('change', () => cargarSolicitudes().catch(err => toast(err.message)))
    );
    $('inputBuscarTabla').addEventListener('input', debounce(() => cargarSolicitudes().catch(err => toast(err.message))));
    $('btnRefrescarTabla').addEventListener('click', () => cargarSolicitudes().catch(err => toast(err.message)));
    $('btnLimpiarFiltros').addEventListener('click', () => {
      ['inputBuscarTabla', 'filtroTipoSolicitud', 'filtroEstadoSolicitud', 'filtroCarreraSolicitud'].forEach(id => $(id).value = '');
      cargarSolicitudes().catch(err => toast(err.message));
    });

    try {
      await Promise.all([cargarTodo(), cargarSolicitudes()]);
    } catch (err) {
      errorTabla($('tbodyReasignaciones'), 6, err, () => location.reload());
      if (err.status < 500) toast(err.message);
    }
  });
})();
