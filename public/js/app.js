// Terjemahan: window.LANG hanya ada bila bahasa Inggris dipilih
const __ = (text) => window.LANG?.[text] ?? text;

// Menu di layar kecil (situs dan panel admin)
document.querySelectorAll('[data-toggle]').forEach((btn) => {
  const target = document.querySelector(btn.dataset.toggle);
  btn.addEventListener('click', () => btn.setAttribute('aria-expanded', target.classList.toggle('open')));
});
document.addEventListener('click', (e) => {
  const side = document.querySelector('.admin-side.open');
  if (side && !side.contains(e.target) && !e.target.closest('[data-toggle]')) side.classList.remove('open');
});

// Konfirmasi sebelum membatalkan atau menghapus, dan cegah kirim form dua kali
document.addEventListener('submit', (e) => {
  const form = e.target;
  if (form.dataset.confirm && !confirm(form.dataset.confirm)) return e.preventDefault();
  if (form.method === 'post') setTimeout(() => form.querySelectorAll('button[type=submit], button:not([type])').forEach((b) => (b.disabled = true)));
});
window.addEventListener('pageshow', (e) => e.persisted && location.reload());

// Filter dokter di beranda
document.querySelectorAll('[data-filter]').forEach((chip) => {
  chip.addEventListener('click', () => {
    document.querySelectorAll('[data-filter]').forEach((c) => { c.classList.toggle('on', c === chip); c.setAttribute('aria-pressed', c === chip); });
    let shown = 0;
    document.querySelectorAll('[data-doc-poli]').forEach((card) => {
      const match = !chip.dataset.filter || card.dataset.docPoli === chip.dataset.filter;
      card.hidden = !match || ++shown > 4;
    });
  });
});

// Kotak OTP: pindah otomatis dan bisa ditempel sekaligus
const otpBoxes = [...document.querySelectorAll('.otp input')];
if (otpBoxes.length) {
  const hidden = document.querySelector('#otp-code');
  const sync = () => (hidden.value = otpBoxes.map((b) => b.value).join(''));
  const fill = (from, digits) => {
    [...digits].slice(0, otpBoxes.length - from).forEach((d, i) => (otpBoxes[from + i].value = d));
    otpBoxes[Math.min(from + digits.length, otpBoxes.length - 1)].focus();
    sync();
  };
  otpBoxes.forEach((box, i) => {
    box.addEventListener('input', () => { const d = box.value.replace(/\D/g, ''); box.value = ''; if (d) fill(i, d); sync(); });
    box.addEventListener('keydown', (e) => { if (e.key === 'Backspace' && !box.value && i) otpBoxes[i - 1].focus(); });
  });
  otpBoxes[0].focus();
  const resend = document.querySelector('#resend');
  let left = Number(resend.dataset.wait);
  const label = resend.textContent;
  const tick = () => {
    resend.disabled = left > 0;
    resend.textContent = left > 0 ? `${label} (00:${String(left).padStart(2, '0')})` : label;
    if (left-- > 0) setTimeout(tick, 1000);
  };
  tick();
}

// Tanggal dan jam dari jadwal dokter; dipakai Buat Janji dan form admin
const getJson = async (url) => { const r = await fetch(url, { headers: { Accept: 'application/json' } }); if (!r.ok) throw new Error(r.status); return r.json(); };
const radio = (name, value, html, { disabled, checked, cls = '' }) => {
  const label = document.createElement('label');
  label.className = 'pick';
  const input = Object.assign(document.createElement('input'), { type: 'radio', name, value, disabled, checked: checked && !disabled });
  const span = Object.assign(document.createElement('span'), { className: cls, innerHTML: html });
  label.append(input, span);
  return label;
};
class SlotPicker {
  constructor(root, initial = {}) {
    this.dates = root.querySelector('[data-dates]');
    this.times = root.querySelector('[data-times]');
    this.initial = initial;
    this.onchange = () => {};
    this.dates.addEventListener('change', (e) => this.loadTimes(e.target.value));
    this.times.addEventListener('change', () => this.onchange());
  }
  async loadDates(doctor) {
    if (this.doctor === doctor) return;
    this.doctor = doctor;
    this.times.innerHTML = `<p class="muted">${__('Pilih tanggal dulu.')}</p>`;
    this.dates.innerHTML = `<p class="muted">${__('Memuat tanggal…')}</p>`;
    try {
      const list = await getJson(`/dokter/${doctor}/tanggal`);
      if (this.doctor !== doctor) return;
      this.dates.replaceChildren(...list.map((d) => {
        const el = radio('date', d.date, `<small>${d.day}</small>${d.label}`, { disabled: !d.available, checked: d.date === this.initial.date, cls: 'day' });
        el.firstChild.dataset.label = d.full_label;
        return el;
      }));
      if (!list.length) this.dates.innerHTML = `<p class="muted">${__('Dokter ini belum punya jadwal dalam 4 minggu ke depan. Pilih dokter lain.')}</p>`;
      const chosen = this.dates.querySelector('input:checked');
      if (chosen) await this.loadTimes(chosen.value);
    } catch { this.doctor = null; this.dates.innerHTML = `<p class="error">${__('Tanggal gagal dimuat. Periksa koneksi, lalu pilih dokter lagi.')}</p>`; }
    this.onchange();
  }
  async loadTimes(date) {
    const doctor = this.doctor;
    this.date = date;
    this.times.innerHTML = `<p class="muted">${__('Memuat jam…')}</p>`;
    this.onchange();
    try {
      const list = await getJson(`/dokter/${doctor}/slot?date=${date}`);
      if (this.date !== date || this.doctor !== doctor) return;
      this.times.replaceChildren(...list.map((t) => {
        const el = radio('time', t.time, t.available ? t.label : `${t.label} ${__('penuh')}`, { disabled: !t.available, checked: t.time === this.initial.time });
        el.firstChild.dataset.label = t.label;
        return el;
      }));
      this.initial = {};
    } catch { this.times.innerHTML = `<p class="error">${__('Jam gagal dimuat. Pilih tanggalnya lagi.')}</p>`; }
    this.onchange();
  }
}

// Penjamin: tampilkan isian yang sesuai
const guarantor = (form) => {
  const sync = () => {
    const value = form.querySelector('[name=guarantor]:checked')?.value ?? form.querySelector('select[name=guarantor]')?.value;
    form.querySelectorAll('[data-when]').forEach((el) => {
      el.hidden = !el.dataset.when.split(' ').includes(value);
      el.querySelectorAll('input, select').forEach((i) => (i.disabled = el.hidden));
    });
  };
  form.addEventListener('change', (e) => e.target.name === 'guarantor' && sync());
  sync();
};

const booking = document.querySelector('#booking');
if (booking) {
  const initial = JSON.parse(booking.dataset.initial);
  const steps = [...booking.querySelectorAll('.booking-step')];
  const marks = [...document.querySelectorAll('.stepper li')];
  const [back, next, submit] = ['back', 'next', 'submit'].map((n) => booking.querySelector(`[data-${n}]`));
  const message = booking.querySelector('[data-message]');
  const value = (name) => booking.querySelector(`[name=${name}]:checked`);
  const picker = new SlotPicker(booking, initial);
  let step = 1;

  const summary = () => {
    const doctor = value('doctor_id');
    const set = (key, text) => document.querySelectorAll(`[data-sum=${key}]`).forEach((el) => (el.textContent = text || '–'));
    set('poli', doctor?.dataset.poli);
    set('doctor', doctor?.dataset.name);
    set('date', value('date')?.dataset.label);
    set('time', value('time') && `${value('time').dataset.label} ${booking.dataset.zone}`);
    set('patient', value('family_member_id')?.dataset.name);
    set('pay', step >= 3 ? value('guarantor')?.dataset.name : '');
  };
  const problem = (n) => {
    if (n >= 1 && !value('doctor_id')) return [1, __('Pilih dokter dulu.')];
    if (n >= 2 && !value('date')) return [2, __('Pilih tanggal kunjungan.')];
    if (n >= 2 && !value('time')) return [2, __('Pilih jam kunjungan.')];
    if (n >= 3) {
      const bad = [...steps[2].querySelectorAll('input, select, textarea')].find((i) => !i.disabled && !i.checkValidity());
      if (bad) return [3, bad.dataset.invalid || __('Lengkapi data penjamin.'), bad];
    }
    return null;
  };
  const show = (n, scroll = true) => {
    step = n;
    steps.forEach((s, i) => (s.hidden = i !== n - 1));
    marks.forEach((m, i) => { m.classList.toggle('on', i === n - 1); m.classList.toggle('done', i < n - 1); i === n - 1 ? m.setAttribute('aria-current', 'step') : m.removeAttribute('aria-current'); });
    back.textContent = n === 1 ? __('Batal') : __('Kembali');
    next.hidden = n === 4;
    submit.hidden = n !== 4;
    message.textContent = '';
    summary();
    if (scroll) document.querySelector('.stepper').scrollIntoView({ block: 'center' });
  };
  const showPoli = (id) => {
    booking.querySelectorAll('[data-doctor-poli]').forEach((el) => {
      el.hidden = el.dataset.doctorPoli !== id;
      if (el.hidden) el.querySelector('input').checked = false;
    });
  };
  booking.querySelectorAll('[name=poli]').forEach((r) => r.addEventListener('change', () => { showPoli(r.value); summary(); }));
  booking.addEventListener('change', (e) => { if (e.target.name === 'doctor_id') picker.loadDates(e.target.value); message.textContent = ''; summary(); });
  picker.onchange = summary;
  back.addEventListener('click', () => (step === 1 ? (location.href = '/') : show(step - 1)));
  next.addEventListener('click', () => {
    const p = problem(step);
    if (p) { message.textContent = p[1]; p[2]?.focus(); return; }
    show(step + 1);
  });
  booking.addEventListener('submit', (e) => { const p = problem(3); if (p) { e.preventDefault(); e.stopPropagation(); show(p[0]); message.textContent = p[1]; } }, true);
  booking.addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target.matches('input') && step < 4) { e.preventDefault(); next.click(); } });

  guarantor(booking);
  showPoli(value('poli')?.value);
  show(1, false);
  const chosen = value('doctor_id');
  if (chosen) picker.loadDates(chosen.value).then(() => {
    const p = problem(2);
    show(initial.step ? Math.min(initial.step, p ? p[0] : 4) : p ? 2 : 3, false);
    if (initial.message) message.textContent = initial.message;
  });
}

document.querySelectorAll('[data-slot-form]').forEach((form) => new SlotPicker(form).loadDates(form.dataset.slotForm));
document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => print()));

const adminBooking = document.querySelector('#admin-booking');
if (adminBooking) {
  const picker = new SlotPicker(adminBooking, JSON.parse(adminBooking.dataset.initial));
  const doctor = adminBooking.querySelector('[name=doctor_id]');
  const patient = adminBooking.querySelector('[name=patient_id]');
  const family = adminBooking.querySelector('[name=family_member_id]');
  const syncFamily = () => [...family.options].forEach((o) => {
    o.hidden = o.disabled = !!o.dataset.patient && o.dataset.patient !== patient.value;
    if (o.disabled && o.selected) family.value = '';
  });
  doctor.addEventListener('change', () => doctor.value && picker.loadDates(doctor.value));
  patient.addEventListener('change', syncFamily);
  syncFamily();
  guarantor(adminBooking);
  if (doctor.value) picker.loadDates(doctor.value);
}
