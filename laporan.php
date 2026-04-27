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
    <title>Laporan Kerja — CSM Printing</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <style>
        /* Additional styles for laporan */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: var(--surface);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            padding: 20px;
            box-shadow: var(--shadow-sm);
            border-left: 4px solid var(--primary);
        }
        .stat-val {
            font-size: 32px;
            font-weight: 800;
            color: var(--text);
            line-height: 1.2;
        }
        .stat-lbl {
            font-size: 12px;
            color: var(--text-muted);
            font-weight: 600;
            letter-spacing: 0.5px;
            margin-top: 6px;
        }
        .filters {
            display: flex;
            gap: 12px;
            padding: 20px;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            flex-wrap: wrap;
            align-items: flex-end;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .filter-group label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-muted);
        }
        .filter-group input, .filter-group select {
            padding: 8px 12px;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            font-size: 13px;
            background: var(--surface);
        }
        .filter-group input:focus, .filter-group select:focus {
            border-color: var(--primary);
            outline: none;
        }
        .btn-outline {
            background: transparent;
            border: 1.5px solid var(--border);
            color: var(--text);
        }
        .btn-outline:hover {
            background: var(--bg);
        }
        .status-done {
            color: #15803d;
            font-weight: 600;
            background: #dcfce7;
            display: inline-block;
            padding: 4px 10px;
            border-radius: 99px;
            font-size: 12px;
        }
        .status-pending {
            color: #b45309;
            font-weight: 600;
            background: #ffedd5;
            display: inline-block;
            padding: 4px 10px;
            border-radius: 99px;
            font-size: 12px;
        }
        .spk-num {
            font-family: var(--mono);
            font-weight: 700;
            color: var(--primary);
        }
        .mesin-badge {
            background: var(--primary-light);
            color: white;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        @media print {
            nav, .filters, .stats-row, .page-header .btn, .btn-outline {
                display: none;
            }
            body {
                background: white;
                padding: 0;
                margin: 0;
            }
            .page-content {
                margin: 0;
                padding: 0;
            }
            .card {
                border: none;
                box-shadow: none;
            }
            .stat-card {
                border: 1px solid #ccc;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
<?php renderNav('laporan'); ?>

<div class="page-content">
    <div class="page-header">
        <div class="page-header-title">
            <h1>📊 Laporan Kerja</h1>
            <p>Rekapitulasi SPK Cetak</p>
        </div>
        <div>
            <button onclick="window.print()" class="btn btn-secondary" style="background:var(--bg);">🖨️ Cetak</button>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="stats-row" id="statsRow">
        <div class="stat-card"><div class="stat-val" id="statTotal">-</div><div class="stat-lbl">Total SPK</div></div>
        <div class="stat-card"><div class="stat-val" id="statDone">-</div><div class="stat-lbl">Sudah Jadi</div></div>
        <div class="stat-card"><div class="stat-val" id="statPending">-</div><div class="stat-lbl">Belum Jadi</div></div>
        <div class="stat-card"><div class="stat-val" id="statCetak">-</div><div class="stat-lbl">Total Cetak</div></div>
    </div>

    <!-- Filter Card -->
    <div class="card">
        <div class="filters">
            <div class="filter-group">
                <label>Dari Tanggal SPK</label>
                <input type="date" id="dateFrom">
            </div>
            <div class="filter-group">
                <label>Sampai Tanggal SPK</label>
                <input type="date" id="dateTo">
            </div>
            <div class="filter-group">
                <label>Mesin</label>
                <select id="filterMesin">
                    <option value="">Semua</option>
                    <option value="428">428</option>
                    <option value="SM52">SM52</option>
                    <option value="SOR-S">SOR-S</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Status</label>
                <select id="filterStatus">
                    <option value="">Semua</option>
                    <option value="done">Sudah Jadi (tgl jadi terisi)</option>
                    <option value="pending">Belum Jadi</option>
                </select>
            </div>
            <button class="btn btn-primary" onclick="loadReport()">🔍 Tampilkan</button>
            <button class="btn btn-outline" onclick="resetFilters()">✕ Reset</button>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th><th>Nomor SPK</th><th>Tgl SPK</th><th>Mesin</th><th>Customer</th>
                        <th>Judul</th><th>Quantity</th><th>Tgl Target</th><th>Tgl Jadi</th>
                        <th>Jml Cetak</th><th>Jml Jadi</th><th>Status</th><th>Ket. Cetak</th>
                    </tr>
                </thead>
                <tbody id="reportBody">
                    <tr><td colspan="13" class="loading">Pilih filter dan klik Tampilkan</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
async function loadReport() {
    const from = document.getElementById('dateFrom').value;
    const to = document.getElementById('dateTo').value;
    const mesin = document.getElementById('filterMesin').value;
    const status = document.getElementById('filterStatus').value;

    const tbody = document.getElementById('reportBody');
    tbody.innerHTML = '<tr><td colspan="13" class="loading">⏳ Memuat data...</td></tr>';

    try {
        // Ambil semua data dari API (tanpa pagination, ambil 1000)
        let url = 'api/spk_api.php?action=list&limit=1000&page=1';
        const res = await fetch(url);
        const data = await res.json();
        
        if (!data.success) {
            tbody.innerHTML = `<tr><td colspan="13" class="empty">❌ Gagal memuat data: ${data.message}</td></tr>`;
            return;
        }

        let rows = data.data || [];

        // Filter berdasarkan tanggal SPK
        if (from) rows = rows.filter(r => r.tanggal_spk >= from);
        if (to)   rows = rows.filter(r => r.tanggal_spk <= to);
        
        // Filter mesin (mencari substring dalam mesin_komori)
        if (mesin) rows = rows.filter(r => r.mesin_komori && r.mesin_komori.includes(mesin));
        
        // Filter status
        if (status === 'done') rows = rows.filter(r => r.tanggal_jadi && r.tanggal_jadi !== '');
        if (status === 'pending') rows = rows.filter(r => !r.tanggal_jadi || r.tanggal_jadi === '');

        // Update statistik
        document.getElementById('statTotal').textContent = rows.length.toLocaleString('id-ID');
        const doneCount = rows.filter(r => r.tanggal_jadi && r.tanggal_jadi !== '').length;
        document.getElementById('statDone').textContent = doneCount.toLocaleString('id-ID');
        document.getElementById('statPending').textContent = (rows.length - doneCount).toLocaleString('id-ID');
        const totalCetak = rows.reduce((sum, r) => sum + (parseInt(r.jumlah_cetak) || 0), 0);
        document.getElementById('statCetak').textContent = totalCetak.toLocaleString('id-ID');

        if (rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="13" class="empty">📭 Tidak ada data sesuai filter</td></tr>';
            return;
        }

        // Render tabel
        tbody.innerHTML = rows.map((r, i) => `
            <tr>
                <td>${i+1}</td>
                <td><span class="spk-num">${escapeHtml(r.nomor_spk)}</span></td>
                <td>${formatDate(r.tanggal_spk)}</td>
                <td><span class="mesin-badge">${escapeHtml(r.mesin_komori)}</span></td>
                <td>${escapeHtml(r.customer)}</td>
                <td><strong>${escapeHtml(r.judul)}</strong></td>
                <td class="num-cell">${Number(r.quantity).toLocaleString('id-ID')}</td>
                <td>${formatDate(r.tanggal_target)}</td>
                <td>${formatDate(r.tanggal_jadi)}</td>
                <td class="num-cell">${r.jumlah_cetak ? Number(r.jumlah_cetak).toLocaleString('id-ID') : '-'}</td>
                <td class="num-cell">${r.jumlah_jadi ? Number(r.jumlah_jadi).toLocaleString('id-ID') : '-'}</td>
                <td>${r.tanggal_jadi ? '<span class="status-done">✅ Jadi</span>' : '<span class="status-pending">⏳ Proses</span>'}</td>
                <td>${escapeHtml(r.keterangan_cetak) || '-'}</td>
            </tr>
        `).join('');

    } catch (err) {
        console.error(err);
        tbody.innerHTML = '<tr><td colspan="13" class="empty">⚠️ Gagal memuat data. Periksa koneksi.</td></tr>';
    }
}

function resetFilters() {
    document.getElementById('dateFrom').value = '';
    document.getElementById('dateTo').value = '';
    document.getElementById('filterMesin').value = '';
    document.getElementById('filterStatus').value = '';
    loadReport();
}

function formatDate(str) {
    if (!str) return '-';
    try {
        return new Date(str).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    } catch(e) { return str; }
}

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>]/g, function(m) {
        if (m === '&') return '&amp;';
        if (m === '<') return '&lt;';
        if (m === '>') return '&gt;';
        return m;
    });
}

// Load on page load
document.addEventListener('DOMContentLoaded', loadReport);
</script>
</body>
</html>