<?php
header('Content-Type: application/json');
error_reporting(0);

require_once __DIR__ . '/../includes/auth.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Sesi habis, silakan login kembali']);
    exit;
}

$db = getDB();
if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Koneksi database gagal']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        // ========== SPK ==========
        case 'save': echo saveSPK($db); break;
        case 'save_edit': echo updateSPK($db); break;
        case 'list': echo listSPK($db); break;
        case 'get': echo getSPK($db); break;
        case 'delete': echo deleteSPK($db); break;
        case 'update_management': echo updateManagement($db); break;
        
        // ========== PROBLEM ==========
        case 'problem_list': echo listProblems($db); break;
        case 'problem_save': echo saveProblem($db); break;
        case 'problem_delete': echo deleteProblem($db); break;
        
        default: echo json_encode(['success' => false, 'message' => 'Aksi tidak valid']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'DB Error: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

// ==================== FUNGSI SPK ====================
function saveSPK($db) {
    $files = handleFileUpload();
    $stmt = $db->prepare("INSERT INTO spk (nomor_spk, tanggal_spk, mesin_komori, customer, judul, quantity, insheet, tanggal_target, proof, plat_ctp, jumlah_warna, bahan, ukuran, jenis_bahan, keterangan, tanggal_jadi, jumlah_cetak, jumlah_jadi, keterangan_cetak, files) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $_POST['nomor_spk'], $_POST['tanggal_spk'], $_POST['mesin_komori'], $_POST['customer'], $_POST['judul'],
        $_POST['quantity'], $_POST['insheet'], $_POST['tanggal_target'], $_POST['proof'] ?? null, $_POST['plat_ctp'] ?? null,
        $_POST['jumlah_warna'] ?? null, $_POST['bahan'] ?? null, $_POST['ukuran'] ?? null, $_POST['jenis_bahan'] ?? null,
        $_POST['keterangan'] ?? null, $_POST['tanggal_jadi'] ?? null, $_POST['jumlah_cetak'] ?? null, $_POST['jumlah_jadi'] ?? null,
        $_POST['keterangan_cetak'] ?? null, $files
    ]);
    return json_encode(['success' => true, 'message' => 'SPK berhasil disimpan']);
}

function updateSPK($db) {
    $files = handleFileUpload();
    if ($files) {
        $old = $db->prepare("SELECT files FROM spk WHERE id=?");
        $old->execute([$_POST['id']]);
        $oldFiles = $old->fetchColumn();
        $files = $oldFiles ? $oldFiles . ',' . $files : $files;
    } else {
        $stmt = $db->prepare("SELECT files FROM spk WHERE id=?");
        $stmt->execute([$_POST['id']]);
        $files = $stmt->fetchColumn();
    }
    $stmt = $db->prepare("UPDATE spk SET nomor_spk=?, tanggal_spk=?, mesin_komori=?, customer=?, judul=?, quantity=?, insheet=?, tanggal_target=?, proof=?, plat_ctp=?, jumlah_warna=?, bahan=?, ukuran=?, jenis_bahan=?, keterangan=?, tanggal_jadi=?, jumlah_cetak=?, jumlah_jadi=?, keterangan_cetak=?, files=? WHERE id=?");
    $stmt->execute([
        $_POST['nomor_spk'], $_POST['tanggal_spk'], $_POST['mesin_komori'], $_POST['customer'], $_POST['judul'],
        $_POST['quantity'], $_POST['insheet'], $_POST['tanggal_target'], $_POST['proof'] ?? null, $_POST['plat_ctp'] ?? null,
        $_POST['jumlah_warna'] ?? null, $_POST['bahan'] ?? null, $_POST['ukuran'] ?? null, $_POST['jenis_bahan'] ?? null,
        $_POST['keterangan'] ?? null, $_POST['tanggal_jadi'] ?? null, $_POST['jumlah_cetak'] ?? null, $_POST['jumlah_jadi'] ?? null,
        $_POST['keterangan_cetak'] ?? null, $files, $_POST['id']
    ]);
    return json_encode(['success' => true, 'message' => 'SPK berhasil diupdate']);
}

function listSPK($db) {
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 10);
    $offset = ($page - 1) * $limit;
    $search = trim($_GET['search'] ?? '');
    $where = '';
    $params = [];
    if ($search !== '') {
        $where = "WHERE nomor_spk LIKE ? OR customer LIKE ? OR judul LIKE ?";
        $params = ["%$search%", "%$search%", "%$search%"];
    }
    $totalStmt = $db->prepare("SELECT COUNT(*) FROM spk $where");
    $totalStmt->execute($params);
    $total = $totalStmt->fetchColumn();
    $stmt = $db->prepare("SELECT * FROM spk $where ORDER BY id DESC LIMIT ? OFFSET ?");
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return json_encode([
        'success' => true,
        'data' => $data,
        'page' => $page,
        'pages' => ceil($total / $limit),
        'total' => $total
    ]);
}

function getSPK($db) {
    $id = $_GET['id'];
    $stmt = $db->prepare("SELECT * FROM spk WHERE id=?");
    $stmt->execute([$id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    return json_encode(['success' => true, 'data' => $data]);
}

function deleteSPK($db) {
    $id = $_POST['id'];
    $stmt = $db->prepare("DELETE FROM spk WHERE id=?");
    $stmt->execute([$id]);
    return json_encode(['success' => true, 'message' => 'SPK dihapus']);
}

function updateManagement($db) {
    $stmt = $db->prepare("UPDATE spk SET tanggal_jadi=?, jumlah_cetak=?, jumlah_jadi=?, keterangan_cetak=? WHERE id=?");
    $stmt->execute([$_POST['tanggal_jadi'], $_POST['jumlah_cetak'], $_POST['jumlah_jadi'], $_POST['keterangan_cetak'], $_POST['id']]);
    return json_encode(['success' => true, 'message' => 'Data management diperbarui']);
}

function handleFileUpload() {
    if (empty($_FILES['file_upload']['name'][0])) return '';
    $uploadDir = __DIR__ . '/../uploads/spk/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    $fileNames = [];
    foreach ($_FILES['file_upload']['tmp_name'] as $i => $tmp) {
        if ($_FILES['file_upload']['error'][$i] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['file_upload']['name'][$i], PATHINFO_EXTENSION);
            $newName = uniqid() . '.' . $ext;
            move_uploaded_file($tmp, $uploadDir . $newName);
            $fileNames[] = $newName;
        }
    }
    return implode(',', $fileNames);
}

// ==================== FUNGSI PROBLEM ====================
function listProblems($db) {
    $stmt = $db->query("SELECT * FROM problems ORDER BY tanggal DESC, id DESC");
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return json_encode(['success' => true, 'data' => $data]);
}

function saveProblem($db) {
    $stmt = $db->prepare("INSERT INTO problems (tanggal, nomor_spk, mesin, jenis_problem, severity, dilaporkan_oleh, deskripsi, tindakan) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $_POST['tanggal'],
        $_POST['nomor_spk'] ?? null,
        $_POST['mesin'] ?? null,
        $_POST['jenis_problem'],
        $_POST['severity'],
        $_POST['dilaporkan_oleh'] ?? null,
        $_POST['deskripsi'],
        $_POST['tindakan'] ?? null
    ]);
    return json_encode(['success' => true, 'message' => 'Problem berhasil disimpan']);
}

function deleteProblem($db) {
    $id = $_POST['id'];
    $stmt = $db->prepare("DELETE FROM problems WHERE id=?");
    $stmt->execute([$id]);
    return json_encode(['success' => true, 'message' => 'Problem dihapus']);
}
?>