/**
 * App.js — Interacciones globales y utilidades UX compartidas (Nielsen / Gestalt / WCAG)
 */
(function () {
  'use strict';

  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  function limpiarLoaders() {
    document.querySelectorAll('.stat-value').forEach(el => {
      if (el.textContent.trim() === '…') el.textContent = '—';
    });
  }

  function mostrarErrorBanner(err, onRetry) {
    const content = document.querySelector('.content');
    if (!content) return;
    limpiarLoaders();

    let banner = document.getElementById('appErrorBanner');
    if (!banner) {
      banner = document.createElement('div');
      banner.id = 'appErrorBanner';
      banner.setAttribute('role', 'alert');
      banner.setAttribute('aria-live', 'assertive');
      const header = content.querySelector('.page-header');
      if (header) header.insertAdjacentElement('afterend', banner);
      else content.prepend(banner);
    }

    const msg = typeof err === 'string' ? err : (err?.message || 'No se pudo completar la operación.');
    const accion = err?.accion || 'Verifique su conexión o vuelva a intentarlo en unos segundos.';
    const ref = err?.referencia ? `<span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-2">Ref: ${esc(err.referencia)}</span>` : '';

    banner.className = 'alert alert-danger border-danger-subtle shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4';
    banner.innerHTML = `
      <div class="d-flex align-items-start gap-3">
        <i class="bi bi-exclamation-octagon-fill fs-4 text-danger flex-shrink-0 mt-1"></i>
        <div>
          <div class="fw-bold text-dark">${esc(msg)}${ref}</div>
          <div class="small text-secondary mt-1">${esc(accion)}</div>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2 ms-auto">
        <button type="button" class="btn btn-sm btn-danger" id="btnAppRetry">
          <i class="bi bi-arrow-clockwise me-1"></i>Reintentar
        </button>
        <button type="button" class="btn-close" aria-label="Cerrar aviso" id="btnAppCloseErr"></button>
      </div>`;

    banner.querySelector('#btnAppRetry').onclick = () => {
      banner.remove();
      if (typeof onRetry === 'function') onRetry();
      else window.location.reload();
    };
    banner.querySelector('#btnAppCloseErr').onclick = () => banner.remove();
  }

  function limpiarErrorBanner() {
    document.getElementById('appErrorBanner')?.remove();
  }

  function toast(msg, tipo = 'danger') {
    let stack = document.getElementById('appToastStack');
    if (!stack) {
      stack = document.createElement('div');
      stack.id = 'appToastStack';
      stack.className = 'position-fixed top-0 end-0 p-3 d-flex flex-column gap-2';
      stack.style.zIndex = 2000;
      stack.style.maxWidth = '420px';
      document.body.appendChild(stack);
    }
    const el = document.createElement('div');
    el.className = `alert alert-${tipo} alert-dismissible fade show shadow mb-0`;
    el.setAttribute('role', 'status');
    el.innerHTML = `<span>${esc(msg)}</span><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>`;
    stack.appendChild(el);
    if (tipo !== 'danger') {
      setTimeout(() => el.remove(), 4500);
    }
  }

  async function api(metodo, url, body) {
    const esForm = body instanceof FormData;
    let r;
    try {
      r = await fetch(url, {
        method: metodo,
        headers: body && !esForm ? { 'Content-Type': 'application/json' } : {},
        body: body ? (esForm ? body : JSON.stringify(body)) : undefined,
      });
    } catch {
      const err = Object.assign(new Error('No se pudo conectar con el servidor.'), {
        status: 0,
        accion: 'Compruebe que el servicio esté activo y su conexión de red funcione.',
      });
      mostrarErrorBanner(err);
      throw err;
    }

    const data = await r.json().catch(() => ({}));
    if (!r.ok) {
      const err = Object.assign(new Error(data.error || `Error del servidor (HTTP ${r.status})`), {
        status: r.status,
        detalles: data.detalles || {},
        accion: data.accion || '',
        referencia: data.referencia || '',
      });
      if (r.status >= 500) mostrarErrorBanner(err);
      throw err;
    }
    limpiarErrorBanner();
    return data;
  }

  function errorTabla(tbody, cols, err, onRetry) {
    if (!tbody) return;
    const msg = err?.message || 'Error al cargar los registros.';
    const ref = err?.referencia ? ` (${esc(err.referencia)})` : '';
    tbody.innerHTML = `<tr><td colspan="${cols}" class="text-center py-4">
      <div class="text-danger fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>${esc(msg)}${ref}</div>
      ${err?.accion ? `<div class="small text-muted mb-2">${esc(err.accion)}</div>` : ''}
      ${typeof onRetry === 'function' ? '<button type="button" class="btn btn-sm btn-outline-danger retry-table-btn"><i class="bi bi-arrow-clockwise me-1"></i>Reintentar</button>' : ''}
    </td></tr>`;
    const btn = tbody.querySelector('.retry-table-btn');
    if (btn) btn.onclick = onRetry;
  }

  function cargandoTabla(tbody, cols, texto = 'Cargando registros...') {
    if (!tbody) return;
    tbody.innerHTML = `<tr><td colspan="${cols}" class="text-center text-muted py-4">
      <span class="spinner-border spinner-border-sm text-primary me-2" role="status" aria-hidden="true"></span>${esc(texto)}
    </td></tr>`;
  }

  window.AppUI = { api, toast, mostrarErrorBanner, limpiarErrorBanner, errorTabla, cargandoTabla, esc };

  document.addEventListener('DOMContentLoaded', function () {
    const wrapper = document.querySelector('.wrapper');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    const btnToggle = document.getElementById('btnToggleSidebar');

    if (btnToggle) {
      btnToggle.addEventListener('click', function () {
        const isDesktop = window.innerWidth >= 992;
        if (isDesktop) {
          wrapper.classList.toggle('sidebar-collapsed');
        } else {
          sidebar.classList.toggle('show');
          if (overlay) overlay.classList.toggle('show');
        }
      });
    }

    if (overlay) {
      overlay.addEventListener('click', function () {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
      });
    }

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));

    document.querySelectorAll('[data-search-table]').forEach(input => {
      input.addEventListener('input', function () {
        const table = document.getElementById(this.getAttribute('data-search-table'));
        if (!table) return;
        const term = this.value.toLowerCase();
        table.querySelectorAll('tbody tr').forEach(row => {
          row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
        });
      });
    });

    document.querySelectorAll('[data-select-all]').forEach(cb => {
      cb.addEventListener('change', function () {
        const tableId = this.getAttribute('data-select-all');
        document.querySelectorAll(`#${tableId} tbody .row-check`).forEach(c => c.checked = this.checked);
      });
    });

    document.querySelectorAll('[data-confirm]').forEach(btn => {
      btn.addEventListener('click', function (e) {
        const msg = this.getAttribute('data-confirm') || '¿Estás seguro?';
        if (!confirm(msg)) e.preventDefault();
      });
    });

    document.querySelectorAll('.alert-auto-dismiss').forEach(alert => {
      setTimeout(() => bootstrap.Alert.getOrCreateInstance(alert).close(), 4000);
    });
  });
})();
