/**
 * Layout Component — Sidebar + Topbar
 * Genera dinámicamente el sidebar y topbar para evitar duplicación.
 * Cada página indica su ID activo con <body data-page="...">.
 */

(function () {
  'use strict';

  // Detectar profundidad de ruta para enlaces relativos
  const isRoot = !window.location.pathname.includes('/pages/');
  const P = isRoot ? 'pages/' : ''; // prefijo de ruta a páginas
  const A = isRoot ? '' : '../';     // prefijo de ruta a assets/root

  // ───── SIDEBAR HTML ─────
  const sidebarHTML = `
    <div class="sidebar-brand">
      <i class="bi bi-mortarboard-fill"></i>
      <h5>Gestión de Prácticas<br><small class="fw-normal" style="font-size:.7rem;color:#a8b0c5;">Preprofesionales</small></h5>
    </div>

    <div class="sidebar-menu">

      <!-- ══════ MÓDULO 1: ESTUDIANTES Y ASIGNACIÓN ══════ -->
      <div class="menu-header">Estudiantes y Asignación</div>

      <!-- Estudiantes -->
      <a class="nav-link collapse-toggle" data-bs-toggle="collapse" href="#menuEstudiantes" role="button" aria-expanded="false" aria-controls="menuEstudiantes">
        <i class="bi bi-people-fill"></i> Estudiantes
      </a>
      <div class="collapse sidebar-submenu" id="menuEstudiantes">
        <a class="nav-link" href="${P}estudiantes-registro.html" data-page="est-registro">
          Registro de Estudiantes
        </a>
        <a class="nav-link" href="${P}estudiantes-listado.html" data-page="est-listado">
          Listado de Estudiantes
        </a>
        <a class="nav-link" href="${P}estudiantes-postulacion.html" data-page="est-postulacion">
          Postulación a Vacantes
        </a>
      </div>

      <!-- Asignación -->
      <a class="nav-link collapse-toggle" data-bs-toggle="collapse" href="#menuAsignacion" role="button" aria-expanded="false" aria-controls="menuAsignacion">
        <i class="bi bi-diagram-3-fill"></i> Asignación
      </a>
      <div class="collapse sidebar-submenu" id="menuAsignacion">
        <a class="nav-link" href="${P}asignacion-asignar.html" data-page="asig-asignar">
          Asignar Empresa / Tutor
        </a>
        <a class="nav-link" href="${P}asignacion-estado.html" data-page="asig-estado">
          Estado de Práctica
        </a>
        <a class="nav-link" href="${P}asignacion-reasignacion.html" data-page="asig-reasignacion">
          Cambios y Reasignaciones
        </a>
      </div>

      <!-- ══════ MÓDULO 2: REPORTES Y VALIDACIÓN INSTITUCIONAL ══════ -->
      <div class="menu-header mt-3">Reportes y Validación</div>

      <!-- Reportes -->
      <a class="nav-link collapse-toggle" data-bs-toggle="collapse" href="#menuReportes" role="button" aria-expanded="false" aria-controls="menuReportes">
        <i class="bi bi-bar-chart-line-fill"></i> Reportes
      </a>
      <div class="collapse sidebar-submenu" id="menuReportes">
        <a class="nav-link" href="${P}reportes-dashboard.html" data-page="rep-dashboard">
          Dashboard
        </a>
        <a class="nav-link" href="${P}reportes-por-carrera.html" data-page="rep-carrera">
          Por Carrera
        </a>
        <a class="nav-link" href="${P}reportes-por-empresa.html" data-page="rep-empresa">
          Por Empresa
        </a>
        <a class="nav-link" href="${P}reportes-por-estudiante.html" data-page="rep-estudiante">
          Por Estudiante
        </a>
        <a class="nav-link" href="${P}reportes-exportar.html" data-page="rep-exportar">
          Exportar PDF / Excel
        </a>
      </div>

      <!-- Validación -->
      <a class="nav-link collapse-toggle" data-bs-toggle="collapse" href="#menuValidacion" role="button" aria-expanded="false" aria-controls="menuValidacion">
        <i class="bi bi-patch-check-fill"></i> Validación
      </a>
      <div class="collapse sidebar-submenu" id="menuValidacion">
        <a class="nav-link" href="${P}validacion-final.html" data-page="val-final">
          Validación Final
        </a>
      </div>

      <!-- Notificaciones -->
      <a class="nav-link" href="${P}notificaciones.html" data-page="notificaciones">
        <i class="bi bi-bell-fill"></i> Notificaciones
      </a>

      <!-- Certificados -->
      <a class="nav-link" href="${P}certificados.html" data-page="certificados">
        <i class="bi bi-file-earmark-check-fill"></i> Certificados
      </a>

      <!-- ══════ MÓDULO MAESTROS Y CATÁLOGOS (3FN) ══════ -->
      <div class="menu-header mt-3">Maestros y Catálogos</div>

      <a class="nav-link collapse-toggle" data-bs-toggle="collapse" href="#menuMaestros" role="button" aria-expanded="false" aria-controls="menuMaestros">
        <i class="bi bi-sliders"></i> Maestros
      </a>
      <div class="collapse sidebar-submenu" id="menuMaestros">
        <a class="nav-link" href="${P}maestros-academicos.html" data-page="mae-academicos">
          Catálogos Académicos
        </a>
        <a class="nav-link" href="${P}maestros-empresas.html" data-page="mae-empresas">
          Empresas y Tutores
        </a>
        <a class="nav-link" href="${P}maestros-vacantes.html" data-page="mae-vacantes">
          Vacantes y Áreas
        </a>
        <a class="nav-link" href="${P}maestros-reglas.html" data-page="mae-reglas">
          Requisitos y Reglas
        </a>
        <a class="nav-link" href="${P}maestros-usuarios.html" data-page="mae-usuarios">
          Usuarios y Roles
        </a>
      </div>

      <!-- ══════ MÓDULO 3: EVALUACIONES Y DOCUMENTOS ══════ -->
      <div class="menu-header mt-3">Evaluaciones y Documentos</div>

      <!-- Evaluaciones y Rúbricas -->
      <a class="nav-link collapse-toggle" data-bs-toggle="collapse" href="#menuEvaluaciones" role="button" aria-expanded="false" aria-controls="menuEvaluaciones">
        <i class="bi bi-clipboard-check-fill"></i> Evaluaciones
      </a>
      <div class="collapse sidebar-submenu" id="menuEvaluaciones">
        <a class="nav-link" href="${P}evaluaciones-listado.html" data-page="eval-listado">
          Listado de Evaluaciones
        </a>
        <a class="nav-link" href="${P}evaluaciones-rubrica.html" data-page="eval-rubrica">
          Rúbrica de Evaluación
        </a>
      </div>

      <!-- Informes Parciales y Final -->
      <a class="nav-link" href="${P}informes-gestion.html" data-page="inf-gestion">
        <i class="bi bi-file-earmark-text-fill"></i> Informes Parciales y Final
      </a>

      <!-- Carga de Archivos -->
      <a class="nav-link" href="${P}documentos-carga.html" data-page="doc-carga">
        <i class="bi bi-cloud-arrow-up-fill"></i> Carga de Archivos
      </a>

      <!-- Plantillas Descargables -->
      <a class="nav-link" href="${P}plantillas-descargables.html" data-page="doc-plantillas">
        <i class="bi bi-folder-symlink-fill"></i> Plantillas Descargables
      </a>

      
<!-- ══════ MÓDULO 4: SEGURIDAD Y USUARIOS ══════ -->
<div class="menu-header mt-3">Seguridad y Usuarios</div>

<a class="nav-link collapse-toggle" data-bs-toggle="collapse"
   href="#menuSeguridad" role="button"
   aria-expanded="false" aria-controls="menuSeguridad">
  <i class="bi bi-shield-lock-fill"></i> Seguridad y Usuarios
</a>


<div class="collapse sidebar-submenu" id="menuSeguridad">

  <a class="nav-link" href="${P}usuarios-listados.html"
     data-page="usuarios-listado">
    <i class="bi bi-people-fill"></i> Listado de Usuarios
  </a>

  <a class="nav-link" href="${P}usuarios-registro.html"
     data-page="usuarios-registro">
    <i class="bi bi-person-plus-fill"></i> Registro de Usuarios
  </a>

  <a class="nav-link" href="${P}roles.html"
     data-page="roles">
    <i class="bi bi-shield-lock-fill"></i> Roles y Permisos
  </a>

  <a class="nav-link" href="${P}perfil.html"
     data-page="perfil">
    <i class="bi bi-person-circle"></i> Mi Perfil
  </a>

<a class="nav-link" href="${P}auditoria.html"
         data-page="auditoria">
        <i class="bi bi-clipboard-data-fill"></i> Registro de Auditoría
      </a>

      <!-- ══════ MÓDULO 4: EMPRESAS Y CONVENIOS ══════ -->
      <div class="menu-header">Empresas y Convenios</div>

      <a class="nav-link collapse-toggle" data-bs-toggle="collapse" href="#menuConvenios" role="button" aria-expanded="false" aria-controls="menuConvenios">
        <i class="bi bi-building-fill"></i> Empresas y Convenios
      </a>
      <div class="collapse sidebar-submenu" id="menuConvenios">
        <a class="nav-link" href="${P}convenio-form.html" data-page="convenio-form">
          Gestión de Convenios
        </a>
      </div>

    </div>
  </div>
  `;

  // ───── TOPBAR HTML BUILDER ─────
  function getTopbarHTML(activePage) {
    
const isDocModule = ['eval-listado', 'eval-rubrica', 'inf-gestion', 'doc-carga', 'doc-plantillas'].includes(activePage);

const isSecurityModule = ['usuarios-listado', 'usuarios-registro', 'roles', 'perfil', 'auditoria'].includes(activePage);

const userName = isSecurityModule ? 'Jennifer Malavé' : isDocModule ? 'Russell Quijije' : 'Stin Sánchez';

const userRole = isSecurityModule ? 'Administradora' : isDocModule ? 'Docente / Evaluador' : 'Coordinador';

const userAvatar = isSecurityModule ? 'JM' : isDocModule ? 'RQ' : 'SM';


    return `
    <div class="d-flex align-items-center gap-3">
      <button class="btn-toggle-sidebar" id="btnToggleSidebar" title="Toggle menú">
        <i class="bi bi-list"></i>
      </button>
      <nav aria-label="breadcrumb" id="breadcrumb-container">
        <ol class="breadcrumb mb-0" id="breadcrumb"></ol>
      </nav>
    </div>
    <div class="topbar-right">
      <div class="notification-badge">
        <button class="btn-icon" title="Notificaciones" onclick="window.location.href='${P}notificaciones.html'">
          <i class="bi bi-bell"></i>
        </button>
        <span class="badge rounded-pill bg-danger">3</span>
      </div>
      <div class="dropdown">
        <div class="user-dropdown" data-bs-toggle="dropdown" aria-expanded="false">
          <div class="user-avatar">${userAvatar}</div>
          <div class="user-info d-none d-md-block">
            <div class="name">${userName}</div>
            <div class="role">${userRole}</div>
          </div>
          <i class="bi bi-chevron-down ms-1" style="font-size:.65rem;color:#6c757d;"></i>
        </div>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><span class="dropdown-header text-uppercase small" style="font-size:0.7rem;">Usuario: ${userName}</span></li>
          <li><a class="dropdown-item" href="${P}evaluaciones-listado.html"><i class="bi bi-clipboard-check me-2"></i>Mis Evaluaciones</a></li>
          <li><a class="dropdown-item" href="${P}documentos-carga.html"><i class="bi bi-folder-check me-2"></i>Repositorio Documental</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item text-danger" href="${A}index.html"><i class="bi bi-box-arrow-left me-2"></i>Cerrar Sesión</a></li>
        </ul>
      </div>
    </div>
    `;
  }

  // ───── INYECTAR COMPONENTES ─────
  document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('sidebar');
    const topbar = document.getElementById('topbar');
    const activePage = document.body.getAttribute('data-page');

    if (sidebar) sidebar.innerHTML = sidebarHTML;
    if (topbar) topbar.innerHTML = getTopbarHTML(activePage);

    // Marcar enlace activo y abrir su collapse
    if (activePage && sidebar) {
      const activeLink = sidebar.querySelector(`[data-page="${activePage}"]`);
      if (activeLink) {
        activeLink.classList.add('active');
        // Abrir submenú padre
        const parentCollapse = activeLink.closest('.collapse');
        if (parentCollapse) {
          parentCollapse.classList.add('show');
          const toggle = sidebar.querySelector(`[href="#${parentCollapse.id}"]`);
          if (toggle) toggle.setAttribute('aria-expanded', 'true');
        }
      }
    }

    // Generar breadcrumb
    buildBreadcrumb();
  });

  // ───── BREADCRUMB AUTOMÁTICO ─────
  function buildBreadcrumb() {
    const bc = document.getElementById('breadcrumb');
    if (!bc) return;
    const title = document.title.split(' — ')[0] || 'Inicio';
    const section = document.body.getAttribute('data-section') || '';

    let html = `<li class="breadcrumb-item"><a href="${A}index.html"><i class="bi bi-house-door"></i></a></li>`;
    if (section) {
      html += `<li class="breadcrumb-item">${section}</li>`;
    }
    html += `<li class="breadcrumb-item active" aria-current="page">${title}</li>`;
    bc.innerHTML = html;
  }
})();
