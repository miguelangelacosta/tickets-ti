/* ============================================================================
   Sistema de Gestion de Tickets TI - SPA
   Archivo unificado: API + Enrutador + Todas las vistas
   ============================================================================ */

'use strict';

// ============================================================================
// CONFIGURACION
// ============================================================================
const API_BASE = '/tickets-ti/api';
let API_KEY = '';

// ============================================================================
// UTILIDADES
// ============================================================================

function escapeHtml(text) {
  if (text == null) return '';
  const div = document.createElement('div');
  div.textContent = String(text);
  return div.innerHTML;
}

function formatFecha(fecha) {
  if (!fecha) return '-';
  return new Date(fecha).toLocaleString('es-CO', {
    day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit',
  });
}

function estadoChip(estado) {
  const key = estado.replace(' ', '_');
  return `<span class="state-chip state-${key}">${escapeHtml(estado)}</span>`;
}

function prioridadBadge(p) {
  return `<span class="priority-${p}">${escapeHtml(p)}</span>`;
}

function slaBadge(ticket) {
  if (ticket.estado === 'CERRADO') return '<span class="text-muted">Cerrado</span>';
  const ahora = new Date();
  const limite = new Date(ticket.fecha_limite_sla);
  if (limite < ahora) {
    return '<span class="sla-vencido">Vencido</span>';
  }
  const diffMin = (limite - ahora) / (1000 * 60);
  if (diffMin <= 120) {
    return '<span class="sla-por-vencer">Por vencer</span>';
  }
  return '<span class="text-success">Vigente</span>';
}

// ============================================================================
// CLIENTE API
// ============================================================================
class ApiClient {
  constructor() {
    this.token = this._getApiKey();
  }

  _getApiKey() {
    const meta = document.querySelector('meta[name="api-key"]');
    return meta ? meta.getAttribute('content') || '' : '';
  }

  _request(path, options = {}) {
    const headers = {
      'Content-Type': 'application/json',
      'X-API-Key': this.token,
      ...(options.headers || {}),
    };

    return fetch(`${API_BASE}${path}`, { ...options, headers })
      .then(res => {
        return res.json().then(data => {
          if (!res.ok) {
            throw new Error(data.message || `Error ${res.status}`);
          }
          return data;
        });
      });
  }

  get(path) {
    return this._request(path);
  }

  post(path, body) {
    return this._request(path, {
      method: 'POST',
      body: JSON.stringify(body),
    });
  }

  put(path, body) {
    return this._request(path, {
      method: 'PUT',
      body: JSON.stringify(body),
    });
  }

  patch(path, body) {
    return this._request(path, {
      method: 'PATCH',
      body: JSON.stringify(body),
    });
  }

  delete(path) {
    return this._request(path, {
      method: 'DELETE',
    });
  }
}

const api = new ApiClient();

// ============================================================================
// VALIDACION EN TIEMPO REAL
// ============================================================================

function validarUsuarioCodigo(codigo) {
  if (!codigo) return { valido: false, mensaje: 'El codigo de usuario es requerido' };
  if (!/^[A-Z]+-\d{3}$/.test(codigo)) {
    return { valido: false, mensaje: 'Formato: EMP-001, TEC-001' };
  }
  return { valido: true, mensaje: '' };
}

// ============================================================================
// VISTA: NUEVO TICKET
// ============================================================================

async function renderTicketsNuevo(container) {
  let categorias = [];
  try {
    const res = await api.get('/categorias');
    categorias = res.data || [];
  } catch (_) {
    categorias = [
      { id: 1, nombre: 'Hardware' },
      { id: 2, nombre: 'Software' },
      { id: 3, nombre: 'Red' },
      { id: 4, nombre: 'Otro' },
    ];
  }

  container.innerHTML = `
    <div class="card">
      <div class="card-header">Registrar nuevo ticket</div>
      <div class="card-body">
        <form id="nuevo-ticket-form" class="row g-3">
          <div class="col-md-4">
            <label class="form-label required">Usuario (codigo) <span class="text-danger">*</span></label>
            <input type="text" name="usuario_codigo" class="form-control" placeholder="Ej: EMP-001" required>
            <div class="form-text">Consulta primero en "Consultar Usuarios" para validar existencia.</div>
          </div>
          <div class="col-md-4">
            <label class="form-label required">Categoria <span class="text-danger">*</span></label>
            <select name="categoria_id" class="form-select" required>
              <option value="">Seleccionar</option>
              ${categorias.map(c => `<option value="${c.id}">${escapeHtml(c.nombre)}</option>`).join('')}
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label required">Prioridad <span class="text-danger">*</span></label>
            <select name="prioridad" class="form-select" required>
              <option value="Alta">Alta (SLA 4h)</option>
              <option value="Media" selected>Media (SLA 24h)</option>
              <option value="Baja">Baja (72h)</option>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label required">Titulo <span class="text-danger">*</span></label>
            <input type="text" name="titulo" class="form-control" required>
          </div>
          <div class="col-12">
            <label class="form-label required">Descripcion <span class="text-danger">*</span></label>
            <textarea name="descripcion" class="form-control" rows="4" required></textarea>
          </div>
          <div class="col-12 d-grid mt-3">
            <button type="submit" class="btn btn-primary btn-lg" id="btn-crear-ticket">Crear ticket</button>
            <a href="#/tickets" class="btn btn-outline-secondary">Cancelar</a>
          </div>
        </form>
        <div id="crear-mensaje" class="mt-3"></div>
      </div>
    </div>
  `;

  const form = container.querySelector('#nuevo-ticket-form');
  const msg = container.querySelector('#crear-mensaje');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    msg.innerHTML = '';
    const btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = 'Creando...';

    const body = {
      usuario_codigo: form.usuario_codigo.value.trim(),
      categoria_id: parseInt(form.categoria_id.value, 10),
      prioridad: form.prioridad.value,
      titulo: form.titulo.value.trim(),
      descripcion: form.descripcion.value.trim(),
    };

    try {
      const res = await api.post('/tickets', body);
      msg.innerHTML = `<div class="alert alert-success">Ticket creado: <strong>${escapeHtml(res.data.ticket.numero)}</strong></div>`;
      form.reset();
      setTimeout(() => window.location.hash = `#/tickets/${res.data.ticket.numero}`, 800);
    } catch (e) {
      msg.innerHTML = `<div class="alert alert-danger">${escapeHtml(e.message)}</div>`;
    } finally {
      btn.disabled = false;
      btn.textContent = 'Crear ticket';
    }
  });
}

// ============================================================================
// VISTA: LISTA DE TICKETS
// ============================================================================

async function renderTicketsLista(container) {
  const hash = window.location.hash.slice(1);
  const queryString = hash.includes('?') ? hash.split('?')[1] : '';
  const urlParams = new URLSearchParams(queryString);

  let estado = urlParams.get('estado') || '';
  let prioridad = urlParams.get('prioridad') || '';
  let vencido = urlParams.get('vencido') || '';
  let porVencer = urlParams.get('por_vencer') || '';
  let page = urlParams.get('page') || '1';
  let perPage = urlParams.get('per_page') || '10';

  let data = [];
  let meta = { page: 1, per_page: 10, total: 0 };
  let error = null;

  try {
    const qs = [];
    if (estado) qs.push(`estado=${encodeURIComponent(estado)}`);
    if (prioridad) qs.push(`prioridad=${encodeURIComponent(prioridad)}`);
    if (vencido) qs.push('vencido=1');
    if (porVencer) qs.push('por_vencer=1');
    qs.push(`page=${page}`);
    qs.push(`per_page=${perPage}`);
    qs.push(`__path=tickets`);
    const path = `/tickets?${qs.join('&')}`;
    const res = await api.get(path);
    data = res.data || [];
    meta = res.meta || { page: 1, per_page: 10, total: data.length };
  } catch (e) {
    error = e.message;
  }

  const filas = data.map(t => {
    const puedeEditar = t.estado !== 'CERRADO';
    const puedeEliminar = t.estado === 'CERRADO';
    const acciones = [];
    if (puedeEditar) {
      acciones.push(`<a href="#/tickets/${t.numero}/editar" class="btn btn-sm btn-outline-warning">Editar</a>`);
    }
    if (puedeEliminar) {
      acciones.push(`<button class="btn btn-sm btn-outline-danger btn-eliminar" data-numero="${escapeHtml(t.numero)}">Eliminar</button>`);
    }
    acciones.push(`<a href="#/tickets/${t.numero}" class="btn btn-sm btn-outline-primary">Ver</a>`);

    return `
      <tr>
        <td data-label="Numero"><span class="txt-monospace">${escapeHtml(t.numero)}</span></td>
        <td data-label="Usuario">${escapeHtml(t.usuario_nombre)} (${escapeHtml(t.usuario_codigo)})</td>
        <td data-label="Categoria">${escapeHtml(t.categoria_nombre)}</td>
        <td data-label="Estado">${estadoChip(t.estado)}</td>
        <td data-label="Prioridad">${prioridadBadge(t.prioridad)}</td>
        <td data-label="Tecnico">${t.tecnico_nombre ? escapeHtml(t.tecnico_nombre) : '<em class="text-muted">Sin asignar</em>'}</td>
        <td data-label="Creacion">${formatFecha(t.fecha_creacion)}</td>
        <td data-label="SLA">${slaBadge(t)}</td>
        <td data-label="Acciones" class="text-end">${acciones.join(' ')}</td>
      </tr>
    `;
  }).join('') || '<tr><td colspan="9" class="text-center py-4" data-label="">No se encontraron tickets.</td></tr>';

  const filtrosHTML = `
    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Filtros</h5>
        <a href="#/tickets/nuevo" class="btn btn-primary btn-sm">+ Nuevo ticket</a>
      </div>
      <div class="card-body">
        <form id="filtro-form" class="row g-2">
          <div class="col-md-3">
            <select name="estado" class="form-select form-select-sm">
              <option value="">Todos los estados</option>
              <option value="ABIERTO" ${estado === 'ABIERTO' ? 'selected' : ''}>Abierto</option>
              <option value="EN CURSO" ${estado === 'EN CURSO' ? 'selected' : ''}>En curso</option>
              <option value="CERRADO" ${estado === 'CERRADO' ? 'selected' : ''}>Cerrado</option>
            </select>
          </div>
          <div class="col-md-3">
            <select name="prioridad" class="form-select form-select-sm">
              <option value="">Todas prioridades</option>
              <option value="Alta" ${prioridad === 'Alta' ? 'selected' : ''}>Alta</option>
              <option value="Media" ${prioridad === 'Media' ? 'selected' : ''}>Media</option>
              <option value="Baja" ${prioridad === 'Baja' ? 'selected' : ''}>Baja</option>
            </select>
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <label class="form-check mb-0 me-2">
              <input class="form-check-input" type="checkbox" name="vencido" value="1" ${vencido ? 'checked' : ''}>
              Vencidos
            </label>
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <label class="form-check mb-0 me-2">
              <input class="form-check-input" type="checkbox" name="por_vencer" value="1" ${porVencer ? 'checked' : ''}>
              Por vencer
            </label>
          </div>
          <div class="col-md-2 d-grid align-self-end">
            <button type="submit" class="btn btn-outline-primary btn-sm">Aplicar</button>
          </div>
        </form>
      </div>
    </div>
  `;

  const paginacionHTML = meta.total > 0 ? `
    <div class="card-footer">
      <nav>
        <ul class="pagination mb-0">
          <li class="page-item ${meta.page == 1 ? 'disabled' : ''}">
            <a class="page-link" href="#/tickets?${new URLSearchParams({estado, prioridad, vencido, por_vencer: porVencer ? '1' : '', page: meta.page - 1, per_page: meta.per_page, __path: 'tickets'}).toString()}">Anterior</a>
          </li>
          <li class="page-item active">
            <span class="page-link">Pagina ${meta.page} de ${Math.ceil(meta.total / meta.per_page)}</span>
          </li>
          <li class="page-item ${meta.page >= Math.ceil(meta.total / meta.per_page) ? 'disabled' : ''}">
            <a class="page-link" href="#/tickets?${new URLSearchParams({estado, prioridad, vencido, por_vencer: porVencer ? '1' : '', page: meta.page + 1, per_page: meta.per_page, __path: 'tickets'}).toString()}">Siguiente</a>
          </li>
        </ul>
      </nav>
    </div>
  ` : '';

  container.innerHTML = `
    ${filtrosHTML}
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Lista de tickets</h5>
      </div>
      <div class="card-body">
        ${error ? `<div class="alert alert-danger">Error al cargar tickets: ${escapeHtml(error)}</div>` : ''}
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead>
              <tr>
                <th>Numero</th><th>Usuario</th><th>Categoria</th>
                <th>Estado</th><th>Prioridad</th><th>Tecnico</th>
                <th>Creacion</th><th>SLA</th><th>Acciones</th>
              </tr>
            </thead>
            <tbody>${filas}</tbody>
          </table>
        </div>
        ${paginacionHTML}
      </div>
    </div>
  `;

  // Manejar submit del filtro
  const form = container.querySelector('#filtro-form');
  if (form) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const fd = new FormData(form);
      const params = new URLSearchParams();
      if (fd.get('estado')) params.set('estado', fd.get('estado'));
      if (fd.get('prioridad')) params.set('prioridad', fd.get('prioridad'));
      if (fd.get('vencido')) params.set('vencido', '1');
      if (fd.get('por_vencer')) params.set('por_vencer', '1');
      params.set('page', '1');
      params.set('per_page', '10');
      params.set('__path', 'tickets');
      window.location.hash = '#/tickets?' + params.toString();
      renderTicketsLista(container);
    });
  }

  // Manejar botones de eliminar
  const btnsEliminar = container.querySelectorAll('.btn-eliminar');
  btnsEliminar.forEach(btn => {
    btn.addEventListener('click', async (e) => {
      const numero = btn.getAttribute('data-numero');
      if (!confirm('¿Está seguro que desea eliminar el ticket ' + numero + '?\nSolo se pueden eliminar tickets cerrados.')) return;
      try {
        await api.delete('/tickets/' + encodeURIComponent(numero));
        renderTicketsLista(container);
      } catch (e) {
        alert('Error: ' + e.message);
      }
    });
  });
}

// ============================================================================
// VISTA: EDITAR TICKET (CRUD - Actualizar)
// ============================================================================

async function renderTicketEditar(container, numero) {
  let ticket = null;
  let categorias = [];
  let error = null;

  try {
    const [resTicket, resCat] = await Promise.all([
      api.get('/tickets/' + encodeURIComponent(numero)),
      api.get('/categorias'),
    ]);
    ticket = resTicket.data.ticket;
    categorias = resCat.data || [];
  } catch (e) {
    error = e.message;
  }

  if (error || !ticket) {
    container.innerHTML = `
      <div class="alert alert-danger">Ticket no encontrado: ${escapeHtml(error || '')}</div>
      <a href="#/tickets" class="btn btn-primary">Volver a la lista</a>
    `;
    return;
  }

  if (ticket.estado === 'CERRADO') {
    container.innerHTML = `
      <div class="alert alert-warning">No se puede editar un ticket cerrado.</div>
      <a href="#/tickets/${numero}" class="btn btn-primary">Ver ticket</a>
      <a href="#/tickets" class="btn btn-secondary">Volver a la lista</a>
    `;
    return;
  }

  container.innerHTML = `
    <div class="card">
      <div class="card-header">Editar ticket ${escapeHtml(ticket.numero)}</div>
      <div class="card-body">
        <form id="editar-ticket-form" class="row g-3">
          <div class="col-md-4">
            <label class="form-label required">Usuario (codigo) <span class="text-danger">*</span></label>
            <input type="text" name="usuario_codigo" class="form-control" value="${escapeHtml(ticket.usuario_codigo)}" readonly>
            <div class="form-text">El usuario no se puede cambiar despues de creado.</div>
          </div>
          <div class="col-md-4">
            <label class="form-label required">Categoria <span class="text-danger">*</span></label>
            <select name="categoria_id" class="form-select" required>
              <option value="">Seleccionar</option>
              ${categorias.map(c => `<option value="${c.id}" ${c.id == ticket.categoria_id ? 'selected' : ''}>${escapeHtml(c.nombre)}</option>`).join('')}
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label required">Prioridad <span class="text-danger">*</span></label>
            <select name="prioridad" class="form-select" required>
              <option value="Alta" ${ticket.prioridad === 'Alta' ? 'selected' : ''}>Alta (SLA 4h)</option>
              <option value="Media" ${ticket.prioridad === 'Media' ? 'selected' : ''}>Media (SLA 24h)</option>
              <option value="Baja" ${ticket.prioridad === 'Baja' ? 'selected' : ''}>Baja (72h)</option>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label required">Titulo <span class="text-danger">*</span></label>
            <input type="text" name="titulo" class="form-control" value="${escapeHtml(ticket.titulo)}" required>
          </div>
          <div class="col-12">
            <label class="form-label required">Descripcion <span class="text-danger">*</span></label>
            <textarea name="descripcion" class="form-control" rows="4" required>${escapeHtml(ticket.descripcion)}</textarea>
          </div>
          <div class="col-12 d-grid mt-3">
            <button type="submit" class="btn btn-primary btn-lg" id="btn-actualizar-ticket">Actualizar ticket</button>
            <a href="#/tickets/${numero}" class="btn btn-outline-secondary">Cancelar</a>
          </div>
        </form>
        <div id="editar-mensaje" class="mt-3"></div>
      </div>
    </div>
  `;

  const form = container.querySelector('#editar-ticket-form');
  const msg = container.querySelector('#editar-mensaje');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    msg.innerHTML = '';
    const btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = 'Actualizando...';

    const body = {
      categoria_id: parseInt(form.categoria_id.value, 10),
      prioridad: form.prioridad.value,
      titulo: form.titulo.value.trim(),
      descripcion: form.descripcion.value.trim(),
    };

    try {
      await api.put('/tickets/' + encodeURIComponent(numero), body);
      msg.innerHTML = `<div class="alert alert-success">Ticket actualizado correctamente.</div>`;
      setTimeout(() => window.location.hash = '#/tickets/' + numero, 800);
    } catch (e) {
      msg.innerHTML = `<div class="alert alert-danger">${escapeHtml(e.message)}</div>`;
    } finally {
      btn.disabled = false;
      btn.textContent = 'Actualizar ticket';
    }
  });
}

// ============================================================================
// VISTA: DETALLE DE TICKET
// ============================================================================

async function renderTicketDetalle(container, numero) {
  let ticket = null;
  let historial = [];
  let error = null;

  try {
    const res = await api.get('/tickets/' + encodeURIComponent(numero));
    ticket = res.data.ticket;
    historial = res.data.historial || [];
  } catch (e) {
    error = e.message;
  }

  if (error || !ticket) {
    container.innerHTML = `
      <div class="alert alert-danger">Ticket no encontrado: ${escapeHtml(error || '')}</div>
      <a href="#/tickets" class="btn btn-primary">Volver a la lista</a>
    `;
    return;
  }

  const puedeCerrar = ticket.estado === 'EN CURSO';
  const puedeEnCurso = ticket.estado === 'ABIERTO';
  const estaCerrado = ticket.estado === 'CERRADO';

  const historialHTML = historial.map(h => `
    <tr>
      <td>${formatFecha(h.fecha_hora)}</td>
      <td>${h.tipo_cambio === 'creacion' ? 'Creacion' : h.tipo_cambio === 'estado' ? 'Cambio de estado' : 'Reasignacion'}</td>
      <td>${h.estado_anterior ? escapeHtml(h.estado_anterior) : '-'} &rarr; ${h.estado_nuevo ? escapeHtml(h.estado_nuevo) : '-'}</td>
      <td>${h.observacion ? escapeHtml(h.observacion) : '-'}</td>
      <td>${h.tecnico_nombre ? escapeHtml(h.tecnico_nombre) : '-'}</td>
    </tr>
  `).join('');

  container.innerHTML = `
    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Ticket ${escapeHtml(ticket.numero)}</h5>
        ${estadoChip(ticket.estado)}
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4"><strong>Usuario:</strong><br>${escapeHtml(ticket.usuario_nombre)} (${escapeHtml(ticket.usuario_codigo)})</div>
          <div class="col-md-4"><strong>Categoria:</strong><br>${escapeHtml(ticket.categoria_nombre)}</div>
          <div class="col-md-4"><strong>Prioridad:</strong><br>${prioridadBadge(ticket.prioridad)}</div>
          <div class="col-md-4"><strong>Tecnico asignado:</strong><br>${ticket.tecnico_nombre ? escapeHtml(ticket.tecnico_nombre) : '<em class="text-muted">Sin asignar</em>'}</div>
          <div class="col-md-4"><strong>Creado:</strong><br>${formatFecha(ticket.fecha_creacion)}</div>
          <div class="col-md-4"><strong>Limite SLA:</strong><br>${formatFecha(ticket.fecha_limite_sla)} ${slaBadge(ticket)}</div>
          <div class="col-12"><strong>Titulo:</strong><br>${escapeHtml(ticket.titulo)}</div>
          <div class="col-12"><strong>Descripcion:</strong><br>${escapeHtml(ticket.descripcion)}</div>
          ${!estaCerrado && ticket.solucion ? `<div class="col-12"><strong>Solucion:</strong><br>${escapeHtml(ticket.solucion)}</div>` : ''}
          ${ticket.fecha_cierre ? `<div class="col-md-4"><strong>Fecha cierre:</strong><br>${formatFecha(ticket.fecha_cierre)}</div>` : ''}
        </div>
      </div>
    </div>

    <div class="row g-3">
      <div class="col-md-4">
        <div class="card">
          <div class="card-header">Cambiar estado</div>
          <div class="card-body">
            ${puedeEnCurso ? `
              <button id="btn-estado-curso" class="btn btn-warning w-100">Pasar a EN CURSO</button>
              <div class="form-text mt-2">El ticket pasara a "En curso".</div>
            ` : puedeCerrar ? `
              <form id="form-cerrar">
                <div class="mb-2">
                  <label class="form-label required">Solucion <span class="text-danger">*</span></label>
                  <textarea name="solucion" class="form-control" rows="3" required placeholder="Describa la solucion aplicada"></textarea>
                </div>
                <div class="mb-2">
                  <label class="form-label">Observacion</label>
                  <input type="text" name="observacion" class="form-control" placeholder="Observacion opcional">
                </div>
                <button type="submit" class="btn btn-danger w-100">Cerrar ticket</button>
              </form>
            ` : `
              <div class="text-muted">Ticket cerrado. No se permiten cambios de estado.</div>
            `}
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card">
          <div class="card-header">Reasignar tecnico</div>
          <div class="card-body">
            ${estaCerrado ? `
              <div class="text-muted">No se puede reasignar un ticket cerrado.</div>
            ` : `
              <form id="form-asignar">
                <div class="mb-2">
                  <label class="form-label required">Tecnico <span class="text-danger">*</span></label>
                  <select name="tecnico_id" class="form-select" required>
                    <option value="">Cargando tecnicos...</option>
                  </select>
                </div>
                <div class="mb-2">
                  <label class="form-label">Observacion</label>
                  <input type="text" name="observacion" class="form-control" placeholder="Motivo de la reasignacion">
                </div>
                <button type="submit" class="btn btn-primary w-100">Asignar tecnico</button>
              </form>
              <div id="sugerencia-tecnico" class="mt-2"></div>
            `}
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card">
          <div class="card-header">Historial de cambios</div>
          <div class="card-body" style="max-height:300px;overflow-y:auto;">
            <table class="table table-sm mb-0">
              <thead>
                <tr><th>Fecha</th><th>Accion</th><th>Estado</th><th>Observacion</th><th>Tecnico</th></tr>
              </thead>
              <tbody>${historialHTML || '<tr><td colspan="5" class="text-center">Sin historial</td></tr>'}</tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="mt-3">
      <a href="#/tickets" class="btn btn-secondary">Volver a la lista</a>
    </div>
  `;

  // Cargar tecnicos para el select de asignacion
  const selectTecnico = container.querySelector('#form-asignar select[name="tecnico_id"]');
  const sugerenciaDiv = container.querySelector('#sugerencia-tecnico');

  if (selectTecnico) {
    try {
      const tecnicos = await api.get('/tecnicos');
      selectTecnico.innerHTML = '<option value="">Seleccionar tecnico</option>' +
        tecnicos.data.map(t => `<option value="${t.id}">${escapeHtml(t.nombre)} (carga: ${t.carga_abierta})</option>`).join('');
    } catch (_) {
      selectTecnico.innerHTML = '<option value="">Error al cargar</option>';
    }

    try {
      const sug = await api.get('/tecnicos/sugerir');
      if (sug.data) {
        const t = sug.data;
        sugerenciaDiv.innerHTML = `<div class="alert alert-info">
          <strong>Sugerencia:</strong> ${t.nombre} tiene la menor carga (${t.carga_abierta} tickets abiertos).
        </div>`;
      }
    } catch (_) {}
  }

  // Accion: pasar a EN CURSO
  const btnCurso = container.querySelector('#btn-estado-curso');
  if (btnCurso) {
    btnCurso.addEventListener('click', async () => {
      if (!confirm('¿Pasar este ticket a EN CURSO?')) return;
      try {
        await api.patch('/tickets/' + encodeURIComponent(numero) + '/estado', {
          estado: 'EN CURSO',
          observacion: 'Ticket iniciado',
        });
        renderTicketDetalle(container, numero);
      } catch (e) {
        alert('Error: ' + e.message);
      }
    });
  }

  // Accion: cerrar
  const formCerrar = container.querySelector('#form-cerrar');
  if (formCerrar) {
    formCerrar.addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        await api.patch('/tickets/' + encodeURIComponent(numero) + '/estado', {
          estado: 'CERRADO',
          solucion: formCerrar.solucion.value.trim(),
          observacion: formCerrar.observacion.value.trim() || null,
        });
        renderTicketDetalle(container, numero);
      } catch (e) {
        alert('Error: ' + e.message);
      }
    });
  }

  // Accion: asignar tecnico
  const formAsignar = container.querySelector('#form-asignar');
  if (formAsignar) {
    formAsignar.addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        await api.patch('/tickets/' + encodeURIComponent(numero) + '/tecnico', {
          tecnico_id: parseInt(formAsignar.tecnico_id.value, 10),
          observacion: formAsignar.observacion.value.trim() || null,
        });
        renderTicketDetalle(container, numero);
      } catch (e) {
        alert('Error: ' + e.message);
      }
    });
  }
}

// ============================================================================
// VISTA: CONSULTAR USUARIOS
// ============================================================================

async function renderUsuarios(container) {
  container.innerHTML = `
    <div class="card">
      <div class="card-header">Consultar usuario interno</div>
      <div class="card-body">
        <form id="buscar-usuario-form" class="row g-3">
          <div class="col-md-4">
            <label class="form-label required">Codigo de usuario <span class="text-danger">*</span></label>
            <input type="text" name="codigo" class="form-control" placeholder="Ej: EMP-001" required>
          </div>
          <div class="col-md-4 d-grid align-self-end">
            <button type="submit" class="btn btn-primary">Buscar</button>
          </div>
          <div class="col-md-4 d-grid align-self-end">
            <button type="button" id="btn-limpiar" class="btn btn-outline-secondary">Limpiar</button>
          </div>
        </form>
        <div id="resultado-usuario" class="mt-4"></div>
      </div>
    </div>
  `;

  const form = container.querySelector('#buscar-usuario-form');
  const resultado = container.querySelector('#resultado-usuario');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const codigo = form.codigo.value.trim();
    resultado.innerHTML = '<div class="text-muted">Buscando...</div>';

    try {
      const res = await api.get('/usuarios/' + encodeURIComponent(codigo));
      const u = res.data;
      resultado.innerHTML = `
        <div class="card">
          <div class="card-header">Datos del usuario</div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-6"><strong>Codigo:</strong> ${escapeHtml(u.codigo)}</div>
              <div class="col-md-6"><strong>Nombre:</strong> ${escapeHtml(u.nombre)}</div>
              <div class="col-md-6"><strong>Cargo:</strong> ${escapeHtml(u.cargo)}</div>
              <div class="col-md-6"><strong>Area:</strong> ${escapeHtml(u.area)}</div>
              <div class="col-12"><strong>Estado:</strong> <span class="badge ${u.activo ? 'bg-success' : 'bg-danger'}">${u.activo ? 'Activo' : 'Inactivo'}</span></div>
            </div>
          </div>
        </div>
      `;
    } catch (e) {
      if (e.message && e.message.includes('404')) {
        resultado.innerHTML = '<div class="alert alert-warning">Usuario no encontrado o inexistente.</div>';
      } else if (e.message && e.message.includes('400')) {
        resultado.innerHTML = `<div class="alert alert-warning">${escapeHtml(e.message)}</div>`;
      } else {
        resultado.innerHTML = '<div class="alert alert-danger">Error al consultar el usuario.</div>';
      }
    }
  });

  container.querySelector('#btn-limpiar').addEventListener('click', () => {
    form.reset();
    resultado.innerHTML = '';
  });
}

// ============================================================================
// VISTA: TECNICOS
// ============================================================================

async function renderTecnicos(container) {
  let tecnicos = [];
  let error = null;

  try {
    const res = await api.get('/tecnicos');
    tecnicos = res.data || [];
  } catch (e) {
    error = e.message;
  }

  const filas = tecnicos.map(t => `
    <tr>
      <td>${escapeHtml(t.usuario_codigo)}</td>
      <td>${escapeHtml(t.nombre)}</td>
      <td>${escapeHtml(t.cargo)}</td>
      <td>${escapeHtml(t.area)}</td>
      <td>${escapeHtml(t.especialidad || '-')}</td>
      <td><span class="badge bg-success">Activo</span></td>
      <td>${t.carga_abierta}</td>
      <td><span class="badge ${t.disponible ? 'bg-success' : 'bg-danger'}">${t.disponible ? 'Disponible' : 'Limite alcanzado'}</span></td>
    </tr>
  `).join('') || '<tr><td colspan="8" class="text-center py-4">No hay tecnicos activos.</td></tr>';

  container.innerHTML = `
    <div class="card">
      <div class="card-header">Tecnicos y carga de trabajo</div>
      <div class="card-body">
        <p class="text-muted mb-3">Maximo 5 tickets abiertos o en curso por tecnico.</p>
        ${error ? `<div class="alert alert-danger">Error: ${escapeHtml(error)}</div>` : ''}
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead>
              <tr><th>Codigo</th><th>Nombre</th><th>Cargo</th><th>Area</th><th>Especialidad</th><th>Estado</th><th>Carga abierta</th><th>Disponibilidad</th></tr>
            </thead>
            <tbody>${filas}</tbody>
          </table>
        </div>
      </div>
    </div>
  `;
}

// ============================================================================
// VISTA: DASHBOARD
// ============================================================================

async function renderDashboard(container) {
  let indicadores = null;
  let tecnicos = [];
  let error = null;

  try {
    const [resInd, resTec] = await Promise.all([
      api.get('/dashboard/indicadores'),
      api.get('/dashboard/tecnicos-carga'),
    ]);
    indicadores = resInd.data;
    tecnicos = resTec.data || [];
  } catch (e) {
    error = e.message;
  }

  const { total = 0, por_estado = {}, por_prioridad = {}, sla = {} } = indicadores || {};

  container.innerHTML = `
    <div class="row g-3">
      <div class="col-md-3">
        <div class="card text-center">
          <div class="card-body">
            <h5 class="card-title text-primary">${total}</h5>
            <p class="card-text">Tickets totales</p>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center">
          <div class="card-body">
            <h5 class="card-title text-warning">${por_estado['ABIERTO'] || 0}</h5>
            <p class="card-text">Abiertos</p>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center">
          <div class="card-body">
            <h5 class="card-title text-info">${por_estado['EN CURSO'] || 0}</h5>
            <p class="card-text">En curso</p>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center">
          <div class="card-body">
            <h5 class="card-title text-success">${por_estado['CERRADO'] || 0}</h5>
            <p class="card-text">Cerrados</p>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-3 mt-1">
      <div class="col-md-6">
        <div class="card">
          <div class="card-header">Por prioridad</div>
          <div class="card-body">
            <ul class="list-group list-group-flush">
              <li class="list-group-item d-flex justify-content-between align-items-center">Alta <span class="badge bg-danger">${por_prioridad['Alta'] || 0}</span></li>
              <li class="list-group-item d-flex justify-content-between align-items-center">Media <span class="badge bg-warning">${por_prioridad['Media'] || 0}</span></li>
              <li class="list-group-item d-flex justify-content-between align-items-center">Baja <span class="badge bg-success">${por_prioridad['Baja'] || 0}</span></li>
            </ul>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card">
          <div class="card-header">Control SLA</div>
          <div class="card-body">
            <ul class="list-group list-group-flush">
              <li class="list-group-item d-flex justify-content-between align-items-center">Vencidos <span class="badge bg-danger">${sla.vencidos || 0}</span></li>
              <li class="list-group-item d-flex justify-content-between align-items-center">Por vencer (25% SLA) <span class="badge bg-warning">${sla.por_vencer || 0}</span></li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    ${error ? `<div class="alert alert-danger mt-3">${escapeHtml(error)}</div>` : ''}

    <div class="card mt-3">
      <div class="card-header">Carga de trabajo por tecnico</div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead><tr><th>Tecnico</th><th>Area</th><th>Carga abierta</th><th>Limite</th><th>Estado</th></tr></thead>
            <tbody>
              ${tecnicos.map(t => `
                <tr>
                  <td>${escapeHtml(t.nombre)}</td>
                  <td>${escapeHtml(t.area)}</td>
                  <td>${t.carga_abierta}</td>
                  <td>5</td>
                  <td><span class="badge ${t.disponible ? 'bg-success' : 'bg-danger'}">${t.disponible ? 'Disponible' : 'Limite alcanzado'}</span></td>
                </tr>
              `).join('') || '<tr><td colspan="5" class="text-center py-3">Sin datos</td></tr>'}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  `;
}

// ============================================================================
// ENRUTADOR SPA
// ============================================================================

const APP = document.getElementById('app');

function obtenerRuta() {
  const hash = window.location.hash.slice(1) || '/';
  const cleanHash = hash.startsWith('/') ? hash.slice(1) : hash;
  const base = cleanHash.split('?')[0];
  return { base, hash: cleanHash };
}

function setActiveNav(base) {
  document.querySelectorAll('[data-nav]').forEach(link => {
    const target = link.getAttribute('data-nav');
    if (target === base || (base === '' && target === 'tickets')) {
      link.classList.add('active');
    } else {
      link.classList.remove('active');
    }
  });
}

function cerrarMenuHamburguesa() {
  const navMenu = document.getElementById('navMenu');
  const navbarToggler = document.querySelector('.navbar-toggler');
  if (navMenu) navMenu.classList.remove('show');
  if (navbarToggler) {
    navbarToggler.setAttribute('aria-expanded', 'false');
    navbarToggler.classList.remove('collapsed');
    navbarToggler.classList.add('collapsed');
  }
}

async function render() {
  const { base, hash } = obtenerRuta();
  setActiveNav(base);
  cerrarMenuHamburguesa();

  APP.innerHTML = '<div class="text-center py-5"><div class="spinner-border" role="status"></div><p class="mt-2">Cargando...</p></div>';

  try {
    if (base === 'tickets' || base === '') {
      await renderTicketsLista(APP);
    } else if (base === 'tickets/nuevo') {
      await renderTicketsNuevo(APP);
    } else if (base.startsWith('tickets/') && base.endsWith('/editar')) {
      const numero = base.split('/')[1];
      await renderTicketEditar(APP, numero);
    } else if (base.startsWith('tickets/')) {
      const numero = base.split('/')[1];
      await renderTicketDetalle(APP, numero);
    } else if (base === 'usuarios') {
      await renderUsuarios(APP);
    } else if (base === 'tecnicos') {
      await renderTecnicos(APP);
    } else if (base === 'dashboard') {
      await renderDashboard(APP);
    } else {
      window.location.hash = '#/tickets';
      await renderTicketsLista(APP);
    }
  } catch (e) {
    APP.innerHTML = `<div class="alert alert-danger">Error al cargar la vista: ${e.message}</div>`;
    console.error(e);
  }
}

window.addEventListener('hashchange', render);
window.addEventListener('load', render);

document.addEventListener('click', (e) => {
  const link = e.target.closest('[data-nav]');
  if (link) {
    e.preventDefault();
    const href = link.getAttribute('href');
    if (href && href.startsWith('#')) {
      window.location.hash = href.slice(1);
    } else {
      window.location.hash = '#/' + link.dataset.nav;
    }
  }
});

window.appRouter = { render };
window.validarUsuarioCodigo = validarUsuarioCodigo;
