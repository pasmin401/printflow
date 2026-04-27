<?php
require_once 'includes/auth.php';
requireLogin();
require_once 'includes/nav.php';

$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Data SPK — CSM Printing</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <style>
        /* Additional styles for form & table (match existing design) */
        .card {
            background: var(--surface);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-sm);
            margin-bottom: 24px;
            overflow: hidden;
        }
        .card-header {
            padding: 18px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--surface2);
        }
        .card-header h2 {
            font-size: 18px;
            font-weight: 700;
            margin: 0;
        }
        .badge {
            background: var(--primary);
            color: white;
            padding: 4px 12px;
            border-radius: 99px;
            font-size: 12px;
            font-weight: 600;
        }
        .card-body {
            padding: 24px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        .field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .field.span-2 { grid-column: span 2; }
        .field.span-3 { grid-column: span 3; }
        .field label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text);
        }
        .field .req {
            color: var(--red);
        }
        .field input, .field select, .field textarea {
            padding: 10px 12px;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            font-size: 13px;
            background: var(--surface);
            transition: 0.2s;
        }
        .field input:focus, .field select:focus, .field textarea:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(79,70,229,0.1);
        }
        .checkbox-group {
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
        }
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: normal;
            cursor: pointer;
        }
        .management-section {
            margin-top: 32px;
            padding-top: 24px;
            border-top: 2px dashed var(--border);
        }
        .management-section h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--orange);
            margin-bottom: 4px;
        }
        .management-section .subtitle {
            font-size: 12px;
            color: var(--text-muted);
            margin-bottom: 20px;
        }
        .form-actions {
            margin-top: 28px;
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }
        .table-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 24px;
            background: var(--surface2);
            border-bottom: 1px solid var(--border);
        }
        .table-title {
            font-weight: 700;
            font-size: 15px;
        }
        .search-box {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 40px;
            padding: 6px 14px;
        }
        .search-icon { font-size: 14px; color: var(--text-muted); }
        .search-box input {
            border: none;
            background: transparent;
            outline: none;
            width: 220px;
        }
        .spk-num {
            font-family: var(--mono);
            font-weight: 600;
            background: #f1f5f9;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 12px;
        }
        .mesin-badge {
            background: #ede9fe;
            color: #6d28d9;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .num-cell {
            text-align: right;
            font-family: var(--mono);
        }
        .date-cell {
            white-space: nowrap;
        }
        .action-btns {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: 0.15s;
        }
        .btn-edit {
            background: var(--primary-light);
            color: white;
        }
        .btn-edit:hover { background: var(--primary-dark); }
        .btn-sm-green {
            background: #10b981;
            color: white;
        }
        .btn-sm-green:hover { background: #059669; }
        .btn-danger {
            background: var(--red);
            color: white;
        }
        .btn-danger:hover { background: #dc2626; }
        .toast-container {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1100;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .toast {
            background: white;
            border-left: 4px solid;
            border-radius: 10px;
            padding: 12px 18px;
            box-shadow: var(--shadow-md);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            font-weight: 500;
            animation: slideIn 0.2s ease;
        }
        .toast.success { border-left-color: #22c55e; color: #166534; }
        .toast.error { border-left-color: #ef4444; color: #b91c1c; }
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        .loading {
            text-align: center;
            padding: 40px;
            color: var(--text-muted);
        }
        @media (max-width: 900px) {
            .form-grid { grid-template-columns: 1fr 1fr; }
            .field.span-2, .field.span-3 { grid-column: span 1; }
        }
        @media (max-width: 600px) {
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<?php renderNav('inputdata'); ?>

<div class="page-content">
    <!-- Header -->
    <div class="page-header">
        <div class="page-header-title">
            <h1>📝 Input Data SPK</h1>
            <p>Kelola Surat Perintah Kerja (SPK) Cetak</p>
        </div>
        <div>
            <button onclick="window.location.reload()" class="btn btn-secondary" style="background:var(--bg);">🔄 Refresh</button>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toastContainer" class="toast-container"></div>

    <!-- Form Card -->
    <div class="card">
        <div class="card-header">
            <h2>New SPK Cetak</h2>
            <span class="badge" id="formModeBadge">INPUT BARU</span>
        </div>
        <div class="card-body">
            <form id="spkForm">
                <input type="hidden" id="editId" name="id" value="">

                <div class="form-grid">
                    <div class="field">
                        <label>Nomor SPK <span class="req">*</span></label>
                        <input type="text" name="nomor_spk" id="nomor_spk" placeholder="cth: 009021" required>
                    </div>
                    <div class="field">
                        <label>Tanggal SPK <span class="req">*</span></label>
                        <input type="date" name="tanggal_spk" id="tanggal_spk" required>
                    </div>
                    <div class="field">
                        <label>Mesin Cetak <span class="req">*</span></label>
                        <div class="checkbox-group">
                            <label class="checkbox-item"><input type="checkbox" name="mesin428" id="mesin428" value="428"> <span>428</span></label>
                            <label class="checkbox-item"><input type="checkbox" name="mesin426" id="mesin426" value="SM52"> <span>SM52</span></label>
                            <label class="checkbox-item"><input type="checkbox" name="mesinSors" id="mesinSors" value="SOR-S"> <span>SOR-S</span></label>
                        </div>
                    </div>

                    <div class="field span-2">
                        <label>Customer <span class="req">*</span></label>
                        <input type="text" name="customer" id="customer" placeholder="Nama customer" required>
                    </div>
                    <div class="field">
                        <label>Judul <span class="req">*</span></label>
                        <input type="text" name="judul" id="judul" placeholder="Judul pekerjaan" required>
                    </div>

                    <div class="field">
                        <label>Quantity <span class="req">*</span></label>
                        <input type="number" name="quantity" id="quantity" min="0" required>
                    </div>
                    <div class="field">
                        <label>Insheet <span class="req">*</span></label>
                        <input type="number" name="insheet" id="insheet" min="0" required>
                    </div>
                    <div class="field">
                        <label>Tanggal Target <span class="req">*</span></label>
                        <input type="date" name="tanggal_target" id="tanggal_target" required>
                    </div>

                    <div class="field">
                        <label>Proof</label>
                        <select name="proof" id="proof">
                            <option value="">- Pilih -</option>
                            <option>Digital</option><option>Manual</option><option>Tidak Ada</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>Plat CTP</label>
                        <select name="plat_ctp" id="plat_ctp">
                            <option value="">- Pilih -</option>
                            <option>CTP</option><option>Manual</option><option>Plat Lama</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>Jumlah Warna</label>
                        <select name="jumlah_warna" id="jumlah_warna" onchange="toggleCustomWarna(this)">
                            <option value="">- Pilih -</option>
                            <option value="4/0">4/0</option>
                            <option value="4/1">4/1</option>
                            <option value="4/2">4/2</option>
                            <option value="4/3">4/3</option>
                            <option value="4/4">4/4</option>
                            <option value="4/4BBS">4/4BBS</option>
                            <option value="custom">Custom...</option>
                        </select>
                        <input type="text" name="jumlah_warna_custom" id="jumlah_warna_custom"
                               placeholder="Ketik warna custom"
                               style="display:none; margin-top:6px;">
                    </div>
                    <div class="field">
                        <label>Keterangan Warna</label>
                        <input type="text" name="keterangan_warna" id="keterangan_warna" placeholder="Keterangan tambahan warna">
                    </div>

                    <div class="field">
                        <label>Bahan</label>
                        <select name="bahan" id="bahan" onchange="toggleCustomBahan(this)">
                            <option value="">- Pilih -</option>
                            <option>Art Paper</option><option>Art Carton</option><option>HVS</option>
                            <option>Dupleks</option><option>Ivory</option><option>Samson</option><option>NCR</option>
                            <option>Sticker Cromo</option><option>Sticker Vinyl</option><option>Sticker Transparant</option>
                            <option value="custom">Custom...</option>
                        </select>
                        <input type="text" name="bahan_custom" id="bahan_custom"
                               placeholder="Ketik bahan custom"
                               style="display:none; margin-top:6px;">
                    </div>
                    <div class="field">
                        <label>Ukuran</label>
                        <input type="text" name="ukuran" id="ukuran" placeholder="cth: 65x100">
                    </div>
                    <div class="field">
                        <label>Jenis Bahan</label>
                        <input type="text" name="jenis_bahan" id="jenis_bahan" placeholder="Glossy / Doff">
                    </div>

                    <div class="field span-3">
                        <label>Keterangan</label>
                        <textarea name="keterangan" id="keterangan" rows="2"></textarea>
                    </div>
                    <div class="field span-3">
                        <label>Upload File (PDF/Gambar/Doc)</label>
                        <input type="file" name="file_upload[]" multiple accept=".pdf,.jpg,.png,.doc,.docx">
                    </div>
                </div>

                <!-- Management Section -->
                <div class="management-section">
                    <h3>📊 Diisi Oleh Management</h3>
                    <p class="subtitle">Kolom dibawah ini diisi setelah proses produksi</p>
                    <div class="form-grid">
                        <div class="field">
                            <label>Tanggal Jadi</label>
                            <input type="date" name="tanggal_jadi" id="tanggal_jadi">
                        </div>
                        <div class="field">
                            <label>Jumlah Cetak</label>
                            <input type="number" name="jumlah_cetak" id="jumlah_cetak" min="0">
                        </div>
                        <div class="field">
                            <label>Jumlah Jadi</label>
                            <input type="number" name="jumlah_jadi" id="jumlah_jadi" min="0">
                        </div>
                        <div class="field span-3">
                            <label>Keterangan Cetak</label>
                            <textarea name="keterangan_cetak" id="keterangan_cetak" rows="2"></textarea>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="submitBtn">💾 Simpan Data</button>
                    <button type="button" class="btn btn-secondary" onclick="resetForm()" style="background:var(--bg);">✕ Reset</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card">
        <div class="table-toolbar">
            <span class="table-title">📋 Urutan Jadwal SPK</span>
            <div class="search-box">
                <span class="search-icon">🔍</span>
                <input type="text" id="searchInput" placeholder="Cari nomor SPK, customer..." oninput="searchDebounce()">
            </div>
        </div>
        <div class="table-wrap">
            <table style="width:100%;">
                <thead>
                    <tr>
                        <th>No.SPK</th><th>Tgl SPK</th><th>Mesin</th><th>Customer</th><th>Judul</th>
                        <th>Qty</th><th>Insheet</th><th>Tgl Target</th><th>Keterangan</th>
                        <th>Tgl Jadi</th><th>Cetak</th><th>Jadi</th><th>Ket.Cetak</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="tableBody">
                    <tr><td colspan="14" class="loading">⏳ Memuat data...</td></tr>
                </tbody>
            </table>
        </div>
        <div class="pagination" id="pagination" style="padding: 16px; justify-content: center;"></div>
    </div>
</div>

<!-- Management Modal -->
<div id="mgmtModal" class="modal-overlay" style="display:none;">
    <div class="modal">
        <div class="modal-header">
            <h3>Update Data Management</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="mgmtId">
            <div class="form-grid" style="grid-template-columns:1fr 1fr;">
                <div class="field"><label>Tanggal Jadi</label><input type="date" id="mgmtTglJadi"></div>
                <div class="field"><label>Jumlah Cetak</label><input type="number" id="mgmtJmlCetak"></div>
                <div class="field"><label>Jumlah Jadi</label><input type="number" id="mgmtJmlJadi"></div>
                <div class="field span-2"><label>Keterangan Cetak</label><textarea id="mgmtKetCetak" rows="3"></textarea></div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal()">Batal</button>
            <button class="btn btn-primary" onclick="saveMgmt()">💾 Simpan</button>
        </div>
    </div>
</div>

<script>
function toggleCustomWarna(sel) {
    const customInput = document.getElementById('jumlah_warna_custom');
    if (sel.value === 'custom') {
        customInput.style.display = 'block';
        customInput.required = true;
        customInput.focus();
    } else {
        customInput.style.display = 'none';
        customInput.required = false;
        customInput.value = '';
    }
}

function toggleCustomBahan(sel) {
    const customInput = document.getElementById('bahan_custom');
    if (sel.value === 'custom') {
        customInput.style.display = 'block';
        customInput.required = true;
        customInput.focus();
    } else {
        customInput.style.display = 'none';
        customInput.required = false;
        customInput.value = '';
    }
}

let currentPage = 1;
let searchTimer = null;
const LIMIT = 10;

// Set default tanggal SPK = hari ini
document.getElementById('tanggal_spk').value = new Date().toISOString().slice(0,10);

// Submit form
document.getElementById('spkForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const mesin = [];
    // Gunakan getElementById dengan pengecekan null
    const chk428 = document.getElementById('mesin428');
    const chk426 = document.getElementById('mesin426');
    const chkSors = document.getElementById('mesinSors');
    if (chk428 && chk428.checked) mesin.push('428');
    if (chk426 && chk426.checked) mesin.push('SM52');
    if (chkSors && chkSors.checked) mesin.push('SOR-S');
    if (!mesin.length) { showToast('Pilih minimal satu mesin cetak!', 'error'); return; }

    const fd = new FormData(e.target);
    // If custom warna selected, use the typed value
    if (fd.get('jumlah_warna') === 'custom') {
        fd.set('jumlah_warna', fd.get('jumlah_warna_custom') || '');
    }
    fd.delete('jumlah_warna_custom');
    if (fd.get('bahan') === 'custom') {
        fd.set('bahan', fd.get('bahan_custom') || '');
    }
    fd.delete('bahan_custom');
    fd.set('mesin_komori', mesin.join(','));
    fd.delete('mesin428'); fd.delete('mesin426'); fd.delete('mesinSors');

    const editId = document.getElementById('editId').value;
    const action = editId ? 'save_edit' : 'save';
    fd.append('action', action);

    const btn = document.getElementById('submitBtn');
    btn.disabled = true; btn.textContent = '⏳ Menyimpan...';

    try {
        const res = await fetch('api/spk_api.php', { method: 'POST', body: fd });
        const data = await res.json();
        showToast(data.message, data.success ? 'success' : 'error');
        if (data.success) { resetForm(); loadData(); }
    } catch (err) { showToast('Gagal koneksi ke server', 'error'); }
    finally { btn.disabled = false; btn.innerHTML = '💾 Simpan Data'; }
});

async function loadData(page = 1) {
    currentPage = page;
    const search = document.getElementById('searchInput').value;
    const url = `api/spk_api.php?action=list&page=${page}&limit=${LIMIT}&search=${encodeURIComponent(search)}`;
    document.getElementById('tableBody').innerHTML = '<tr><td colspan="14" class="loading">⏳ Memuat...</td></tr>';
    try {
        const res = await fetch(url);
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const data = await res.json();
        if (data.success) {
            renderTable(data.data);
            renderPagination(data);
        } else {
            document.getElementById('tableBody').innerHTML = `<tr><td colspan="14">❌ ${data.message}</td></tr>`;
            showToast(data.message, 'error');
        }
    } catch(err) {
        console.error('Load error:', err);
        document.getElementById('tableBody').innerHTML = '<tr><td colspan="14">⚠️ Gagal memuat data. Cek koneksi atau file api/spk_api.php</td></tr>';
        showToast('Error loading data: ' + err.message, 'error');
    }
}

function renderTable(rows) {
    const tbody = document.getElementById('tableBody');
    if (!rows.length) { tbody.innerHTML = '<tr><td colspan="14"><div class="empty-state">📭 Tidak ada data SPK</div></td></tr>'; return; }
    tbody.innerHTML = rows.map(r => `
        <tr>
            <td><span class="spk-num">${escapeHtml(r.nomor_spk)}</span></td>
            <td class="date-cell">${formatDate(r.tanggal_spk)}</td>
            <td><span class="mesin-badge">${escapeHtml(r.mesin_komori)}</span></td>
            <td>${escapeHtml(r.customer)}</td>
            <td><strong>${escapeHtml(r.judul)}</strong></td>
            <td class="num-cell">${Number(r.quantity).toLocaleString('id-ID')}</td>
            <td class="num-cell">${Number(r.insheet).toLocaleString('id-ID')}</td>
            <td class="date-cell">${formatDate(r.tanggal_target)}</td>
            <td>${escapeHtml(r.keterangan) || '-'}</td>
            <td class="date-cell">${formatDate(r.tanggal_jadi) || '-'}</td>
            <td class="num-cell">${r.jumlah_cetak ? Number(r.jumlah_cetak).toLocaleString('id-ID') : '-'}</td>
            <td class="num-cell">${r.jumlah_jadi ? Number(r.jumlah_jadi).toLocaleString('id-ID') : '-'}</td>
            <td>${escapeHtml(r.keterangan_cetak) || '-'}</td>
            <td class="action-btns">
                <button class="btn btn-edit" onclick="editSPK(${r.id})">✏️ Edit</button>
                <button class="btn btn-sm-green" onclick="openMgmt(${r.id},'${r.tanggal_jadi||''}',${r.jumlah_cetak||0},${r.jumlah_jadi||0},${JSON.stringify(r.keterangan_cetak||'').replace(/"/g,'&quot;')})">📊 Mgmt</button>
                <button class="btn btn-danger" onclick="deleteSPK(${r.id},'${escapeHtml(r.nomor_spk)}')">🗑️</button>
            </td>
        </tr>
    `).join('');
}

function renderPagination(data) {
    const pag = document.getElementById('pagination');
    const { page, pages } = data;
    if (pages <= 1) { pag.innerHTML = ''; return; }
    let html = `<button class="page-btn" onclick="loadData(1)" ${page===1?'disabled':''}>«</button>`;
    html += `<button class="page-btn" onclick="loadData(${page-1})" ${page===1?'disabled':''}>‹</button>`;
    let start = Math.max(1, page-2), end = Math.min(pages, page+2);
    if (start > 1) html += `<span class="page-btn" style="cursor:default">…</span>`;
    for(let i=start; i<=end; i++) html += `<button class="page-btn ${i===page?'active':''}" onclick="loadData(${i})">${i}</button>`;
    if (end < pages) html += `<span class="page-btn" style="cursor:default">…</span>`;
    html += `<button class="page-btn" onclick="loadData(${page+1})" ${page===pages?'disabled':''}>›</button>`;
    html += `<button class="page-btn" onclick="loadData(${pages})" ${page===pages?'disabled':''}>»</button>`;
    pag.innerHTML = html;
}

async function editSPK(id) {
    try {
        const res = await fetch(`api/spk_api.php?action=get&id=${id}`);
        const data = await res.json();
        if (!data.success) { showToast('Gagal ambil data', 'error'); return; }
        const r = data.data;
        document.getElementById('editId').value = r.id;
        document.getElementById('nomor_spk').value = r.nomor_spk;
        document.getElementById('tanggal_spk').value = r.tanggal_spk;
        document.getElementById('customer').value = r.customer;
        document.getElementById('judul').value = r.judul;
        document.getElementById('quantity').value = r.quantity;
        document.getElementById('insheet').value = r.insheet;
        document.getElementById('tanggal_target').value = r.tanggal_target;
        document.getElementById('proof').value = r.proof;
        document.getElementById('plat_ctp').value = r.plat_ctp;
        const warnaSelect = document.getElementById('jumlah_warna');
        const warnaCustom = document.getElementById('jumlah_warna_custom');
        const knownWarna = ['','4/0','4/1','4/2','4/3','4/4','4/4BBS'];
        if (knownWarna.includes(r.jumlah_warna)) {
            warnaSelect.value = r.jumlah_warna;
            warnaCustom.style.display = 'none';
        } else {
            warnaSelect.value = 'custom';
            warnaCustom.value = r.jumlah_warna;
            warnaCustom.style.display = 'block';
        }
        document.getElementById('bahan').value = r.bahan;
        const bahanSelect = document.getElementById('bahan');
        const bahanCustom = document.getElementById('bahan_custom');
        const knownBahan = ['','Art Paper','Art Carton','HVS','Dupleks','Ivory','Samson','NCR','Sticker Cromo','Sticker Vinyl','Sticker Transparant'];
        if (knownBahan.includes(r.bahan)) {
            bahanSelect.value = r.bahan;
            bahanCustom.style.display = 'none';
        } else {
            bahanSelect.value = 'custom';
            bahanCustom.value = r.bahan;
            bahanCustom.style.display = 'block';
        }
        document.getElementById('ukuran').value = r.ukuran;
        document.getElementById('jenis_bahan').value = r.jenis_bahan;
        document.getElementById('keterangan').value = r.keterangan || '';
        document.getElementById('tanggal_jadi').value = r.tanggal_jadi || '';
        document.getElementById('jumlah_cetak').value = r.jumlah_cetak || '';
        document.getElementById('jumlah_jadi').value = r.jumlah_jadi || '';
        document.getElementById('keterangan_cetak').value = r.keterangan_cetak || '';
        const mesins = r.mesin_komori.split(',');
        if (document.getElementById('mesin428')) document.getElementById('mesin428').checked = mesins.includes('428');
        if (document.getElementById('mesin426')) document.getElementById('mesin426').checked = mesins.includes('SM52');
        if (document.getElementById('mesinSors')) document.getElementById('mesinSors').checked = mesins.includes('SOR-S');
        document.getElementById('formModeBadge').textContent = `EDIT #${r.nomor_spk}`;
        document.getElementById('submitBtn').innerHTML = '💾 Update Data';
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch(e) { showToast('Error edit', 'error'); }
}

async function deleteSPK(id, nomor) {
    if (!confirm(`Hapus SPK ${nomor}?`)) return;
    const fd = new FormData(); fd.append('id', id); fd.append('action', 'delete');
    const res = await fetch('api/spk_api.php', { method: 'POST', body: fd });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) loadData(currentPage);
}

function openMgmt(id, tglJadi, jmlCetak, jmlJadi, ketCetak) {
    document.getElementById('mgmtId').value = id;
    document.getElementById('mgmtTglJadi').value = tglJadi;
    document.getElementById('mgmtJmlCetak').value = jmlCetak;
    document.getElementById('mgmtJmlJadi').value = jmlJadi;
    document.getElementById('mgmtKetCetak').value = ketCetak;
    document.getElementById('mgmtModal').style.display = 'flex';
}
function closeModal() { document.getElementById('mgmtModal').style.display = 'none'; }
async function saveMgmt() {
    const fd = new FormData();
    fd.append('action', 'update_management');
    fd.append('id', document.getElementById('mgmtId').value);
    fd.append('tanggal_jadi', document.getElementById('mgmtTglJadi').value);
    fd.append('jumlah_cetak', document.getElementById('mgmtJmlCetak').value);
    fd.append('jumlah_jadi', document.getElementById('mgmtJmlJadi').value);
    fd.append('keterangan_cetak', document.getElementById('mgmtKetCetak').value);
    const res = await fetch('api/spk_api.php', { method: 'POST', body: fd });
    const data = await res.json();
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) { closeModal(); loadData(currentPage); }
}

function resetForm() {
    document.getElementById('spkForm').reset();
    document.getElementById('jumlah_warna_custom').style.display = 'none';
    document.getElementById('bahan_custom').style.display = 'none';
    document.getElementById('editId').value = '';
    document.getElementById('formModeBadge').textContent = 'INPUT BARU';
    document.getElementById('submitBtn').innerHTML = '💾 Simpan Data';
    document.getElementById('tanggal_spk').value = new Date().toISOString().slice(0,10);
}
function searchDebounce() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => loadData(1), 400);
}
function formatDate(str) { if(!str) return '-'; return new Date(str).toLocaleDateString('id-ID'); }
function escapeHtml(str) { if(!str) return ''; return str.replace(/[&<>]/g, function(m){if(m==='&') return '&amp;'; if(m==='<') return '&lt;'; if(m==='>') return '&gt;'; return m;}); }
function showToast(msg, type) {
    const c = document.getElementById('toastContainer');
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.innerHTML = `<span>${type==='success'?'✅':'❌'}</span> ${msg}`;
    c.appendChild(t);
    setTimeout(() => t.remove(), 4000);
}
// Load awal
loadData();
</script>
</body>
</html>