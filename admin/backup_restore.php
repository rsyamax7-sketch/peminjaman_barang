<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['role'] !== 'admin') {
    header("location: ../auth/login.php?pesan=belum_login");
    exit;
}
include '../config/koneksi.php';

if (!($conn instanceof mysqli) || $conn->connect_errno) {
    die("Koneksi database gagal.");
}
$conn->set_charset("utf8mb4");

$dbRow = $conn->query("SELECT DATABASE() AS dbname")->fetch_assoc();
$dbName = (string)($dbRow['dbname'] ?? 'db_peminjaman_inventaris');
$adminId = (int)($_SESSION['id_user'] ?? 0);

function catatLogAdmin(mysqli $conn, int $idUser, string $aksi, string $keterangan): void
{
    $cekTbl = $conn->query("SHOW TABLES LIKE 'log_aktivitas'");
    if (!$cekTbl || $cekTbl->num_rows === 0) {
        if ($cekTbl) {
            $cekTbl->free();
        }
        return;
    }
    $cekTbl->free();

    $cols = [];
    $resCols = $conn->query("SHOW COLUMNS FROM `log_aktivitas`");
    if ($resCols) {
        while ($c = $resCols->fetch_assoc()) {
            $cols[] = (string)($c['Field'] ?? '');
        }
        $resCols->free();
    }

    if (empty($cols)) {
        return;
    }

    $userCol = null;
    foreach (['id_user', 'user_id'] as $candidate) {
        if (in_array($candidate, $cols, true)) {
            $userCol = $candidate;
            break;
        }
    }

    $aksiCol = null;
    foreach (['aksi', 'aktivitas', 'jenis_aktivitas', 'action'] as $candidate) {
        if (in_array($candidate, $cols, true)) {
            $aksiCol = $candidate;
            break;
        }
    }

    $ketCol = null;
    foreach (['keterangan', 'deskripsi', 'pesan', 'detail', 'catatan'] as $candidate) {
        if (in_array($candidate, $cols, true)) {
            $ketCol = $candidate;
            break;
        }
    }

    $gabungPesan = ($aksiCol === null && $ketCol !== null)
        ? "[{$aksi}] {$keterangan}"
        : $keterangan;

    $insertCols = [];
    $placeholders = [];
    $types = '';
    $params = [];

    if ($userCol !== null && $idUser > 0) {
        $insertCols[] = "`{$userCol}`";
        $placeholders[] = '?';
        $types .= 'i';
        $params[] = $idUser;
    }
    if ($aksiCol !== null) {
        $insertCols[] = "`{$aksiCol}`";
        $placeholders[] = '?';
        $types .= 's';
        $params[] = $aksi;
    }
    if ($ketCol !== null) {
        $insertCols[] = "`{$ketCol}`";
        $placeholders[] = '?';
        $types .= 's';
        $params[] = $gabungPesan;
    }

    if (empty($insertCols)) {
        return;
    }

    $sql = "INSERT INTO `log_aktivitas` (" . implode(", ", $insertCols) . ") VALUES (" . implode(", ", $placeholders) . ")";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $stmt->close();
    }
}

function generateSqlDump(mysqli $conn, string $dbName): string
{
    $out = [];
    $out[] = "-- Backup Database: `{$dbName}`";
    $out[] = "-- Dibuat pada: " . date('Y-m-d H:i:s');
    $out[] = "SET NAMES utf8mb4;";
    $out[] = "SET FOREIGN_KEY_CHECKS = 0;";
    $out[] = "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';";
    $out[] = "";

    $tables = [];
    $resTables = $conn->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
    if ($resTables) {
        while ($row = $resTables->fetch_array()) {
            $tables[] = (string)$row[0];
        }
        $resTables->free();
    }

    foreach ($tables as $tbl) {
        $escTbl = "`" . str_replace("`", "``", $tbl) . "`";
        $out[] = "-- --------------------------------------------------------";
        $out[] = "-- Struktur tabel untuk {$escTbl}";
        $out[] = "-- --------------------------------------------------------";
        $out[] = "DROP TABLE IF EXISTS {$escTbl};";

        $createRes = $conn->query("SHOW CREATE TABLE {$escTbl}");
        if ($createRes && ($createRow = $createRes->fetch_assoc())) {
            $sqlCreate = $createRow['Create Table'] ?? '';
            $out[] = $sqlCreate . ";";
            $createRes->free();
        }
        $out[] = "";

        $dataRes = $conn->query("SELECT * FROM {$escTbl}");
        if ($dataRes && $dataRes->num_rows > 0) {
            $out[] = "-- Dumping data untuk tabel {$escTbl}";
            while ($row = $dataRes->fetch_assoc()) {
                $cols = [];
                $vals = [];
                foreach ($row as $col => $val) {
                    $cols[] = "`" . str_replace("`", "``", (string)$col) . "`";
                    if ($val === null) {
                        $vals[] = "NULL";
                    } else {
                        $vals[] = "'" . $conn->real_escape_string((string)$val) . "'";
                    }
                }
                $out[] = "INSERT INTO {$escTbl} (" . implode(", ", $cols) . ") VALUES (" . implode(", ", $vals) . ");";
            }
            $out[] = "";
            $dataRes->free();
        }
    }

    $resViews = $conn->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'");
    if ($resViews && $resViews->num_rows > 0) {
        $out[] = "-- --------------------------------------------------------";
        $out[] = "-- Struktur VIEW";
        $out[] = "-- --------------------------------------------------------";
        while ($vRow = $resViews->fetch_array()) {
            $viewName = (string)$vRow[0];
            $escView = "`" . str_replace("`", "``", $viewName) . "`";
            $out[] = "DROP VIEW IF EXISTS {$escView};";
            $cView = $conn->query("SHOW CREATE VIEW {$escView}");
            if ($cView && ($cRow = $cView->fetch_assoc())) {
                $viewSql = $cRow['Create View'] ?? '';
                $out[] = $viewSql . ";";
                $cView->free();
            }
        }
        $out[] = "";
        $resViews->free();
    }

    $escDb = $conn->real_escape_string($dbName);
    $resRoutines = $conn->query("
        SELECT ROUTINE_NAME, ROUTINE_TYPE
        FROM information_schema.ROUTINES
        WHERE ROUTINE_SCHEMA = '{$escDb}'
        ORDER BY ROUTINE_TYPE ASC, ROUTINE_NAME ASC
    ");
    if ($resRoutines && $resRoutines->num_rows > 0) {
        $out[] = "-- --------------------------------------------------------";
        $out[] = "-- Stored Procedures & Functions";
        $out[] = "-- --------------------------------------------------------";
        while ($rRow = $resRoutines->fetch_assoc()) {
            $rName = (string)$rRow['ROUTINE_NAME'];
            $rType = strtoupper((string)$rRow['ROUTINE_TYPE']);
            $escRoutine = "`" . str_replace("`", "``", $rName) . "`";
            $out[] = "DROP {$rType} IF EXISTS {$escRoutine};";
            $showRes = $conn->query("SHOW CREATE {$rType} {$escRoutine}");
            if ($showRes && ($showRow = $showRes->fetch_assoc())) {
                $createKey = ($rType === 'FUNCTION') ? 'Create Function' : 'Create Procedure';
                $defSql = $showRow[$createKey] ?? ($showRow['Create Statement'] ?? '');
                if ($defSql !== '') {
                    $out[] = $defSql . ";";
                }
                $showRes->free();
            }
        }
        $out[] = "";
        $resRoutines->free();
    }

    $resTriggers = $conn->query("SHOW TRIGGERS");
    if ($resTriggers && $resTriggers->num_rows > 0) {
        $out[] = "-- --------------------------------------------------------";
        $out[] = "-- Triggers";
        $out[] = "-- --------------------------------------------------------";
        while ($tRow = $resTriggers->fetch_assoc()) {
            $tName = (string)($tRow['Trigger'] ?? '');
            if ($tName === '') {
                continue;
            }
            $escTrig = "`" . str_replace("`", "``", $tName) . "`";
            $out[] = "DROP TRIGGER IF EXISTS {$escTrig};";
            $showTrig = $conn->query("SHOW CREATE TRIGGER {$escTrig}");
            if ($showTrig && ($sRow = $showTrig->fetch_assoc())) {
                $trigSql = $sRow['SQL Original Statement'] ?? ($sRow['Create Trigger'] ?? '');
                if ($trigSql !== '') {
                    $out[] = $trigSql . ";";
                }
                $showTrig->free();
            }
        }
        $out[] = "";
        $resTriggers->free();
    }

    $out[] = "SET FOREIGN_KEY_CHECKS = 1;";
    return implode("\n", $out);
}

function splitSqlStatements(string $sql): array
{
    $statements = [];
    $delimiter = ';';
    $buffer = '';
    $lines = preg_split('/\R/', $sql) ?: [];

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
            continue;
        }
        if (preg_match('/^DELIMITER\s+(.+)$/i', $trimmed, $m)) {
            $delimiter = trim($m[1]);
            continue;
        }

        $buffer .= $line . "\n";
        $delimLen = strlen($delimiter);
        if ($delimLen > 0 && substr(rtrim($buffer), -$delimLen) === $delimiter) {
            $stmt = substr(rtrim($buffer), 0, -$delimLen);
            if (trim($stmt) !== '') {
                $statements[] = trim($stmt);
            }
            $buffer = '';
        }
    }

    if (trim($buffer) !== '') {
        $statements[] = trim($buffer);
    }

    return $statements;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'backup_sql') {
    $dumpContent = generateSqlDump($conn, $dbName);
    $filename = "backup_{$dbName}_" . date('Ymd_His') . ".sql";

    catatLogAdmin($conn, $adminId, 'BACKUP_DATABASE', "Mengunduh file backup SQL: {$filename}");

    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
    header('Content-Length: ' . strlen($dumpContent));
    echo $dumpContent;
    exit;
}

$alertType = '';
$alertMsg  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'restore_sql') {
    if (!isset($_POST['konfirmasi_restore']) || $_POST['konfirmasi_restore'] !== '1') {
        $alertType = 'warning';
        $alertMsg  = 'Centang kotak konfirmasi terlebih dahulu sebelum melakukan restore database.';
    } elseif (!isset($_FILES['file_sql']) || ($_FILES['file_sql']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $alertType = 'danger';
        $alertMsg  = 'Pilih file backup (.sql) yang valid untuk dipulihkan.';
    } else {
        $origName = (string)$_FILES['file_sql']['name'];
        $tmpPath  = (string)$_FILES['file_sql']['tmp_name'];
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        if ($ext !== 'sql') {
            $alertType = 'danger';
            $alertMsg  = 'Format file harus berekstensi .sql.';
        } else {
            $rawSql = file_get_contents($tmpPath);
            if ($rawSql === false || trim($rawSql) === '') {
                $alertType = 'danger';
                $alertMsg  = 'File .sql kosong atau tidak dapat dibaca.';
            } else {
                $statements = splitSqlStatements($rawSql);
                $conn->query("SET FOREIGN_KEY_CHECKS = 0");
                $errorList = [];
                $executed  = 0;

                foreach ($statements as $stmt) {
                    if ($conn->query($stmt) === false) {
                        $errorList[] = $conn->error;
                    } else {
                        $executed++;
                        while ($conn->more_results() && $conn->next_result()) {
                            if ($extra = $conn->store_result()) {
                                $extra->free();
                            }
                        }
                    }
                }

                $conn->query("SET FOREIGN_KEY_CHECKS = 1");

                if (empty($errorList)) {
                    catatLogAdmin($conn, $adminId, 'RESTORE_DATABASE', "Restore database dari file {$origName} ({$executed} pernyataan SQL)");
                    $alertType = 'success';
                    $alertMsg  = "Restore database berhasil dijalankan dari file <strong>" . htmlspecialchars($origName) . "</strong> ({$executed} perintah SQL dieksekusi).";
                } else {
                    $alertType = 'danger';
                    $alertMsg  = "Restore selesai dengan beberapa error (" . count($errorList) . " error): <code>" . htmlspecialchars($errorList[0]) . "</code>";
                }
            }
        }
    }
}

$tableCount = 0;
$routineCount = 0;
$triggerCount = 0;

if ($r = $conn->query("SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = '" . $conn->real_escape_string($dbName) . "' AND TABLE_TYPE = 'BASE TABLE'")) {
    $tableCount = (int)($r->fetch_assoc()['total'] ?? 0);
    $r->free();
}
if ($r = $conn->query("SELECT COUNT(*) AS total FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = '" . $conn->real_escape_string($dbName) . "'")) {
    $routineCount = (int)($r->fetch_assoc()['total'] ?? 0);
    $r->free();
}
if ($r = $conn->query("SELECT COUNT(*) AS total FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = '" . $conn->real_escape_string($dbName) . "'")) {
    $triggerCount = (int)($r->fetch_assoc()['total'] ?? 0);
    $r->free();
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<style>
    .btn-maroon {
        background-color: #7f1d1d;
        color: #ffffff;
        border: none;
    }
    .btn-maroon:hover {
        background-color: #450a0a;
        color: #ffffff;
    }
    .badge-maroon-soft {
        background-color: rgba(127, 29, 29, 0.12);
        color: #7f1d1d;
        font-weight: 600;
    }
</style>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
    <div class="d-flex justify-content-between flex-wrap align-items-center pt-2 pb-3 mb-4 border-bottom gap-2">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">Backup & Restore Database</h1>
            <p class="text-muted small mb-0">
                Database aktif: <strong><?php echo htmlspecialchars($dbName); ?></strong> •
                <strong><?php echo $tableCount; ?></strong> Tabel •
                <strong><?php echo $routineCount; ?></strong> Routine •
                <strong><?php echo $triggerCount; ?></strong> Trigger
            </p>
        </div>
        <a href="dashboard.php" class="btn btn-outline-secondary rounded-3 fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Dashboard
        </a>
    </div>

    <?php if ($alertMsg !== '') { ?>
        <div class="alert alert-<?php echo htmlspecialchars($alertType); ?> alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
            <?php echo $alertMsg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php } ?>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <span class="badge badge-maroon-soft rounded-pill px-3 py-2 mb-3">
                            <i class="bi bi-cloud-download me-1"></i> Ekspor Database (.sql)
                        </span>
                        <h2 class="h5 fw-bold text-dark mb-2">Backup Database Lengkap</h2>
                        <p class="text-muted small mb-3">
                            Mengunduh file <code>.sql</code> berisi struktur tabel, data transaksi & inventaris, VIEW, Stored Procedure/Function, serta Trigger dari database <strong><?php echo htmlspecialchars($dbName); ?></strong>.
                        </p>
                        <ul class="small text-secondary mb-4 ps-3">
                            <li>Mencakup seluruh tabel & isi data saat ini</li>
                            <li>Menyertakan Stored Procedure & Trigger aktif</li>
                            <li>Dicatat otomatis ke Log Aktivitas Admin</li>
                        </ul>
                    </div>

                    <form method="POST">
                        <input type="hidden" name="aksi" value="backup_sql">
                        <button type="submit" class="btn btn-maroon w-100 py-2 rounded-3 fw-semibold">
                            <i class="bi bi-download me-1"></i> Unduh File Backup (.sql)
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill px-3 py-2 mb-3">
                            <i class="bi bi-upload me-1"></i> Impor Database (.sql)
                        </span>
                        <h2 class="h5 fw-bold text-dark mb-2">Restore dari File SQL</h2>
                        <p class="text-muted small mb-3">
                            Pulihkan data dan objek database menggunakan file cadangan berekstensi <code>.sql</code>. Pastikan Anda sudah memiliki backup terbaru sebelum melakukan restore.
                        </p>

                        <form method="POST" enctype="multipart/form-data" id="formRestoreSql">
                            <input type="hidden" name="aksi" value="restore_sql">

                            <div class="mb-3">
                                <label for="file_sql" class="form-label small fw-bold">Pilih File Backup (.sql)</label>
                                <input type="file" name="file_sql" id="file_sql" accept=".sql" class="form-control rounded-3" required>
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" value="1" id="konfirmasi_restore" name="konfirmasi_restore" required>
                                <label class="form-check-label small text-dark" for="konfirmasi_restore">
                                    Saya memahami bahwa restore akan menimpa/mengubah data pada database <strong><?php echo htmlspecialchars($dbName); ?></strong>.
                                </label>
                            </div>

                            <button type="submit" class="btn btn-outline-danger w-100 py-2 rounded-3 fw-semibold" onclick="return confirm('Yakin ingin memulihkan database dari file SQL yang dipilih?');">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Jalankan Restore Database
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>