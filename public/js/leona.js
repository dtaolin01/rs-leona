// Jendela chat Leona AI. Percakapan disimpan di sessionStorage supaya tidak hilang saat pindah halaman.
(() => {
  const box = document.querySelector('.leona');
  if (!box) return;
  const toggle = document.querySelector('.leona-btn');
  const hint = document.querySelector('.leona-hint');
  const log = box.querySelector('.leona-log');
  const form = box.querySelector('form');
  const input = form.querySelector('input');
  const store = {
    get: (k, d) => { try { return JSON.parse(sessionStorage.getItem(k)) ?? d; } catch { return d; } },
    set: (k, v) => { try { sessionStorage.setItem(k, JSON.stringify(v)); } catch { /* mode privat */ } },
  };
  // Ganti pengguna = percakapan baru, supaya chat pasien lain tidak terlihat di komputer bersama.
  const key = `leona-${box.dataset.user}`;
  let messages = store.get(key, []);
  let busy = false;

  const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text) n.textContent = text; return n; };
  const now = () => new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

  const render = (m) => {
    const node = el('div', `msg${m.me ? ' me' : ''}`);
    node.append(el('p', '', m.text));
    if (m.doctors?.length) {
      const card = el('div', 'msg-card');
      m.doctors.forEach((d) => {
        const row = el('div', 'doc-item');
        const info = el('div');
        info.append(el('b', '', d.name), el('small', '', d.schedule));
        const pick = el('button', 'btn line sm', __('Pilih'));
        pick.type = 'button';
        pick.addEventListener('click', () => send(`Pilih ${d.name}`, d.id));
        row.append(info, pick);
        card.append(row);
      });
      node.append(card);
    }
    if (m.booking) {
      const card = el('div', 'msg-card');
      const dl = el('dl');
      [[__('Poli'), m.booking.poli], [__('Dokter'), m.booking.doctor], [__('Jadwal'), m.booking.schedule]].forEach(([k, v]) => dl.append(el('dt', '', k), el('dd', '', v)));
      const acts = el('div', 'acts');
      [[__('Lanjutkan'), m.booking.confirm_url, 'btn sm'], [__('Pilih jadwal lain'), m.booking.change_url, 'btn line sm']].forEach(([t, href, cls]) => acts.append(Object.assign(el('a', cls, t), { href })));
      card.append(dl, acts);
      node.append(card);
    }
    node.append(el('time', '', m.time));
    log.append(node);
    log.scrollTop = log.scrollHeight;
  };
  const add = (m) => { m.time = now(); messages = [...messages, m].slice(-40); store.set(key, messages); render(m); };

  async function send(text, doctorId = null) {
    if (busy || !text.trim()) return;
    busy = true;
    add({ me: true, text: text.trim() });
    const typing = el('div', 'msg');
    typing.append(el('p', '', __('Leona sedang mengetik…')));
    log.append(typing);
    log.scrollTop = log.scrollHeight;
    try {
      const r = await fetch(box.dataset.url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
        body: JSON.stringify({ message: text.trim().slice(0, 500), doctor_id: doctorId }),
      });
      if (r.status === 419) throw new Error('Sesi sudah berakhir. Muat ulang halaman, lalu kirim lagi.');
      if (r.status === 429) throw new Error('Terlalu banyak pesan. Tunggu satu menit, lalu kirim lagi.');
      if (!r.ok) throw new Error('Pesan gagal terkirim. Coba lagi sebentar.');
      const reply = await r.json();
      typing.remove();
      add(reply);
    } catch (e) {
      typing.remove();
      add({ text: e instanceof TypeError ? 'Tidak ada koneksi. Periksa internet Anda, lalu kirim lagi.' : e.message });
    }
    busy = false;
  }

  const open = (state) => {
    box.hidden = !state;
    hint.hidden = true;
    toggle.setAttribute('aria-expanded', state);
    toggle.querySelector('span').textContent = state ? __('Tutup') : __('Tanya Leona AI');
    toggle.setAttribute('aria-label', state ? 'Tutup chat' : __('Tanya Leona AI'));
    store.set('leona-open', state);
    store.set('leona-seen', true);
    if (state) log.scrollTop = log.scrollHeight;
  };
  toggle.addEventListener('click', () => { open(box.hidden); if (!box.hidden) input.focus(); });
  box.querySelectorAll('[data-close]').forEach((b) => b.addEventListener('click', () => { open(false); toggle.focus(); }));
  document.addEventListener('keydown', (e) => e.key === 'Escape' && !box.hidden && open(false));
  document.querySelectorAll('[data-open-leona]').forEach((b) => b.addEventListener('click', () => { open(true); input.focus(); }));
  box.querySelectorAll('.leona-quick button').forEach((b) => b.addEventListener('click', () => send(b.textContent)));
  form.addEventListener('submit', (e) => { e.preventDefault(); e.stopPropagation(); const t = input.value; input.value = ''; send(t); });

  if (messages.length) messages.forEach(render);
  else add({ text: __('Halo, saya Leona, asisten virtual RS Leona. Ada yang bisa saya bantu hari ini?') });
  hint.hidden = !!store.get('leona-seen', false);
  if (store.get('leona-open', false) && innerWidth > 620) open(true);
})();
