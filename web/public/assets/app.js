/* GEO-SIGAP AI v24 · Web Utamanya Simple (Beranda + Uji Sistem) & Push Kependudukan SQL */

const state = {
  view: 'beranda',
  userLat: -5.4292,
  userLng: 105.2610,
  userRegion: 'Bandar Lampung, Lampung',
  hazards: { volcano: [], earthquake: [], ground_movement: [], tsunami: [] },
  levels: {},
  volLevelFilter: 0,
  notifFilter: 'all',
  search: '',
  citCategory: 'all',
  citSearch: '',
  lastBroadcast: null,
  activePreviewZone: 'zona_1_dekat',
  activePreviewFmt: 'wa',
  audioCtx: null,
  activeOscs: [],
  strobeLoopTimer: null,
  sar: { timer: null, beaconUid: null, startedAtMs: 0, lastPhaseSent: 0, running: false },
};

let magmaHubCache = null;

function stripHtml(s) {
  return String(s ?? '')
    .replace(/<[^>]+>/g, ' ')
    .replace(/&ndash;/g, '–')
    .replace(/&nbsp;/g, ' ')
    .replace(/&amp;/g, '&')
    .replace(/&deg;/g, '°')
    .replace(/&quot;/g, '"')
    .replace(/\s+/g, ' ')
    .trim();
}

function esc(s) {
  return String(s ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function haversineKm(lat1, lng1, lat2, lng2) {
  const R = 6371;
  const dLat = ((lat2 - lat1) * Math.PI) / 180;
  const dLng = ((lng2 - lng1) * Math.PI) / 180;
  const a = Math.sin(dLat / 2) ** 2 + Math.cos((lat1 * Math.PI) / 180) * Math.cos((lat2 * Math.PI) / 180) * Math.sin(dLng / 2) ** 2;
  return 2 * R * Math.asin(Math.min(1, Math.sqrt(a)));
}

function levelColor(lvl) {
  return { 1: '#16a34a', 2: '#d97706', 3: '#ea580c', 4: '#dc2626' }[lvl] || '#24649a';
}

function levelSoftBg(lvl) {
  return { 1: '#ecfdf3', 2: '#fffbeb', 3: '#fff7ed', 4: '#fef2f2' }[lvl] || '#f1f5f9';
}

function infoVectorSvg(type, color, bg) {
  let path = '<path d="M3 19L9.5 8.5h5L21 19z"/><path d="M12 5.6V3.5M9.2 6.2L8 4.6M14.8 6.2L16 4.6"/>';
  if (type === 'earthquake') path = '<circle cx="12" cy="12" r="9"/><polyline points="4.5 12 8 12 10 7.2 13.2 16.8 15.5 11 19.5 12"/>';
  else if (type === 'ground_movement') path = '<path d="M3 18l6-9 4.5 5 3-3L21 18z"/><line x1="3" y1="20.8" x2="21" y2="20.8"/>';
  return `<span class="info-vec-badge" style="color:${color};background:${bg}"><svg class="nav-svg" viewBox="0 0 24 24" style="width:22px;height:22px">${path}</svg></span>`;
}

// Navigasi Smooth Scroll Manual (Cubic Ease-In-Out — halus di semua browser termasuk Windows Reduce Motion)
function animateScrollTo(targetY, duration = 560) {
  const startY = window.scrollY || window.pageYOffset || 0;
  const diff = targetY - startY;
  if (Math.abs(diff) < 2) return;
  let startTime = null;
  function step(ts) {
    if (startTime === null) startTime = ts;
    const elapsed = ts - startTime;
    const t = Math.min(1, elapsed / duration);
    const ease = t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
    window.scrollTo(0, Math.round(startY + diff * ease));
    if (t < 1) requestAnimationFrame(step);
  }
  requestAnimationFrame(step);
}

function scrollToSection(secId) {
  const el = document.getElementById(secId);
  if (!el) return;
  const headerH = document.querySelector('.lp-header')?.offsetHeight || 72;
  const y = Math.max(0, el.getBoundingClientRect().top + (window.scrollY || window.pageYOffset) - headerH - 6);
  animateScrollTo(y, 580);
}

document.querySelectorAll('a[href^="#"]').forEach((link) => {
  link.addEventListener('click', (e) => {
    const id = link.getAttribute('href').slice(1);
    if (!id) return;
    const target = document.getElementById(id);
    if (!target) return;
    e.preventDefault();
    scrollToSection(id);
    if (history.replaceState) history.replaceState(null, '', `#${id}`);
  });
});

const navLinks = Array.from(document.querySelectorAll('#lp-nav a[data-sec]'));
if (navLinks.length && 'IntersectionObserver' in window) {
  const obs = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        const id = entry.target.id;
        navLinks.forEach((a) => a.classList.toggle('active', a.dataset.sec === id));
      }
    });
  }, { rootMargin: '-35% 0px -55% 0px', threshold: 0.01 });
  ['beranda', 'team', 'pantau', 'cara-penggunaan', 'uji-sistem'].forEach((id) => {
    const sec = document.getElementById(id);
    if (sec) obs.observe(sec);
  });
}

// Modal Admin Panel (Tab 1: Database Penduduk SQL, Tab 2: Log SAR & Konfirmasi, Tab 3: Server Vault)
function switchAdminTab(tabKey) {
  document.querySelectorAll('#admin-modal-tabs button').forEach((b) => b.classList.toggle('active', b.dataset.admtab === tabKey));
  document.getElementById('admin-tab-db').classList.toggle('is-hidden', tabKey !== 'db');
  document.getElementById('admin-tab-sar').classList.toggle('is-hidden', tabKey !== 'sar');
  document.getElementById('admin-tab-vault').classList.toggle('is-hidden', tabKey !== 'vault');
  if (tabKey === 'vault') loadSecurityAudit();
  else if (tabKey === 'sar') { loadSarBeacons(); loadConfirmations(); }
  else loadCitizens();
}

function openVaultModal(defaultTab = 'db') {
  switchAdminTab(defaultTab);
  document.getElementById('vault-modal-backdrop').classList.remove('is-hidden');
}
function closeVaultModal() {
  document.getElementById('vault-modal-backdrop').classList.add('is-hidden');
}
const _bov = document.getElementById('btn-open-vault');
if (_bov) _bov.onclick = () => openVaultModal('db');
document.getElementById('btn-open-admin-db')?.addEventListener('click', () => openVaultModal('db'));
document.getElementById('btn-close-vault').onclick = closeVaultModal;
document.getElementById('vault-modal-backdrop').onclick = (e) => {
  if (e.target.id === 'vault-modal-backdrop') closeVaultModal();
};
document.querySelectorAll('#admin-modal-tabs button').forEach((btn) => {
  btn.onclick = () => switchAdminTab(btn.dataset.admtab);
});

// Audio 4 Level Sample-Accurate Gapless Loop via Web Audio AudioBufferSourceNode (loop=true, 0 Jeda/Jitter, 0 TTS)
function stopLevelAudio() {
  state.activeOscs.forEach((o) => { try { o.stop(); o.disconnect(); } catch (_) {} });
  state.activeOscs = [];
  if (state.strobeLoopTimer) { clearInterval(state.strobeLoopTimer); state.strobeLoopTimer = null; }
  if ('vibrate' in navigator) { try { navigator.vibrate(0); } catch (_) {} }
}

function buildSeamlessLevelBuffer(ctx, lvl) {
  const sr = ctx.sampleRate;
  const durSec = lvl === 4 ? 0.60 : (lvl === 3 ? 1.00 : 1.20);
  const length = Math.floor(sr * durSec);
  const buffer = ctx.createBuffer(1, length, sr);
  const data = buffer.getChannelData(0);

  let phase = 0;
  let phase2 = 0;

  for (let i = 0; i < length; i++) {
    const t = i / sr;
    const u = i / length; // 0..1 siklus utuh
    let sample = 0;

    if (lvl === 4) {
      // Awas: Sirine sweep kontinu intensitas tinggi tanpa jeda (fase mulus 620Hz <-> 1640Hz)
      const freq = 1130 - 510 * Math.cos(2 * Math.PI * u);
      phase += (2 * Math.PI * freq) / sr;
      phase2 += (2 * Math.PI * freq * 1.5) / sr;
      // Campuran fundamental + harmonik kuat agar nyaring & tajam
      const raw = 0.65 * Math.sin(phase) + 0.25 * Math.sin(2 * phase) + 0.15 * Math.sin(phase2);
      sample = Math.tanh(raw * 1.6) * 0.34;
    } else if (lvl === 3) {
      // Siaga: Hi-Lo terkontrol 2 nada bergantian mulus tepat di 0.50s (tanpa jeda mati)
      const isHigh = u >= 0.5;
      const localU = isHigh ? (u - 0.5) * 2 : u * 2;
      const freq = isHigh ? 880 : 660;
      phase += (2 * Math.PI * freq) / sr;
      const env = Math.sin(Math.PI * Math.min(1, localU / 0.06)) * Math.sin(Math.PI * Math.min(1, (1 - localU) / 0.06));
      const gain = (localU < 0.03 || localU > 0.97) ? Math.max(0.15, env) : 1.0;
      sample = (0.75 * Math.sin(phase) + 0.20 * Math.sin(3 * phase)) * 0.20 * gain;
    } else {
      // Waspada: Nada ganda halus tenang, loop ritmis lembut
      const freq = u < 0.5 ? 620 : 740;
      const localU = u < 0.5 ? u * 2 : (u - 0.5) * 2;
      phase += (2 * Math.PI * freq) / sr;
      const env = Math.sin(Math.PI * localU);
      sample = Math.sin(phase) * 0.11 * env;
    }

    data[i] = sample;
  }
  return buffer;
}

function playLevelTone(level, repeat = true) {
  if (!document.getElementById('sound-enabled')?.checked) return;
  const lvl = Math.max(1, Math.min(4, Number(level) || 1));
  if (lvl === 1) { stopLevelAudio(); return; }

  try {
    const AC = window.AudioContext || window.webkitAudioContext;
    if (!AC) return;
    state.audioCtx = state.audioCtx || new AC();
    state.audioCtx.resume();
    stopLevelAudio();

    const buffer = buildSeamlessLevelBuffer(state.audioCtx, lvl);
    const src = state.audioCtx.createBufferSource();
    src.buffer = buffer;
    src.loop = Boolean(repeat);
    src.loopStart = 0;
    src.loopEnd = buffer.duration;
    src.connect(state.audioCtx.destination);
    src.start(0);
    state.activeOscs.push(src);
  } catch (_) {}
}

function openStrobeAlert(level, customTitle = '') {
  const lvl = Math.max(1, Math.min(4, Number(level) || 1));
  if (lvl === 1) return;
  const prof = state.levels[lvl] || { level: lvl, label: `Level ${lvl}`, color_hex: levelColor(lvl), headline: 'Peringatan PVMBG', official_description: '', strobe_label: '', sound_label: '', solutions: [] };

  const overlay = document.getElementById('strobe-overlay');
  overlay.className = `strobe-overlay lv-${lvl}`;
  const badge = document.getElementById('strobe-level-badge');
  badge.textContent = prof.label.toUpperCase();
  badge.style.background = prof.color_hex;
  document.getElementById('strobe-headline').textContent = customTitle ? `${customTitle} — ${prof.headline}` : prof.headline;
  document.getElementById('strobe-official-desc').textContent = prof.official_description;
  document.getElementById('strobe-meta-line').innerHTML =
    `<b>Tampilan:</b> ${esc(prof.strobe_label)}<br><b>Bunyi:</b> ${esc(prof.sound_label)}<br><b>Batas Aman:</b> ${esc(prof.radius_guidance || '')}`;
  document.getElementById('strobe-solutions').innerHTML = (prof.solutions || []).map((s) => `<li>${esc(s)}</li>`).join('');
  const _srb = document.getElementById('strobe-report-btn'); if (_srb) _srb.classList.toggle('is-hidden', lvl < 3);
  document.getElementById('strobe-safe-btn').textContent = lvl >= 3 ? '✓ Saya Selamat & Matikan Alarm' : 'Mengerti — Hentikan Notifikasi';

  playLevelTone(lvl, true);
}

function closeStrobeAlert() {
  stopLevelAudio();
  document.getElementById('strobe-overlay').classList.add('is-hidden');
}

document.getElementById('strobe-close-btn').onclick = closeStrobeAlert;
document.getElementById('strobe-safe-btn').onclick = closeStrobeAlert;
const _srbBtn = document.getElementById('strobe-report-btn'); if (_srbBtn) _srbBtn.onclick = () => { closeStrobeAlert(); };

// Peta Satelit Nasional: bebas geser kiri-kanan berulang (horizontal loop), zoom-out tetap rapi tanpa duplikat bumi ganda & tanpa ruang kosong kutub
const POLE_LOOP_BOUNDS = L.latLngBounds([-82, -18000], [82, 18000]);
const mainMap = L.map('main-map', {
  zoomControl: true,
  minZoom: 3,
  maxZoom: 18,
  maxBounds: POLE_LOOP_BOUNDS,
  maxBoundsViscosity: 1.0,
  worldCopyJump: true,
}).setView([-2.2, 118.0], 5);

const BASEMAPS = {
  satellite: L.layerGroup([
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
      minZoom: 3, maxZoom: 18, noWrap: false, attribution: 'Esri World Imagery',
    }),
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
      minZoom: 3, maxZoom: 18, noWrap: false, opacity: 0.88,
    }),
  ]),
  big_rbi: L.tileLayer('https://geoservices.big.go.id/rbi/rest/services/BASEMAP/Rupabumi_Indonesia/MapServer/tile/{z}/{y}/{x}', {
    minZoom: 3, maxZoom: 18, noWrap: false, attribution: 'Peta Rupabumi Indonesia · BIG',
  }),
  topo: L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}', {
    minZoom: 3, maxZoom: 18, noWrap: false, attribution: 'Esri World Topographic',
  }),
};

let activeBasemap = BASEMAPS.satellite.addTo(mainMap);
document.getElementById('basemap-select').onchange = (e) => {
  const next = BASEMAPS[e.target.value] || BASEMAPS.satellite;
  if (activeBasemap) mainMap.removeLayer(activeBasemap);
  activeBasemap = next.addTo(mainMap);
};

function fitIndonesiaNational() {
  mainMap.fitBounds([[-11.2, 94.8], [6.2, 141.2]], { padding: [12, 12] });
}
fitIndonesiaNational();
document.getElementById('btn-fit-indonesia').onclick = fitIndonesiaNational;

mainMap.on('click', (ev) => {
  state.userLat = Number(ev.latlng.lat.toFixed(5));
  state.userLng = Number(ev.latlng.lng.toFixed(5));
  state.userRegion = `Koordinat (${state.userLat}, ${state.userLng})`;
  refreshMyLocationAndRoute();
});

const hazardLayer = L.layerGroup().addTo(mainMap);
const routeLayer = L.layerGroup().addTo(mainMap);
const tectonicLayer = L.layerGroup().addTo(mainMap);

// Normalisasi 69 gunung api live (gabungan VAR + koordinat)
function getNormalizedVolcanoes() {
  const varItems = magmaHubCache?.modules?.var?.items || [];
  const baseVols = state.hazards.volcano || [];
  const byCode = {};
  baseVols.forEach((v) => { byCode[String(v.id || '').toUpperCase()] = v; });

  if (varItems.length > 0) {
    return varItems.map((it) => {
      const ga = it.gunung_api || {};
      const lap = it.laporan_terakhir || {};
      const code = String(ga.code || it.code || '').toUpperCase();
      const ref = byCode[code] || {};
      const rawName = ga.nama || it.name || ref.name || 'Gunung Api';
      const name = /^G\.|^Gunung/i.test(rawName) ? rawName : `G. ${rawName}`;
      const level = Number(ga.status || it.status || ref.level_num || 1);
      const eqRaw = lap.gempa?.deskripsi ?? it.kegempaan ?? '-';
      const recRaw = lap.rekomendasi ?? it.rekomendasi ?? ref.recommendation ?? '-';
      return {
        code,
        name,
        region: ref.region || 'Indonesia',
        elevation: Math.round(Number(ga.elevation || it.elevation || 0)),
        level,
        lat: Number(ga.koordinat?.latitude ?? ref.lat ?? 0),
        lng: Number(ga.koordinat?.longitude ?? ref.lng ?? 0),
        krb: Number(ref.krb_radius_km || (level >= 4 ? 7 : level === 3 ? 5 : 3)),
        date: lap.tanggal || it.tanggal || ref.time || '',
        observer: lap.dibuat_oleh || it.dibuat_oleh || 'PVMBG',
        visual: stripHtml(lap.visual?.deskripsi || it.visual || ref.visual || '-'),
        seismic: stripHtml(Array.isArray(eqRaw) ? eqRaw.join(' • ') : eqRaw),
        recommendation: stripHtml(Array.isArray(recRaw) ? recRaw.join(' ') : recRaw),
        photo: lap.visual?.foto || '',
      };
    }).sort((a, b) => (b.level - a.level) || a.name.localeCompare(b.name));
  }

  return baseVols.map((v) => ({
    code: String(v.id || ''),
    name: v.name || 'Gunung Api',
    region: v.region || 'Indonesia',
    elevation: 0,
    level: Number(v.level_num || v.pvmbg_level || 1),
    lat: Number(v.lat || 0),
    lng: Number(v.lng || 0),
    krb: Number(v.krb_radius_km || 3),
    date: v.time || '',
    observer: 'PVMBG',
    visual: stripHtml(v.visual || v.status || '-'),
    seismic: 'Terpantau pos pengamatan PVMBG.',
    recommendation: stripHtml(v.recommendation || '-'),
    photo: '',
  })).sort((a, b) => (b.level - a.level) || a.name.localeCompare(b.name));
}

// Modal Detail Gunung Api (foto PVMBG, VAR, kegempaan, rekomendasi)
function openVolcanoDetailModal(vol) {
  const modal = document.getElementById('volcano-detail-modal');
  const col = levelColor(vol.level);
  const prof = state.levels[vol.level] || { label: `Level ${vol.level}`, code: `LV ${vol.level}` };
  const dist = haversineKm(state.userLat, state.userLng, vol.lat, vol.lng);

  const pill = document.getElementById('vm-level-pill');
  pill.textContent = prof.label;
  pill.style.background = col;
  document.getElementById('vm-title').textContent = vol.name + (vol.elevation ? ` (${vol.elevation} mdpl)` : '');
  document.getElementById('vm-sub').textContent = `${vol.region} · Jarak ${dist.toFixed(1)} km · KRB ${vol.krb} km · ${vol.date || 'Live PVMBG'} (${vol.observer})`;

  const img = document.getElementById('vm-photo');
  if (vol.photo) { img.src = vol.photo; img.classList.remove('is-hidden'); }
  else img.classList.add('is-hidden');

  document.getElementById('vm-body').innerHTML = `
    <div style="background:#f8fafc;padding:10px;border-radius:10px"><b>Pengamatan Visual (VAR):</b><br>${esc(vol.visual)}</div>
    <div style="background:#f8fafc;padding:10px;border-radius:10px"><b>Kegempaan Vulkanik:</b><br>${esc(vol.seismic)}</div>
    <div style="background:${levelSoftBg(vol.level)};border:1px solid ${col}55;padding:10px;border-radius:10px"><b style="color:${col}">Solusi &amp; Rekomendasi PVMBG (${esc(prof.code)}):</b><br>${esc(vol.recommendation)}</div>
  `;

  const acts = document.getElementById('vm-actions');
  acts.innerHTML = '';
  const btnMap = document.createElement('button');
  btnMap.className = 'btn small';
  btnMap.textContent = 'Fokus di Peta';
  btnMap.onclick = () => { modal.classList.add('is-hidden'); mainMap.setView([vol.lat, vol.lng], 10); };
  acts.appendChild(btnMap);

  const btnTestBc = document.createElement('button');
  btnTestBc.className = 'btn secondary small';
  btnTestBc.textContent = 'Uji Broadcast Warga untuk Gunung Ini →';
  btnTestBc.onclick = () => {
    modal.classList.add('is-hidden');
    const sel = document.getElementById('bc-volcano-select');
    const val = `${vol.name}|${vol.lat}|${vol.lng}`;
    let found = false;
    Array.from(sel.options).forEach((o) => { if (o.value.startsWith(vol.name + '|')) { sel.value = o.value; found = true; } });
    if (!found) {
      const opt = document.createElement('option');
      opt.value = val;
      opt.textContent = `${vol.name} (${vol.region})`;
      sel.prepend(opt);
      sel.value = val;
    }
    scrollToSection('uji-sistem');
    runCitizenBroadcast(vol.level);
  };
  acts.appendChild(btnTestBc);

  if (vol.level >= 3) {
    const btnConf = document.createElement('button');
    btnConf.className = 'btn small';
    btnConf.style.background = col;
    btnConf.style.borderColor = col;
    btnConf.textContent = 'Konfirmasi Kondisi';
    btnConf.onclick = () => { modal.classList.add('is-hidden'); openNotifDrawer(); };
    acts.appendChild(btnConf);
  }
  modal.classList.remove('is-hidden');
}

document.getElementById('vm-close-btn')?.addEventListener('click', () => document.getElementById('volcano-detail-modal')?.classList.add('is-hidden'));

// Pusat Notifikasi (opsional — null-safe karena ikon notifikasi topbar sudah dihilangkan)
function openNotifDrawer() {
  const el = document.getElementById('notif-drawer-backdrop');
  if (!el) { openVaultModal('sar'); return; }
  renderNotifDrawer();
  el.classList.remove('is-hidden');
}
function closeNotifDrawer() { document.getElementById('notif-drawer-backdrop')?.classList.add('is-hidden'); }
document.getElementById('btn-open-notifs')?.addEventListener('click', openNotifDrawer);
document.getElementById('btn-close-notifs')?.addEventListener('click', closeNotifDrawer);
document.getElementById('notif-drawer-backdrop')?.addEventListener('click', (e) => { if (e.target.id === 'notif-drawer-backdrop') closeNotifDrawer(); });

function renderNotifDrawer() {
  const list = document.getElementById('notif-volcano-updates');
  if (!list) return;
  const vols = getNormalizedVolcanoes();
  const critical = vols.filter((v) => v.level >= 3);
  const highest = critical.length ? critical[0].level : 1;
  const badgeVal = Math.max(critical.length, Math.min(3, vols.length));
  const badgeEl = document.getElementById('notif-badge-count');
  if (badgeEl) badgeEl.textContent = badgeVal > 9 ? '9+' : String(badgeVal);

  const confCard = document.getElementById('notif-confirm-card');
  if (confCard) {
    confCard.classList.toggle('is-hidden', highest < 3);
    if (highest >= 3) {
      const hEl = document.getElementById('notif-confirm-heading');
      hEl.textContent = highest >= 4 ? 'KONFIRMASI KONDISI (FASE AWAS)' : 'KONFIRMASI KONDISI (FASE SIAGA)';
      hEl.style.color = highest >= 4 ? '#dc2626' : '#ea580c';
      confCard.style.borderColor = highest >= 4 ? '#dc2626' : '#ea580c';
    }
  }
  const filtered = vols.filter((v) => {
    if (state.notifFilter === 'critical') return v.level >= 3;
    if (state.notifFilter === 'waspada') return v.level === 2;
    if (state.notifFilter === 'normal') return v.level === 1;
    return true;
  });

  list.innerHTML = '';
  filtered.slice(0, 40).forEach((v) => {
    const col = levelColor(v.level);
    const dist = haversineKm(state.userLat, state.userLng, v.lat, v.lng);
    const prof = state.levels[v.level] || { code: `LV ${v.level}` };
    const card = document.createElement('div');
    card.style.cssText = `background:${v.level === 4 ? '#7f1d1d' : '#fff'};color:${v.level === 4 ? '#fff' : '#102b46'};border:${v.level >= 3 ? '1.5px' : '1px'} solid ${col}66;border-radius:12px;padding:11px;display:flex;gap:10px;cursor:pointer`;
    card.innerHTML = `
      ${infoVectorSvg('volcano', col, v.level === 4 ? '#fff' : levelSoftBg(v.level))}
      <div style="flex:1;min-width:0">
        <div style="display:flex;justify-content:space-between;gap:6px;align-items:center">
          <b style="font-size:13px">${esc(v.name)}</b>
          <span class="level4-pill" style="background:${col};font-size:9.5px;padding:2px 7px">${esc(prof.code)}</span>
        </div>
        <div style="font-size:11px;color:${v.level === 4 ? '#fde68a' : '#24649a'};margin-top:2px">${esc(v.region)} · ${dist.toFixed(0)} km · ${esc(v.date || 'Live PVMBG')}</div>
        <div style="font-size:11px;color:${v.level === 4 ? '#fee2e2' : '#475569'};margin-top:3px">${esc(v.visual.slice(0, 120))}</div>
      </div>
    `;
    card.onclick = () => openVolcanoDetailModal(v);
    list.appendChild(card);
  });
}

document.querySelectorAll('#notif-filter-tabs button').forEach((b) => {
  b.onclick = () => {
    document.querySelectorAll('#notif-filter-tabs button').forEach((x) => x.classList.remove('active'));
    b.classList.add('active');
    state.notifFilter = b.dataset.nf;
    renderNotifDrawer();
  };
});

document.getElementById('nc-btn-safe')?.addEventListener('click', async () => {
  const msgEl = document.getElementById('nc-safe-msg');
  msgEl.textContent = 'Mengirim konfirmasi Saya Selamat...';
  const r = await fetch('api/confirm-status', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      reporter_name: document.getElementById('nc-self-name').value.trim() || 'Warga GEO-SIGAP',
      condition_status: 'selamat', injured_count: 0, casualty_count: 0,
      notes: 'Konfirmasi SELAMAT dari Pusat Notifikasi Web.',
      lat: state.userLat, lng: state.userLng, location_label: state.userRegion,
      beacon_uid: state.sar.beaconUid || '', source_platform: 'web_client',
    }),
  });
  const d = await r.json();
  stopSarCycleTimers();
  msgEl.textContent = `✓ Status Anda tercatat SELAMAT. ${d.message || ''}`;
  loadConfirmations();
  loadSarBeacons();
});

document.getElementById('nc-btn-help')?.addEventListener('click', async () => {
  const msgEl = document.getElementById('nc-help-msg');
  const inj = Number(document.getElementById('nc-injured').value || 0);
  const cas = Number(document.getElementById('nc-casualty').value || 0);
  msgEl.textContent = 'Mengirim laporan bantuan ke Tim SAR...';
  const r = await fetch('api/confirm-status', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      reporter_name: document.getElementById('nc-self-name').value.trim() || 'Pelapor GEO-SIGAP',
      condition_status: cas > 0 ? 'korban_jiwa' : 'butuh_bantuan', injured_count: inj, casualty_count: cas,
      notes: document.getElementById('nc-notes').value.trim() || 'Laporan butuh bantuan / korban sekitar.',
      lat: state.userLat, lng: state.userLng, location_label: state.userRegion,
      beacon_uid: state.sar.beaconUid || '', source_platform: 'web_client',
    }),
  });
  const d = await r.json();
  msgEl.textContent = d.message || 'Laporan bantuan terkirim ke Tim SAR.';
  loadConfirmations();
  loadSarBeacons();
});

// Banner Wilayah & Peta + Daftar Gunung Berfilter Level (Awas / Siaga / Waspada / Normal)
function updateUserAreaBanner() {
  const vols = getNormalizedVolcanoes();
  let nearest = null;
  let bestDist = 99999;
  vols.forEach((v) => {
    const d = haversineKm(state.userLat, state.userLng, Number(v.lat), Number(v.lng));
    if (d < bestDist) { bestDist = d; nearest = v; }
  });
  document.getElementById('user-area-title').textContent = state.userRegion;
  if (!nearest) return;

  const isFar = bestDist > 150;
  const effectiveLvl = isFar ? 1 : (bestDist <= 30 ? nearest.level : (bestDist <= 80 && nearest.level >= 3 ? nearest.level : 1));
  const prof = state.levels[effectiveLvl] || { label: `Level ${effectiveLvl}`, color_hex: levelColor(effectiveLvl), solution_summary: '' };

  document.getElementById('user-area-banner').style.borderLeftColor = prof.color_hex;
  const pill = document.getElementById('user-area-level-pill');
  pill.style.background = prof.color_hex;
  pill.textContent = isFar ? 'Zona Jauh · Aman (>150 km)' : `Wilayah Anda: ${prof.label}`;
  document.getElementById('user-area-nearest').innerHTML = isFar
    ? `Tidak ada gunung api dalam radius 150 km. Gunung terdekat: <b>${esc(nearest.name)}</b> (${esc(nearest.region)}) · jarak <b>${bestDist.toFixed(1)} km</b>.`
    : `Gunung api terdekat (radius 150 km): <b>${esc(nearest.name)}</b> (${esc(nearest.region)}) · jarak <b>${bestDist.toFixed(1)} km</b> · Status: <b>Level ${nearest.level}</b>.`;

  const adv = document.getElementById('user-area-advice');
  adv.style.background = prof.bg_soft || '#ecfdf3';
  adv.innerHTML = isFar
    ? '<b>Mode Berita Jarak Jauh (0 Alarm):</b> Jika gunung jauh naik ke Siaga/Awas, warga di sini hanya menerima kabar berita tenang untuk mengecek kerabat di wilayah terdampak.'
    : (effectiveLvl === 1
      ? '<b>Kondisi Stabil (Tanpa Alarm):</b> Ringkasan harian gunung api sekitar radius 150 km dikirim otomatis ke WA warga terdaftar di SQL.'
      : `<b>Panduan Wilayah:</b> ${esc(prof.solution_summary || 'Ikuti arahan resmi PVMBG menuju titik kumpul kecamatan.')}`);
}

function renderVolcanoMapAndList() {
  hazardLayer.clearLayers();
  const list = document.getElementById('hazard-cards-list');
  const vols = getNormalizedVolcanoes();

  const cnt = { all: vols.length, 4: 0, 3: 0, 2: 0, 1: 0 };
  vols.forEach((v) => { if (cnt[v.level] !== undefined) cnt[v.level]++; });
  document.getElementById('lf-cnt-all').textContent = cnt.all;
  document.getElementById('lf-cnt-4').textContent = cnt[4];
  document.getElementById('lf-cnt-3').textContent = cnt[3];
  document.getElementById('lf-cnt-2').textContent = cnt[2];
  document.getElementById('lf-cnt-1').textContent = cnt[1];

  const q = state.search.trim().toLowerCase();
  const filtered = vols.filter((v) => {
    if (state.volLevelFilter > 0 && v.level !== state.volLevelFilter) return false;
    if (q && !`${v.name} ${v.region} ${v.code}`.toLowerCase().includes(q)) return false;
    return true;
  });

  document.getElementById('hazard-total-tag').textContent = `${filtered.length} gunung`;

  const markerByKey = {};
  filtered.forEach((v) => {
    const col = levelColor(v.level);
    const prof = state.levels[v.level] || { label: `Level ${v.level}` };
    const mk = L.circleMarker([v.lat, v.lng], {
      radius: v.level >= 3 ? 8.5 : (v.level === 2 ? 6.5 : 5.2),
      color: '#fff', weight: 1.5, fillColor: col, fillOpacity: 0.94,
    }).addTo(hazardLayer);
    mk.bindPopup(`<b>${esc(v.name)}</b>${v.elevation ? ` (${v.elevation} mdpl)` : ''}<br><span style="color:${col};font-weight:700">${esc(prof.label)}</span> · ${esc(v.region)}`);
    markerByKey[`${v.code}_${v.name}`] = mk;
    if (v.level >= 3 && Number(v.krb) > 0) {
      L.circle([v.lat, v.lng], { radius: Number(v.krb) * 1000, color: col, weight: 1.4, fillOpacity: 0.14 }).addTo(hazardLayer);
    }
  });

  list.innerHTML = '';
  if (!filtered.length) {
    list.innerHTML = '<p style="font-size:12px;color:var(--muted);padding:10px 4px">Tidak ada gunung api pada filter level / pencarian ini.</p>';
    return;
  }

  filtered.forEach((v) => {
    const col = levelColor(v.level);
    const dist = haversineKm(state.userLat, state.userLng, v.lat, v.lng);
    const prof = state.levels[v.level] || { code: `LV ${v.level}` };
    const card = document.createElement('div');
    card.className = 'compact-hz-card';
    if (v.level >= 3) card.style.borderColor = col + '88';
    card.innerHTML = `
      ${infoVectorSvg('volcano', col, levelSoftBg(v.level))}
      <div style="flex:1;min-width:0">
        <div style="display:flex;justify-content:space-between;gap:6px;align-items:center">
          <b style="font-size:12.5px;color:var(--navy-dark)">${esc(v.name)}</b>
          <span class="level4-pill" style="background:${col};font-size:10px;padding:2px 7px">Lv ${v.level} · ${esc(prof.code)}</span>
        </div>
        <div style="font-size:11px;color:#475569;margin-top:2px">${esc(v.region)} · ${dist.toFixed(0)} km ${v.elevation ? `· ${v.elevation} mdpl` : ''}</div>
      </div>
    `;
    card.onclick = () => {
      mainMap.flyTo([v.lat, v.lng], 11, { duration: 0.7 });
      const mk = markerByKey[`${v.code}_${v.name}`];
      if (mk) setTimeout(() => mk.openPopup(), 350);
    };
    list.appendChild(card);
  });
}

document.querySelectorAll('#volcano-level-tabs button').forEach((btn) => {
  btn.onclick = () => {
    document.querySelectorAll('#volcano-level-tabs button').forEach((b) => b.classList.remove('active'));
    btn.classList.add('active');
    state.volLevelFilter = Number(btn.dataset.lvl || 0);
    renderVolcanoMapAndList();
  };
});

async function loadMagmaData() {
  try {
    const res = await fetch('api/data?type=all');
    const data = await res.json();
    if (!data.ok) return;
    state.hazards = data.hazards || state.hazards;
    state.levels = data.pvmbg_levels || {};
    document.getElementById('source-pill').textContent = data.mode === 'live' ? '● MAGMA Indonesia (Live API)' : '● Data Resmi MAGMA PVMBG';

    tectonicLayer.clearLayers();
    (data.tectonics || []).forEach((t) => {
      if (Array.isArray(t.coordinates) && t.coordinates.length >= 2) {
        L.polyline(t.coordinates, { color: '#c74343', weight: 1.8, dashArray: '6 5', opacity: 0.65 })
          .addTo(tectonicLayer).bindPopup(`<b>${esc(t.name)}</b><br>${esc(t.mechanism)}`);
      }
    });

    updateUserAreaBanner();
    renderVolcanoMapAndList();
    renderNotifDrawer();
  } catch (err) { console.warn(err); }
}

async function loadMagmaHub(forceRefresh = false) {
  try {
    const res = await fetch(`api/magma-hub?lat=${state.userLat}&lng=${state.userLng}${forceRefresh ? '&refresh=1' : ''}`);
    const data = await res.json();
    if (!data.ok) return;
    magmaHubCache = data;
    renderVolcanoMapAndList();
    renderNotifDrawer();
  } catch (err) { console.warn(err); }
}

async function refreshMyLocationAndRoute() {
  document.getElementById('evac-loc-summary').textContent = state.userRegion;
  updateUserAreaBanner();
  try {
    const myRes = await fetch(`api/data?type=my_location&lat=${state.userLat}&lng=${state.userLng}`);
    const myData = await myRes.json();
    const d = myData.data || {};
    const volInfo = d.volcano ? `Zona KRB: ${d.volcano.namobj || 'Aktif'}` : 'Di luar zona kawah langsung';
    const gmInfo = d.ground_movement ? `Gerakan Tanah: ${d.ground_movement.unsur || 'Terpantau'}` : 'Gerakan Tanah: Rendah';
    document.getElementById('myloc-pvmbg-box').innerHTML = `<b>Status Geospasial PVMBG</b><p style="margin:2px 0 0">${esc(d.kab_kota || state.userRegion)} · ${esc(volInfo)} · ${esc(gmInfo)}</p>`;
  } catch (_) {}

  try {
    const eq = (state.hazards.earthquake || [])[0] || { lat: -5.88, lng: 105.32, mag: 5.5, depth_km: 18, tsunami_potential: false };
    const r = await fetch('api/evacuation', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        user_lat: state.userLat, user_lng: state.userLng, quake_lat: eq.lat, quake_lng: eq.lng,
        magnitude: eq.mag || 5.5, depth_km: eq.depth_km || 18, tsunami_potential: Boolean(eq.tsunami_potential),
        condition: 'dalam_gedung', mode: 'jalan_kaki',
      }),
    });
    const plan = await r.json();
    if (!plan.ok) return;
    document.getElementById('evac-risk-val').textContent = `${plan.risk_level} (${plan.mmi_at_user} MMI)`;
    document.getElementById('evac-target-val').textContent = plan.target?.name || 'Titik Kumpul Terdekat';
    document.getElementById('evac-eta-val').textContent = `${Number(plan.route?.distance_km || 0.5).toFixed(2)} km · ±${plan.route?.duration_min || 6} mnt`;

    routeLayer.clearLayers();
    L.circleMarker([state.userLat, state.userLng], { radius: 8, color: '#fff', weight: 2, fillColor: '#2563eb', fillOpacity: 1 })
      .addTo(routeLayer).bindPopup(`<b>Lokasi Aktif</b><br>${esc(state.userRegion)}`);
    if (plan.target) {
      L.circleMarker([plan.target.lat, plan.target.lng], { radius: 8, color: '#fff', weight: 2, fillColor: '#16a34a', fillOpacity: 1 })
        .addTo(routeLayer).bindPopup(`<b>Titik Kumpul: ${esc(plan.target.name)}</b>`);
    }
    const coords = plan.route?.coordinates || [];
    if (coords.length >= 2) L.polyline(coords, { color: '#16a34a', weight: 4, dashArray: '8 6' }).addTo(routeLayer);
  } catch (_) {}
}

// =========================================================================
// TAB 2: UJI SISTEM — BROADCAST OTOMATIS KEPENDUDUKAN SQL & MANAJEMEN WARGA
// =========================================================================

function renderBroadcastPreview() {
  const d = state.lastBroadcast;
  if (!d || !d.previews) return;
  const item = d.previews[state.activePreviewZone];
  const waStage = document.getElementById('wa-stage-wrap');
  const waBox = document.getElementById('wa-result-box');
  const emWrap = document.getElementById('email-plain-wrap');
  const emSubj = document.getElementById('email-subj-line');
  const emBox = document.getElementById('email-plain-box');

  if (state.activePreviewFmt === 'email') {
    waStage.classList.add('is-hidden');
    emWrap.classList.remove('is-hidden');
    emSubj.textContent = `Subjek: ${item?.subject || '-'}`;
    emBox.textContent = item?.email_plain || item?.wa || 'Pratinjau email tidak tersedia.';
  } else {
    waStage.classList.remove('is-hidden');
    emWrap.classList.add('is-hidden');
    waBox.textContent = item?.wa || 'Tidak ada pesan untuk zona ini.';
  }
}

document.querySelectorAll('#preview-zone-tabs button').forEach((btn) => {
  btn.onclick = () => {
    document.querySelectorAll('#preview-zone-tabs button').forEach((b) => b.classList.remove('active'));
    btn.classList.add('active');
    state.activePreviewZone = btn.dataset.zone;
    renderBroadcastPreview();
  };
});

document.querySelectorAll('#preview-format-tabs button').forEach((btn) => {
  btn.onclick = () => {
    document.querySelectorAll('#preview-format-tabs button').forEach((b) => b.classList.remove('active'));
    btn.classList.add('active');
    state.activePreviewFmt = btn.dataset.fmt;
    renderBroadcastPreview();
  };
});

async function runCitizenBroadcast(overrideLevel = 4) {
  const statusEl = document.getElementById('bc-status-msg');
  const [volName, vLat, vLng] = document.getElementById('bc-volcano-select').value.split('|');
  const level = Math.max(1, Math.min(4, Number(overrideLevel) || 1));
  const sendLive = document.getElementById('bc-send-live').checked;
  const playAlarm = document.getElementById('bc-play-alarm').checked;
  const extraWa = document.getElementById('bc-extra-wa').value.trim();
  const extraEmail = document.getElementById('bc-extra-email').value.trim();

  [1, 2, 3, 4].forEach((n) => document.getElementById(`ts-card-${n}`)?.classList.toggle('is-selected', n === level));
  statusEl.className = `ts-status-banner lv${level}`;
  statusEl.textContent = `Menyusun notifikasi 4 zona jarak untuk ${volName} (Level ${level})...`;

  try {
    const r = await fetch('api/broadcast-citizens', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        volcano_name: volName,
        volcano_lat: Number(vLat),
        volcano_lng: Number(vLng),
        level,
        send_live: sendLive,
        extra_wa: extraWa,
        extra_email: extraEmail,
        extra_zone: state.activePreviewZone,
      }),
    });
    const d = await r.json();
    if (!d.ok) {
      statusEl.textContent = d.message || 'Gagal menjalankan broadcast.';
      return;
    }

    state.lastBroadcast = d;
    const seg = d.segmentation || {};
    document.getElementById('bc-kpi-z1').textContent = seg.zona_1_dekat_count ?? 0;
    document.getElementById('bc-kpi-z2').textContent = seg.zona_2_penyangga_count ?? 0;
    document.getElementById('bc-kpi-z3').textContent = seg.zona_3_regional_count ?? 0;
    document.getElementById('bc-kpi-z4').textContent = seg.zona_4_jauh_count ?? 0;

    const chips = document.getElementById('delivery-log-chips');
    chips.innerHTML = '';
    (d.live_deliveries || []).forEach((item) => {
      const isPendingSmtp = item.status === 'archived_preview';
      const cls = isPendingSmtp ? 'amber' : (item.ok ? (item.channel === 'Email' ? 'blue' : 'green') : 'red');
      const labelStatus = isPendingSmtp
        ? 'Belum isi Gmail & App Password di Admin Vault → Server Vault'
        : (item.error ? `${item.status} (${item.error})` : item.status);
      chips.innerHTML += `<span class="tag ${cls}">${esc(item.channel)} ${esc(item.target)}: ${esc(labelStatus)}</span>`;
    });

    if (level === 1) {
      statusEl.textContent = `✓ Level I (Normal · 0 Alarm): Info harian ketenangan disiapkan untuk seluruh ${seg.total_citizens_sql} warga di SQL.`;
    } else if (level === 2) {
      statusEl.textContent = `✓ Level II (Waspada): Difokuskan hanya ke Zona 1 ≤10 km (${seg.zona_1_dekat_count} warga). ${seg.skipped_safe_count} warga >10 km aman & tidak diganggu.`;
    } else if (level === 3) {
      statusEl.textContent = `✓ Level III (Siaga): Fokus Zona 1 ≤10 km (${seg.zona_1_dekat_count} warga · Evakuasi + SAR) & Zona 2 10–50 km (${seg.zona_2_penyangga_count} warga · Tanpa Mengungsi). >50 km aman (0 alarm).`;
    } else {
      statusEl.textContent = `✓ Level IV (Awas): 4 zona jarak aktif penuh — Zona 1 ≤10 km (Peringatan Darurat + SAR), Zona 2 (10–50 km), Zona 3 (50–150 km), Zona 4 (>150 km · Kabar Berita 0 Alarm).`;
    }

    renderBroadcastPreview();
    if (playAlarm && level >= 2) openStrobeAlert(level, d.event_title);
    else stopLevelAudio();
  } catch (err) {
    statusEl.textContent = 'Terjadi kendala koneksi saat broadcast.';
  }
}

document.querySelectorAll('[data-test-level]').forEach((btn) => {
  btn.onclick = () => runCitizenBroadcast(Number(btn.dataset.testLevel));
});
document.getElementById('btn-stop-all-sound').onclick = closeStrobeAlert;

// CRUD Database Kependudukan SQL (citizens_registry + population_zones)
async function loadCitizens() {
  const tbody = document.getElementById('citizens-tbody');
  if (!tbody) return;
  try {
    const params = new URLSearchParams({ category: state.citCategory, q: state.citSearch });
    const res = await fetch(`api/citizens?${params.toString()}`);
    const data = await res.json();
    if (!data.ok) return;

    const s = data.summary || {};
    document.getElementById('cit-total-tag').textContent = `${s.total_citizens ?? 0} warga (${s.total_zones ?? 0} wilayah)`;
    document.getElementById('cit-waonly-tag').textContent = `${s.wa_only ?? 0} hanya WA · ${s.wa_and_email ?? 0} WA+Email`;
    document.getElementById('cit-live-tag').textContent = `${s.verified_live ?? 0} nomor uji live`;
    document.getElementById('bc-sql-badge').textContent = `MySQL · ${s.total_citizens ?? 0} Warga`;

    // Populate dropdown wilayah sekali saja
    const zoneSel = document.getElementById('cit-zone');
    if (zoneSel && zoneSel.options.length === 0) {
      (data.zones || []).forEach((z) => {
        const opt = document.createElement('option');
        opt.value = z.id;
        const tag = z.zone_category === 'dekat_gunung' ? `[DEKAT ${z.gunung_referensi}]` : '[JAUH >150 KM]';
        opt.textContent = `${tag} Kec. ${z.kecamatan}, ${z.desa} (${z.kab_kota})`;
        zoneSel.appendChild(opt);
      });
    }

    const rows = data.citizens || [];
    tbody.innerHTML = rows.length ? '' : '<tr><td colspan="6" style="color:var(--muted)">Tidak ada data penduduk pada filter ini.</td></tr>';
    rows.forEach((c) => {
      const tr = document.createElement('tr');
      const catBadge = c.zone_category === 'dekat_gunung'
        ? `<span class="tag amber">DEKAT ${esc(c.gunung_referensi)}</span>`
        : '<span class="tag green">JAUH (&gt;150 KM)</span>';
      const emailHtml = c.email
        ? `<div style="font-size:11px;color:var(--blue)">${esc(c.email)}</div>`
        : '<div style="font-size:10.5px;color:#64748b"><i>Hanya WhatsApp (tanpa email)</i></div>';
      const rentanBadge = c.kategori_rentan !== 'umum'
        ? ` <span class="tag red" style="font-size:9.5px">${esc(c.kategori_rentan.toUpperCase())}</span>`
        : '';
      tr.innerHTML = `
        <td>${catBadge}</td>
        <td><b>${esc(c.nama_lengkap)}</b>${rentanBadge}<div style="font-size:10.5px;color:var(--muted)">NIK: ${esc(c.nik_masked || '-')}</div></td>
        <td><b>Kec. ${esc(c.kecamatan)}</b><div style="font-size:11px;color:var(--muted)">${esc(c.desa)}, ${esc(c.kab_kota)}</div></td>
        <td><b>+${esc(c.no_wa)}</b>${emailHtml}</td>
        <td><b>${esc(c.titik_kumpul_resmi)}</b><div style="font-size:10.5px;color:var(--muted)">${c.jarak_gunung_km} km dr ${esc(c.gunung_referensi)}</div></td>
        <td style="white-space:nowrap">
          <button type="button" class="btn small ${c.is_verified_live ? 'safe' : 'light'}" data-toggle-live="${c.id}" style="padding:4px 8px;font-size:11px">${c.is_verified_live ? '● Live' : 'Simulasi'}</button>
          <button type="button" class="btn light small" data-del-cit="${c.id}" style="padding:4px 7px;font-size:11px;color:#dc2626">✕</button>
        </td>`;
      tbody.appendChild(tr);
    });

    tbody.querySelectorAll('[data-toggle-live]').forEach((b) => {
      b.onclick = async () => {
        await fetch('api/citizens', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'toggle_live', id: Number(b.dataset.toggleLive) }) });
        loadCitizens();
      };
    });
    tbody.querySelectorAll('[data-del-cit]').forEach((b) => {
      b.onclick = async () => {
        await fetch('api/citizens', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'delete', id: Number(b.dataset.delCit) }) });
        loadCitizens();
      };
    });
  } catch (_) {}
}

document.getElementById('add-citizen-form').onsubmit = async (e) => {
  e.preventDefault();
  const msg = document.getElementById('cit-form-msg');
  msg.textContent = 'Menyimpan ke SQL...';
  const r = await fetch('api/citizens', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      action: 'add',
      nama_lengkap: document.getElementById('cit-name').value.trim(),
      zone_id: Number(document.getElementById('cit-zone').value),
      no_wa: document.getElementById('cit-wa').value.trim(),
      email: document.getElementById('cit-email').value.trim(),
      kategori_rentan: document.getElementById('cit-rentan').value,
      is_verified_live: document.getElementById('cit-is-live').checked,
    }),
  });
  const d = await r.json();
  msg.textContent = d.message || (d.ok ? 'Tersimpan.' : 'Gagal.');
  if (d.ok) {
    document.getElementById('cit-name').value = '';
    document.getElementById('cit-wa').value = '';
    document.getElementById('cit-email').value = '';
    loadCitizens();
  }
};

document.querySelectorAll('#cit-filter-tabs button').forEach((btn) => {
  btn.onclick = () => {
    document.querySelectorAll('#cit-filter-tabs button').forEach((b) => b.classList.remove('active'));
    btn.classList.add('active');
    state.citCategory = btn.dataset.cat;
    loadCitizens();
  };
});
document.getElementById('cit-search-input').oninput = (e) => { state.citSearch = e.target.value.trim(); loadCitizens(); };

// Siklus 3-Fase SAR & Log Database
function getSarSchedule(mode) {
  if (mode === 'standard_13m') {
    return {
      totalSec: 780,
      segments: [
        { phase: 1, ringing: true, start: 0, end: 60, label: 'FASE 1/3 · Bunyi 1 Menit (Mnt 0–1)' },
        { phase: 1, ringing: false, start: 60, end: 300, label: 'JEDA 1 · Menunggu Menit ke-5' },
        { phase: 2, ringing: true, start: 300, end: 360, label: 'FASE 2/3 · Bunyi Ulang 1 Menit (Mnt 5–6)' },
        { phase: 2, ringing: false, start: 360, end: 600, label: 'JEDA 2 · Menunggu Menit ke-10' },
        { phase: 3, ringing: true, start: 600, end: 780, label: 'FASE 3/3 · Bunyi Panjang 3 Menit (Mnt 10–13)' },
      ],
    };
  }
  return {
    totalSec: 24,
    segments: [
      { phase: 1, ringing: true, start: 0, end: 5, label: 'FASE 1/3 · Bunyi 1 Menit (5 dtk)' },
      { phase: 1, ringing: false, start: 5, end: 8, label: 'JEDA 1 · Menuju Mnt 5 (3 dtk)' },
      { phase: 2, ringing: true, start: 8, end: 13, label: 'FASE 2/3 · Bunyi Ulang 1 Menit (5 dtk)' },
      { phase: 2, ringing: false, start: 13, end: 16, label: 'JEDA 2 · Menuju Mnt 10 (3 dtk)' },
      { phase: 3, ringing: true, start: 16, end: 24, label: 'FASE 3/3 · Bunyi Panjang 3 Menit (8 dtk)' },
    ],
  };
}

function setSarActiveStep(n) { [1, 2, 3, 4].forEach((i) => document.getElementById(`sar-step-${i}`)?.classList.toggle('active', i === n)); }
function setSarLiveBanner(text, cls = '') { const el = document.getElementById('sar-live-status'); if (el) { el.className = `sar-live-status ${cls}`.trim(); el.textContent = text; } }
function stopSarCycleTimers() {
  if (state.sar.timer) clearInterval(state.sar.timer);
  state.sar.timer = null;
  state.sar.running = false;
  stopLevelAudio();
  const safeBtn = document.getElementById('sar-safe-dismiss-btn');
  const startBtn = document.getElementById('sar-start-cycle-btn');
  if (safeBtn) safeBtn.disabled = true;
  if (startBtn) startBtn.disabled = false;
}
async function postSarBeacon(payload) {
  const r = await fetch('api/sar-beacon', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
  return r.json();
}
async function startSarCycle() {
  stopSarCycleTimers();
  const mode = document.getElementById('sar-sim-mode').value;
  const uid = `SAR-${Date.now()}`;
  state.sar.beaconUid = uid;
  state.sar.startedAtMs = Date.now();
  state.sar.lastPhaseSent = 1;
  state.sar.running = true;
  document.getElementById('sar-safe-dismiss-btn').disabled = false;
  document.getElementById('sar-start-cycle-btn').disabled = true;

  await postSarBeacon({ action: 'register_trigger', beacon_uid: uid, source_platform: 'web_client', user_label: 'Uji Web GEO-SIGAP', event_title: 'Peringatan Level IV (Awas)', last_lat: state.userLat, last_lng: state.userLng, location_label: state.userRegion, battery_pct: 80, schedule_mode: mode, alarm_phase: 1 });
  loadSarBeacons();

  const sched = getSarSchedule(mode);
  let ringingNow = false;
  const tick = async () => {
    if (!state.sar.running) return;
    const elapsed = Math.floor((Date.now() - state.sar.startedAtMs) / 1000);
    if (elapsed >= sched.totalSec) {
      stopSarCycleTimers();
      setSarActiveStep(4);
      setSarLiveBanner(`TIDAK ADA RESPONS 3 FASE — GPS (${state.userLat.toFixed(4)}, ${state.userLng.toFixed(4)}) resmi dikunci untuk Tim SAR.`, 'ringing');
      await postSarBeacon({ action: 'mark_unresponsive', beacon_uid: uid, source_platform: 'web_client', user_label: 'Uji Web GEO-SIGAP', event_title: 'Tanpa Respons 3 Fase', last_lat: state.userLat, last_lng: state.userLng, location_label: state.userRegion, schedule_mode: mode });
      loadSarBeacons();
      return;
    }
    const seg = sched.segments.find((s) => elapsed >= s.start && elapsed < s.end) || sched.segments[0];
    setSarActiveStep(seg.phase);
    if (seg.phase > state.sar.lastPhaseSent) {
      state.sar.lastPhaseSent = seg.phase;
      postSarBeacon({ action: 'phase_update', beacon_uid: uid, last_lat: state.userLat, last_lng: state.userLng, location_label: state.userRegion, alarm_phase: seg.phase }).then(loadSarBeacons).catch(() => {});
    }
    if (seg.ringing && !ringingNow) { ringingNow = true; playLevelTone(4, true); }
    else if (!seg.ringing && ringingNow) { ringingNow = false; stopLevelAudio(); }
    const fmt = (s) => `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`;
    setSarLiveBanner(`${seg.label} · Sisa fase: ${fmt(seg.end - elapsed)} · Menuju Tim SAR: ${fmt(sched.totalSec - elapsed)}`, seg.ringing ? 'ringing' : 'paused');
  };
  tick();
  state.sar.timer = setInterval(tick, 1000);
}

async function loadConfirmations() {
  const box = document.getElementById('confirmations-list');
  if (!box) return;
  try {
    const res = await fetch('api/confirm-status');
    const data = await res.json();
    if (!data.ok) return;
    const s = data.summary || {};
    document.getElementById('conf-stat-safe').textContent = s.selamat ?? 0;
    document.getElementById('conf-stat-help').textContent = s.butuh_bantuan ?? 0;
    document.getElementById('conf-stat-casualty').textContent = s.total_casualties ?? 0;
    const rows = data.confirmations || [];
    box.innerHTML = rows.length ? rows.map((r) => `
      <div class="confirm-item-card">
        <div style="display:flex;justify-content:space-between"><b>${esc(r.reporter_name)}</b><span class="tag ${r.condition_status === 'selamat' ? 'green' : 'red'}">${esc(r.condition_status.toUpperCase())}</span></div>
        <div style="font-size:11px;color:var(--muted)">GPS: ${Number(r.latitude).toFixed(4)}, ${Number(r.longitude).toFixed(4)} · Luka: ${r.injured_count} · Korban Jiwa: ${r.casualty_count}</div>
      </div>`).join('') : '<p style="font-size:12px;color:var(--muted)">Belum ada laporan konfirmasi.</p>';
  } catch (_) {}
}

async function loadSarBeacons() {
  const tbody = document.getElementById('sar-beacons-tbody');
  if (!tbody) return;
  try {
    const res = await fetch('api/sar-beacon');
    const data = await res.json();
    if (!data.ok) return;
    document.getElementById('sar-stat-priority').textContent = data.summary?.unresponsive_sar ?? 0;
    const rows = data.beacons || [];
    tbody.innerHTML = rows.length ? '' : '<tr><td colspan="5" style="color:var(--muted)">Belum ada data koordinat Tim SAR.</td></tr>';
    rows.forEach((b) => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td><span class="tag ${b.status === 'unresponsive_sar' ? 'red' : (b.status === 'safe_dismissed' ? 'green' : 'amber')}">${esc(b.status.toUpperCase())}</span></td>
        <td><b>${esc(b.user_label)}</b><div style="font-size:11px;color:var(--muted)">${esc(b.source_platform)}</div></td>
        <td><b>${Number(b.last_lat).toFixed(5)}, ${Number(b.last_lng).toFixed(5)}</b></td>
        <td>${esc(b.event_title)}</td>
        <td><a class="btn secondary small" href="${esc(b.gmaps_url)}" target="_blank" rel="noopener">Maps ↗</a></td>`;
      tbody.appendChild(tr);
    });
  } catch (_) {}
}

// Audit & Konfigurasi Server Vault (Modal Topbar)
async function loadSecurityAudit() {
  const tbody = document.getElementById('security-audit-tbody');
  if (!tbody) return;
  try {
    const res = await fetch('api/security-audit');
    const data = await res.json();
    if (!data.ok) return;
    const a = data.audit;
    const rows = [
      ['Model Keamanan', `<b>${esc(a.model)}</b>`],
      ['Algoritma Enkripsi', `<span class="tag green">${esc(a.cipher)}</span>`],
      ['Kredensial di Klien/APK', `<span class="tag green">${esc(a.client_secret_exposure)}</span>`],
      ['MAGMA App ID', `<code>${esc(a.magma.app_id_masked)}</code>`],
      ['Kebijakan Login', `<span class="tag blue">${esc(a.magma.login_policy)}</span>`],
      ['Bearer Token', a.magma.bearer_token_valid ? `<span class="tag green">Aktif s/d ${esc(a.magma.token_expired_at || '-')}</span>` : `<span class="tag amber">${esc(a.magma.last_login_note)}</span>`],
      ['WhatsApp Fonnte', a.channels.whatsapp_fonnte_ready ? '<span class="tag green">Aktif (Terenkripsi)</span>' : '<span class="tag amber">Belum Diisi</span>'],
      ['Email SMTP', a.channels.email_smtp_ready ? `<span class="tag green">Live (${esc(a.channels.smtp_user_masked)})</span>` : '<span class="tag blue">Siap Diisi App Password</span>'],
    ];
    tbody.innerHTML = rows.map(([k, v]) => `<tr><td><b>${k}</b></td><td>${v}</td></tr>`).join('');
  } catch (_) {}
}

document.getElementById('btn-test-magma-token').onclick = async () => {
  document.getElementById('security-action-msg').textContent = 'Memeriksa token di Vault (1x login/jam)...';
  const r = await fetch('api/security-audit', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'test_magma_login' }) });
  const d = await r.json();
  document.getElementById('security-action-msg').textContent = d.message || 'Selesai.';
  loadSecurityAudit();
};
document.getElementById('btn-nda-purge').onclick = async () => {
  if (!confirm('Hapus kredensial di Vault dan cache MAGMA sesuai Pasal 7 NDA?')) return;
  const r = await fetch('api/security-audit', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'nda_purge', confirm: 'PURGE_NDA' }) });
  const d = await r.json();
  document.getElementById('security-action-msg').textContent = d.message || 'Selesai.';
  loadSecurityAudit();
};
document.getElementById('vault-config-form').onsubmit = async (e) => {
  e.preventDefault();
  const r = await fetch('api/security-audit', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      action: 'save_vault',
      magma_app_id: document.getElementById('v-magma-app-id').value,
      magma_secret_key: document.getElementById('v-magma-secret-key').value,
      magma_base_url: document.getElementById('v-magma-base-url').value,
      smtp_host: document.getElementById('v-smtp-host').value,
      smtp_port: document.getElementById('v-smtp-port').value,
      smtp_user: document.getElementById('v-smtp-user').value,
      smtp_pass: document.getElementById('v-smtp-pass').value,
      fonnte_token: document.getElementById('v-fonnte-token').value,
    }),
  });
  const d = await r.json();
  document.getElementById('vault-save-msg').textContent = d.message || 'Tersimpan.';
  document.getElementById('v-magma-app-id').value = '';
  document.getElementById('v-magma-secret-key').value = '';
  document.getElementById('v-smtp-pass').value = '';
  document.getElementById('v-fonnte-token').value = '';
  loadSecurityAudit();
};

// Wiring Pencarian, Preset Wilayah, GPS, SAR
document.getElementById('global-search').oninput = (e) => { state.search = e.target.value; renderVolcanoMapAndList(); };
document.getElementById('city-preset-select').onchange = (e) => {
  const [la, ln, ...rest] = e.target.value.split(',');
  state.userLat = Number(la);
  state.userLng = Number(ln);
  state.userRegion = rest.join(',').trim();
  refreshMyLocationAndRoute();
  mainMap.setView([state.userLat, state.userLng], 8);
};
document.getElementById('btn-calc-route').onclick = refreshMyLocationAndRoute;
document.getElementById('btn-refresh-magma').onclick = () => { loadMagmaData(); loadMagmaHub(true); };
document.getElementById('btn-gps-locate').onclick = () => {
  if (!navigator.geolocation) return;
  navigator.geolocation.getCurrentPosition((pos) => {
    state.userLat = pos.coords.latitude;
    state.userLng = pos.coords.longitude;
    state.userRegion = `GPS (${state.userLat.toFixed(4)}, ${state.userLng.toFixed(4)})`;
    refreshMyLocationAndRoute();
    mainMap.setView([state.userLat, state.userLng], 8);
  });
};
document.getElementById('sar-start-cycle-btn')?.addEventListener('click', startSarCycle);
document.getElementById('sar-safe-dismiss-btn')?.addEventListener('click', async () => {
  const uid = state.sar.beaconUid;
  stopSarCycleTimers();
  setSarActiveStep(0);
  setSarLiveBanner('✓ Konfirmasi selamat diterima. Alarm dimatikan.', 'safe');
  if (uid) { await postSarBeacon({ action: 'dismiss_safe', beacon_uid: uid }); loadSarBeacons(); }
});
document.getElementById('sar-buried-sim-btn')?.addEventListener('click', async () => {
  stopSarCycleTimers();
  setSarActiveStep(4);
  const uid = `SAR-LOST-${Date.now()}`;
  setSarLiveBanner('Sinyal terputus tanpa konfirmasi aman. Lokasi terakhir dikunci untuk Tim SAR.', 'ringing');
  await postSarBeacon({ action: 'mark_unresponsive', beacon_uid: uid, source_platform: 'android_apk', user_label: 'Uji HP Tertimbun', event_title: 'Kehilangan Sinyal Darurat', last_lat: state.userLat, last_lng: state.userLng, location_label: state.userRegion, battery_pct: 38, notes: 'Uji skenario HP rusak tertimbun.' });
  loadSarBeacons();
});
document.getElementById('btn-refresh-sar-all')?.addEventListener('click', () => { loadConfirmations(); loadSarBeacons(); });

// Pusat Notifikasi (Daftar Kejadian -> Klik Kejadian Aktif/Terbaru -> Form Konfirmasi Keselamatan)
const notifModal = document.getElementById('notif-confirm-modal');
const notifInboxView = document.getElementById('notif-inbox-view');
const notifInboxList = document.getElementById('notif-inbox-list');
const notifFormView = document.getElementById('notif-form-view');
const notifBadgeCount = document.getElementById('notif-badge-count');
const nfStatusInput = document.getElementById('nf-status');
const nfEventTitle = document.getElementById('nf-event-title');
const nfEventLevel = document.getElementById('nf-event-level');
const nfEventBanner = document.getElementById('nf-event-banner');
const nfHelpExtra = document.getElementById('nf-help-extra');
const nfModeSafe = document.getElementById('nf-mode-safe');
const nfModeHelp = document.getElementById('nf-mode-help');
const nfSubmitBtn = document.getElementById('nf-submit-btn');
const nfFeedback = document.getElementById('nf-feedback');

let cachedNotifications = [];

function parseLevelFromText(txt) {
  const s = String(txt || '').toLowerCase();
  if (s.includes('level iv') || s.includes('level 4') || s.includes('awas') || s.includes('level_4')) return 4;
  if (s.includes('level iii') || s.includes('level 3') || s.includes('siaga') || s.includes('level_3')) return 3;
  if (s.includes('level ii') || s.includes('level 2') || s.includes('waspada') || s.includes('level_2')) return 2;
  return 1;
}

function levelBadgeStyle(lv) {
  if (lv >= 4) return { bg: '#fee2e2', fg: '#b91c1c', label: 'LEVEL IV · AWAS' };
  if (lv === 3) return { bg: '#ffedd5', fg: '#c2410c', label: 'LEVEL III · SIAGA' };
  if (lv === 2) return { bg: '#fef3c7', fg: '#b45309', label: 'LEVEL II · WASPADA' };
  return { bg: '#dcfce7', fg: '#15803d', label: 'LEVEL I · NORMAL' };
}

function setNotifFormMode(mode) {
  if (!nfStatusInput) return;
  nfStatusInput.value = mode;
  const isHelp = mode === 'butuh_bantuan';
  nfHelpExtra?.classList.toggle('is-hidden', !isHelp);
  if (nfModeSafe) nfModeSafe.style.opacity = isHelp ? '0.65' : '1';
  if (nfModeHelp) nfModeHelp.style.opacity = isHelp ? '1' : '0.65';
  if (nfSubmitBtn) {
    nfSubmitBtn.textContent = isHelp
      ? 'Kirim Permintaan Bantuan / Laporan Korban ke SQL'
      : 'Kirim Konfirmasi Selamat ke SQL';
    nfSubmitBtn.className = isHelp ? 'btn danger' : 'btn safe';
    nfSubmitBtn.style.width = '100%';
  }
}

function showNotifInbox() {
  notifFormView?.classList.add('is-hidden');
  notifInboxView?.classList.remove('is-hidden');
}

function openFormForNotification(item) {
  if (!item || item.level < 2) return;
  if (nfFeedback) nfFeedback.textContent = '';
  if (nfEventTitle) nfEventTitle.value = item.title;
  if (nfEventLevel) nfEventLevel.value = String(item.level);
  if (nfEventBanner) nfEventBanner.textContent = item.title;
  const locEl = document.getElementById('nf-location');
  if (locEl && !locEl.value.trim()) locEl.value = state.userRegion || '';
  setNotifFormMode('selamat');
  notifInboxView?.classList.add('is-hidden');
  notifFormView?.classList.remove('is-hidden');
}

async function refreshNotificationInbox() {
  const items = [];
  const seenKeys = new Set();
  try {
    const sigRes = await fetch('api/alert_signal.php').then((r) => r.json());
    if (sigRes?.active && sigRes?.signal) {
      const s = sigRes.signal;
      const key = `sig_${s.event_title}_${s.level}`;
      seenKeys.add(key);
      items.push({
        id: s.signal_id || key,
        title: s.event_title || `${s.volcano_name} — Level ${s.level}`,
        level: Number(s.level || 2),
        time: 'SEDANG AKTIF SEKARANG',
        desc: 'Peringatan aktif terbaru. Ketuk untuk mengisi konfirmasi Saya Selamat atau Saya Butuh Bantuan.',
        isActive: true,
      });
    }
  } catch (_) {}

  try {
    const logRes = await fetch('api/broadcast_citizens.php').then((r) => r.json());
    const logs = Array.isArray(logRes?.logs) ? logRes.logs : [];
    for (const lg of logs) {
      if (lg.channel !== 'sql_4zone_engine') continue;
      const lv = parseLevelFromText(lg.delivery_mode || lg.event_ref);
      const title = lg.event_ref || 'Pemantauan Gunung Api';
      const key = `log_${title}_${lg.created_at}`;
      if (seenKeys.has(key)) continue;
      seenKeys.add(key);
      items.push({
        id: String(lg.id || key),
        title,
        level: lv,
        time: lg.created_at || 'Baru saja',
        desc: lv >= 2
          ? 'Kejadian / uji peringatan tercatat. Ketuk untuk mengisi konfirmasi keselamatan.'
          : 'Laporan kondisi normal/stabil. Tidak memerlukan form konfirmasi darurat.',
        isActive: false,
      });
      if (items.length >= 10) break;
    }
  } catch (_) {}

  cachedNotifications = items;
  const actionableCount = items.filter((it) => it.level >= 2).length;
  if (notifBadgeCount) {
    if (actionableCount > 0) {
      notifBadgeCount.textContent = String(actionableCount);
      notifBadgeCount.classList.remove('is-hidden');
    } else {
      notifBadgeCount.classList.add('is-hidden');
    }
  }

  if (!notifInboxList) return;
  if (!items.length) {
    notifInboxList.innerHTML = `
      <div style="text-align:center;padding:24px 14px;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:12px">
        <strong style="display:block;color:#0f2d5c;font-size:13.5px;margin-bottom:4px">Belum Ada Notifikasi Kejadian Aktif</strong>
        <small style="color:#64748b;font-size:12px;line-height:1.5">Form konfirmasi Saya Selamat &amp; Saya Butuh Bantuan hanya dapat diisi ketika ada peringatan gunung api atau hasil uji sistem (Level II–IV).</small>
      </div>`;
    return;
  }

  notifInboxList.innerHTML = items.map((it, idx) => {
    const st = levelBadgeStyle(it.level);
    const canConfirm = it.level >= 2;
    const border = it.isActive ? `2px solid ${st.fg}` : '1px solid #dbe5f1';
    const cursor = canConfirm ? 'cursor:pointer' : 'cursor:default;opacity:0.86';
    return `
      <div data-notif-idx="${idx}" style="border:${border};border-radius:12px;padding:12px 14px;background:#fff;display:flex;flex-direction:column;gap:5px;${cursor}">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
          <span style="background:${st.bg};color:${st.fg};font-size:10.5px;font-weight:800;padding:2px 8px;border-radius:99px">${st.label}</span>
          <small style="font-size:11px;color:#64748b;font-weight:600">${it.time}</small>
        </div>
        <strong style="font-size:13.5px;color:#0f2d5c">${it.title}</strong>
        <small style="font-size:12px;color:#475569;line-height:1.45">${it.desc}</small>
        ${canConfirm ? `<span style="font-size:11.5px;font-weight:800;color:#1d63dc;margin-top:2px">Isi Konfirmasi Selamat / Butuh Bantuan →</span>` : ''}
      </div>`;
  }).join('');

  notifInboxList.querySelectorAll('[data-notif-idx]').forEach((el) => {
    el.addEventListener('click', () => {
      const it = cachedNotifications[Number(el.dataset.notifIdx)];
      if (it && it.level >= 2) openFormForNotification(it);
    });
  });
}

document.getElementById('btn-open-notif-form')?.addEventListener('click', async () => {
  showNotifInbox();
  notifModal?.classList.remove('is-hidden');
  await refreshNotificationInbox();
});
document.getElementById('btn-close-notif-form')?.addEventListener('click', () => notifModal?.classList.add('is-hidden'));
document.getElementById('btn-notif-back')?.addEventListener('click', showNotifInbox);
notifModal?.addEventListener('click', (e) => {
  if (e.target === notifModal) notifModal.classList.add('is-hidden');
});
nfModeSafe?.addEventListener('click', () => setNotifFormMode('selamat'));
nfModeHelp?.addEventListener('click', () => setNotifFormMode('butuh_bantuan'));

document.getElementById('notif-confirm-form')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const statusVal = nfStatusInput?.value || 'selamat';
  const injured = statusVal === 'butuh_bantuan' ? Number(document.getElementById('nf-injured')?.value || 0) : 0;
  const casualty = statusVal === 'butuh_bantuan' ? Number(document.getElementById('nf-casualty')?.value || 0) : 0;
  const finalStatus = casualty > 0 ? 'korban_jiwa' : statusVal;
  if (nfSubmitBtn) nfSubmitBtn.disabled = true;
  if (nfFeedback) {
    nfFeedback.style.color = '#1d63dc';
    nfFeedback.textContent = 'Menyimpan laporan ke basis data SQL...';
  }
  try {
    const res = await fetch('api/confirm_status.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({
        reporter_name: document.getElementById('nf-name')?.value.trim() || 'Warga',
        phone: document.getElementById('nf-phone')?.value.trim() || '',
        condition_status: finalStatus,
        injured_count: injured,
        casualty_count: casualty,
        lat: state.userLat,
        lng: state.userLng,
        location_label: document.getElementById('nf-location')?.value.trim() || state.userRegion,
        notes: document.getElementById('nf-notes')?.value.trim() || '',
        event_level: Number(nfEventLevel?.value || 3),
        event_title: nfEventTitle?.value || 'Konfirmasi Keselamatan Warga',
      }),
    }).then((r) => r.json());
    if (!res.ok) throw new Error(res.message || 'Gagal menyimpan laporan.');
    if (nfFeedback) {
      nfFeedback.style.color = '#166534';
      nfFeedback.textContent = '✓ Laporan berhasil dicatat di SQL dan diteruskan ke Tim SAR & Admin.';
    }
    document.getElementById('notif-confirm-form')?.reset();
    loadConfirmations();
  } catch (err) {
    if (nfFeedback) {
      nfFeedback.style.color = '#dc2626';
      nfFeedback.textContent = err.message || 'Gagal mengirim laporan.';
    }
  } finally {
    if (nfSubmitBtn) nfSubmitBtn.disabled = false;
  }
});

refreshNotificationInbox();

// Init
(async () => {
  setTimeout(() => mainMap.invalidateSize(), 200);
  await Promise.allSettled([loadMagmaData(), loadMagmaHub(), loadCitizens(), loadConfirmations(), loadSarBeacons()]);
  await refreshMyLocationAndRoute();
})();
