/* TurnosCafé · utilidades comunes */
'use strict';

const TC = {
  csrf: document.querySelector('meta[name="csrf-token"]')?.content ?? '',

  /** POST JSON con token CSRF. */
  async post(route, data) {
    const res = await fetch(`index.php?r=${encodeURIComponent(route)}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': TC.csrf },
      body: JSON.stringify(data),
    });
    try {
      return await res.json();
    } catch {
      return { ok: false, errors: ['No se pudo conectar con el servidor.'], warnings: [], success: [] };
    }
  },

  /** Pinta el resultado de una validación (rojo / amarillo / verde). */
  renderValidation(box, r) {
    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const lines = [
      ...(r.errors ?? []).map((m) => `<p class="v v-error">✕ ${esc(m)}</p>`),
      ...(r.warnings ?? []).map((m) => `<p class="v v-warn">⚠ ${esc(m)}</p>`),
      ...(r.success ?? []).map((m) => `<p class="v v-ok">✓ ${esc(m)}</p>`),
    ];
    if (r.ok && !(r.errors ?? []).length) lines.push('<p class="v v-ok">✓ Sin choques con otros turnos.</p>');
    box.innerHTML = lines.join('');
  },
};

// Confirmaciones para acciones sensibles.
document.addEventListener('click', (ev) => {
  const btn = ev.target.closest('[data-confirm]');
  if (btn && btn.dataset.confirm && !window.confirm(btn.dataset.confirm)) {
    ev.preventDefault();
  }
});

// Contador de bloques en la grilla de disponibilidad.
const availForm = document.querySelector('.avail-form');
if (availForm) {
  const counter = document.getElementById('avail-count');
  availForm.addEventListener('change', () => {
    const n = availForm.querySelectorAll('input[type=checkbox]:checked').length;
    counter.textContent = `${n} bloques seleccionados · hasta ${n * 4} h disponibles`;
  });
}
