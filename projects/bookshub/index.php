<?php
session_start();

// CONFIG — every value can be overridden from the environment. The defaults
// keep the original local-disk behaviour, so this file still runs unchanged on
// any host that does not set the BOOKSHUB_* variables.
define('SECRET_KEY', getenv('BOOKSHUB_KEY') ?: 'Virat Kohli');
define('MAX_UPLOAD', (int)(getenv('BOOKSHUB_MAX_UPLOAD') ?: 104857600)); // 100MB default
define('DRIVER', getenv('BOOKSHUB_DRIVER') === 'blob' ? 'blob' : 'local');
define('BLOB_URL_PREFIX', getenv('BOOKSHUB_BLOB_URL_PREFIX') ?: ''); // e.g. https://store_xxx.public.blob.vercel-storage.com

$uploadDir = __DIR__ . '/uploads/';
$allowedTypes = ['jpg', 'png', 'pdf', 'txt', 'zip', 'xlsx', 'csv'];
if (DRIVER === 'local' && !is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

function sanitizeFileName($filename) {
    return preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($filename));
}
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
function humanSize($bytes) {
    $bytes = (float) $bytes;
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024, 1) . ' KB';
    return (int) $bytes . ' B';
}

// -----------------------------------------------------------------------------
// Storage seam
// -----------------------------------------------------------------------------

// Opens the metadata connection (blob driver only). Uses TLS when DB_SSL_CA is
// set, matching the BitPe connection pattern against TiDB Cloud. Connection
// failures are logged and surfaced as a friendly page message, never a fatal.
function storage_connect() {
    static $conn = null;
    static $attempted = false;
    if (DRIVER !== 'blob') return null;
    if ($attempted) return $conn;
    $attempted = true;

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $conn = mysqli_init();
        $ca = getenv('DB_SSL_CA') ?: '';
        if ($ca !== '') {
            $conn->ssl_set(null, null, $ca, null, null);
        }
        $conn->real_connect(
            getenv('DB_HOST') ?: 'localhost',
            getenv('DB_USER') ?: 'root',
            getenv('DB_PASS') ?: '',
            getenv('DB_NAME') ?: 'bitpe_wallet',
            (int)(getenv('DB_PORT') ?: 3306)
        );
        $conn->set_charset(getenv('DB_CHARSET') ?: 'utf8mb4');
        $conn->query(
            "CREATE TABLE IF NOT EXISTS bookshub_files (" .
            "id BIGINT PRIMARY KEY AUTO_INCREMENT," .
            "pathname VARCHAR(500) NOT NULL UNIQUE," .
            "display_name VARCHAR(255) NOT NULL," .
            "size_bytes BIGINT NOT NULL DEFAULT 0," .
            "uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP" .
            ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    } catch (mysqli_sql_exception $e) {
        error_log('bookshub storage connect failed: ' . $e->getMessage());
        $conn = null;
    }
    return $conn;
}

// Mints a presigned PUT URL through the Node helper (blob driver only).
function blob_helper_presign(string $pathname) {
    $out = [];
    $code = 0;
    exec('node /app/blob-helper/presign.mjs put ' . escapeshellarg($pathname), $out, $code);
    if ($code !== 0) {
        error_log('bookshub presign failed: ' . implode("\n", $out));
        return null;
    }
    $data = json_decode(implode('', $out), true);
    return is_array($data) && !empty($data['presignedUrl']) ? $data['presignedUrl'] : null;
}

// Deletes a blob through the Node helper (blob driver only).
function blob_helper_delete(string $url) {
    $out = [];
    $code = 0;
    exec('node /app/blob-helper/presign.mjs del ' . escapeshellarg($url), $out, $code);
    if ($code !== 0) {
        error_log('bookshub blob delete failed: ' . implode("\n", $out));
        return false;
    }
    return true;
}

// Returns a flat list of entries:
//   ['id' => ..., 'name' => ..., 'size' => int, 'url' => ...]
function storage_list() {
    $entries = [];

    if (DRIVER === 'local') {
        global $uploadDir;
        if (!is_dir($uploadDir)) return [];
        $names = array_diff(scandir($uploadDir), ['.', '..']);
        foreach ($names as $name) {
            $path = $uploadDir . $name;
            if (!is_file($path)) continue;
            $entries[] = [
                'id'   => 'uploads/' . $name,
                'name' => $name,
                'size' => (int) filesize($path),
                'url'  => 'uploads/' . rawurlencode($name),
            ];
        }
        return $entries;
    }

    // blob driver: metadata rows from TiDB.
    $conn = storage_connect();
    if (!$conn) {
        $GLOBALS['storage_error'] = '⚠️ Storage backend is unavailable right now. Please try again shortly.';
        return [];
    }
    try {
        $res = $conn->query(
            'SELECT id, pathname, display_name, size_bytes, uploaded_at ' .
            'FROM bookshub_files ORDER BY uploaded_at DESC, id DESC'
        );
        while ($row = $res->fetch_assoc()) {
            $entries[] = [
                'id'   => (string) $row['id'],
                'name' => $row['display_name'],
                'size' => (int) $row['size_bytes'],
                'url'  => BLOB_URL_PREFIX . '/' . $row['pathname'],
            ];
        }
    } catch (mysqli_sql_exception $e) {
        error_log('bookshub list failed: ' . $e->getMessage());
        $GLOBALS['storage_error'] = '⚠️ Could not load the file list right now. Please try again shortly.';
    }
    return $entries;
}

// Deletes one entry. Returns true on success and leaves a human message in
// $GLOBALS['storage_message'].
function storage_delete(string $id) {
    if (DRIVER === 'local') {
        global $uploadDir;
        $file = basename($id);
        $filePath = $uploadDir . $file;

        if (!file_exists($filePath)) {
            $GLOBALS['storage_message'] = "❌ File does not exist: $file";
            return false;
        } elseif (!is_writable($filePath)) {
            $GLOBALS['storage_message'] = "❌ No permission to delete file: $file";
            return false;
        } elseif (unlink($filePath)) {
            $GLOBALS['storage_message'] = "🗑️ File deleted: $file";
            return true;
        }
        $GLOBALS['storage_message'] = "❌ Could not delete file due to unknown error.";
        return false;
    }

    // blob driver: look up the row, delete the blob, then drop the row.
    $conn = storage_connect();
    if (!$conn) {
        $GLOBALS['storage_message'] = '⚠️ Storage backend is unavailable right now. Please try again shortly.';
        return false;
    }
    try {
        $stmt = $conn->prepare('SELECT pathname FROM bookshub_files WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            $GLOBALS['storage_message'] = '❌ File does not exist.';
            return false;
        }

        if (!blob_helper_delete(BLOB_URL_PREFIX . '/' . $row['pathname'])) {
            $GLOBALS['storage_message'] = '❌ Could not delete the file from storage.';
            return false;
        }

        $del = $conn->prepare('DELETE FROM bookshub_files WHERE id = ?');
        $del->bind_param('i', $id);
        $del->execute();
        $del->close();

        $GLOBALS['storage_message'] = '🗑️ File deleted.';
        return true;
    } catch (mysqli_sql_exception $e) {
        error_log('bookshub delete failed: ' . $e->getMessage());
        $GLOBALS['storage_message'] = '❌ Could not delete file due to a storage error.';
        return false;
    }
}

// -----------------------------------------------------------------------------
// JSON action endpoints (blob driver only) — browser -> Vercel Blob direct
// uploads. Handled before any HTML is emitted, then exit.
// -----------------------------------------------------------------------------
if (DRIVER === 'blob'
    && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {

    header('Content-Type: application/json; charset=utf-8');
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) $input = [];
    $action = (string)($input['action'] ?? '');

    $jsonOut = function (bool $ok, string $message, array $extra = []) {
        echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra));
        exit;
    };

    if (empty($_SESSION['unlocked'])) {
        $jsonOut(false, '🔒 Locked. Unlock first.');
    }
    if (!verifyCsrfToken($input['csrf_token'] ?? '')) {
        $jsonOut(false, '❌ Invalid CSRF token!');
    }

    if ($action === 'begin_upload') {
        $name = (string)($input['name'] ?? '');
        $size = (int)($input['size'] ?? 0);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedTypes)) {
            $jsonOut(false, '❌ Invalid file type!');
        }
        if ($size <= 0) {
            $jsonOut(false, '❌ File is empty!');
        }
        if ($size > MAX_UPLOAD) {
            $jsonOut(false, '❌ File is too large. Maximum is ' . humanSize(MAX_UPLOAD) . '.');
        }

        $pathname = 'bookshub/' . bin2hex(random_bytes(8)) . '.' . $ext;
        $_SESSION['pending_uploads'][$pathname] = time() + 600; // 10 min to finish

        $presigned = blob_helper_presign($pathname);
        if (!$presigned) {
            $jsonOut(false, '❌ Could not prepare the upload. Please try again.');
        }

        $jsonOut(true, 'Ready to upload.', [
            'presigned_url' => $presigned,
            'pathname'      => $pathname,
        ]);
    }

    if ($action === 'commit_upload') {
        $pathname = (string)($input['pathname'] ?? '');
        $name = (string)($input['name'] ?? '');
        $size = (int)($input['size'] ?? 0);

        $pending = $_SESSION['pending_uploads'] ?? [];
        $validPending = $pathname !== ''
            && preg_match('#^bookshub/[a-f0-9]{16}\.[a-z0-9]+$#', $pathname)
            && isset($pending[$pathname])
            && $pending[$pathname] >= time();

        if (!$validPending) {
            if (isset($pending[$pathname])) {
                unset($pending[$pathname]);
                $_SESSION['pending_uploads'] = $pending;
            }
            $jsonOut(false, '❌ Upload session expired. Please try again.');
        }
        if ($size <= 0 || $size > MAX_UPLOAD) {
            $jsonOut(false, '❌ Invalid file size.');
        }

        // Keep the user's original name for display (the storage pathname is a
        // server-generated random hex, so there are no path-safety concerns).
        // Strip control characters, trim, and cap at the column's 255 chars.
        $displayName = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $name));
        if ($displayName === '' || mb_strlen($displayName) > 255) {
            $displayName = basename($pathname);
        }

        $conn = storage_connect();
        if (!$conn) {
            $jsonOut(false, '⚠️ Storage backend is unavailable right now.');
        }
        try {
            $stmt = $conn->prepare(
                'INSERT INTO bookshub_files (pathname, display_name, size_bytes) VALUES (?, ?, ?)'
            );
            $stmt->bind_param('ssi', $pathname, $displayName, $size);
            $stmt->execute();
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            error_log('bookshub commit failed: ' . $e->getMessage());
            $jsonOut(false, '❌ Could not save file metadata.');
        }

        unset($_SESSION['pending_uploads'][$pathname]);
        $jsonOut(true, '✅ File uploaded successfully as ' . $displayName . '!');
    }

    $jsonOut(false, '❌ Unknown action.');
}

// Handle secret key unlock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['secret_key'])) {
    if (hash_equals(SECRET_KEY, $_POST['secret_key'])) {
        $_SESSION['unlocked'] = true;
        $_SESSION['message'] = "🔓 Access granted. Upload & delete enabled.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } else {
        $_SESSION['message'] = "❌ Invalid secret key!";
        $_SESSION['unlocked'] = false;
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Handle file upload (local driver only; blob uploads go direct to storage)
if (DRIVER === 'local'
    && $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_FILES['file'])
    && !empty($_SESSION['unlocked'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['message'] = "❌ Invalid CSRF token!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    $fileNameRaw = $_FILES['file']['name'];
    $fileName = sanitizeFileName($fileNameRaw);
    $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    if (!in_array($fileType, $allowedTypes)) {
        $_SESSION['message'] = "❌ Invalid file type!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    $baseName = pathinfo($fileName, PATHINFO_FILENAME);
    $ext = pathinfo($fileName, PATHINFO_EXTENSION);
    $targetFilePath = $uploadDir . $fileName;
    $counter = 1;
    while (file_exists($targetFilePath)) {
        $newFileName = $baseName . "($counter)." . $ext;
        $targetFilePath = $uploadDir . $newFileName;
        $counter++;
    }

    if (move_uploaded_file($_FILES['file']['tmp_name'], $targetFilePath)) {
        $_SESSION['message'] = "✅ File uploaded successfully as " . basename($targetFilePath) . "!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } else {
        $_SESSION['message'] = "❌ Error uploading file!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Handle delete file (requires unlock) — routed through the storage seam
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_file']) && !empty($_SESSION['unlocked'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['message'] = "❌ Invalid CSRF token!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    $ok = storage_delete((string) $_POST['delete_file']);
    $_SESSION['message'] = $GLOBALS['storage_message'] ?? ($ok ? "🗑️ File deleted." : "❌ Could not delete file.");

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

$files = storage_list();

// Surface a friendly storage/DB failure (blob driver) instead of an empty list.
if ($message === '' && !empty($GLOBALS['storage_error'])) {
    $message = $GLOBALS['storage_error'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>BooksHub</title>
<style>
    /* Reset & base */
    * {
        box-sizing: border-box;
    }
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        margin: 40px auto;
        max-width: 900px;
        background: #fff;
        color: #222;
        padding: 0 15px;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }
    h2 {
        font-weight: 800;
        text-align: center;
        font-size: 2.4rem;
        margin-bottom: 30px;
        letter-spacing: 0.05em;
        color: #1a73e8;
        user-select: none;
    }
    p.message {
        font-weight: 600;
        text-align: center;
        margin-bottom: 25px;
        font-size: 1.1rem;
        color: #555;
        user-select: none;
        min-height: 1.4em;
        transition: color 0.3s ease;
    }
    /* Unlock form */
    form.unlock-form {
        max-width: 360px;
        margin: 0 auto 40px;
        padding: 25px 30px;
        border: 1px solid #cfd8dc;
        border-radius: 12px;
        background: #f7f9fc;
        box-shadow: 0 4px 15px rgba(26, 115, 232, 0.15);
    }
    form.unlock-form input[type="password"] {
        width: 100%;
        padding: 14px 18px;
        font-size: 1rem;
        border: 2px solid #cfd8dc;
        border-radius: 10px;
        transition: border-color 0.3s ease;
    }
    form.unlock-form input[type="password"]:focus {
        border-color: #1a73e8;
        outline: none;
        box-shadow: 0 0 8px #1a73e8aa;
    }
    form.unlock-form button {
        margin-top: 18px;
        width: 100%;
        padding: 14px 0;
        background: #1a73e8;
        border: none;
        border-radius: 10px;
        color: white;
        font-weight: 700;
        font-size: 1.1rem;
        cursor: pointer;
        transition: background 0.3s ease;
        user-select: none;
    }
    form.unlock-form button:hover {
        background: #155bb5;
    }

    /* Upload form */
    form.upload-form {
        text-align: center;
        margin-bottom: 45px;
        background: #f7f9fc;
        border-radius: 14px;
        padding: 30px 25px;
        box-shadow: 0 3px 18px rgb(26 115 232 / 0.2);
    }
    form.upload-form input[type="file"] {
        border-radius: 12px;
        border: 2px solid #cfd8dc;
        padding: 15px 20px;
        width: 60%;
        max-width: 360px;
        cursor: pointer;
        transition: border-color 0.3s ease;
        font-size: 1rem;
        user-select: none;
    }
    form.upload-form input[type="file"]:hover {
        border-color: #1a73e8;
    }
    form.upload-form input[type="file"]:focus {
        border-color: #1a73e8;
        outline: none;
        box-shadow: 0 0 8px #1a73e8aa;
    }
    form.upload-form button {
        margin-top: 22px;
        padding: 14px 30px;
        background: #1a73e8;
        border-radius: 14px;
        color: white;
        border: none;
        font-size: 1.1rem;
        font-weight: 700;
        cursor: pointer;
        user-select: none;
        transition: background 0.3s ease;
    }
    form.upload-form button:hover {
        background: #155bb5;
    }

    /* Table styling */
    table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 10px;
        background: transparent;
    }
    thead tr {
        background: none;
    }
    th {
        text-align: left;
        padding: 10px 18px 6px 18px;
        font-weight: 700;
        color: #444;
        font-size: 1rem;
        user-select: none;
        letter-spacing: 0.02em;
    }
    tbody tr {
        background: #f7f9fc;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgb(0 0 0 / 0.05);
        transition: background 0.3s ease;
    }
    tbody tr:hover {
        background: #e5f0ff;
    }
    tbody tr td {
        padding: 16px 18px;
        vertical-align: middle;
        font-size: 1rem;
        color: #222;
        border: none;
    }
    tbody tr td:first-child {
        font-weight: 600;
        word-break: break-word;
    }
    /* Prevent dropdown clipping */
    tbody tr td.action-menu {
        position: relative;
        white-space: nowrap;
        overflow: visible !important;
        padding-right: 24px;
        width: 60px;
        text-align: right;
    }

    /* Dropdown menu styles */
    .action-menu {
        user-select: none;
    }
    .menu-checkbox {
        display: none;
    }
    .menu-btn {
        font-size: 22px;
        color: #777;
        cursor: pointer;
        user-select: none;
        transition: color 0.25s ease;
        display: inline-block;
        padding: 0 6px;
        line-height: 1;
        border-radius: 8px;
        user-select:none;
    }
    .menu-btn:hover, .menu-checkbox:checked + .menu-btn {
        color: #1a73e8;
        background-color: #e7f0fe;
    }
    .dropdown-menu {
        position: absolute;
        right: 4px;
        top: 36px;
        background: white;
        border-radius: 10px;
        box-shadow: 0 12px 24px rgb(0 0 0 / 0.12);
        min-width: 140px;
        overflow: hidden;
        opacity: 0;
        pointer-events: none;
        transform: translateY(-15px);
        transition:
            opacity 0.3s ease,
            transform 0.3s ease;
        z-index: 9999;
    }
    .menu-checkbox:checked + .menu-btn + .dropdown-menu {
        opacity: 1;
        pointer-events: auto;
        transform: translateY(0);
    }

    .dropdown-menu a,
    .dropdown-menu form button {
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        padding: 12px 18px;
        font-size: 1rem;
        font-weight: 600;
        color: #222;
        background: none;
        border: none;
        cursor: pointer;
        text-decoration: none;
        user-select: none;
        transition: background-color 0.2s ease;
    }
    .dropdown-menu a:hover,
    .dropdown-menu form button:hover {
        background-color: #e7f0fe;
        color: #1a73e8;
    }
    .dropdown-menu form button {
        color: #d93025;
        justify-content: flex-start;
    }

    /* Icons (Unicode) */
    .icon-download::before {
        content: "⬇️";
        font-size: 1.2rem;
        line-height: 1;
    }
    .icon-delete::before {
        content: "🗑️";
        font-size: 1.2rem;
        line-height: 1;
    }

    /* Responsive */
    @media (max-width: 600px) {
        form.upload-form input[type="file"] {
            width: 90%;
        }
        form.upload-form button {
            width: 90%;
            font-size: 1rem;
        }
        table tbody tr td:first-child {
            font-size: 0.9rem;
        }
        .dropdown-menu {
            min-width: 120px;
        }
    }
</style>
</head>
<body>

<h2>Secure File Upload & Download</h2>

<?php if ($message): ?>
    <p class="message"><?=htmlspecialchars($message)?></p>
<?php else: ?>
    <p class="message">&nbsp;</p>
<?php endif; ?>

<?php if (empty($_SESSION['unlocked'])): ?>
    <form method="post" class="unlock-form" autocomplete="off" novalidate>
        <input type="password" name="secret_key" placeholder="Enter secret key" required autocomplete="new-password" />
        <button type="submit" aria-label="Unlock upload and delete features">Unlock</button>
    </form>
<?php else: ?>
    <form action="" method="post" enctype="multipart/form-data" autocomplete="off" class="upload-form" novalidate>
        <input type="hidden" name="csrf_token" value="<?=csrfToken()?>" />
        <input type="file" name="file" required aria-label="Select file to upload" />
        <button type="submit" aria-label="Upload selected file">Upload File</button>
    </form>
<?php endif; ?>

<table role="grid" aria-label="Uploaded files">
    <thead>
        <tr>
            <th scope="col">File Name</th>
            <th scope="col">Size</th>
            <th scope="col" style="text-align:right; width:70px;">Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($files)): ?>
        <tr><td colspan="3" style="text-align:center; font-style: italic; color: #666;">No files uploaded yet.</td></tr>
    <?php else: ?>
        <?php foreach ($files as $file): ?>
            <tr>
                <td><?=htmlspecialchars($file['name'])?></td>
                <td><?=htmlspecialchars(humanSize($file['size']))?></td>
                <td class="action-menu">
                    <input type="checkbox" id="menu-<?=md5($file['id'])?>" class="menu-checkbox" />
                    <label for="menu-<?=md5($file['id'])?>" class="menu-btn" aria-haspopup="true" aria-expanded="false" aria-label="Actions for <?=htmlspecialchars($file['name'])?>">⋮</label>
                    <div class="dropdown-menu" role="menu" aria-label="Actions for <?=htmlspecialchars($file['name'])?>">
                        <a href="<?=htmlspecialchars($file['url'])?>" download role="menuitem" tabindex="-1" class="icon-download">Download</a>
                        <?php if (!empty($_SESSION['unlocked'])): ?>
                            <form action="" method="post" onsubmit="return confirm('Delete <?=addslashes(htmlspecialchars($file['name']))?>?');" role="menuitem" tabindex="-1" style="margin:0;">
                                <input type="hidden" name="csrf_token" value="<?=csrfToken()?>" />
                                <input type="hidden" name="delete_file" value="<?=htmlspecialchars($file['id'])?>" />
                                <button type="submit" class="icon-delete">Delete</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<?php if (DRIVER === 'blob'): ?>
<script>
(function () {
    var form = document.querySelector('form.upload-form');
    if (!form) return;

    var messageEl = document.querySelector('p.message');
    var csrfEl = form.querySelector('input[name="csrf_token"]');
    var fileEl = form.querySelector('input[type="file"]');
    var btn = form.querySelector('button');
    var allowed = <?=json_encode($allowedTypes)?>;
    var maxUpload = <?=(int) MAX_UPLOAD?>;

    function showMessage(text) {
        if (messageEl) messageEl.textContent = text;
    }

    function postJson(payload) {
        return fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        }).then(function (r) { return r.json(); });
    }

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        if (!fileEl || !fileEl.files || !fileEl.files.length) {
            showMessage('❌ Please choose a file first.');
            return;
        }

        var file = fileEl.files[0];
        var ext = (file.name.split('.').pop() || '').toLowerCase();
        if (allowed.indexOf(ext) === -1) {
            showMessage('❌ Invalid file type!');
            return;
        }
        if (file.size <= 0) {
            showMessage('❌ File is empty!');
            return;
        }
        if (file.size > maxUpload) {
            showMessage('❌ File is too large (' + (file.size / 1048576).toFixed(1) +
                ' MB). Maximum is ' + (maxUpload / 1048576).toFixed(0) + ' MB.');
            return;
        }

        var csrf = csrfEl ? csrfEl.value : '';
        if (btn) btn.disabled = true;
        showMessage('⏫ Uploading…');

        postJson({ action: 'begin_upload', csrf_token: csrf, name: file.name, size: file.size })
            .then(function (data) {
                if (!data.ok) throw new Error(data.message || 'Could not start the upload.');
                return fetch(data.presigned_url, { method: 'PUT', body: file })
                    .then(function (res) {
                        if (!res.ok) {
                            throw new Error('Upload to storage failed (' + res.status + ').');
                        }
                        return postJson({
                            action: 'commit_upload',
                            csrf_token: csrf,
                            pathname: data.pathname,
                            name: file.name,
                            size: file.size
                        });
                    });
            })
            .then(function (data) {
                if (!data.ok) throw new Error(data.message || 'Could not save the file.');
                showMessage(data.message || '✅ File uploaded successfully!');
                location.reload();
            })
            .catch(function (err) {
                if (btn) btn.disabled = false;
                showMessage('❌ ' + (err && err.message ? err.message : 'Upload failed.'));
            });
    });
})();
</script>
<?php endif; ?>

</body>
</html>
