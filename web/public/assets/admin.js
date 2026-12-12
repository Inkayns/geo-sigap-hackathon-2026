const ADM_BASE = (document.body.dataset.adminBase || '/admin').replace(/\/$/, '');
const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

let currentVictims = [];
let currentUsers = [];
let currentUserId = 0;

function esc(v) {
  return String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function showToast(msg, isErr = false) {
  const el = document.getElementById('adm-toast');
  if (!el) return;
  el.textContent = msg;
  el.className = 'adm-toast' + (isErr ? ' err' : '');
  setTimeout(() => el.classList.add('is-hidden'), 4200);
}

async function apiJson(path, opts = {}) {
  const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': CSRF, ...(opts.headers || {}) };
  if (opts.body && !(opts.body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
  }
  const res = await fetch(`${ADM_BASE}/api${path}`, { ...opts, headers });
  const data = await res.json().catch(() => ({ ok: false, message: `HTTP ${res.status}` }));
  if (!res.ok) {
    const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
    throw new Error(firstErr || data.message || `HTTP ${res.status}`);
  }
  return data;
}

const TAB_TITLES = {
  overview: 'Ringkasan Eksekutif & Laporan',
  'api-logs': 'Log Penggunaan API (Real-Time)',
  victims: 'CRUD Data Korban Jiwa & Konfirmasi',
  users: 'CRUD Akun Login Pengguna & Operator',
  broadcasts: 'Riwayat Broadcast & Beacon Tim SAR',
  vault: 'Audit Keamanan Server Vault (AES-256-GCM)',
};

function switchTab(tab) {
  document.querySelectorAll('#adm-nav button').forEach((b) => b.classList.toggle('active', b.dataset.tab === tab));
  document.querySelectorAll('.adm-tab').forEach((s) => s.classList.toggle('is-hidden', s.id !== `tab-${tab}`));
  document.getElementById('adm-page-title').textContent = TAB_TITLES[tab] || 'Administrator';
  if (tab === 'overview') loadOverview();
  if (tab === 'api-logs') loadApiLogs();
  if (tab === 'victims') loadVictims();
  if (tab === 'users') loadUsers();
  if (tab === 'broadcasts') loadBroadcastsAndSar();
  if (tab === 'vault') loadOverview();
}

document.querySelectorAll('#adm-nav button').forEach((b) => {
  b.addEventListener('click', () => switchTab(b.dataset.tab));
});

document.querySelectorAll('[data-close-modal]').forEach((b) => {
  b.addEventListener('click', () => document.getElementById(b.dataset.closeModal)?.classList.add('is-hidden'));
});

async function loadOverview() {
  try {
    const d = await apiJson('/overview');
    const k = d.kpi;
    document.getElementById('k-api-calls').textContent = k.api_calls;
    document.getElementById('k-api-ms').textContent = `Rata-rata ${k.api_avg_ms} ms · Error: ${k.api_errors}`;
    document.getElementById('k-casualties').textContent = `${k.total_casualties} jiwa`;
    document.getElementById('k-injured').textContent = `Luka/terjebak: ${k.total_injured} · Laporan: ${k.victims_reports}`;
    document.getElementById('k-safe').textContent = k.victims_safe;
    document.getElementById('k-help').textContent = `Butuh bantuan: ${k.victims_help}`;
    document.getElementById('k-sar').textContent = k.sar_beacons;
    document.getElementById('k-sar-prio').textContent = `Prioritas SAR: ${k.sar_priority}`;
    document.getElementById('k-citizens').textContent = k.citizens_sql;
    document.getElementById('k-zones').textContent = `${k.zones_sql} wilayah desa/kecamatan`;
    document.getElementById('k-users').textContent = `${k.users_active}/${k.users_total}`;
    document.getElementById('k-broadcasts').textContent = `Log broadcast: ${k.broadcast_logs}`;

    const topBody = document.getElementById('top-endpoints-tbody');
    topBody.innerHTML = (d.top_endpoints || []).length
      ? d.top_endpoints.map((r) => `<tr><td><code>${esc(r.endpoint)}</code></td><td><b>${r.hits}</b></td><td>${r.avg_ms} ms</td></tr>`).join('')
      : '<tr><td colspan="3" class="adm-muted">Belum ada trafik API terekam.</td></tr>';

    const a = d.vault_audit || {};
    const vt = document.getElementById('adm-vault-tbody');
    if (vt && a.magma) {
      vt.innerHTML = [
        ['Model Keamanan', a.model],
        ['Cipher Enkripsi', a.cipher],
        ['Sumber Master Key', a.master_key_source],
        ['Eksposur Kredensial Klien', a.client_secret_exposure],
        ['MAGMA Token Aktif', a.magma.bearer_token_valid ? `Aktif (s/d ${a.magma.token_expired_at || '-'})` : 'Belum aktif'],
        ['Kebijakan Login MAGMA', a.magma.login_policy],
        ['WhatsApp Fonnte', a.channels?.whatsapp_fonnte_ready ? 'Aktif Live' : 'Belum diisi'],
        ['Email SMTP Plain-Text', a.channels?.email_smtp_ready ? `Aktif Live (${a.channels.smtp_user_masked})` : 'Belum diisi'],
      ].map(([l, v]) => `<tr><th style="width:240px">${esc(l)}</th><td>${esc(v)}</td></tr>`).join('');
    }
  } catch (e) {
    showToast(e.message, true);
  }
}

async function loadApiLogs() {
  try {
    const p = new URLSearchParams({
      q: document.getElementById('al-search').value.trim(),
      source: document.getElementById('al-source').value,
      status: document.getElementById('al-status').value,
    });
    const d = await apiJson(`/api-logs?${p}`);
    document.getElementById('al-total').textContent = d.summary.total;
    document.getElementById('al-ok').textContent = d.summary.ok_2xx;
    document.getElementById('al-err').textContent = d.summary.err_4xx_5xx;
    document.getElementById('al-avg').textContent = `${d.summary.avg_ms} ms`;

    const tb = document.getElementById('api-logs-tbody');
    tb.innerHTML = d.logs.length
      ? d.logs.map((r) => {
          const stCls = r.status_code >= 400 ? 'red' : 'green';
          const srcCls = r.source_type === 'android_apk' ? 'amber' : 'blue';
          return `<tr>
            <td style="white-space:nowrap">${esc(r.created_at)}</td>
            <td><span class="adm-badge gray">${esc(r.method)}</span></td>
            <td><code>${esc(r.endpoint)}${r.query_string ? '?' + esc(r.query_string) : ''}</code></td>
            <td><span class="adm-badge ${stCls}">${r.status_code}</span></td>
            <td>${r.duration_ms} ms</td>
            <td><span class="adm-badge ${srcCls}">${esc(r.source_type)}</span></td>
            <td>${esc(r.ip_address || '-')}</td>
          </tr>`;
        }).join('')
      : '<tr><td colspan="7" class="adm-muted">Belum ada log API yang cocok dengan filter.</td></tr>';
  } catch (e) {
    showToast(e.message, true);
  }
}

document.getElementById('btn-clear-api-logs').addEventListener('click', async () => {
  if (!confirm('Hapus seluruh riwayat log penggunaan API?')) return;
  try {
    const r = await apiJson('/api-logs', { method: 'DELETE' });
    showToast(r.message);
    loadApiLogs();
  } catch (e) { showToast(e.message, true); }
});

['al-search', 'al-source', 'al-status'].forEach((id) => {
  document.getElementById(id).addEventListener(id === 'al-search' ? 'input' : 'change', loadApiLogs);
});

// --- CRUD KORBAN JIWA ---
async function loadVictims() {
  try {
    const p = new URLSearchParams({
      q: document.getElementById('vic-search').value.trim(),
      status: document.getElementById('vic-status-filter').value,
    });
    const d = await apiJson(`/victims?${p}`);
    currentVictims = d.victims || [];
    const tb = document.getElementById('victims-tbody');
    tb.innerHTML = currentVictims.length
      ? currentVictims.map((v) => {
          const cls = v.condition_status === 'korban_jiwa' ? 'red' : (v.condition_status === 'butuh_bantuan' ? 'amber' : 'green');
          return `<tr>
            <td><span class="adm-badge ${cls}">${esc(v.condition_status.toUpperCase())}</span></td>
            <td><b>${esc(v.reporter_name)}</b><br><small class="adm-muted">${esc(v.phone || '-')}</small></td>
            <td>${esc(v.event_title || '-')}<br><small class="adm-muted">Level ${v.event_level}</small></td>
            <td><b>${v.injured_count}</b></td>
            <td><b style="color:#dc2626">${v.casualty_count}</b></td>
            <td>${esc(v.location_label || '-')}<br><small class="adm-muted">${esc(v.notes || '')}</small></td>
            <td style="white-space:nowrap">
              <button type="button" class="adm-btn light small" data-edit-vic="${v.id}">Edit</button>
              <button type="button" class="adm-btn danger small" data-del-vic="${v.id}">Hapus</button>
            </td>
          </tr>`;
        }).join('')
      : '<tr><td colspan="7" class="adm-muted">Belum ada data korban / konfirmasi.</td></tr>';

    tb.querySelectorAll('[data-edit-vic]').forEach((btn) => {
      btn.addEventListener('click', () => openVictimModal(currentVictims.find((x) => x.id === Number(btn.dataset.editVic))));
    });
    tb.querySelectorAll('[data-del-vic]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        if (!confirm('Hapus data korban ini dari MySQL?')) return;
        try {
          const r = await apiJson(`/victims/${btn.dataset.delVic}`, { method: 'DELETE' });
          showToast(r.message);
          loadVictims();
        } catch (e) { showToast(e.message, true); }
      });
    });
  } catch (e) { showToast(e.message, true); }
}

function openVictimModal(v = null) {
  document.getElementById('vic-modal-title').textContent = v ? 'Edit Data Korban / Konfirmasi' : 'Tambah Data Korban / Konfirmasi';
  document.getElementById('vf-id').value = v ? v.id : '';
  document.getElementById('vf-name').value = v ? v.reporter_name : '';
  document.getElementById('vf-phone').value = v ? (v.phone || '') : '';
  document.getElementById('vf-status').value = v ? v.condition_status : 'korban_jiwa';
  document.getElementById('vf-event').value = v ? (v.event_title || 'G. Merapi') : 'G. Merapi';
  document.getElementById('vf-injured').value = v ? v.injured_count : 0;
  document.getElementById('vf-casualty').value = v ? v.casualty_count : 1;
  document.getElementById('vf-level').value = v ? v.event_level : 4;
  document.getElementById('vf-loc').value = v ? (v.location_label || '') : '';
  document.getElementById('vf-notes').value = v ? (v.notes || '') : '';
  document.getElementById('victim-modal').classList.remove('is-hidden');
}

document.getElementById('btn-new-victim').addEventListener('click', () => openVictimModal(null));
document.getElementById('victim-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const id = document.getElementById('vf-id').value;
  const payload = {
    reporter_name: document.getElementById('vf-name').value.trim(),
    phone: document.getElementById('vf-phone').value.trim(),
    condition_status: document.getElementById('vf-status').value,
    event_title: document.getElementById('vf-event').value.trim(),
    injured_count: Number(document.getElementById('vf-injured').value || 0),
    casualty_count: Number(document.getElementById('vf-casualty').value || 0),
    event_level: Number(document.getElementById('vf-level').value || 4),
    location_label: document.getElementById('vf-loc').value.trim(),
    notes: document.getElementById('vf-notes').value.trim(),
  };
  try {
    const r = await apiJson(id ? `/victims/${id}` : '/victims', {
      method: id ? 'PUT' : 'POST',
      body: JSON.stringify(payload),
    });
    document.getElementById('victim-modal').classList.add('is-hidden');
    showToast(r.message);
    loadVictims();
  } catch (err) { showToast(err.message, true); }
});
['vic-search', 'vic-status-filter'].forEach((id) => {
  document.getElementById(id).addEventListener(id === 'vic-search' ? 'input' : 'change', loadVictims);
});

// --- CRUD LOGIN PENGGUNA ---
async function loadUsers() {
  try {
    const p = new URLSearchParams({
      q: document.getElementById('usr-search').value.trim(),
      role: document.getElementById('usr-role-filter').value,
    });
    const d = await apiJson(`/users?${p}`);
    currentUsers = d.users || [];
    currentUserId = d.current_user_id || 0;
    const tb = document.getElementById('users-tbody');
    tb.innerHTML = currentUsers.length
      ? currentUsers.map((u) => {
          const isMe = u.id === currentUserId;
          return `<tr>
            <td><b>${esc(u.name)}</b> ${isMe ? '<span class="adm-badge blue">Anda</span>' : ''}</td>
            <td><code>${esc(u.email)}</code></td>
            <td><span class="adm-badge amber">${esc(u.role)}</span></td>
            <td>${esc(u.phone || '-')}</td>
            <td><span class="adm-badge ${u.is_active ? 'green' : 'gray'}">${u.is_active ? 'Aktif' : 'Nonaktif'}</span></td>
            <td><small class="adm-muted">${esc(u.last_login_at || 'Belum pernah')}</small></td>
            <td style="white-space:nowrap">
              <button type="button" class="adm-btn light small" data-edit-usr="${u.id}">Edit</button>
              ${isMe ? '' : `<button type="button" class="adm-btn danger small" data-del-usr="${u.id}">Hapus</button>`}
            </td>
          </tr>`;
        }).join('')
      : '<tr><td colspan="7" class="adm-muted">Tidak ada pengguna ditemukan.</td></tr>';

    tb.querySelectorAll('[data-edit-usr]').forEach((btn) => {
      btn.addEventListener('click', () => openUserModal(currentUsers.find((x) => x.id === Number(btn.dataset.editUsr))));
    });
    tb.querySelectorAll('[data-del-usr]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        if (!confirm('Hapus akun pengguna ini?')) return;
        try {
          const r = await apiJson(`/users/${btn.dataset.delUsr}`, { method: 'DELETE' });
          showToast(r.message);
          loadUsers();
        } catch (e) { showToast(e.message, true); }
      });
    });
  } catch (e) { showToast(e.message, true); }
}

function openUserModal(u = null) {
  document.getElementById('usr-modal-title').textContent = u ? 'Edit Akun Pengguna' : 'Tambah Akun Pengguna Baru';
  document.getElementById('uf-id').value = u ? u.id : '';
  document.getElementById('uf-name').value = u ? u.name : '';
  document.getElementById('uf-email').value = u ? u.email : '';
  document.getElementById('uf-role').value = u ? u.role : 'operator_bpbd';
  document.getElementById('uf-phone').value = u ? (u.phone || '') : '';
  document.getElementById('uf-password').value = '';
  document.getElementById('uf-password').required = !u;
  document.getElementById('uf-pass-hint').textContent = u ? '(kosongkan jika tidak diubah)' : '(wajib, min. 6 karakter)';
  document.getElementById('uf-active').value = u ? (u.is_active ? '1' : '0') : '1';
  document.getElementById('user-modal').classList.remove('is-hidden');
}

document.getElementById('btn-new-user').addEventListener('click', () => openUserModal(null));
document.getElementById('user-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const id = document.getElementById('uf-id').value;
  const payload = {
    name: document.getElementById('uf-name').value.trim(),
    email: document.getElementById('uf-email').value.trim(),
    role: document.getElementById('uf-role').value,
    phone: document.getElementById('uf-phone').value.trim(),
    is_active: document.getElementById('uf-active').value === '1',
  };
  const pass = document.getElementById('uf-password').value;
  if (pass) payload.password = pass;
  try {
    const r = await apiJson(id ? `/users/${id}` : '/users', {
      method: id ? 'PUT' : 'POST',
      body: JSON.stringify(payload),
    });
    document.getElementById('user-modal').classList.add('is-hidden');
    showToast(r.message);
    loadUsers();
  } catch (err) { showToast(err.message, true); }
});
['usr-search', 'usr-role-filter'].forEach((id) => {
  document.getElementById(id).addEventListener(id === 'usr-search' ? 'input' : 'change', loadUsers);
});

// --- BROADCAST & SAR ---
async function loadBroadcastsAndSar() {
  try {
    const [bcRes, sarRes] = await Promise.all([
      apiJson('/broadcast-logs'),
      fetch(`${ADM_BASE.replace(/\/admin$/, '')}/api/sar-beacon`).then((r) => r.json()),
    ]);
    const bcTb = document.getElementById('adm-bc-tbody');
    bcTb.innerHTML = (bcRes.logs || []).length
      ? bcRes.logs.map((r) => `<tr>
          <td style="white-space:nowrap">${esc(r.created_at)}</td>
          <td><b>${esc(r.event_ref)}</b></td>
          <td><span class="adm-badge blue">${esc(r.channel)}</span></td>
          <td>${esc(r.target_contact)}</td>
          <td><span class="adm-badge green">${esc(r.delivery_status)}</span></td>
          <td><small class="adm-muted">${esc((r.message_preview || '').slice(0, 95))}</small></td>
        </tr>`).join('')
      : '<tr><td colspan="6" class="adm-muted">Belum ada log broadcast tersimpan.</td></tr>';

    const sarTb = document.getElementById('adm-sar-tbody');
    const beacons = sarRes.beacons || [];
    sarTb.innerHTML = beacons.length
      ? beacons.map((b) => {
          const cls = b.status === 'unresponsive_sar' ? 'red' : (b.status === 'rescued' || b.status === 'safe_dismissed' ? 'green' : 'amber');
          return `<tr>
            <td><span class="adm-badge ${cls}">${esc(b.status.toUpperCase())}</span></td>
            <td><b>${esc(b.user_label)}</b><br><small class="adm-muted">${esc(b.source_platform)}</small></td>
            <td>${esc(b.event_title)}</td>
            <td><a class="adm-link" href="${esc(b.gmaps_url)}" target="_blank">${b.last_lat.toFixed(5)}, ${b.last_lng.toFixed(5)} ↗</a></td>
            <td><small class="adm-muted">${esc(b.triggered_at)}</small></td>
            <td style="white-space:nowrap">
              <button type="button" class="adm-btn safe small" data-sar-rescue="${b.id}">Ditangani</button>
              <button type="button" class="adm-btn danger small" data-sar-del="${b.id}">Hapus</button>
            </td>
          </tr>`;
        }).join('')
      : '<tr><td colspan="6" class="adm-muted">Belum ada beacon SAR aktif.</td></tr>';

    sarTb.querySelectorAll('[data-sar-rescue]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        try {
          const r = await apiJson(`/sar/${btn.dataset.sarRescue}`, { method: 'PUT', body: JSON.stringify({ status: 'rescued' }) });
          showToast(r.message);
          loadBroadcastsAndSar();
        } catch (e) { showToast(e.message, true); }
      });
    });
    sarTb.querySelectorAll('[data-sar-del]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        if (!confirm('Hapus data beacon SAR ini?')) return;
        try {
          const r = await apiJson(`/sar/${btn.dataset.sarDel}`, { method: 'DELETE' });
          showToast(r.message);
          loadBroadcastsAndSar();
        } catch (e) { showToast(e.message, true); }
      });
    });
  } catch (e) { showToast(e.message, true); }
}

document.getElementById('btn-adm-refresh').addEventListener('click', () => {
  const active = document.querySelector('#adm-nav button.active')?.dataset.tab || 'overview';
  switchTab(active);
});

const vaultForm = document.getElementById('vault-config-form');
if (vaultForm) {
  vaultForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const rootBase = ADM_BASE.replace(/\/admin$/, '');
    const payload = {
      action: 'save_vault',
      magma_app_id: document.getElementById('vc-magma-id').value.trim(),
      magma_secret_key: document.getElementById('vc-magma-secret').value.trim(),
      fonnte_token: document.getElementById('vc-fonnte').value.trim(),
      smtp_user: document.getElementById('vc-smtp-user').value.trim(),
      smtp_pass: document.getElementById('vc-smtp-pass').value.trim(),
      smtp_host: document.getElementById('vc-smtp-host').value.trim(),
      smtp_port: '587',
    };
    try {
      const r = await fetch(`${rootBase}/api/security_audit.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(payload),
      }).then((res) => res.json());
      if (!r.ok) throw new Error(r.message || 'Gagal menyimpan kredensial Vault.');
      showToast(r.message);
      ['vc-magma-secret', 'vc-fonnte', 'vc-smtp-pass'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.value = '';
      });
      loadOverview();
    } catch (err) {
      showToast(err.message, true);
    }
  });
}

const btnMagmaVault = document.getElementById('btn-test-magma-vault');
if (btnMagmaVault) {
  btnMagmaVault.addEventListener('click', async () => {
    const rootBase = ADM_BASE.replace(/\/admin$/, '');
    btnMagmaVault.disabled = true;
    try {
      const r = await fetch(`${rootBase}/api/security_audit.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ action: 'test_magma_login' }),
      }).then((res) => res.json());
      showToast(r.message || (r.ok ? 'Token MAGMA aktif.' : 'Gagal mengaktifkan token MAGMA.'), !r.ok);
      loadOverview();
    } catch (err) {
      showToast(err.message, true);
    } finally {
      btnMagmaVault.disabled = false;
    }
  });
}

loadOverview();
