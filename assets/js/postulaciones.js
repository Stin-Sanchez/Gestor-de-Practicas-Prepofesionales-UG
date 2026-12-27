/**
 * postulaciones.js — Conecta vacantes y postulaciones con /api/vacantes y /api/postulaciones (3FN)
 */
(function () {
  'use strict';

  const $ = id => document.getElementById(id);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const debounce = (fn, ms = 250) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

  const ICONOS_EMPRESA = {
    'Holcim Ecuador': ['bi-buildings-fill', 'danger'],
    'Banco Pichincha': ['bi-bank2', 'warning'],
    'Pronaca': ['bi-shield-check', 'success'],
    'Nestlé Ecuador': ['bi-cup-hot-fill', 'danger'],
  };
  function iconoEmpresa(nombre) {
    if (ICONOS_EMPRESA[nombre]) return ICONOS_EMPRESA[nombre];
    if (nombre.includes('CNT')) return ['bi-router-fill', 'info'];
    if (nombre.includes('CNEL')) return ['bi-lightning-charge-fill', 'warning'];
    return ['bi-building', 'primary'];
  }

  function fechaCorta(iso) {
    const [y, m, d] = String(iso || '').split('-');
    return y && m && d ? `${d}/${m}/${y}` : iso;
  }

  async function api(metodo, url, body) {
    const esForm = body instanceof FormData;
    const r = await fetch(url, {
      method: metodo,
      headers: body && !esForm ? { 'Content-Type': 'application/json' } : {},
      body: body ? (esForm ? body : JSON.stringify(body)) : undefined,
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

  function llenar(sel, items, valFn = i => i.id, txtFn = i => i.nombre) {
    const ph = sel.querySelector('option[value=""]');
    sel.innerHTML = '';
    if (ph) sel.appendChild(ph);
    items.forEach(i => sel.add(new Option(txtFn(i), valFn(i))));
  }

  const BADGE_REQ = { Habilitado: 'bg-success', Pendiente: 'bg-warning text-dark', Observado: 'bg-danger' };
  const BADGE_POST = {
    Aprobada: ['bg-success', 'bi-check-circle-fill'],
    Pendiente: ['bg-warning text-dark', 'bi-clock-history'],
    Rechazada: ['bg-danger', 'bi-x-circle-fill'],
    Cancelada: ['bg-secondary', 'bi-dash-circle'],
  };

  let estudiantes = [];
  let vacantes = [];
  let postulaciones = [];

  const estudianteActual = () => estudiantes.find(e => String(e.id) === $('selectEstudiantePostulante').value) || null;

  function renderEstudianteActivo() {
    const est = estudianteActual();
    const badge = $('badgeRequisitosActivo');
    if (!est) {
      $('infoEstudianteActivo').textContent = 'Sin estudiantes activos registrados';
      badge.className = 'badge badge-estado bg-secondary';
      badge.textContent = '—';
      return;
    }
    sessionStorage.setItem('postulacionEstudianteId', String(est.id));
    $('infoEstudianteActivo').textContent = `${est.carrera} • ${est.nivel} (${est.jornada}) • C.I. ${est.cedula}`;
    badge.className = `badge badge-estado ${BADGE_REQ[est.estadoRequisitos] || 'bg-secondary'} flex-shrink-0`;
    badge.textContent = est.estadoRequisitos;
  }

  function renderVacantes() {
    const activasIds = new Set(
      postulaciones.filter(p => p.estado === 'Pendiente' || p.estado === 'Aprobada').map(p => p.vacanteId)
    );
    $('contadorVacantes').textContent = `Mostrando ${vacantes.length} vacante${vacantes.length === 1 ? '' : 's'}`;
    $('gridVacantes').innerHTML = vacantes.map(v => {
      const [icono, color] = iconoEmpresa(v.empresa);
      const yaPostulado = activasIds.has(v.id);
      const sinCupos = v.cupos < 1;
      const btnDisabled = yaPostulado || sinCupos ? 'disabled' : '';
      const btnTexto = yaPostulado ? '<i class="bi bi-check2 me-1"></i>Ya postulado'
        : sinCupos ? '<i class="bi bi-slash-circle me-1"></i>Sin cupos'
        : '<i class="bi bi-send-fill me-1"></i>Postularme';
      return `<div class="col item-vacante">
        <div class="card h-100 d-flex flex-column border-0 shadow-sm">
          <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start mb-3">
              <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle bg-${color} bg-opacity-10 text-${color} p-2 d-flex align-items-center justify-content-center" style="width:44px;height:44px;">
                  <i class="bi ${icono} fs-5"></i>
                </div>
                <div>
                  <h6 class="fw-bold text-dark mb-0">${esc(v.empresa)}</h6>
                  <small class="text-muted"><i class="bi bi-geo-alt-fill text-danger me-1"></i>${esc(v.ubicacion)}</small>
                </div>
              </div>
              <span class="badge ${sinCupos ? 'bg-secondary' : 'bg-primary'} text-white flex-shrink-0">
                <i class="bi bi-people-fill me-1"></i>${v.cupos} ${v.cupos === 1 ? 'cupo' : 'cupos'}
              </span>
            </div>
            <h5 class="card-title fw-bold text-dark fs-6 mb-2">${esc(v.cargo)}</h5>
            <div class="mb-3">
              <span class="badge bg-light text-secondary border me-1"><i class="bi bi-tag me-1"></i>${esc(v.area)}</span>
              <span class="badge bg-light text-primary border"><i class="bi bi-mortarboard me-1"></i>${esc(v.carrerasAfines)}</span>
            </div>
            <div class="mb-3">
              <label class="form-label text-muted small fw-bold mb-1"><i class="bi bi-card-checklist me-1 text-primary"></i>Requisitos:</label>
              <ul class="small text-secondary ps-3 mb-0">${v.requisitos.map(r => `<li>${esc(r)}</li>`).join('')}</ul>
            </div>
            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
              <small class="text-muted"><i class="bi bi-calendar3 me-1"></i>Hasta ${esc(fechaCorta(v.fechaLimite))}</small>
              <button type="button" class="btn btn-${yaPostulado ? 'outline-success' : 'primary'} btn-sm btn-postular" ${btnDisabled}
                data-bs-toggle="modal" data-bs-target="#modalPostulacion" data-vacante-id="${v.id}">
                ${btnTexto}
              </button>
            </div>
          </div>
        </div>
      </div>`;
    }).join('') || '<div class="col-12"><div class="alert alert-light border text-center text-muted py-4">No se encontraron vacantes con los filtros seleccionados.</div></div>';
  }

  function renderPostulaciones(meta) {
    $('statMisPostulaciones').textContent = meta.total;
    $('statAprobadas').textContent = meta.aprobadas;
    $('badgeTotalPostulaciones').innerHTML = `<i class="bi bi-info-circle me-1"></i>${meta.total} registrada${meta.total === 1 ? '' : 's'}`;
    $('infoPaginacionPost').textContent = meta.total ? `Mostrando 1 a ${meta.total} de ${meta.total} postulaciones` : 'Sin postulaciones registradas';

    $('tbodyPostulaciones').innerHTML = postulaciones.map(p => {
      const [icono, color] = iconoEmpresa(p.empresa);
      const [badgeCls, badgeIco] = BADGE_POST[p.estado] || ['bg-secondary', 'bi-circle'];
      return `<tr>
        <td><div class="d-flex align-items-center gap-2">
          <div class="rounded-circle bg-${color} bg-opacity-10 text-${color} p-2 d-flex align-items-center justify-content-center" style="width:36px;height:36px;">
            <i class="bi ${icono}"></i>
          </div>
          <div><div class="fw-bold text-dark">${esc(p.empresa)}</div><small class="text-muted">${esc(p.ubicacion)}</small></div>
        </div></td>
        <td><div class="fw-semibold">${esc(p.cargo)}</div><small class="text-muted">Modalidad ${esc(p.modalidad)} — 240 Horas</small></td>
        <td><div>${esc(p.area)}</div><small class="text-muted">${esc(p.carrera)}</small></td>
        <td><i class="bi bi-calendar-event me-1 text-muted"></i>${esc(fechaCorta(p.fechaPostulacion))}</td>
        <td class="text-center"><span class="badge badge-estado ${badgeCls}"><i class="bi ${badgeIco} me-1"></i>${esc(p.estado)}</span></td>
        <td class="text-end">
          <button type="button" class="btn btn-outline-primary btn-sm btn-action me-1" data-bs-toggle="modal" data-bs-target="#modalDetallePostulacion"
            data-id="${p.id}" title="Ver Detalle"><i class="bi bi-eye"></i></button>
          ${p.tieneCv ? `<a href="/api/postulaciones/${p.id}/cv" target="_blank" class="btn btn-outline-success btn-sm btn-action me-1" title="Ver CV adjunto (PDF)"><i class="bi bi-file-earmark-pdf"></i></a>` : ''}
          ${p.estado === 'Pendiente'
            ? `<button type="button" class="btn btn-outline-danger btn-sm btn-action" data-cancelar="${p.id}" title="Retirar Postulación"><i class="bi bi-trash"></i></button>`
            : `<button type="button" class="btn btn-outline-secondary btn-sm btn-action" disabled title="No disponible"><i class="bi bi-dash-circle"></i></button>`}
        </td>
      </tr>`;
    }).join('') || '<tr><td colspan="6" class="text-center text-muted py-4">Este estudiante aún no registra postulaciones</td></tr>';
  }

  async function cargarVacantes() {
    const params = new URLSearchParams(Object.entries({
      q: $('filterBusqueda').value.trim(),
      areaId: $('filterArea').value,
      empresaId: $('filterEmpresa').value,
    }).filter(([, v]) => v !== ''));
    const res = await api('GET', '/api/vacantes' + (params.toString() ? `?${params}` : ''));
    vacantes = res.data;
    $('statVacantes').textContent = res.meta.activas;
    $('statCupos').textContent = res.meta.cuposTotales;
    renderVacantes();
  }

  async function cargarPostulaciones() {
    const est = estudianteActual();
    if (!est) {
      postulaciones = [];
      renderPostulaciones({ total: 0, aprobadas: 0 });
      renderVacantes();
      return;
    }
    const res = await api('GET', `/api/postulaciones?estudianteId=${est.id}`);
    postulaciones = res.data;
    renderPostulaciones(res.meta);
    renderVacantes();
  }

  function limpiarErrores(form) {
    form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    form.querySelectorAll('.api-error').forEach(el => el.remove());
  }

  function pintarErrores(form, det) {
    const mapa = {
      telefonoContacto: 'formEstudianteTelefono',
      curriculum: 'formCurriculum',
      cartaMotivacion: 'formCartaMotivacion',
      compromiso: 'checkCompromiso',
    };
    Object.entries(det).forEach(([k, msg]) => {
      const el = $(mapa[k]);
      if (!el) return;
      el.classList.add('is-invalid');
      const target = el.closest('.form-check') || el;
      target.insertAdjacentHTML('afterend', `<div class="invalid-feedback d-block api-error">${esc(msg)}</div>`);
    });
  }

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      const [cat, estRes] = await Promise.all([
        api('GET', '/api/catalogos'),
        api('GET', '/api/estudiantes?estado=Activo&perPage=100'),
      ]);
      llenar($('filterArea'), cat.areas);
      llenar($('filterEmpresa'), cat.empresas);
      estudiantes = estRes.data;

      const sel = $('selectEstudiantePostulante');
      sel.innerHTML = estudiantes.length
        ? estudiantes.map(e => `<option value="${e.id}">${esc(e.nombres)} ${esc(e.apellidos)} (${esc(e.estadoRequisitos)})</option>`).join('')
        : '<option value="">Sin estudiantes activos</option>';

      const guardado = new URLSearchParams(location.search).get('estudianteId') || sessionStorage.getItem('postulacionEstudianteId');
      if (guardado && estudiantes.some(e => String(e.id) === guardado)) sel.value = guardado;

      renderEstudianteActivo();
      await Promise.all([cargarVacantes(), cargarPostulaciones()]);
    } catch (err) {
      toast(err.message);
    }

    $('selectEstudiantePostulante').addEventListener('change', () => {
      renderEstudianteActivo();
      cargarPostulaciones().catch(err => toast(err.message));
    });

    $('btnAplicarFiltros').addEventListener('click', () => cargarVacantes().catch(err => toast(err.message)));
    $('filterBusqueda').addEventListener('input', debounce(() => cargarVacantes().catch(err => toast(err.message))));
    $('filterArea').addEventListener('change', () => cargarVacantes().catch(err => toast(err.message)));
    $('filterEmpresa').addEventListener('change', () => cargarVacantes().catch(err => toast(err.message)));
    $('btnLimpiarFiltros').addEventListener('click', () => {
      $('filterBusqueda').value = '';
      $('filterArea').value = '';
      $('filterEmpresa').value = '';
      cargarVacantes().catch(err => toast(err.message));
    });

    const form = $('formPostulacionVacante');
    $('modalPostulacion').addEventListener('show.bs.modal', ev => {
      const btn = ev.relatedTarget;
      const vac = vacantes.find(v => String(v.id) === btn?.dataset.vacanteId);
      const est = estudianteActual();
      limpiarErrores(form);
      if (!vac || !est) return;

      $('formVacanteId').value = vac.id;
      $('formEmpresa').value = vac.empresa;
      $('formCargo').value = vac.cargo;
      $('formArea').value = vac.area;
      $('formUbicacion').value = vac.ubicacion;
      $('formTutor').value = vac.tutorEmpresarial;
      $('formCupos').value = `${vac.cupos} ${vac.cupos === 1 ? 'cupo' : 'cupos'}`;

      $('formEstudianteId').value = est.id;
      $('formEstudianteNombre').value = `${est.nombres} ${est.apellidos}`;
      $('formEstudianteCedula').value = est.cedula;
      $('formEstudianteCarrera').value = est.carrera;
      $('formEstudianteSemestre').value = `${est.nivel} — ${est.jornada}`;
      $('formEstudianteEmail').value = est.correoInstitucional;
      $('formEstudianteTelefono').value = est.telefono;

      const noApto = est.estadoRequisitos !== 'Habilitado';
      $('alertaRequisitosModal').classList.toggle('d-none', !noApto);
      $('btnConfirmarPostulacion').disabled = noApto;
    });

    form.addEventListener('submit', async e => {
      e.preventDefault();
      limpiarErrores(form);
      const btn = $('btnConfirmarPostulacion');
      btn.disabled = true;
      try {
        const fd = new FormData(form);
        fd.set('compromiso', $('checkCompromiso').checked ? '1' : '0');
        await api('POST', '/api/postulaciones', fd);
        bootstrap.Modal.getInstance($('modalPostulacion'))?.hide();
        form.reset();
        toast('¡Postulación enviada y registrada exitosamente!', 'success');
        await Promise.all([cargarVacantes(), cargarPostulaciones()]);
      } catch (err) {
        if (err.status === 422 && Object.keys(err.detalles).length) {
          pintarErrores(form, err.detalles);
        } else {
          toast(err.message);
        }
      } finally {
        btn.disabled = estudianteActual()?.estadoRequisitos !== 'Habilitado';
      }
    });

    $('modalDetallePostulacion').addEventListener('show.bs.modal', ev => {
      const id = ev.relatedTarget?.dataset.id;
      const p = postulaciones.find(x => String(x.id) === id);
      if (!p) return;
      $('detEmpresa').textContent = p.empresa;
      $('detPuesto').textContent = p.cargo;
      $('detFecha').textContent = fechaCorta(p.fechaPostulacion);
      $('detTutor').textContent = p.tutorEmpresarial;
      $('detObservacion').textContent = p.observacion || 'Sin observaciones registradas.';
      const [badgeCls] = BADGE_POST[p.estado] || ['bg-secondary'];
      $('detBadgeEstado').className = `badge badge-estado ${badgeCls}`;
      $('detBadgeEstado').textContent = p.estado;
    });

    $('tbodyPostulaciones').addEventListener('click', async e => {
      const btn = e.target.closest('[data-cancelar]');
      if (!btn || !confirm('¿Deseas retirar tu postulación a esta vacante?')) return;
      try {
        await api('DELETE', `/api/postulaciones/${btn.dataset.cancelar}`);
        toast('Postulación retirada.', 'info');
        await Promise.all([cargarVacantes(), cargarPostulaciones()]);
      } catch (err) {
        toast(err.message);
      }
    });
  });
})();
