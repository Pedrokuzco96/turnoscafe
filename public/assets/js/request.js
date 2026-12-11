/* TurnosCafé · Solicitud de cambio del trabajador con validación previa */
'use strict';

(() => {
  const form = document.getElementById('request-form');
  if (!form) return;
  const fields = document.getElementById('change-fields');
  const box = document.getElementById('request-validation');
  const send = document.getElementById('send-request');
  let timer = null;

  const isChange = () => form.querySelector('input[name=type]:checked').value === 'cambio';

  function prefill() {
    const opt = form.shift_id.selectedOptions[0];
    if (!opt) return;
    form.new_date.value = opt.dataset.date;
    form.new_start.value = opt.dataset.start;
    form.new_end.value = opt.dataset.end;
  }

  async function validate() {
    if (!isChange()) {
      box.innerHTML = '<p class="v v-warn">⚠ El turno quedará sin asignar si el administrador aprueba la solicitud.</p>';
      send.disabled = false;
      return;
    }
    if (!form.new_date.value || !form.new_start.value || !form.new_end.value) {
      box.innerHTML = '';
      send.disabled = true;
      return;
    }
    const r = await TC.post('api/requests/validate', {
      shift_id: Number(form.shift_id.value),
      new_date: form.new_date.value,
      new_start: form.new_start.value,
      new_end: form.new_end.value,
    });
    TC.renderValidation(box, r);
    send.disabled = !r.ok;
  }

  const queue = () => { clearTimeout(timer); timer = setTimeout(validate, 250); };

  form.addEventListener('change', (ev) => {
    if (ev.target.name === 'type') fields.hidden = !isChange();
    if (ev.target.name === 'shift_id') prefill();
    queue();
  });
  form.addEventListener('input', queue);

  prefill();
  validate();
})();
