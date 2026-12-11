/* TurnosCafé · Calendario semanal del administrador
 * - Arrastrar un trabajador desde "Equipo" a un día abre el formulario pre-llenado.
 * - Arrastrar un turno existente a otro día lo mueve (previa validación).
 * - Cada cambio en el formulario se valida en el servidor en tiempo real.
 */
'use strict';

(() => {
  const modal = document.getElementById('shift-modal');
  const form = document.getElementById('shift-form');
  const box = document.getElementById('validation');
  const saveBtn = document.getElementById('save-shift');
  const deleteBtn = document.getElementById('delete-shift');
  const title = document.getElementById('shift-modal-title');
  let timer = null;

  const values = () => ({
    id: form.elements['id'].value ? Number(form.elements['id'].value) : null,
    user_id: form.user_id.value ? Number(form.user_id.value) : null,
    date: form.date.value,
    start_time: form.start_time.value,
    end_time: form.end_time.value,
    position: form.position.value,
  });

  async function validate() {
    const v = values();
    if (!v.date || !v.start_time || !v.end_time) {
      box.innerHTML = '<p class="muted small">Completa los datos para validar.</p>';
      saveBtn.disabled = true;
      return;
    }
    box.innerHTML = '<p class="muted small">Validando…</p>';
    const r = await TC.post('api/shifts/validate', v);
    TC.renderValidation(box, r);
    saveBtn.disabled = !r.ok;
  }

  const queueValidate = () => {
    clearTimeout(timer);
    timer = setTimeout(validate, 250);
  };

  function open(data = {}) {
    form.reset();
    form.elements['id'].value = data.id ?? '';
    form.user_id.value = data.user_id ?? '';
    form.date.value = data.date ?? '';
    form.start_time.value = data.start_time ?? '';
    form.end_time.value = data.end_time ?? '';
    if (data.position) form.position.value = data.position;
    title.textContent = data.id ? 'Editar turno' : 'Nuevo turno';
    deleteBtn.hidden = !data.id;
    saveBtn.disabled = true;
    modal.showModal();
    validate();
  }

  // Si se elige un trabajador, propone su rol habitual.
  form.user_id.addEventListener('change', () => {
    const opt = form.user_id.selectedOptions[0];
    if (opt?.dataset.position) form.position.value = opt.dataset.position;
  });
  form.addEventListener('input', queueValidate);
  form.addEventListener('change', queueValidate);

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    saveBtn.disabled = true;
    const r = await TC.post('api/shifts/save', values());
    if (r.ok) {
      location.reload();
    } else {
      TC.renderValidation(box, r);
    }
  });

  deleteBtn.addEventListener('click', async () => {
    if (!confirm('¿Eliminar este turno? Si estaba publicado, se notificará al trabajador.')) return;
    const r = await TC.post('api/shifts/delete', { id: Number(form.elements['id'].value) });
    if (r.ok) location.reload();
  });

  modal.querySelectorAll('[data-close]').forEach((b) => b.addEventListener('click', () => modal.close()));
  document.querySelector('[data-new-shift]')?.addEventListener('click', () => open());

  // Editar al hacer clic en un turno.
  document.querySelectorAll('.shift').forEach((el) => {
    el.addEventListener('click', () => open(JSON.parse(el.dataset.shift)));
    el.draggable = true;
    el.addEventListener('dragstart', (ev) => {
      ev.dataTransfer.setData('text/plain', JSON.stringify({ kind: 'shift', shift: JSON.parse(el.dataset.shift) }));
    });
  });

  // Arrastrar trabajadores desde el panel "Equipo".
  document.querySelectorAll('.team-item').forEach((el) => {
    el.addEventListener('dragstart', (ev) => {
      ev.dataTransfer.setData('text/plain', JSON.stringify({
        kind: 'worker', user_id: Number(el.dataset.workerId), position: el.dataset.position,
      }));
    });
  });

  // Soltar sobre un día.
  document.querySelectorAll('.cal-day').forEach((day) => {
    day.addEventListener('dragover', (ev) => { ev.preventDefault(); day.classList.add('drop'); });
    day.addEventListener('dragleave', () => day.classList.remove('drop'));
    day.addEventListener('drop', (ev) => {
      ev.preventDefault();
      day.classList.remove('drop');
      let payload;
      try { payload = JSON.parse(ev.dataTransfer.getData('text/plain')); } catch { return; }
      if (payload.kind === 'worker') {
        open({ user_id: payload.user_id, position: payload.position, date: day.dataset.date, start_time: '08:00', end_time: '12:00' });
      } else if (payload.kind === 'shift') {
        open({ ...payload.shift, date: day.dataset.date });
      }
    });
  });
})();
