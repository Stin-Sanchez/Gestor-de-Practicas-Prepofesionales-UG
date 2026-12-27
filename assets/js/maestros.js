/**
 * maestros.js — Motor CRUD declarativo para todos los catálogos maestros y vacantes (3FN)
 */
(function () {
  'use strict';

  const $ = id => document.getElementById(id);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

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
    setTimeout(() => el.remove(), 4000);
  }

  const SPECS = {
    facultades: {
      titulo: 'Facultades',
      campos: [{ name: 'nombre', label: 'Nombre de la Facultad', type: 'text', required: true }],
      cols: [['nombre', 'Facultad']],
    },
    carreras: {
      titulo: 'Carreras',
      campos: [
        { name: 'facultadId', label: 'Facultad', type: 'select', optKey: 'facultades', required: true },
        { name: 'nombre', label: 'Nombre de la Carrera', type: 'text', required: true },
        { name: 'horasRequeridas', label: 'Horas Reglamentarias', type: 'number', min: 40, max: 1000, def: 240, required: true },
      ],
      cols: [['nombre', 'Carrera'], ['facultad', 'Facultad'], ['horasRequeridas', 'Horas']],
    },
    ciudades: {
      titulo: 'Ciudades / Cantones',
      campos: [{ name: 'nombre', label: 'Nombre', type: 'text', required: true }],
      cols: [['nombre', 'Ciudad / Cantón']],
    },
    periodos: {
      titulo: 'Períodos Académicos',
      campos: [
        { name: 'codigo', label: 'Código', type: 'text', required: true, ph: '2026-2027-CI' },
        { name: 'nombre', label: 'Descripción', type: 'text', required: true, ph: '2026 - 2027 Ciclo I' },
        { name: 'fechaInicio', label: 'Fecha Inicio', type: 'date', required: true },
        { name: 'fechaFin', label: 'Fecha Fin', type: 'date', required: true },
      ],
      cols: [['codigo', 'Código'], ['nombre', 'Período'], ['fechaInicio', 'Inicio'], ['fechaFin', 'Fin']],
    },
    niveles: {
      titulo: 'Niveles / Semestres',
      campos: [
        { name: 'numero', label: 'Número', type: 'number', min: 1, max: 20, required: true },
        { name: 'nombre', label: 'Nombre', type: 'text', required: true, ph: '6to Semestre' },
        { name: 'etiqueta', label: 'Etiqueta', type: 'text', ph: 'Nivel 6 — Prácticas I' },
        { name: 'habilitaPracticas', label: 'Habilita prácticas preprofesionales', type: 'checkbox' },
      ],
      cols: [['numero', '#'], ['nombre', 'Nivel'], ['etiqueta', 'Etiqueta'], ['habilitaPracticas', 'Prácticas']],
    },
    jornadas: {
      titulo: 'Jornadas de Estudio',
      campos: [
        { name: 'nombre', label: 'Jornada', type: 'text', required: true },
        { name: 'horario', label: 'Horario', type: 'text', ph: '18:00 - 22:00' },
      ],
      cols: [['nombre', 'Jornada'], ['horario', 'Horario']],
    },
    generos: {
      titulo: 'Géneros',
      campos: [{ name: 'nombre', label: 'Nombre', type: 'text', required: true }],
      cols: [['nombre', 'Género']],
    },
    requisitos: {
      titulo: 'Requisitos Habilitantes',
      campos: [
        { name: 'codigo', label: 'Código', type: 'text', required: true, ph: 'MATRICULA' },
        { name: 'nombre', label: 'Nombre', type: 'text', required: true },
        { name: 'descripcion', label: 'Descripción', type: 'textarea' },
        { name: 'obligatorio', label: 'Requisito obligatorio para postular', type: 'checkbox', def: true },
      ],
      cols: [['codigo', 'Código'], ['nombre', 'Requisito'], ['obligatorio', 'Obligatorio']],
    },
    sectores: {
      titulo: 'Sectores',
      campos: [{ name: 'nombre', label: 'Nombre del Sector', type: 'text', required: true }],
      cols: [['nombre', 'Sector']],
    },
    estados_convenio: {
      titulo: 'Estados de Convenio',
      campos: [
        { name: 'codigo', label: 'Código', type: 'text', required: true },
        { name: 'nombre', label: 'Estado', type: 'text', required: true },
        { name: 'permiteAsignacion', label: 'Permite asignar practicantes', type: 'checkbox', def: true },
      ],
      cols: [['codigo', 'Código'], ['nombre', 'Estado'], ['permiteAsignacion', 'Permite Asignar']],
    },
    empresas: {
      titulo: 'Empresas y Convenios',
      campos: [
        { name: 'ruc', label: 'RUC (13 dígitos)', type: 'text', max: 13 },
        { name: 'nombre', label: 'Razón Social / Nombre', type: 'text', required: true },
        { name: 'sectorId', label: 'Sector', type: 'select', optKey: 'sectores', required: true },
        { name: 'ciudadId', label: 'Ciudad', type: 'select', optKey: 'ciudades', required: true },
        { name: 'estadoConvenioId', label: 'Estado Convenio', type: 'select', optKey: 'estadosConvenio', required: true },
        { name: 'direccion', label: 'Dirección', type: 'text' },
        { name: 'convenioFechaFin', label: 'Vigencia Convenio Hasta', type: 'date' },
      ],
      cols: [['nombre', 'Empresa'], ['ruc', 'RUC'], ['sector', 'Sector'], ['ciudad', 'Ciudad'], ['estadoConvenio', 'Convenio']],
    },
    tutores_empresariales: {
      titulo: 'Tutores Empresariales',
      campos: [
        { name: 'empresaId', label: 'Empresa', type: 'select', optKey: 'empresas', required: true },
        { name: 'nombres', label: 'Nombres', type: 'text', required: true },
        { name: 'apellidos', label: 'Apellidos', type: 'text', required: true },
        { name: 'cargo', label: 'Cargo', type: 'text', required: true },
        { name: 'correo', label: 'Correo', type: 'email', required: true },
        { name: 'telefono', label: 'Teléfono (09XXXXXXXX)', type: 'text', max: 10, required: true },
      ],
      cols: [['nombres', 'Nombres'], ['apellidos', 'Apellidos'], ['empresa', 'Empresa'], ['cargo', 'Cargo'], ['correo', 'Correo']],
    },
    tutores_academicos: {
      titulo: 'Tutores Académicos UG',
      campos: [
        { name: 'facultadId', label: 'Facultad', type: 'select', optKey: 'facultades', required: true },
        { name: 'cedula', label: 'Cédula', type: 'text', max: 10, required: true },
        { name: 'titulo', label: 'Título (Mgs., Ph.D.)', type: 'text' },
        { name: 'nombres', label: 'Nombres', type: 'text', required: true },
        { name: 'apellidos', label: 'Apellidos', type: 'text', required: true },
        { name: 'correo', label: 'Correo', type: 'email', required: true },
        { name: 'telefono', label: 'Teléfono (09XXXXXXXX)', type: 'text', max: 10, required: true },
        { name: 'cupoMaximo', label: 'Cupo Máximo Estudiantes', type: 'number', min: 1, max: 50, def: 10, required: true },
      ],
      cols: [['cedula', 'Cédula'], ['nombres', 'Nombres'], ['apellidos', 'Apellidos'], ['facultad', 'Facultad'], ['cupoMaximo', 'Cupo']],
    },
    areas: {
      titulo: 'Áreas de Práctica',
      campos: [{ name: 'nombre', label: 'Área / Especialidad', type: 'text', required: true }],
      cols: [['nombre', 'Área']],
    },
    modalidades: {
      titulo: 'Modalidades',
      campos: [
        { name: 'nombre', label: 'Modalidad', type: 'text', required: true },
        { name: 'descripcion', label: 'Descripción', type: 'text' },
      ],
      cols: [['nombre', 'Modalidad'], ['descripcion', 'Descripción']],
    },
    motivos_reasignacion: {
      titulo: 'Motivos de Cambio / Cancelación',
      campos: [
        { name: 'tipoCambio', label: 'Tipo de Solicitud', type: 'select', options: [['empresa', 'Cambio de empresa'], ['tutor', 'Cambio de tutor'], ['cancelacion', 'Cancelación']], required: true },
        { name: 'nombre', label: 'Motivo', type: 'text', required: true },
      ],
      cols: [['tipoCambio', 'Tipo'], ['nombre', 'Motivo']],
    },
    disposiciones_horas: {
      titulo: 'Disposiciones de Horas',
      campos: [{ name: 'nombre', label: 'Disposición', type: 'text', required: true }],
      cols: [['nombre', 'Disposición']],
    },
    tipos_documento: {
      titulo: 'Tipos de Documento',
      campos: [
        { name: 'codigo', label: 'Código', type: 'text', required: true },
        { name: 'nombre', label: 'Nombre', type: 'text', required: true },
        { name: 'obligatorio', label: 'Obligatorio en expediente', type: 'checkbox', def: true },
      ],
      cols: [['codigo', 'Código'], ['nombre', 'Documento'], ['obligatorio', 'Obligatorio']],
    },
    categorias_plantilla: {
      titulo: 'Categorías de Plantilla',
      campos: [{ name: 'nombre', label: 'Nombre', type: 'text', required: true }],
      cols: [['nombre', 'Categoría']],
    },
    criterios_rubrica: {
      titulo: 'Criterios de Rúbrica',
      campos: [
        { name: 'tipoEvaluador', label: 'Evaluador', type: 'select', options: [['academico', 'Tutor Académico'], ['empresarial', 'Tutor Empresarial']], required: true },
        { name: 'nombre', label: 'Criterio', type: 'text', required: true },
        { name: 'peso', label: 'Peso / Puntaje máximo', type: 'number', step: '0.5', min: 0.1, max: 10, def: 2, required: true },
      ],
      cols: [['tipoEvaluador', 'Evaluador'], ['nombre', 'Criterio'], ['peso', 'Peso']],
    },
    tipos_notificacion: {
      titulo: 'Tipos de Notificación',
      campos: [
        { name: 'codigo', label: 'Código', type: 'text', required: true },
        { name: 'nombre', label: 'Nombre', type: 'text', required: true },
      ],
      cols: [['codigo', 'Código'], ['nombre', 'Tipo']],
    },
    prioridades: {
      titulo: 'Prioridades',
      campos: [
        { name: 'codigo', label: 'Código', type: 'text', required: true },
        { name: 'nombre', label: 'Nombre', type: 'text', required: true },
        { name: 'plazoHoras', label: 'Plazo (horas)', type: 'number', min: 0, max: 720, def: 72, required: true },
        { name: 'colorBadge', label: 'Color Bootstrap', type: 'select', options: [['primary', 'Azul (primary)'], ['danger', 'Rojo (danger)'], ['warning', 'Amarillo (warning)'], ['info', 'Celeste (info)'], ['success', 'Verde (success)']], required: true },
      ],
      cols: [['codigo', 'Código'], ['nombre', 'Prioridad'], ['plazoHoras', 'Plazo (h)'], ['colorBadge', 'Color']],
    },
    roles: {
      titulo: 'Roles',
      campos: [
        { name: 'codigo', label: 'Código', type: 'text', required: true },
        { name: 'nombre', label: 'Nombre del Rol', type: 'text', required: true },
      ],
      cols: [['codigo', 'Código'], ['nombre', 'Rol']],
    },
    usuarios: {
      titulo: 'Usuarios del Sistema',
      campos: [
        { name: 'rolId', label: 'Rol', type: 'select', optKey: 'roles', required: true },
        { name: 'nombreCompleto', label: 'Nombre Completo', type: 'text', required: true },
        { name: 'correo', label: 'Correo', type: 'email', required: true },
        { name: 'password', label: 'Contraseña (mín. 6 caracteres; opcional al editar)', type: 'password' },
      ],
      cols: [['nombreCompleto', 'Usuario'], ['correo', 'Correo'], ['rol', 'Rol']],
    },
  };

  let catData = {};
  let modalMaestro, modalVacante;
  let actual = { catalogo: null, id: null, rows: [] };
  let vacantes = [];

  const refrescarCatalogos = async () => { catData = await api('GET', '/api/catalogos'); };

  function renderCampo(f, valor) {
    const val = valor ?? f.def ?? '';
    if (f.type === 'checkbox') {
      return `<div class="form-check mt-2">
        <input class="form-check-input" type="checkbox" id="mf_${f.name}" name="${f.name}" ${val ? 'checked' : ''}>
        <label class="form-check-label" for="mf_${f.name}">${esc(f.label)}</label>
      </div>`;
    }
    if (f.type === 'select') {
      const opts = f.options
        ? f.options.map(([v, t]) => `<option value="${esc(v)}" ${String(val) === String(v) ? 'selected' : ''}>${esc(t)}</option>`).join('')
        : (catData[f.optKey] || []).map(i => `<option value="${i.id}" ${String(val) === String(i.id) ? 'selected' : ''}>${esc(i.nombre)}${i.empresa ? ` (${esc(i.empresa)})` : ''}</option>`).join('');
      return `<div class="mb-3"><label class="form-label" for="mf_${f.name}">${esc(f.label)}${f.required ? ' <span class="text-danger">*</span>' : ''}</label>
        <select class="form-select" id="mf_${f.name}" name="${f.name}" ${f.required ? 'required' : ''}><option value="">Seleccione...</option>${opts}</select></div>`;
    }
    if (f.type === 'textarea') {
      return `<div class="mb-3"><label class="form-label" for="mf_${f.name}">${esc(f.label)}</label>
        <textarea class="form-control" id="mf_${f.name}" name="${f.name}" rows="2">${esc(val)}</textarea></div>`;
    }
    return `<div class="mb-3"><label class="form-label" for="mf_${f.name}">${esc(f.label)}${f.required ? ' <span class="text-danger">*</span>' : ''}</label>
      <input class="form-control" type="${f.type}" id="mf_${f.name}" name="${f.name}" value="${esc(val)}"
        ${f.ph ? `placeholder="${esc(f.ph)}"` : ''} ${f.max ? `maxlength="${f.max}"` : ''}
        ${f.min !== undefined ? `min="${f.min}"` : ''} ${f.step ? `step="${f.step}"` : ''} ${f.required ? 'required' : ''}></div>`;
  }

  function renderTabla(catalogo) {
    const spec = SPECS[catalogo];
    const q = $('maestroBuscar').value.trim().toLowerCase();
    const rows = actual.rows.filter(r => !q || JSON.stringify(r).toLowerCase().includes(q));
    $('maestroHead').innerHTML = `<tr>${spec.cols.map(([, h]) => `<th>${esc(h)}</th>`).join('')}<th>Estado</th><th class="text-end">Acciones</th></tr>`;
    $('maestroBody').innerHTML = rows.map(r => `<tr>
      ${spec.cols.map(([k]) => {
        const v = r[k];
        if (typeof v === 'boolean') return `<td><span class="badge ${v ? 'bg-info-subtle text-info' : 'bg-light text-muted'}">${v ? 'Sí' : 'No'}</span></td>`;
        return `<td>${esc(v ?? '—')}</td>`;
      }).join('')}
      <td><span class="badge ${r.activo ? 'bg-success' : 'bg-secondary'}">${r.activo ? 'Activo' : 'Inactivo'}</span></td>
      <td class="text-end">
        <button type="button" class="btn btn-sm btn-outline-primary btn-action me-1" data-editar="${r.id}" title="Editar"><i class="bi bi-pencil"></i></button>
        <button type="button" class="btn btn-sm btn-outline-${r.activo ? 'danger' : 'success'} btn-action" data-toggle="${r.id}" data-activo="${r.activo ? 0 : 1}" title="${r.activo ? 'Desactivar' : 'Reactivar'}">
          <i class="bi bi-${r.activo ? 'slash-circle' : 'check-circle'}"></i>
        </button>
      </td></tr>`).join('') || `<tr><td colspan="${spec.cols.length + 2}" class="text-center text-muted py-4">Sin registros</td></tr>`;
  }

  async function cargarCatalogo(catalogo) {
    actual.catalogo = catalogo;
    const spec = SPECS[catalogo];
    $('tituloCatalogoActivo').textContent = spec.titulo;
    const res = await api('GET', `/api/maestros/${catalogo}`);
    actual.rows = res.data;
    renderTabla(catalogo);
  }

  function abrirModalMaestro(id = null) {
    actual.id = id;
    const spec = SPECS[actual.catalogo];
    const row = id ? actual.rows.find(r => r.id === id) : null;
    $('modalMaestroTitulo').textContent = `${row ? 'Editar' : 'Nuevo'}: ${spec.titulo}`;
    $('maestroCampos').innerHTML = spec.campos.map(f => renderCampo(f, row ? row[f.name] : undefined)).join('');
    modalMaestro.show();
  }

  // ───────── VACANTES (3FN) ─────────
  async function cargarVacantes() {
    if (!$('panelVacantes')) return;
    const res = await api('GET', '/api/vacantes?todas=1');
    vacantes = res.data;
    $('tbodyVacantesAdmin').innerHTML = vacantes.map(v => `<tr>
      <td><div class="fw-semibold">${esc(v.cargo)}</div><small class="text-muted">${esc(v.carrerasAfines)}</small></td>
      <td><div>${esc(v.empresa)}</div><small class="text-muted">${esc(v.tutorEmpresarial)}</small></td>
      <td><div>${esc(v.area)}</div><small class="text-muted">${esc(v.modalidad)} • ${esc(v.periodo)}</small></td>
      <td class="text-center"><span class="badge bg-primary">${v.cupos}</span></td>
      <td>${esc(v.fechaLimite)}</td>
      <td><span class="badge ${v.activa ? 'bg-success' : 'bg-secondary'}">${v.activa ? 'Activa' : 'Cerrada'}</span></td>
      <td class="text-end">
        <button type="button" class="btn btn-sm btn-outline-primary btn-action me-1" data-vac-edit="${v.id}" title="Editar"><i class="bi bi-pencil"></i></button>
        <button type="button" class="btn btn-sm btn-outline-${v.activa ? 'danger' : 'success'} btn-action" data-vac-toggle="${v.id}" data-activa="${v.activa ? 0 : 1}" title="${v.activa ? 'Cerrar' : 'Reactivar'}">
          <i class="bi bi-${v.activa ? 'slash-circle' : 'check-circle'}"></i>
        </button>
      </td></tr>`).join('') || '<tr><td colspan="7" class="text-center text-muted py-4">Sin vacantes registradas</td></tr>';
  }

  function llenarSelect(sel, items, txtFn = i => i.nombre) {
    sel.innerHTML = '<option value="">Seleccione...</option>' + items.map(i => `<option value="${i.id}">${esc(txtFn(i))}</option>`).join('');
  }

  function abrirModalVacante(id = null) {
    const v = id ? vacantes.find(x => x.id === id) : null;
    $('vacId').value = v ? v.id : '';
    $('modalVacanteTitulo').textContent = v ? 'Editar Vacante' : 'Nueva Vacante';
    llenarSelect($('vacEmpresaId'), catData.empresas || []);
    llenarSelect($('vacAreaId'), catData.areas || []);
    llenarSelect($('vacModalidadId'), catData.modalidades || []);
    llenarSelect($('vacPeriodoId'), catData.periodos || []);
    llenarSelect($('vacTutorId'), catData.tutoresEmpresariales || [], t => `${t.nombre} (${t.empresa})`);

    $('vacCarrerasBox').innerHTML = (catData.carreras || []).map(c => `<div class="form-check">
      <input class="form-check-input vac-carrera-chk" type="checkbox" id="vc_${c.id}" value="${c.id}" ${v?.carreraIds?.includes(c.id) ? 'checked' : ''}>
      <label class="form-check-label small" for="vc_${c.id}">${esc(c.nombre)}</label></div>`).join('');

    $('vacEmpresaId').value = v?.empresaId || '';
    $('vacAreaId').value = v?.areaId || '';
    $('vacModalidadId').value = v?.modalidadId || '';
    $('vacPeriodoId').value = v?.periodoId || (catData.periodos?.[0]?.id ?? '');
    $('vacTutorId').value = v?.tutorEmpresarialId || '';
    $('vacCargo').value = v?.cargo || '';
    $('vacUbicacion').value = v?.ubicacion || '';
    $('vacCupos').value = v?.cupos ?? 2;
    $('vacFechaLimite').value = v?.fechaLimite || '';
    $('vacRequisitos').value = (v?.requisitos || []).join('\n');
    modalVacante.show();
  }

  document.addEventListener('DOMContentLoaded', async () => {
    const catalogos = (document.body.dataset.catalogs || '').split(',').map(x => x.trim()).filter(Boolean);
    modalMaestro = new bootstrap.Modal($('modalMaestro'));
    if ($('modalVacante')) modalVacante = new bootstrap.Modal($('modalVacante'));

    try {
      await refrescarCatalogos();
      if (catalogos.length) {
        $('maestroTabs').innerHTML = catalogos.map((c, idx) =>
          `<li class="nav-item"><button type="button" class="nav-link${idx === 0 ? ' active' : ''}" data-cat="${c}">${esc(SPECS[c].titulo)}</button></li>`
        ).join('');
        await cargarCatalogo(catalogos[0]);
      }
      await cargarVacantes();
    } catch (err) {
      toast(err.message);
    }

    $('maestroTabs').addEventListener('click', e => {
      const btn = e.target.closest('[data-cat]');
      if (!btn) return;
      $('maestroTabs').querySelectorAll('.nav-link').forEach(x => x.classList.remove('active'));
      btn.classList.add('active');
      $('maestroBuscar').value = '';
      cargarCatalogo(btn.dataset.cat).catch(err => toast(err.message));
    });

    $('maestroBuscar').addEventListener('input', () => renderTabla(actual.catalogo));
    $('btnNuevoMaestro').addEventListener('click', () => abrirModalMaestro(null));

    $('maestroBody').addEventListener('click', async e => {
      const ed = e.target.closest('[data-editar]');
      if (ed) return abrirModalMaestro(+ed.dataset.editar);
      const tg = e.target.closest('[data-toggle]');
      if (!tg) return;
      try {
        await api('PATCH', `/api/maestros/${actual.catalogo}/${tg.dataset.toggle}`, { activo: tg.dataset.activo === '1' });
        await Promise.all([refrescarCatalogos(), cargarCatalogo(actual.catalogo)]);
        toast('Estado actualizado.', 'success');
      } catch (err) { toast(err.message); }
    });

    $('formMaestro').addEventListener('submit', async e => {
      e.preventDefault();
      const spec = SPECS[actual.catalogo];
      const payload = Object.fromEntries(spec.campos.map(f => {
        const el = $(`mf_${f.name}`);
        return [f.name, f.type === 'checkbox' ? el.checked : el.value.trim()];
      }));
      try {
        if (actual.id) await api('PUT', `/api/maestros/${actual.catalogo}/${actual.id}`, payload);
        else await api('POST', `/api/maestros/${actual.catalogo}`, payload);
        modalMaestro.hide();
        await Promise.all([refrescarCatalogos(), cargarCatalogo(actual.catalogo)]);
        toast('Registro guardado correctamente.', 'success');
      } catch (err) {
        const det = Object.values(err.detalles || {})[0];
        toast(det ? `${err.message}: ${det}` : err.message);
      }
    });

    if ($('panelVacantes')) {
      $('btnNuevaVacante').addEventListener('click', () => abrirModalVacante(null));
      $('tbodyVacantesAdmin').addEventListener('click', async e => {
        const ed = e.target.closest('[data-vac-edit]');
        if (ed) return abrirModalVacante(+ed.dataset.vacEdit);
        const tg = e.target.closest('[data-vac-toggle]');
        if (!tg) return;
        try {
          await api('PATCH', `/api/vacantes/${tg.dataset.vacToggle}`, { activa: tg.dataset.activa === '1' });
          await cargarVacantes();
          toast('Estado de vacante actualizado.', 'success');
        } catch (err) { toast(err.message); }
      });

      $('formVacante').addEventListener('submit', async e => {
        e.preventDefault();
        const payload = {
          empresaId: $('vacEmpresaId').value,
          areaId: $('vacAreaId').value,
          modalidadId: $('vacModalidadId').value,
          periodoId: $('vacPeriodoId').value,
          tutorEmpresarialId: $('vacTutorId').value,
          cargo: $('vacCargo').value.trim(),
          ubicacion: $('vacUbicacion').value.trim(),
          cupos: $('vacCupos').value,
          fechaLimite: $('vacFechaLimite').value,
          carreraIds: [...document.querySelectorAll('.vac-carrera-chk:checked')].map(x => +x.value),
          requisitos: $('vacRequisitos').value,
        };
        const id = $('vacId').value;
        try {
          if (id) await api('PUT', `/api/vacantes/${id}`, payload);
          else await api('POST', '/api/vacantes', payload);
          modalVacante.hide();
          await cargarVacantes();
          toast('Vacante guardada.', 'success');
        } catch (err) {
          const det = Object.values(err.detalles || {})[0];
          toast(det ? `${err.message}: ${det}` : err.message);
        }
      });
    }
  });
})();
