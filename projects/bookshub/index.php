<?php
session_start();

// CONFIG
define('SECRET_KEY', 'Virat Kohli');
$uploadDir = __DIR__ . '/uploads/';
$allowedTypes = ['jpg', 'png', 'pdf', 'txt', 'zip', 'xlsx', 'csv'];
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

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

// Handle file upload (requires unlock)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file']) && !empty($_SESSION['unlocked'])) {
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

// Handle delete file (requires unlock)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_file']) && !empty($_SESSION['unlocked'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['message'] = "❌ Invalid CSRF token!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // Use filename exactly as passed in hidden input (already sanitized on upload)
    $fileToDelete = basename($_POST['delete_file']);
    $filePath = $uploadDir . $fileToDelete;

    if (!file_exists($filePath)) {
        $_SESSION['message'] = "❌ File does not exist: $fileToDelete";
    } elseif (!is_writable($filePath)) {
        $_SESSION['message'] = "❌ No permission to delete file: $fileToDelete";
    } elseif (unlink($filePath)) {
        $_SESSION['message'] = "🗑️ File deleted: $fileToDelete";
    } else {
        $_SESSION['message'] = "❌ Could not delete file due to unknown error.";
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

$files = array_diff(scandir($uploadDir), ['.', '..']);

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
            <th scope="col" style="text-align:right; width:70px;">Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($files)): ?>
        <tr><td colspan="2" style="text-align:center; font-style: italic; color: #666;">No files uploaded yet.</td></tr>
    <?php else: ?>
        <?php foreach ($files as $file): ?>
            <?php $fileUrl = 'uploads/' . rawurlencode($file); ?>
            <tr>
                <td><?=htmlspecialchars($file)?></td>
                <td class="action-menu">
                    <input type="checkbox" id="menu-<?=md5($file)?>" class="menu-checkbox" />
                    <label for="menu-<?=md5($file)?>" class="menu-btn" aria-haspopup="true" aria-expanded="false" aria-label="Actions for <?=htmlspecialchars($file)?>">⋮</label>
                    <div class="dropdown-menu" role="menu" aria-label="Actions for <?=htmlspecialchars($file)?>">
                        <a href="<?= $fileUrl ?>" download role="menuitem" tabindex="-1" class="icon-download">Download</a>
                        <?php if (!empty($_SESSION['unlocked'])): ?>
                            <form action="" method="post" onsubmit="return confirm('Delete <?=addslashes(htmlspecialchars($file))?>?');" role="menuitem" tabindex="-1" style="margin:0;">
                                <input type="hidden" name="csrf_token" value="<?=csrfToken()?>" />
                                <input type="hidden" name="delete_file" value="<?=htmlspecialchars($file)?>" />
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

</body>
</html>