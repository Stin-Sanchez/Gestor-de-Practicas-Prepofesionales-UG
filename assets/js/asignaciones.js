/**
 * asignaciones.js — Conecta asignacion-asignar.html y asignacion-estado.html con /api/asignaciones (3FN)
 */
(function () {
  'use strict';

  const $ = id => document.getElementById(id);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const debounce = (fn, ms = 250) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

  async function api(metodo, url, body) {
    const r = await fetch(url, {
      method: metodo,
      headers: body ? { 'Content-Type': 'application/json' } : {},
      body: body ? JSON.stringify(body) : undefined,
    });
    const data = await r.json().catch(() => ({}));
    if (!r.ok) throw Object.assign(new Error(data.error || 'Error de servidor'), { status: r.status, detalles: data.detalles || {} });
    return data;
  }

  function toast(msg, tipo = 'danger') {
    const el = document.createElement('div');
    el.className = `alert alert-${tipo} position-fixed top-0 end-0 m-3 shadow`;
    el.style.zIndex = 2000;
    el.textContent = msg;
    document.body.appendChild(el);
    setTimeout(() => el.remove(), 4500);
  }

  function llenar(sel, items, txtFn = i => i.nombre) {
    const ph = sel.querySelector('option[value=""]');
    sel.innerHTML = '';
    if (ph) sel.appendChild(ph);
    items.forEach(i => sel.add(new Option(txtFn(i), i.id)));
  }

  function fechaCorta(iso) {
    const [y, m, d] = String(iso || '').split('-');
    return y && m && d ? `${d}/${m}/${y}` : iso;
  }

  const BADGE = {
    'En Progreso': ['bg-warning text-dark', 'bi-hourglass-split'],
    Pendiente: ['bg-danger', 'bi-pause-circle-fill'],
    Completada: ['bg-success', 'bi-check-circle-fill'],
    Cancelada: ['bg-secondary', 'bi-x-octagon'],
  };

  let cat = {};
  let asignaciones = [];

  // ───────────── ASIGNAR EMPRESA / TUTOR ─────────────
  async function asignarPage() {
    const [catRes, estRes] = await Promise.all([
      api('GET', '/api/catalogos'),
      api('GET', '/api/estudiantes?estado=Activo&perPage=100'),
    ]);
    cat = catRes;
    const habs = estRes.data.filter(e => e.estadoRequisitos === 'Habilitado');
    const emps = cat.empresas.filter(e => e.permiteAsignacion);

    llenar($('selectEstudiante'), habs, e => `${e.nombres} ${e.apellidos} — C.I. ${e.cedula} (${e.carrera})`);
    llenar($('selectEmpresa'), emps, e => `${e.nombre} (${e.estadoConvenio})`);
    llenar($('filtroEmpresa'), cat.empresas);
    llenar($('selectTutorAcademico'), cat.tutoresAcademicos, t => `${t.nombre} (${t.facultad})`);
    llenar($('selectPeriodo'), cat.periodos);
    llenar($('selectModalidad'), cat.modalidades);
    if (cat.periodos[0]) $('selectPeriodo').value = cat.periodos[0].id;
    if (cat.modalidades[0]) $('selectModalidad').value = cat.modalidades[0].id;

    $('statAsigEmpresas').textContent = emps.length;
    $('statAsigTutores').textContent = cat.tutoresAcademicos.length;

    const actualizarTutoresEmp = (empId, seleccionado = '') => {
      const lista = empId ? cat.tutoresEmpresariales.filter(t => String(t.empresaId) === String(empId)) : cat.tutoresEmpresariales;
      llenar($('selectTutorEmpresarial'), lista, t => `${t.nombre} — ${t.cargo}`);
      if (seleccionado) $('selectTutorEmpresarial').value = seleccionado;
    };
    actualizarTutoresEmp('');
    $('selectEmpresa').addEventListener('change', () => actualizarTutoresEmp($('selectEmpresa').value));

    $('searchEstudianteInput').addEventListener('input', () => {
      const term = $('searchEstudianteInput').value.toLowerCase().trim();
      if (!term) return;
      const opt = [...$('selectEstudiante').options].find((o, idx) => idx > 0 && o.text.toLowerCase().includes(term));
      if (opt) $('selectEstudiante').value = opt.value;
    });

    async function cargar() {
      const p = new URLSearchParams(Object.entries({
        q: $('busquedaTabla').value.trim(),
        estado: $('filtroEstado').value,
        empresaId: $('filtroEmpresa').value,
      }).filter(([, v]) => v !== ''));
      const res = await api('GET', '/api/asignaciones' + (p.toString() ? `?${p}` : ''));
      asignaciones = res.data;
      $('statAsigActivas').textContent = res.meta.enProgreso;
      $('statAsigPendientes').textContent = res.meta.pendientes;
      $('badgeTotalAsig').textContent = `${asignaciones.length} registro${asignaciones.length === 1 ? '' : 's'}`;

      $('tbodyAsignaciones').innerHTML = asignaciones.map(a => {
        const [cls, ico] = BADGE[a.estado] || ['bg-secondary', 'bi-circle'];
        return `<tr>
          <td><div class="fw-bold text-dark">${esc(a.estudiante)}</div>
            <div class="text-muted small"><i class="bi bi-mortarboard-fill me-1 text-primary"></i>${esc(a.carrera)} &bull; C.I. ${esc(a.cedula)}</div></td>
          <td><div class="fw-semibold text-dark">${esc(a.empresa)}</div>
            <div class="text-muted small"><i class="bi bi-geo-alt-fill me-1 text-danger"></i>${esc(a.sucursal)}</div></td>
          <td><div class="fw-medium text-dark">${esc(a.tutorAcademico)}</div><div class="text-muted small">${esc(a.facultad)}</div></td>
          <td><div class="fw-medium text-dark">${esc(a.tutorEmpresarial)}</div><div class="text-muted small">${esc(a.tutorCargo)}</div></td>
          <td><div class="small fw-semibold text-dark">${esc(fechaCorta(a.fechaInicio))} — ${esc(fechaCorta(a.fechaFin))}</div>
            <div class="badge bg-light text-secondary border mt-1">${a.horasCompletadas} / ${a.horasRequeridas} hrs</div></td>
          <td class="text-center"><span class="badge badge-estado ${cls}"><i class="bi ${ico} me-1"></i>${esc(a.estado)}</span></td>
          <td class="text-end"><div class="d-inline-flex gap-1">
            <button type="button" class="btn btn-sm btn-outline-primary btn-action" data-ver="${a.id}" data-bs-toggle="modal" data-bs-target="#modalDetalleAsignacion" title="Ver detalles"><i class="bi bi-eye"></i></button>
            <button type="button" class="btn btn-sm btn-outline-secondary btn-action" data-edit="${a.id}" title="Editar"><i class="bi bi-pencil"></i></button>
          </div></td></tr>`;
      }).join('') || '<tr><td colspan="7" class="text-center text-muted py-4">Sin asignaciones registradas</td></tr>';
    }

    const form = $('formAsignacion');
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const id = $('asignacionId').value;
      const payload = {
        estudianteId: $('selectEstudiante').value,
        empresaId: $('selectEmpresa').value,
        tutorAcademicoId: $('selectTutorAcademico').value,
        tutorEmpresarialId: $('selectTutorEmpresarial').value,
        periodoId: $('selectPeriodo').value,
        modalidadId: $('selectModalidad').value,
        fechaInicio: $('fechaInicio').value,
        fechaFin: $('fechaFin').value,
        horasRequeridas: $('horasAsignadas').value,
        observaciones: $('observaciones').value.trim(),
        estado: id ? (asignaciones.find(x => String(x.id) === id)?.estado || 'En Progreso') : 'En Progreso',
      };
      $('btnGuardarAsig').disabled = true;
      try {
        if (id) await api('PUT', `/api/asignaciones/${id}`, payload);
        else await api('POST', '/api/asignaciones', payload);
        form.reset();
        $('asignacionId').value = '';
        $('selectEstudiante').disabled = false;
        $('tituloFormAsignacion').innerHTML = '<i class="bi bi-person-plus-fill"></i> Nueva Asignación de Práctica';
        toast('Asignación guardada correctamente.', 'success');
        await cargar();
      } catch (err) {
        const det = Object.values(err.detalles || {})[0];
        toast(det ? `${err.message}: ${det}` : err.message);
      } finally {
        $('btnGuardarAsig').disabled = false;
      }
    });

    $('btnCancelarAsig').addEventListener('click', () => {
      $('asignacionId').value = '';
      $('selectEstudiante').disabled = false;
      $('tituloFormAsignacion').innerHTML = '<i class="bi bi-person-plus-fill"></i> Nueva Asignación de Práctica';
    });

    $('tbodyAsignaciones').addEventListener('click', e => {
      const ed = e.target.closest('[data-edit]');
      if (!ed) return;
      const a = asignaciones.find(x => String(x.id) === ed.dataset.edit);
      if (!a) return;
      $('asignacionId').value = a.id;
      $('selectEstudiante').value = a.estudianteId;
      $('selectEstudiante').disabled = true;
      $('selectEmpresa').value = a.empresaId;
      actualizarTutoresEmp(a.empresaId, a.tutorEmpresarialId);
      $('selectTutorAcademico').value = a.tutorAcademicoId;
      $('selectPeriodo').value = a.periodoId;
      $('selectModalidad').value = a.modalidadId;
      $('fechaInicio').value = a.fechaInicio;
      $('fechaFin').value = a.fechaFin;
      $('horasAsignadas').value = a.horasRequeridas;
      $('observaciones').value = a.observaciones;
      $('tituloFormAsignacion').innerHTML = `<i class="bi bi-pencil-square"></i> Editando Asignación: ${esc(a.estudiante)}`;
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    $('modalDetalleAsignacion').addEventListener('show.bs.modal', ev => {
      const a = asignaciones.find(x => String(x.id) === ev.relatedTarget?.dataset.ver);
      if (!a) return;
      $('modalDetalleEstudiante').textContent = `${a.estudiante} (${a.cedula})`;
      $('modalDetalleEmpresa').textContent = `${a.empresa} — ${a.sucursal}`;
      $('modalDetalleTutores').textContent = `Académico: ${a.tutorAcademico} | Empresarial: ${a.tutorEmpresarial}`;
      $('modalDetallePeriodo').textContent = `${a.periodo} • ${a.modalidad} (${fechaCorta(a.fechaInicio)} a ${fechaCorta(a.fechaFin)})`;
      const [cls] = BADGE[a.estado] || ['bg-secondary'];
      $('modalDetalleEstado').className = `badge badge-estado ${cls}`;
      $('modalDetalleEstado').textContent = a.estado;
      $('modalDetalleObs').textContent = a.observaciones || 'Sin observaciones registradas.';
    });

    $('busquedaTabla').addEventListener('input', debounce(() => cargar().catch(err => toast(err.message))));
    $('filtroEstado').addEventListener('change', () => cargar().catch(err => toast(err.message)));
    $('filtroEmpresa').addEventListener('change', () => cargar().catch(err => toast(err.message)));
    $('btnLimpiarFiltrosAsig').addEventListener('click', () => {
      $('busquedaTabla').value = ''; $('filtroEstado').value = ''; $('filtroEmpresa').value = '';
      cargar().catch(err => toast(err.message));
    });

    await cargar();
  }

  // ───────────── ESTADO DE LA PRÁCTICA ─────────────
  async function estadoPage() {
    cat = await api('GET', '/api/catalogos');
    llenar($('filtroCarreraSelect'), cat.carreras);

    async function cargar() {
      const p = new URLSearchParams(Object.entries({
        q: $('busquedaTabla').value.trim(),
        estado: $('filtroEstadoSelect').value,
        carreraId: $('filtroCarreraSelect').value,
      }).filter(([, v]) => v !== ''));
      const res = await api('GET', '/api/asignaciones' + (p.toString() ? `?${p}` : ''));
      asignaciones = res.data;

      $('statEstTotal').textContent = res.meta.total;
      $('statEstProgreso').textContent = res.meta.enProgreso;
      $('statEstCompletadas').textContent = res.meta.completadas;
      $('statEstPendientes').textContent = res.meta.pendientes;
      $('infoEstadoPractica').textContent = `Mostrando ${asignaciones.length} práctica${asignaciones.length === 1 ? '' : 's'} asignada${asignaciones.length === 1 ? '' : 's'}`;

      const activas = asignaciones.filter(a => a.estado !== 'Cancelada');
      llenar($('selectEstudianteAvance'), activas, a => `${a.estudiante} — ${a.empresa} (${a.horasCompletadas}/${a.horasRequeridas}h)`);

      $('tbodyEstadoPractica').innerHTML = asignaciones.map(a => {
        const [cls, ico] = BADGE[a.estado] || ['bg-secondary', 'bi-circle'];
        const barColor = a.porcentaje === 100 ? 'bg-success' : a.porcentaje === 0 ? 'bg-danger' : 'bg-primary';
        const ini = a.estudiante.split(' ').slice(0, 2).map(x => x[0] || '').join('').toUpperCase();
        return `<tr>
          <td><div class="d-flex align-items-center gap-2">
            <div class="rounded-circle bg-primary bg-opacity-10 text-primary fw-bold d-flex align-items-center justify-content-center" style="width:36px;height:36px;font-size:.8rem;">${esc(ini)}</div>
            <div><div class="fw-semibold text-dark">${esc(a.estudiante)}</div><small class="text-muted">${esc(a.carrera)} &bull; C.I. ${esc(a.cedula)}</small></div>
          </div></td>
          <td><div class="fw-semibold text-dark">${esc(a.empresa)}</div><small class="text-muted">${esc(a.modalidad)}</small></td>
          <td><div class="fw-semibold text-dark">${esc(a.tutorAcademico)}</div><small class="text-muted">Emp.: ${esc(a.tutorEmpresarial)}</small></td>
          <td><div class="small fw-bold mb-1">${a.porcentaje}%</div><div class="progress" style="height:6px;"><div class="progress-bar ${barColor}" style="width:${a.porcentaje}%"></div></div></td>
          <td><span class="fw-bold text-dark">${a.horasCompletadas}</span> <span class="text-muted">/ ${a.horasRequeridas} hrs</span></td>
          <td><span class="badge badge-estado ${cls}"><i class="bi ${ico} me-1"></i>${esc(a.estado)}</span></td>
          <td>${esc(fechaCorta(a.fechaInicio))}</td>
          <td class="text-end"><button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalDetallePractica" data-id="${a.id}"><i class="bi bi-eye"></i> Detalle</button></td>
        </tr>`;
      }).join('') || '<tr><td colspan="8" class="text-center text-muted py-4">Sin prácticas registradas</td></tr>';
    }

    $('modalDetallePractica').addEventListener('show.bs.modal', ev => {
      const a = asignaciones.find(x => String(x.id) === ev.relatedTarget?.dataset.id);
      if (!a) return;
      $('detAsignacionId').value = a.id;
      $('detNombre').textContent = a.estudiante;
      $('detCedula').textContent = a.cedula;
      $('detCarrera').textContent = a.carrera;
      $('detCorreo').textContent = a.correoInstitucional;
      $('detEmpresa').textContent = a.empresa;
      $('detSucursal').textContent = a.sucursal;
      $('detTutor').textContent = a.tutorAcademico;
      $('detSupervisor').textContent = a.tutorEmpresarial;
      $('detFechaInicio').textContent = fechaCorta(a.fechaInicio);
      $('detFechaFin').textContent = fechaCorta(a.fechaFin);
      $('detHorasCompletadas').textContent = a.horasCompletadas;
      $('detHorasReqLabel').textContent = `/ ${a.horasRequeridas} Horas`;
      $('detPorcentajeTexto').textContent = `${a.porcentaje}%`;
      $('detProgressBar').style.width = `${a.porcentaje}%`;
      const [cls] = BADGE[a.estado] || ['bg-secondary'];
      $('detEstadoBadge').innerHTML = `<span class="badge badge-estado ${cls}">${esc(a.estado)}</span>`;
      $('inputSumarHoras').value = 0;
      $('selectNuevoEstadoModal').value = '';
      $('textareaObservaciones').value = '';
    });

    $('formActualizarDetalle').addEventListener('submit', async e => {
      e.preventDefault();
      const id = $('detAsignacionId').value;
      try {
        await api('POST', `/api/asignaciones/${id}/horas`, {
          horas: $('inputSumarHoras').value || 0,
          estado: $('selectNuevoEstadoModal').value,
          actividad: $('textareaObservaciones').value.trim(),
          observacion: $('textareaObservaciones').value.trim(),
        });
        bootstrap.Modal.getInstance($('modalDetallePractica'))?.hide();
        toast('Avance y estado actualizados.', 'success');
        await cargar();
      } catch (err) {
        toast(err.message);
      }
    });

    $('formRegistroAvance').addEventListener('submit', async e => {
      e.preventDefault();
      const id = $('selectEstudianteAvance').value;
      if (!id) return toast('Seleccione una práctica activa.');
      try {
        await api('POST', `/api/asignaciones/${id}/horas`, {
          horas: $('inputHorasReportar').value,
          estado: $('selectEstadoAvance').value,
          actividad: $('inputDetalleAvance').value.trim(),
          observacion: $('inputDetalleAvance').value.trim(),
        });
        bootstrap.Modal.getInstance($('modalActualizarEstado'))?.hide();
        e.target.reset();
        toast('Horas registradas correctamente.', 'success');
        await cargar();
      } catch (err) {
        toast(err.message);
      }
    });

    $('busquedaTabla').addEventListener('input', debounce(() => cargar().catch(err => toast(err.message))));
    $('filtroEstadoSelect').addEventListener('change', () => cargar().catch(err => toast(err.message)));
    $('filtroCarreraSelect').addEventListener('change', () => cargar().catch(err => toast(err.message)));
    $('btnRestablecerFiltros').addEventListener('click', () => {
      $('busquedaTabla').value = ''; $('filtroEstadoSelect').value = ''; $('filtroCarreraSelect').value = '';
      cargar().catch(err => toast(err.message));
    });

    await cargar();
  }

  document.addEventListener('DOMContentLoaded', () => {
    const p = document.body.dataset.page;
    const init = p === 'asig-asignar' ? asignarPage : p === 'asig-estado' ? estadoPage : null;
    if (init) init().catch(err => toast(err.message));
  });
})();
