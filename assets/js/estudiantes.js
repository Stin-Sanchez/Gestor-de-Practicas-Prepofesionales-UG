/**
 * estudiantes.js — Conecta registro y listado de estudiantes con /api/estudiantes
 */
(function () {
  'use strict';

  const API = '/api/estudiantes';
  const ORD = ['', '1er', '2do', '3er', '4to', '5to', '6to', '7mo', '8vo', '9no', '10mo'];
  const nivel = n => `${ORD[n]} Semestre`;
  const $ = id => document.getElementById(id);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const iniciales = e => ((e.nombres[0] || '') + (e.apellidos[0] || '')).toUpperCase();
  const nReq = e => [e.reqMatricula, e.reqCreditos, e.reqSeguro, e.reqImpedimento].filter(Boolean).length;
  const debounce = (fn, ms = 300) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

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
  const consultar = p => api('GET', API + '?' + new URLSearchParams(Object.entries(p).filter(([, v]) => v !== '' && v != null)));

  // Catálogos (carreras, cantones, empresas) vienen de la BD, no del HTML.
  let _cat;
  const catalogos = () => (_cat ??= api('GET', '/api/catalogos'));
  function llenar(sel, items) {
    const ph = sel.querySelector('option[value=""]');
    sel.innerHTML = '';
    if (ph) sel.appendChild(ph);
    items.forEach(i => sel.add(new Option(i.nombre, i.id)));
  }

  function toast(msg, tipo = 'danger') {
    const el = document.createElement('div');
    el.className = `alert alert-${tipo} position-fixed top-0 end-0 m-3 shadow`;
    el.style.zIndex = 2000;
    el.textContent = msg;
    document.body.appendChild(el);
    setTimeout(() => el.remove(), 4000);
  }

  function paginar(ul, meta, ir) {
    const pages = Math.max(1, Math.ceil(meta.total / meta.perPage));
    const item = (p, html, off, act) =>
      `<li class="page-item${off ? ' disabled' : ''}${act ? ' active' : ''}"><a class="page-link" href="#" data-p="${p}">${html}</a></li>`;
    let h = item(meta.page - 1, '<i class="bi bi-chevron-left"></i>', meta.page <= 1);
    for (let p = 1; p <= pages; p++) {
      if (p === 1 || p === pages || Math.abs(p - meta.page) <= 1) h += item(p, p, false, p === meta.page);
      else if (Math.abs(p - meta.page) === 2) h += item(p, '…', true);
    }
    h += item(meta.page + 1, '<i class="bi bi-chevron-right"></i>', meta.page >= pages);
    ul.innerHTML = h;
    ul.onclick = e => {
      const a = e.target.closest('a[data-p]');
      e.preventDefault();
      if (a && !a.parentElement.classList.contains('disabled')) ir(+a.dataset.p);
    };
  }

  const rango = m => [m.total ? (m.page - 1) * m.perPage + 1 : 0, Math.min(m.page * m.perPage, m.total)];

  // ───────────── REGISTRO ─────────────
  function filaRegistro(e) {
    const n = nReq(e);
    const color = n === 4 ? 'success' : 'warning';
    const badge = { Habilitado: 'bg-success', Pendiente: 'bg-warning text-dark', Observado: 'bg-danger' }[e.estadoRequisitos];
    return `<tr data-id="${e.id}">
      <td><div class="form-check"><input class="form-check-input row-check" type="checkbox"></div></td>
      <td><span class="fw-semibold text-dark">${esc(e.cedula)}</span></td>
      <td><div class="d-flex align-items-center gap-2">
        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold" style="width:34px;height:34px;font-size:.8rem;">${esc(iniciales(e))}</div>
        <div><div class="fw-semibold text-dark">${esc(e.nombres)} ${esc(e.apellidos)}</div>
        <small class="text-muted">${esc(e.correoInstitucional)} &bull; ${esc(e.telefono)}</small></div></div></td>
      <td><div class="text-dark">${esc(e.carrera)}</div><small class="text-muted"><i class="bi bi-layers me-1"></i>${nivel(e.semestre)}</small></td>
      <td>${e.empresaPreferencia ? `<span class="badge bg-light text-dark border"><i class="bi bi-building me-1 text-primary"></i>${esc(e.empresaPreferencia)}</span>` : '<span class="text-muted small">Sin preferencia</span>'}</td>
      <td><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:6px;width:70px;"><div class="progress-bar bg-${color}" style="width:${n * 25}%;"></div></div><small class="fw-bold text-${color}">${n}/4</small></div></td>
      <td><span class="badge badge-estado ${badge}">${esc(e.estadoRequisitos)}</span></td>
      <td class="text-end"><div class="btn-group">
        <a href="?id=${e.id}" class="btn btn-sm btn-outline-secondary btn-action" title="Editar registro"><i class="bi bi-pencil"></i></a>
        <button type="button" class="btn btn-sm btn-outline-danger btn-action" data-baja="${e.id}" title="Dar de baja"><i class="bi bi-trash"></i></button>
      </div></td></tr>`;
  }

  async function registro() {
    const cat = await catalogos();
    llenar($('carreraId'), cat.carreras); llenar($('filtroCarrera'), cat.carreras);
    llenar($('ciudadId'), cat.ciudades); llenar($('empresaPreferenciaId'), cat.empresas);
    const gye = [...$('ciudadId').options].find(o => o.text === 'Guayaquil');
    if (gye) gye.defaultSelected = gye.selected = true;
    const facultad = () => {
      const c = cat.carreras.find(c => c.id == $('carreraId').value);
      $('facultad').innerHTML = `<option>${esc(c ? c.facultad : 'Se asigna según la carrera')}</option>`;
    };
    $('carreraId').addEventListener('change', facultad);

    const form = $('registroEstudianteForm');
    const editId = new URLSearchParams(location.search).get('id');
    const tbody = $('tbodyEstudiantes');
    const campos = [...form.querySelectorAll('[name]:not([type=file])')];
    let page = 1;

    // — tabla de recientes
    async function cargar(p = page) {
      page = p;
      try {
        const { data, meta } = await consultar({
          estado: 'Activo', page, perPage: 6,
          q: $('busquedaTabla').value.trim(), carreraId: $('filtroCarrera').value, estadoRequisitos: $('filtroEstado').value,
        });
        tbody.innerHTML = data.map(filaRegistro).join('') ||
          '<tr><td colspan="8" class="text-center text-muted py-4">Sin estudiantes registrados</td></tr>';
        const [a, b] = rango(meta);
        $('infoPaginacion').innerHTML = `Mostrando <strong>${a}</strong> a <strong>${b}</strong> de <strong>${meta.total}</strong> estudiantes registrados`;
        paginar($('ulPaginacion'), meta, cargar);
      } catch (err) { toast(err.message); }
    }
    async function stats() {
      const [t, h, p] = await Promise.all([
        consultar({ estado: 'Activo', perPage: 1 }),
        consultar({ estado: 'Activo', perPage: 1, estadoRequisitos: 'Habilitado' }),
        consultar({ estado: 'Activo', perPage: 1, estadoRequisitos: 'Pendiente' }),
      ]);
      $('statTotal').textContent = t.meta.total;
      $('statHab').textContent = h.meta.total;
      $('statHabPct').textContent = t.meta.total ? `${Math.round(h.meta.total * 100 / t.meta.total)}% aptos para postular` : 'Sin registros';
      $('statPend').textContent = p.meta.total;
    }
    const refrescar = () => { cargar(); stats().catch(() => {}); };

    $('busquedaTabla').addEventListener('input', debounce(() => cargar(1)));
    $('filtroCarrera').addEventListener('change', () => cargar(1));
    $('filtroEstado').addEventListener('change', () => cargar(1));
    $('btnFiltrar').addEventListener('click', () => cargar(1));
    $('btnResetFiltros').addEventListener('click', () => {
      $('busquedaTabla').value = ''; $('filtroCarrera').value = ''; $('filtroEstado').value = ''; cargar(1);
    });
    tbody.addEventListener('click', async e => {
      const b = e.target.closest('[data-baja]');
      if (!b || !confirm('¿Está seguro de dar de baja a este estudiante?')) return;
      try { await api('DELETE', `${API}/${b.dataset.baja}`); refrescar(); } catch (err) { toast(err.message); }
    });

    // — formulario
    const limpiarErrores = () => {
      form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
      form.querySelectorAll('.api-error').forEach(el => el.remove());
    };
    function pintarErrores(det) {
      Object.entries(det).forEach(([k, msg]) => {
        const el = $(k); if (!el) return;
        el.classList.add('is-invalid');
        el.insertAdjacentHTML('afterend', `<div class="invalid-feedback d-block api-error">${esc(msg)}</div>`);
      });
      const primero = form.querySelector('.is-invalid'); if (primero) primero.focus();
    }
    const leer = () => Object.fromEntries(campos.map(el => [el.name, el.type === 'checkbox' ? el.checked : el.value.trim()]));

    form.addEventListener('submit', async e => {
      e.preventDefault();
      limpiarErrores();
      const btn = $('btnGuardar'); btn.disabled = true;
      try {
        const est = editId ? await api('PUT', `${API}/${editId}`, leer()) : await api('POST', API, leer());
        $('modalExito').querySelector('h4').textContent = editId ? '¡Estudiante Actualizado!' : '¡Estudiante Registrado Exitosamente!';
        $('estadoExito').textContent = est.estadoRequisitos === 'Habilitado' ? 'Habilitado para Prácticas Preprofesionales' : `Requisitos ${est.estadoRequisitos.toLowerCase()}s`;
        bootstrap.Modal.getOrCreateInstance($('modalExito')).show();
        if (!editId) form.reset();
        refrescar();
      } catch (err) {
        if (err.status === 422) pintarErrores(err.detalles); else toast(err.message);
      } finally { btn.disabled = false; }
    });
    $('btnConfirmarDesdeModal').addEventListener('click', () => {
      bootstrap.Modal.getOrCreateInstance($('modalVistaPrevia')).hide();
      form.requestSubmit();
    });
    form.addEventListener('reset', () => { limpiarErrores(); setTimeout(facultad); });

    // — modo edición (?id=)
    if (editId) {
      api('GET', `${API}/${editId}`).then(est => {
        campos.forEach(el => { if (el.type === 'checkbox') el.checked = !!est[el.name]; else el.value = est[el.name] ?? ''; });
        facultad();
        document.querySelector('.page-header h2').textContent = 'Editar Estudiante';
        $('btnGuardar').innerHTML = '<i class="bi bi-check-circle me-1"></i> Actualizar Estudiante';
      }).catch(err => toast(err.message));
    }

    // — vista previa
    $('btnVistaPrevia').addEventListener('click', () => {
      const v = id => $(id).value.trim();
      const txt = id => $(id).options[$(id).selectedIndex]?.text || '';
      const nombres = v('nombres') || 'Nombre No Especificado', apellidos = v('apellidos') || 'Apellido';
      $('previewNombre').textContent = `${nombres} ${apellidos}`;
      $('previewCarreraSemestre').textContent = `${txt('carreraId') || 'Carrera no seleccionada'} • ${txt('semestre') || 'Semestre no seleccionado'}`;
      $('previewCedula').textContent = v('cedula') || 'Sin cédula';
      $('previewCorreo').textContent = v('correoInstitucional') || 'sin-correo@ug.edu.ec';
      $('previewTelefono').textContent = v('telefono') || 'Sin teléfono';
      $('previewDireccion').textContent = `${v('direccion') || 'Sin dirección'}, ${txt('ciudadId')}`;
      $('previewAvatar').textContent = (nombres[0] + apellidos[0]).toUpperCase();
      const todos = ['reqMatricula', 'reqCreditos', 'reqSeguro', 'reqImpedimento'].every(id => $(id).checked);
      const b = $('previewBadgeEstado');
      b.className = 'badge badge-estado ' + (todos ? 'bg-success' : 'bg-warning text-dark');
      b.textContent = todos ? 'Habilitado' : 'Requisitos Incompletos';
      const reqs = [
        ['reqMatricula', 'Matrícula vigente (2026-2027 CI)'],
        ['reqCreditos', 'Mínimo créditos aprobados (≥ 60%)'],
        ['reqSeguro', 'Seguro estudiantil vigente'],
        ['reqImpedimento', 'Certificado de no tener impedimento'],
      ];
      $('previewListaRequisitos').innerHTML = reqs.map(([id, label]) => {
        const ok = $(id).checked;
        return `<li class="list-group-item d-flex justify-content-between align-items-center px-0">
          <span><i class="bi bi-${ok ? 'check-circle-fill text-success' : 'clock-history text-warning'} me-2"></i>${label}</span>
          <span class="badge bg-${ok ? 'success' : 'warning'}-subtle text-${ok ? 'success' : 'warning'}">${ok ? 'Verificado' : 'Pendiente'}</span>
        </li>`;
      }).join('');
    });

    refrescar();
  }

  // ───────────── LISTADO ─────────────
  function filaListado(e, i) {
    const n = nReq(e), pct = n * 25, color = n === 4 ? 'success' : n >= 2 ? 'warning' : 'danger';
    const nombre = `${e.nombres} ${e.apellidos}`;
    return `<tr data-id="${e.id}">
      <td class="text-center"><input class="form-check-input row-check" type="checkbox" value="${e.id}"></td>
      <td class="text-center text-muted fw-bold">${i}</td>
      <td><code>${esc(e.cedula)}</code></td>
      <td><div class="d-flex align-items-center gap-2">
        <div class="user-avatar bg-primary text-white flex-shrink-0" style="width:32px;height:32px;font-size:.75rem;">${esc(iniciales(e))}</div>
        <div><div class="fw-semibold text-dark student-name">${esc(nombre)}</div><div class="text-muted small">${esc(e.correoInstitucional)}</div></div></div></td>
      <td><span class="text-body">${esc(e.carrera)}</span></td>
      <td><span class="badge bg-light text-dark border">${nivel(e.semestre)}</span></td>
      <td class="text-center"><span class="badge ${e.estado === 'Activo' ? 'bg-success' : 'bg-secondary'} badge-estado">${e.estado}</span></td>
      <td><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:6px;" role="progressbar" aria-valuenow="${pct}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-${color}" style="width:${pct}%;"></div></div><span class="small fw-bold text-${color}" style="min-width:36px;">${pct}%</span></div>
        <div class="small text-muted" style="font-size:.72rem;">${n} de 4 requisitos</div></td>
      <td class="text-center"><div class="d-flex justify-content-center gap-1">
        <button type="button" class="btn btn-outline-info btn-action" data-bs-toggle="modal" data-bs-target="#modalVerEstudiante" title="Ver detalle"
          data-id="${e.id}" data-nombre="${esc(nombre)}" data-cedula="${esc(e.cedula)}" data-email="${esc(e.correoInstitucional)}" data-telefono="${esc(e.telefono)}"
          data-carrera="${esc(e.carrera)}" data-facultad="${esc(e.facultad)}" data-nivel="${nivel(e.semestre)}" data-estado="${e.estado}" data-progreso="${pct}%" data-empresa="${esc(e.empresaPreferencia || 'Sin asignar')}"><i class="bi bi-eye"></i></button>
        <a href="estudiantes-registro.html?id=${e.id}" class="btn btn-outline-primary btn-action" title="Editar estudiante"><i class="bi bi-pencil"></i></a>
        ${e.estado === 'Activo' ? `<button type="button" class="btn btn-outline-danger btn-action" data-baja="${e.id}" data-nombre="${esc(nombre)}" title="Dar de baja"><i class="bi bi-trash"></i></button>` : ''}
      </div></td></tr>`;
  }

  async function listado() {
    llenar($('selectCarrera'), (await catalogos()).carreras);
    const tbody = document.querySelector('#tablaEstudiantes tbody');
    let page = 1;
    const perPage = 8;

    async function cargar(p = page) {
      page = p;
      try {
        const { data, meta } = await consultar({
          page, perPage, q: $('inputBuscar').value.trim(), carreraId: $('selectCarrera').value,
          semestre: parseInt($('selectNivel').value) || '', estado: $('selectEstado').value,
        });
        const ini = (meta.page - 1) * meta.perPage;
        tbody.innerHTML = data.map((e, i) => filaListado(e, ini + i + 1)).join('') ||
          '<tr><td colspan="9" class="text-center text-muted py-4">Sin resultados</td></tr>';
        const [a, b] = rango(meta);
        $('infoPaginacion').innerHTML = `Mostrando <strong id="inicioConteo">${a}</strong> a <strong id="finConteo">${b}</strong> de <strong>${meta.total}</strong> estudiantes`;
        paginar($('ulPaginacion'), meta, cargar);
      } catch (err) { toast(err.message); }
    }
    async function stats() {
      const [t, a] = await Promise.all([consultar({ perPage: 1 }), consultar({ perPage: 1, estado: 'Activo' })]);
      const v = document.querySelectorAll('.stat-value');
      v[0].textContent = t.meta.total; v[2].textContent = '—'; v[1].textContent = a.meta.total; v[3].textContent = t.meta.total - a.meta.total;
    }
    const refrescar = () => { cargar(); stats().catch(() => {}); };

    ['selectCarrera', 'selectNivel', 'selectEstado'].forEach(id => $(id).addEventListener('change', () => cargar(1)));
    $('inputBuscar').addEventListener('input', debounce(() => cargar(1)));
    $('btnRestablecerFiltros').addEventListener('click', () => {
      ['selectCarrera', 'selectNivel', 'selectEstado', 'inputBuscar'].forEach(id => $(id).value = ''); cargar(1);
    });
    tbody.addEventListener('click', async e => {
      const b = e.target.closest('[data-baja]');
      if (!b || !confirm(`¿Está seguro de que desea dar de baja al estudiante ${b.dataset.nombre}?`)) return;
      try { await api('DELETE', `${API}/${b.dataset.baja}`); refrescar(); } catch (err) { toast(err.message); }
    });

    // modal "Ver estudiante"
    $('modalVerEstudiante').addEventListener('show.bs.modal', ev => {
      const d = ev.relatedTarget?.dataset; if (!d) return;
      const set = (id, v) => $(id).textContent = v;
      set('modalNombre', d.nombre); set('modalCedula', d.cedula); set('modalEmail', d.email); set('modalTelefono', d.telefono);
      set('modalCarrera', d.carrera); set('modalFacultad', d.facultad); set('modalNivel', d.nivel); set('modalProgreso', d.progreso); set('modalEmpresa', d.empresa);
      set('modalTutor', 'Sin asignar'); set('modalHoras', '0 / 240 hrs');
      set('modalAvatar', d.nombre.split(' ').slice(0, 2).map(x => x[0]).join(''));
      const b = $('modalEstado'); b.textContent = d.estado;
      b.className = `badge ${d.estado === 'Activo' ? 'bg-success' : 'bg-secondary'} badge-estado`;
      $('modalBtnEditar').href = `estudiantes-registro.html?id=${d.id}`;
    });

    $('btnConfirmarExportar').addEventListener('click', () => {
      bootstrap.Modal.getInstance($('modalExportar'))?.hide();
      toast('La exportación se implementa en el módulo de Reportes.', 'info');
    });

    refrescar();
  }

  document.addEventListener('DOMContentLoaded', () => {
    const p = document.body.dataset.page;
    const init = p === 'est-registro' ? registro : p === 'est-listado' ? listado : null;
    if (init) init().catch(err => toast(err.message));
  });
})();
