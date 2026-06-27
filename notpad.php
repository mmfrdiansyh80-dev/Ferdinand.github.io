<?php
// Memulai session PHP untuk mendeteksi status login
session_start();

// PASSWORD KUNCI UTAMA
define('PASSWORD_NOTEPAD', 'SKRrillex12');

// 1. Proses Logout / Sign Out
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['logged_in']);
    session_destroy();
    header("Location: notpad.php");
    exit;
}

// 2. Proses Validasi Form Sign In (Login)
$error_login = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_submit'])) {
    $input_password = $_POST['notepad_password'] ?? '';
    if ($input_password === PASSWORD_NOTEPAD) {
        $_SESSION['logged_in'] = true;
        header("Location: notpad.php");
        exit;
    } else {
        $error_login = "❌ Password Salah! Akses Notepad Ditolak.";
    }
}

// =========================================================================
// JIKA BELUM LOGIN: TAMPILKAN LAYAR SIGN IN
// =========================================================================
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - Smart Notepad</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #1a202c; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-card { background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.3); width: 100%; max-width: 380px; text-align: center; box-sizing: border-box; }
        .login-card h2 { margin: 0 0 10px 0; color: #2d3748; font-size: 24px; }
        .login-card p { color: #718096; font-size: 14px; margin-bottom: 25px; }
        .password-container { position: relative; width: 100%; margin-bottom: 15px; }
        input[type="password"], input[type="text"].pwd-input { width: 100%; padding: 12px 45px 12px 15px; border: 2px solid #cbd5e0; border-radius: 6px; box-sizing: border-box; font-size: 15px; text-align: center; }
        input:focus { border-color: #3182ce; outline: none; }
        .toggle-password { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; font-size: 18px; user-select: none; color: #718096; }
        .btn-login { background: #3182ce; color: #fff; border: none; width: 100%; padding: 12px; border-radius: 6px; font-size: 16px; font-weight: bold; cursor: pointer; }
        .btn-login:hover { background: #2b6cb0; }
        .error-msg { color: #e53e3e; font-size: 13px; margin-bottom: 15px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="login-card">
        <h2>🔒 Notepad Terkunci</h2>
        <p>Silakan masukkan password untuk mengakses data</p>
        <?php if (!empty($error_login)): ?>
            <div class="error-msg"><?= $error_login ?></div>
        <?php endif; ?>
        <form action="notpad.php" method="POST">
            <div class="password-container">
                <input type="password" id="notepadPassword" name="notepad_password" placeholder="Masukkan Password Anda" required autocomplete="off" autofocus>
                <span class="toggle-password" id="eyeIcon" onclick="togglePasswordVisibility()">👁️</span>
            </div>
            <button type="submit" name="login_submit" class="btn-login">Masuk Aplikasi</button>
        </form>
    </div>
    <script>
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById("notepadPassword");
            const eyeIcon = document.getElementById("eyeIcon");
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                eyeIcon.innerText = "🙈";
            } else {
                passwordInput.type = "password";
                eyeIcon.innerText = "👁️";
            }
        }
    </script>
</body>
</html>
<?php 
    exit;
} 

// =========================================================================
// JIKA SUDAH BERHASIL LOGIN: CODINGAN UTAMA NOTEPAD MULTI-TAB
// =========================================================================

$upload_dir = 'uploads/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$db_file = 'notes_db.json';
$notes = [];
if (file_exists($db_file)) {
    $notes = json_decode(file_get_contents($db_file), true) ?? [];
}

// PROSES BACKGROUND AJAX (ANTI-RELOAD)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'save_order') {
    $input_data = json_decode(file_get_contents('php://input'), true);
    $new_order_ids = $input_data['order'] ?? [];
    
    if (!empty($new_order_ids)) {
        $ordered_notes = [];
        foreach ($new_order_ids as $id) {
            foreach ($notes as $note) {
                if ($note['id'] == $id) {
                    $ordered_notes[] = $note;
                    break;
                }
            }
        }
        foreach ($notes as $note) {
            if (!in_array($note['id'], $new_order_ids)) {
                $ordered_notes[] = $note;
            }
        }
        file_put_contents($db_file, json_encode(array_values($ordered_notes), JSON_PRETTY_PRINT));
        echo "success";
    }
    exit;
}

if (isset($_GET['action'])) {
    $action = $_GET['action'];

    // AJAX 1: Ubah Nama Folder Massal
    if ($action === 'rename_folder' && isset($_GET['old']) && isset($_GET['new']) && isset($_GET['type'])) {
        $old_folder = trim($_GET['old']);
        $new_folder = trim($_GET['new']);
        $type = trim($_GET['type']);
        
        if (!empty($new_folder)) {
            foreach ($notes as &$note) {
                $current_folder = $note['folder'] ?? 'Umum / Tanpa Grup';
                if ($current_folder === $old_folder) {
                    if ($type === 'semua' || 
                       ($type === 'tulisan' && empty($note['photos']) && empty($note['videos']) && empty($note['docs']) && empty($note['link'])) ||
                       ($type === 'galeri' && !empty($note['photos'])) ||
                       ($type === 'vid' && !empty($note['videos'])) ||
                       ($type === 'dokumen' && !empty($note['docs']))) {
                        $note['folder'] = htmlspecialchars($new_folder);
                    }
                }
            }
            file_put_contents($db_file, json_encode(array_values($notes), JSON_PRETTY_PRINT));
            echo "success";
        }
        exit;
    }

    // AJAX 2: Hapus Seluruh Folder beserta Isinya
    if ($action === 'delete_folder' && isset($_GET['folder']) && isset($_GET['type'])) {
        $target_folder = trim($_GET['folder']);
        $type = trim($_GET['type']);
        
        foreach ($notes as $key => $note) {
            $current_folder = $note['folder'] ?? 'Umum / Tanpa Grup';
            if ($current_folder === $target_folder) {
                if ($type === 'semua' || 
                   ($type === 'tulisan' && empty($note['photos']) && empty($note['videos']) && empty($note['docs']) && empty($note['link'])) ||
                   ($type === 'galeri' && !empty($note['photos'])) ||
                   ($type === 'vid' && !empty($note['videos'])) ||
                   ($type === 'dokumen' && !empty($note['docs']))) {
                    
                    if (!empty($note['photos']) && is_array($note['photos'])) {
                        foreach ($note['photos'] as $p) { if (file_exists($upload_dir . $p)) { @unlink($upload_dir . $p); } }
                    }
                    if (!empty($note['videos']) && is_array($note['videos'])) {
                        foreach ($note['videos'] as $v) { if (file_exists($upload_dir . $v)) { @unlink($upload_dir . $v); } }
                    }
                    if (!empty($note['docs']) && is_array($note['docs'])) {
                        foreach ($note['docs'] as $d) { if (file_exists($upload_dir . $d)) { @unlink($upload_dir . $d); } }
                    }
                    unset($notes[$key]);
                }
            }
        }
        file_put_contents($db_file, json_encode(array_values($notes), JSON_PRETTY_PRINT));
        echo "success";
        exit;
    }

    // AJAX 3: Ubah Judul Catatan/File
    if ($action === 'rename_title' && isset($_GET['id']) && isset($_GET['new'])) {
        $target_id = (int)$_GET['id'];
        $new_title = trim($_GET['new']);
        if (!empty($new_title)) {
            foreach ($notes as &$note) {
                if ($note['id'] == $target_id) {
                    $note['title'] = htmlspecialchars($new_title);
                    break;
                }
            }
            file_put_contents($db_file, json_encode(array_values($notes), JSON_PRETTY_PRINT));
            echo "success";
        }
        exit;
    }
}

// Daftar folder unik untuk dropdown
$existing_folders = [];
foreach ($notes as $n) {
    $f = $n['folder'] ?? 'Umum / Tanpa Grup';
    if (!in_array($f, $existing_folders)) { $existing_folders[] = $f; }
}

// Edit Form Utama
$edit_note = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $edit_id = (int)$_GET['id'];
    foreach ($notes as $note) {
        if ($note['id'] == $edit_id) { $edit_note = $note; break; }
    }
}

// Proses Hapus Catatan Tunggal
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delete_id = (int)$_GET['id'];
    foreach ($notes as $note) {
        if ($note['id'] == $delete_id) {
            if (!empty($note['photos']) && is_array($note['photos'])) {
                foreach ($note['photos'] as $photo) { if (file_exists($upload_dir . $photo)) { @unlink($upload_dir . $photo); } }
            }
            if (!empty($note['videos']) && is_array($note['videos'])) {
                foreach ($note['videos'] as $video) { if (file_exists($upload_dir . $video)) { @unlink($upload_dir . $video); } }
            }
            if (!empty($note['docs']) && is_array($note['docs'])) {
                foreach ($note['docs'] as $doc) { if (file_exists($upload_dir . $doc)) { @unlink($upload_dir . $doc); } }
            }
            break;
        }
    }
    $notes = array_filter($notes, function($note) use ($delete_id) { return $note['id'] != $delete_id; });
    file_put_contents($db_file, json_encode(array_values($notes), JSON_PRETTY_PRINT));
    header("Location: notpad.php");
    exit;
}

// Proses jika Form Utama disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = !empty(trim($_POST['title'])) ? $_POST['title'] : 'Catatan Tanpa Judul';
    $content = !empty(trim($_POST['content'])) ? $_POST['content'] : '(Tidak ada isi catatan)';
    $link = $_POST['link'] ?? '';
    $id = $_POST['id'] ?? '';

    $new_folder_input = trim($_POST['new_folder'] ?? '');
    $selected_folder = $_POST['select_folder'] ?? '';
    
    if (!empty($new_folder_input)) { $folder_name = htmlspecialchars($new_folder_input); } 
    elseif (!empty($selected_folder)) { $folder_name = htmlspecialchars($selected_folder); } 
    else { $folder_name = 'Umum / Tanpa Grup'; }

    $uploaded_photos = [];
    $uploaded_videos = [];
    $uploaded_docs = [];

    // Upload Foto
    if (isset($_FILES['photos']) && is_array($_FILES['photos']['name'])) {
        $file_count = count($_FILES['photos']['name']);
        for ($i = 0; $i < $file_count; $i++) {
            if ($_FILES['photos']['error'][$i] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['photos']['tmp_name'][$i];
                $file_orig_name = basename($_FILES['photos']['name'][$i]);
                $photo_name = time() . '_img_' . rand(100,999) . '_' . $file_orig_name;
                if (move_uploaded_file($file_tmp, $upload_dir . $photo_name)) { $uploaded_photos[] = $photo_name; }
            }
        }
    }

    // Upload Video
    if (isset($_FILES['videos']) && is_array($_FILES['videos']['name'])) {
        $video_count = count($_FILES['videos']['name']);
        for ($i = 0; $i < $video_count; $i++) {
            if ($_FILES['videos']['error'][$i] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['videos']['tmp_name'][$i];
                $file_orig_name = basename($_FILES['videos']['name'][$i]);
                $video_name = time() . '_vid_' . rand(100,999) . '_' . $file_orig_name;
                if (move_uploaded_file($file_tmp, $upload_dir . $video_name)) { $uploaded_videos[] = $video_name; }
            }
        }
    }

    // Upload Dokumen
    if (isset($_FILES['docs']) && is_array($_FILES['docs']['name'])) {
        $doc_count = count($_FILES['docs']['name']);
        for ($i = 0; $i < $doc_count; $i++) {
            if ($_FILES['docs']['error'][$i] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['docs']['tmp_name'][$i];
                $file_orig_name = basename($_FILES['docs']['name'][$i]);
                $doc_name = time() . '_doc_' . rand(100,999) . '_' . $file_orig_name;
                if (move_uploaded_file($file_tmp, $upload_dir . $doc_name)) { $uploaded_docs[] = $doc_name; }
            }
        }
    }

    if (!empty($id)) {
        $update_id = (int)$id;
        foreach ($notes as &$note) {
            if ($note['id'] == $update_id) {
                $note['title'] = htmlspecialchars($title);
                $note['content'] = nl2br(htmlspecialchars(str_replace(['<br />', '<br>'], '', $content)));
                $note['link'] = filter_var($link, FILTER_VALIDATE_URL) ? $link : '';
                $note['folder'] = $folder_name;
                if (!empty($uploaded_photos)) { $note['photos'] = array_merge($note['photos'] ?? [], $uploaded_photos); }
                if (!empty($uploaded_videos)) { $note['videos'] = array_merge($note['videos'] ?? [], $uploaded_videos); }
                if (!empty($uploaded_docs)) { $note['docs'] = array_merge($note['docs'] ?? [], $uploaded_docs); }
                break;
            }
        }
    } else {
        $new_note = [
            'id' => time() . rand(10,99),
            'title' => htmlspecialchars($title),
            'content' => nl2br(htmlspecialchars($content)),
            'link' => filter_var($link, FILTER_VALIDATE_URL) ? $link : '',
            'folder' => $folder_name,
            'photos' => $uploaded_photos, 
            'videos' => $uploaded_videos,
            'docs' => $uploaded_docs,
            'created_at' => date('Y-m-d H:i:s')
        ];
        array_unshift($notes, $new_note); 
    }

    file_put_contents($db_file, json_encode(array_values($notes), JSON_PRETTY_PRINT));
    header("Location: notpad.php");
    exit;
}

// Urutkan formasi data awal
$grouped_notes = [];
foreach ($notes as $note) {
    if (empty($note['link'])) {
        $f = $note['folder'] ?? 'Umum / Tanpa Grup';
        $grouped_notes[$f][] = $note;
    }
}

$grouped_text_only_notes = [];
foreach ($notes as $note) {
    if (empty($note['photos']) && empty($note['videos']) && empty($note['docs']) && empty($note['link'])) {
        $f = $note['folder'] ?? 'Umum / Tanpa Grup';
        $grouped_text_only_notes[$f][] = $note;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Notepad Premium PHP</title>
    <style>
        :root {
            --bg-body: #f4f6f9;
            --text-main: #333333;
            --bg-card: #ffffff;
            --border-color: #e2e8f0;
            --text-sub: #718096;
            --bg-wrapper: #edf2f7;
            --text-folder: #2b6cb0;
        }

        [data-theme="dark"] {
            --bg-body: #121824;
            --text-main: #e2e8f0;
            --bg-card: #1e2538;
            --border-color: #2d3748;
            --text-sub: #a0aec0;
            --bg-wrapper: #1a202c;
            --text-folder: #63b3ed;
        }

        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: var(--bg-body); margin: 0; padding: 20px; color: var(--text-main); transition: background 0.3s, color 0.3s; }
        .container { max-width: 900px; margin: 0 auto; position: relative; }
        
        .app-header-grid { 
            display: grid; 
            grid-template-columns: 1fr auto 1fr; 
            align-items: center; 
            margin-bottom: 5px; 
            padding-bottom: 10px;
            width: 100%;
        }
        
        .app-watermark { 
            font-size: 14px; 
            font-weight: 500; 
            color: var(--text-sub); 
            opacity: 0.9; 
            user-select: none;
            text-align: left;
        }
        
        h1 { 
            margin: 0; 
            color: var(--text-main); 
            font-size: 30px; 
            display: flex; 
            align-items: center; 
            justify-content: center;
            gap: 10px; 
            white-space: nowrap;
        }
        
        .header-nav-right { 
            display: flex; 
            gap: 10px; 
            align-items: center; 
            justify-content: flex-end;
        }

        .sub-title { text-align: center; color: var(--text-sub); margin-bottom: 30px; font-size: 14px; }
        .notepad-form, .note-card { background: var(--bg-card); padding: 25px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 25px; border: 1px solid var(--border-color); }
        .notepad-form h3 { margin-top: 0; color: var(--text-main); border-bottom: 2px solid var(--border-color); padding-bottom: 10px; }
        
        input[type="text"], textarea, select, input[type="date"] { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-main); border-radius: 6px; box-sizing: border-box; font-size: 14px; }
        textarea { height: 140px; resize: vertical; }
        .folder-flex { display: flex; gap: 15px; width: 100%; }
        .btn-submit { background: #3182ce; color: #fff; border: none; padding: 12px 25px; border-radius: 6px; cursor: pointer; font-size: 15px; font-weight: bold; }
        .btn-submit:hover { background: #2b6cb0; }
        .btn-logout { background: #e53e3e; color: #fff; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-weight: bold; font-size: 13px; border: none; cursor: pointer; }
        .btn-logout:hover { background: #c53030; }
        .btn-theme-toggle { background: var(--bg-card); color: var(--text-main); border: 1px solid var(--border-color); padding: 8px 14px; border-radius: 6px; font-size: 14px; cursor: pointer; font-weight: bold; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }

        .filter-panel { background: var(--bg-card); padding: 15px 20px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 20px; display: flex; gap: 15px; align-items: center; flex-wrap: wrap; box-shadow: 0 2px 4px rgba(0,0,0,0.02); position: relative; }
        .filter-group { display: flex; align-items: center; gap: 8px; position: relative; }
        .filter-group label { font-size: 13px; font-weight: bold; color: var(--text-sub); white-space: nowrap; }
        .filter-group select, .filter-group input[type="date"], .filter-group input[type="text"] { padding: 8px 12px; margin: 0; width: auto; font-size: 13px; }
        
        .filter-group input[type="text"].search-box-input { width: 240px; background: var(--bg-card); color: var(--text-main); border: 1px solid var(--border-color); }
        
        .search-suggestions-dropdown {
            position: absolute;
            top: 100%;
            left: 110px; 
            width: 280px;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-top: none;
            border-radius: 0 0 6px 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.18);
            z-index: 999;
            max-height: 250px;
            overflow-y: auto;
            display: none;
            padding: 0;
            margin: 0;
            list-style: none;
        }
        .search-suggestions-dropdown li {
            padding: 10px 12px;
            font-size: 13px;
            cursor: pointer;
            color: var(--text-main);
            border-bottom: 1px solid var(--border-color);
            transition: background 0.15s;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .search-suggestions-dropdown li:last-child { border-bottom: none; }
        .search-suggestions-dropdown li:hover {
            background: #3182ce;
            color: #ffffff;
        }

        .btn-reset-filter { background: var(--border-color); border: none; color: var(--text-main); padding: 8px 14px; border-radius: 6px; font-size: 13px; font-weight: bold; cursor: pointer; }

        .preview-container { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
        .preview-container img, .preview-container video, .preview-box { width: 100px; height: 100px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border-color); padding: 3px; background: var(--bg-card); font-size: 10px; display: flex; justify-content: center; align-items: center; text-align: center; word-break: break-all; color: var(--text-main); font-weight: bold; }
        
        .tabs-container { display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid var(--border-color); padding-bottom: 10px; flex-wrap: wrap; }
        .tab-btn { background: var(--border-color); border: none; padding: 10px 18px; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; color: var(--text-sub); }
        .tab-btn.active { background: #3182ce; color: #fff; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        .grup-wrapper { background: var(--bg-wrapper); padding: 15px; border-radius: 10px; margin-bottom: 20px; border: 1px solid var(--border-color); transition: transform 0.15s; }
        .grup-header { display: flex; justify-content: space-between; align-items: center; font-weight: bold; font-size: 16px; color: var(--text-folder); padding: 5px 0; }
        
        .drag-folder-handle { cursor: grab; padding: 5px; display: inline-flex; align-items: center; }
        .drag-folder-handle:active { cursor: grabbing; }

        .editable-folder-title, .editable-note-title { cursor: pointer; padding: 4px 8px; border-radius: 4px; transition: background 0.1s; border: 1px solid transparent; display: inline-block; color: var(--text-folder); }
        .editable-folder-title:hover, .editable-note-title:hover { background: var(--border-color); border: 1px dashed var(--text-sub); }

        .grup-actions { display: flex; gap: 8px; align-items: center; }
        .grup-body { display: none; margin-top: 15px; padding: 10px; background: rgba(0,0,0,0.02); border-radius: 8px; }
        [data-theme="dark"] .grup-body { background: rgba(255,255,255,0.02); }
        .grup-body.is-open { display: block !important; }

        .note-grid { display: grid; grid-template-columns: 1fr; gap: 15px; }
        .note-card, .album-section { background: var(--bg-card); padding: 20px; border-radius: 8px; border: 1px solid var(--border-color); }
        
        /* FIX CSS: Mengunci kursor grab HANYA ke judul aslinya, area luar kartu kembali normal */
        .drag-file-title-handle { cursor: default; display: block; flex-grow: 1; user-select: none; }
        .editable-note-title, .album-title { cursor: grab !important; }
        .editable-note-title:active, .album-title:active { cursor: grabbing !important; }

        .dragging-item { opacity: 0.4; border: 2px dashed #3182ce !important; background: #ebf8ff !important; }

        .note-header-block { display: flex; justify-content: space-between; align-items: center; user-select: none; }
        .meta-info { font-size: 12px; color: var(--text-sub); margin-top: 5px; padding-left: 8px; }
        
        .note-body-content { display: none; margin-top: 20px; padding-top: 15px; border-top: 1px dashed var(--border-color); }
        .note-body-content.is-open { display: block !important; }
        
        .album-header { display: flex; justify-content: space-between; align-items: center; }
        .album-content { display: none; margin-top: 15px; padding-top: 15px; border-top: 1px dashed var(--border-color); }
        .album-content.is-open { display: block !important; }

        .btn-toggle-note, .btn-toggle-grup, .btn-toggle-album { background: var(--bg-card); color: var(--text-main); border: 1px solid var(--border-color); padding: 6px 14px; border-radius: 5px; font-size: 12px; font-weight: bold; cursor: pointer; position: relative; }
        .btn-delete-folder { background: #f56565; color: #fff; border: none; padding: 6px 12px; border-radius: 5px; font-size: 12px; font-weight: bold; cursor: pointer; }

        .note-link { display: inline-block; margin-top: 15px; color: #3182ce; text-decoration: none; font-weight: bold; background: #ebf8ff; padding: 8px 15px; border-radius: 5px; }
        [data-theme="dark"] .note-link { background: #1e3a8a; color: #63b3ed; }
        .note-gallery { display: flex; flex-wrap: wrap; gap: 15px; margin-top: 15px; }
        
        .gallery-item { display: flex; flex-direction: column; align-items: center; background: var(--bg-body); padding: 8px; border-radius: 8px; border: 1px solid var(--border-color); width: 170px; }
        .note-img { width: 100%; height: 120px; object-fit: cover; border-radius: 6px; transition: transform 0.2s; }
        .note-img:hover { transform: scale(1.04); cursor: pointer; }
        
        .video-item { display: flex; flex-direction: column; align-items: center; background: var(--bg-body); padding: 10px; border-radius: 8px; border: 1px solid var(--border-color); width: 240px; }
        .note-video { width: 100%; height: 140px; border-radius: 6px; background: #000; outline: none; }
        
        .doc-item { display: flex; flex-direction: column; align-items: center; background: var(--bg-card); padding: 12px; border-radius: 8px; border: 1px solid var(--border-color); width: 180px; text-align: center; }
        .doc-icon { font-size: 40px; margin-bottom: 5px; }
        .doc-name-text { font-size: 12px; color: var(--text-main); font-weight: bold; width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-bottom: 8px; }

        .link-table { width: 100%; border-collapse: collapse; background: var(--bg-card); border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .link-table th, .link-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid var(--border-color); color: var(--text-main); }
        .link-table th { background: var(--bg-wrapper); color: var(--text-main); font-size: 14px; }
        
        .link-table code { cursor: pointer; padding: 4px 8px; background: rgba(229, 62, 62, 0.1); border-radius: 4px; transition: background 0.2s; }
        .link-table code:hover { background: rgba(229, 62, 62, 0.2); }

        .action-bar { margin-top: 20px; padding-top: 15px; border-top: 1px solid var(--border-color); display: flex; gap: 10px; }
        .btn-edit { background: #ecc94b; color: #fff; border: none; padding: 6px 14px; border-radius: 4px; font-size: 13px; font-weight: bold; text-decoration: none; }
        .btn-delete { background: #f56565; color: #fff; border: none; padding: 6px 14px; border-radius: 4px; font-size: 13px; font-weight: bold; text-decoration: none; }
    </style>
</head>
<body>

<div class="container">
    <div class="app-header-grid">
        <div class="app-watermark">Dibuat oleh _eymefrd26_</div>
        <h1>📝 Notepad Super Premium</h1>
        <div class="header-nav-right">
            <button class="btn-theme-toggle" id="themeToggleBtn" onclick="toggleThemeSystem()">☀️ Light Mode</button>
            <a href="notpad.php?action=logout" class="btn-logout" onclick="return confirm('Apakah Anda yakin ingin keluar?')">🚪 Sign Out</a>
        </div>
    </div>

    <div class="sub-title">Mendukung Penyimpanan Massal 100 GB, Multi-Upload File Terstruktur</div>
    
    <!-- FORM UTAMA -->
    <div class="notepad-form">
        <h3><?= $edit_note ? '✏️ Mode Ubah Data Catatan' : '✏️ Tulis Catatan Baru' ?></h3>
        <form action="notpad.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $edit_note['id'] ?? '' ?>">
            <input type="text" name="title" placeholder="Judul Catatan (Bisa dikosongkan)" value="<?= $edit_note['title'] ?? '' ?>">
            <div class="folder-flex">
                <input type="text" name="new_folder" placeholder="📁 Buat Nama Folder / Grup Baru (Misal: Kuliah, Kerja)">
                <select name="select_folder">
                    <option value="">-- Atau Pilih Folder yg Sudah Ada --</option>
                    <?php foreach ($existing_folders as $folder): ?>
                        <option value="<?= $folder ?>" <?= ($edit_note && $edit_note['folder'] == $folder) ? 'selected' : '' ?>><?= $folder ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <textarea name="content" placeholder="Tulis draf teks atau catatanmu secara leluasa di sini..."><?= $edit_note ? str_replace(['<br />', '<br>'], '', $edit_note['content']) : '' ?></textarea>
            <input type="text" name="link" placeholder="Tautan Link Website (Contoh: https://google.com)" value="<?= $edit_note['link'] ?? '' ?>">
            
            <label style="font-weight: bold; font-size: 14px; display:block; margin-top:10px;">Tambah Foto Berjumlah Banyak:</label>
            <input type="file" name="photos[]" id="photoInput" accept="image/*" multiple style="margin: 5px 0;">
            
            <label style="font-weight: bold; font-size: 14px; display:block; margin-top:10px;">Tambah Video Berjumlah Banyak:</label>
            <input type="file" name="videos[]" id="videoInput" accept="video/*" multiple style="margin: 5px 0;">

            <label style="font-weight: bold; font-size: 14px; display:block; margin-top:10px;">Tambah Dokumen Berjumlah Banyak (.pdf, .docx, .xlsx, .zip, .psd, .ai):</label>
            <input type="file" name="docs[]" id="docInput" multiple style="margin: 5px 0;">
            
            <div class="preview-container" id="previewContainer"></div>
            <div style="margin-top: 20px;">
                <button type="submit" class="btn-submit"><?= $edit_note ? 'Simpan Perubahan' : 'Simpan Catatan' ?></button>
                <?php if ($edit_note): ?><a href="notpad.php" class="btn-cancel">Batal</a><?php endif; ?>
            </div>
        </form>
    </div>

    <!-- PANEL KONTROL FILTER & SORTING -->
    <div class="filter-panel">
        <div class="filter-group">
            <label>🔍 Pencarian Cepat:</label>
            <input type="text" id="searchQuery" class="search-box-input" placeholder="Ketik nama folder atau judul..." onkeyup="applyFiltersAndSorting()" autocomplete="off">
            <ul id="searchSuggestions" class="search-suggestions-dropdown"></ul>
        </div>
        <div class="filter-group">
            <label>📅 Cari Per-Tanggal:</label>
            <input type="date" id="filterDate" onchange="applyFiltersAndSorting()">
        </div>
        <div class="filter-group">
            <label>🔠 Urutan Abjad Folder:</label>
            <select id="sortOrder" onchange="applyFiltersAndSorting()">
                <option value="default">-- Pilih Urutan --</option>
                <option value="az">Nama Folder: A ke Z ⬇️</option>
                <option value="za">Nama Folder: Z ke A ⬆️</option>
            </select>
        </div>
        <button class="btn-reset-filter" onclick="resetAllFilters()">🔄 Reset Filter</button>
    </div>

    <!-- SISTEM NAVIGASI TAB -->
    <div class="tabs-container">
        <button class="tab-btn active" id="btn-tab-semua" onclick="switchTab('semua')">📑 Semua Catatan</button>
        <button class="tab-btn" id="btn-tab-tulisan" onclick="switchTab('tulisan')">📝 Catatan Teks</button>
        <button class="tab-btn" id="btn-tab-galeri" onclick="switchTab('galeri')">🖼️ Galeri Foto</button>
        <button class="tab-btn" id="btn-tab-vid" onclick="switchTab('vid')">🎬 Galeri Video</button>
        <button class="tab-btn" id="btn-tab-dokumen" onclick="switchTab('dokumen')">🗂️ Pusat Dokumen</button>
        <button class="tab-btn" id="btn-tab-tautan" onclick="switchTab('tautan')">🔗 Daftar Semua Link</button>
    </div>

    <!-- TAB 1: SEMUA CATATAN -->
    <div id="semua" class="tab-content active">
        <h2>Daftar Riwayat Catatan Lengkap</h2>
        <div class="folder-list-container sortable-container" data-zone="folder">
            <?php if (empty($grouped_notes)): ?>
                <p style="text-align: center; color: #a0aec0; background:#fff; padding:20px; border-radius:8px;">Belum ada data catatan tersimpan.</p>
            <?php else: ?>
                <?php foreach ($grouped_notes as $folder_name => $items): ?>
                    <div class="grup-wrapper" id="folder-semua-<?= md5($folder_name) ?>" data-foldername="<?= htmlspecialchars($folder_name) ?>" data-tabtype="semua">
                        <div class="grup-header">
                            <div class="drag-folder-handle" draggable="true">
                                <span class="editable-folder-title" ondblclick="makeFolderEditable(this, '<?= addslashes($folder_name) ?>', 'semua')">📁 Folder: <span><?= $folder_name ?></span> (<?= count($items) ?> Catatan)</span>
                            </div>
                            <div class="grup-actions">
                                <button class="btn-delete-folder" onclick="deleteFolderMassal('<?= addslashes($folder_name) ?>', 'semua')">🗑️ Hapus Folder</button>
                                <button class="btn-toggle-grup" onclick="toggleGroupSection(event, this)">📂 Buka Folder</button>
                            </div>
                        </div>
                        <div class="grup-body">
                            <div class="note-grid sortable-container" data-zone="file">
                                <?php foreach ($items as $note): ?>
                                    <div class="note-card" id="card-semua-<?= $note['id'] ?>" data-noteid="<?= $note['id'] ?>" data-notetitle="<?= htmlspecialchars($note['title']) ?>" data-date="<?= substr($note['created_at'], 0, 10) ?>">
                                        <div class="note-header-block">
                                            <!-- REVISI UTAMA: Fungsi pembuka detail diarahkan tegas hanya pada container handle dan teks h3 judul -->
                                            <div class="drag-file-title-handle" draggable="true" onclick="toggleNoteDetails(event, this)">
                                                <h3 class="editable-note-title" ondblclick="makeTitleEditable(event, this, '<?= $note['id'] ?>', '<?= addslashes($note['title']) ?>')"><span><?= $note['title'] ?></span></h3>
                                                <div class="meta-info">Dibuat pada: <?= $note['created_at'] ?></div>
                                            </div>
                                            <button class="btn-toggle-note" onclick="toggleNoteDetails(event, this)">🔽 Baca Selengkapnya</button>
                                        </div>
                                        <div class="note-body-content">
                                            <p style="white-space: pre-line; line-height: 1.6; color: var(--text-main);"><?= $note['content'] ?></p>
                                            <div class="note-gallery">
                                                <?php if (!empty($note['photos'])): foreach ($note['photos'] as $photo): ?>
                                                    <div class="gallery-item"><img src="uploads/<?= $photo ?>" class="note-img" draggable="false" onclick="window.open(this.src, '_blank')"><a href="uploads/<?= $photo ?>" download="<?= $photo ?>" class="btn-download-photo">📥 Download</a></div>
                                                <?php endforeach; endif; ?>
                                                <?php if (!empty($note['videos'])): foreach ($note['videos'] as $video): ?>
                                                    <div class="video-item"><video class="note-video" controls><source src="uploads/<?= $video ?>"></video><a href="uploads/<?= $video ?>" download="<?= $video ?>" class="btn-download-photo" style="background:#3182ce;">📥 Download Video</a></div>
                                                <?php endforeach; endif; ?>
                                                <?php if (!empty($note['docs'])): foreach ($note['docs'] as $doc): 
                                                    $ext = strtolower(pathinfo($doc, PATHINFO_EXTENSION)); $icon = ($ext === 'zip' || $ext === 'rar') ? '📦' : (($ext === 'psd' || $ext === 'ai') ? '🎨' : '📄');
                                                ?>
                                                    <div class="doc-item">
                                                        <div class="doc-icon"><?= $icon ?></div>
                                                        <div class="doc-name-text" title="<?= substr($doc, 15) ?>"><?= substr($doc, 15) ?></div>
                                                        <a href="uploads/<?= $doc ?>" download="<?= substr($doc, 15) ?>" class="btn-download-photo" style="background:#4a5568;">📥 Download</a>
                                                    </div>
                                                <?php endforeach; endif; ?>
                                            </div>
                                            <div class="action-bar">
                                                <a href="notpad.php?action=edit&id=<?= $note['id'] ?>" class="btn-edit">✏️ Edit</a>
                                                <a href="notpad.php?action=delete&id=<?= $note['id'] ?>" class="btn-delete" onclick="return confirm('Apakah Anda yakin?')">🗑️ Hapus</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- TAB 2: KHUSUS CATATAN TEKS -->
    <div id="tulisan" class="tab-content">
        <h2>📝 Pusat Catatan Teks Fokus</h2>
        <div class="folder-list-container sortable-container" data-zone="folder">
            <?php if (empty($grouped_text_only_notes)): ?>
                <p style="text-align: center; color: #a0aec0; background:#fff; padding:20px; border-radius:8px;">Belum ada catatan yang murni berisi teks tulisan saja.</p>
            <?php else: ?>
                <?php foreach ($grouped_text_only_notes as $folder_name => $items): ?>
                    <div class="grup-wrapper" id="folder-tulisan-<?= md5($folder_name) ?>" data-foldername="<?= htmlspecialchars($folder_name) ?>" data-tabtype="tulisan">
                        <div class="grup-header">
                            <div class="drag-folder-handle" draggable="true">
                                <span class="editable-folder-title" ondblclick="makeFolderEditable(this, '<?= addslashes($folder_name) ?>', 'tulisan')">📁 Folder Catatan Teks: <span><?= $folder_name ?></span></span>
                            </div>
                            <div class="grup-actions">
                                <button class="btn-delete-folder" onclick="deleteFolderMassal('<?= addslashes($folder_name) ?>', 'tulisan')">🗑️ Hapus Folder</button>
                                <button class="btn-toggle-grup" onclick="toggleGroupSection(event, this)">📂 Buka Folder</button>
                            </div>
                        </div>
                        <div class="grup-body">
                            <div class="note-grid sortable-container" data-zone="file">
                                <?php foreach ($items as $note): ?>
                                    <div class="note-card" id="card-tulisan-<?= $note['id'] ?>" data-noteid="<?= $note['id'] ?>" data-notetitle="<?= htmlspecialchars($note['title']) ?>" data-date="<?= substr($note['created_at'], 0, 10) ?>">
                                        <div class="note-header-block">
                                            <div class="drag-file-title-handle" draggable="true" onclick="toggleNoteDetails(event, this)">
                                                <h3 class="editable-note-title" ondblclick="makeTitleEditable(event, this, '<?= $note['id'] ?>', '<?= addslashes($note['title']) ?>')"><span><?= $note['title'] ?></span></h3>
                                                <div class="meta-info">Dibuat pada: <?= $note['created_at'] ?></div>
                                            </div>
                                            <button class="btn-toggle-note" onclick="toggleNoteDetails(event, this)">🔽 Baca Selengkapnya</button>
                                        </div>
                                        <div class="note-body-content">
                                            <p style="white-space: pre-line; line-height: 1.6; color: var(--text-main);"><?= $note['content'] ?></p>
                                            <div class="action-bar">
                                                <a href="notpad.php?action=edit&id=<?= $note['id'] ?>" class="btn-edit">✏️ Edit</a>
                                                <a href="notpad.php?action=delete&id=<?= $note['id'] ?>" class="btn-delete" onclick="return confirm('Apakah Anda yakin?')">🗑️ Hapus</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- TAB 3: GALERI FOTO KHUSUS -->
    <div id="galeri" class="tab-content">
        <h2>🖼️ Pusat Gambar Terstruktur (Berdasarkan Grup Folder)</h2>
        <div class="folder-list-container sortable-container" data-zone="folder">
            <?php 
            $any_photo_found = false;
            foreach ($grouped_notes as $folder_name => $items): 
                $folder_has_photo = false;
                foreach ($items as $item) { if (!empty($item['photos'])) { $folder_has_photo = true; $any_photo_found = true; break; } }
                if (!$folder_has_photo) continue;
            ?>
                <div class="grup-wrapper" id="folder-galeri-<?= md5($folder_name) ?>" data-foldername="<?= htmlspecialchars($folder_name) ?>" data-tabtype="galeri">
                    <div class="grup-header">
                        <div class="drag-folder-handle" draggable="true">
                            <span class="editable-folder-title" ondblclick="makeFolderEditable(this, '<?= addslashes($folder_name) ?>', 'galeri')">📁 Folder Gambar: <span><?= $folder_name ?></span></span>
                        </div>
                        <div class="grup-actions">
                            <button class="btn-delete-folder" onclick="deleteFolderMassal('<?= addslashes($folder_name) ?>', 'galeri')">🗑️ Hapus Folder</button>
                            <button class="btn-toggle-grup" onclick="toggleGroupSection(event, this)">📂 Lihat Gambar</button>
                        </div>
                    </div>
                    <div class="grup-body">
                        <div class="sortable-container" data-zone="file">
                            <?php foreach ($items as $note): if (empty($note['photos'])) continue; ?>
                                <div class="album-section" id="card-galeri-<?= $note['id'] ?>" data-noteid="<?= $note['id'] ?>" data-notetitle="<?= htmlspecialchars($note['title']) ?>" data-date="<?= substr($note['created_at'], 0, 10) ?>">
                                    <div class="album-header">
                                        <!-- REVISI UTAMA: Mengatur trigger click penutup/pembuka album agar terarah akurat ke tombolnya -->
                                        <div class="drag-file-title-handle" draggable="true" style="display:inline-block; flex-grow:1;" onclick="toggleAlbumContents(event, this)">
                                            <div class="album-title editable-note-title" ondblclick="makeTitleEditable(event, this, '<?= $note['id'] ?>', '<?= addslashes($note['title']) ?>')">📄 Catatan: <span><?= $note['title'] ?></span> (<?= count($note['photos']) ?> Foto)</div>
                                        </div>
                                        <button class="btn-toggle-album" onclick="toggleAlbumContents(event, this)">🔽 Buka Album</button>
                                    </div>
                                    <div class="album-content">
                                        <div class="note-gallery" style="justify-content: flex-start;">
                                            <?php foreach ($note['photos'] as $photo): ?>
                                                <div class="gallery-item"><img src="uploads/<?= $photo ?>" class="note-img" draggable="false" onclick="window.open(this.src, '_blank')"><a href="uploads/<?= $photo ?>" download="<?= $photo ?>" class="btn-download-photo">📥 Download</a></div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!$any_photo_found): ?><p style="color: #a0aec0; text-align:center;">Belum ada file foto yang tersimpan.</p><?php endif; ?>
        </div>
    </div>

    <!-- TAB 4: GALERI VIDEO KHUSUS -->
    <div id="vid" class="tab-content">
        <h2>🎬 Pusat File Video Terstruktur</h2>
        <div class="folder-list-container sortable-container" data-zone="folder">
            <?php 
            $any_video_found = false;
            foreach ($grouped_notes as $folder_name => $items): 
                $folder_has_video = false;
                foreach ($items as $item) { if (!empty($item['videos'])) { $folder_has_video = true; $any_video_found = true; break; } }
                if (!$folder_has_video) continue;
            ?>
                <div class="grup-wrapper" id="folder-vid-<?= md5($folder_name) ?>" data-foldername="<?= htmlspecialchars($folder_name) ?>" data-tabtype="vid">
                    <div class="grup-header">
                        <div class="drag-folder-handle" draggable="true">
                            <span class="editable-folder-title" ondblclick="makeFolderEditable(this, '<?= addslashes($folder_name) ?>', 'vid')">📁 Folder Video: <span><?= $folder_name ?></span></span>
                        </div>
                        <div class="grup-actions">
                            <button class="btn-delete-folder" onclick="deleteFolderMassal('<?= addslashes($folder_name) ?>', 'vid')">🗑️ Hapus Folder</button>
                            <button class="btn-toggle-grup" onclick="toggleGroupSection(event, this)">📂 Lihat Video</button>
                        </div>
                    </div>
                    <div class="grup-body">
                        <div class="sortable-container" data-zone="file">
                            <?php foreach ($items as $note): if (empty($note['videos'])) continue; ?>
                                <div class="album-section" id="card-vid-<?= $note['id'] ?>" data-noteid="<?= $note['id'] ?>" data-notetitle="<?= htmlspecialchars($note['title']) ?>" data-date="<?= substr($note['created_at'], 0, 10) ?>">
                                    <div class="album-header">
                                        <div class="drag-file-title-handle" draggable="true" style="display:inline-block; flex-grow:1;" onclick="toggleAlbumContents(event, this)">
                                            <div class="album-title editable-note-title" ondblclick="makeTitleEditable(event, this, '<?= $note['id'] ?>', '<?= addslashes($note['title']) ?>')">📄 Catatan: <span><?= $note['title'] ?></span> (<?= count($note['videos']) ?> Video)</div>
                                        </div>
                                        <button class="btn-toggle-album" onclick="toggleAlbumContents(event, this)">🔽 Buka Video</button>
                                    </div>
                                    <div class="album-content">
                                        <div class="note-gallery" style="justify-content: flex-start;">
                                            <?php foreach ($note['videos'] as $video): ?>
                                                <div class="video-item">
                                                    <video class="note-video" controls><source src="uploads/<?= $video ?>"></video>
                                                    <a href="uploads/<?= $video ?>" download="<?= $video ?>" class="btn-download-photo" style="background:#3182ce;">📥 Download Video</a>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!$any_video_found): ?><p style="color: #a0aec0; text-align:center;">Belum ada file video yang tersimpan.</p><?php endif; ?>
        </div>
    </div>

    <!-- TAB 5: PUSAT DOKUMEN KHUSUS -->
    <div id="dokumen" class="tab-content">
        <h2>🗂️ Pusat File Dokumen & Mentahan Desain</h2>
        <div class="folder-list-container sortable-container" data-zone="folder">
            <?php 
            $any_doc_found = false;
            foreach ($grouped_notes as $folder_name => $items): 
                $folder_has_doc = false;
                foreach ($items as $item) { if (!empty($item['docs'])) { $folder_has_doc = true; $any_doc_found = true; break; } }
                if (!$folder_has_doc) continue;
            ?>
                <div class="grup-wrapper" id="folder-dokumen-<?= md5($folder_name) ?>" data-foldername="<?= htmlspecialchars($folder_name) ?>" data-tabtype="dokumen">
                    <div class="grup-header">
                        <div class="drag-folder-handle" draggable="true">
                            <span class="editable-folder-title" ondblclick="makeFolderEditable(this, '<?= addslashes($folder_name) ?>', 'dokumen')">📁 Folder Dokumen: <span><?= $folder_name ?></span></span>
                        </div>
                        <div class="grup-actions">
                            <button class="btn-delete-folder" onclick="deleteFolderMassal('<?= addslashes($folder_name) ?>', 'dokumen')">🗑️ Hapus Folder</button>
                            <button class="btn-toggle-grup" onclick="toggleGroupSection(event, this)">📂 Lihat Dokumen</button>
                        </div>
                    </div>
                    <div class="grup-body">
                        <div class="sortable-container" data-zone="file">
                            <?php foreach ($items as $note): if (empty($note['docs'])) continue; ?>
                                <div class="album-section" id="card-dokumen-<?= $note['id'] ?>" data-noteid="<?= $note['id'] ?>" data-notetitle="<?= htmlspecialchars($note['title']) ?>" data-date="<?= substr($note['created_at'], 0, 10) ?>">
                                    <div class="album-header">
                                        <div class="drag-file-title-handle" draggable="true" style="display:inline-block; flex-grow:1;" onclick="toggleAlbumContents(event, this)">
                                            <div class="album-title editable-note-title" ondblclick="makeTitleEditable(event, this, '<?= $note['id'] ?>', '<?= addslashes($note['title']) ?>')">📄 Catatan: <span><?= $note['title'] ?></span> (<?= count($note['docs']) ?> Dokumen)</div>
                                        </div>
                                        <button class="btn-toggle-album" onclick="toggleAlbumContents(event, this)">🔽 Buka Dokumen</button>
                                    </div>
                                    <div class="album-content">
                                        <div class="note-gallery" style="justify-content: flex-start;">
                                            <?php foreach ($note['docs'] as $doc): 
                                                $ext = strtolower(pathinfo($doc, PATHINFO_EXTENSION)); $icon = ($ext === 'zip' || $ext === 'rar') ? '📦' : (($ext === 'psd' || $ext === 'ai') ? '🎨' : '📄');
                                            ?>
                                                <div class="doc-item">
                                                    <div class="doc-icon"><?= $icon ?></div>
                                                    <div class="doc-name-text" title="<?= substr($doc, 15) ?>"><?= substr($doc, 15) ?></div>
                                                    <a href="uploads/<?= $doc ?>" download="<?= substr($doc, 15) ?>" class="btn-download-photo" style="background:#4a5568;">📥 Download</a>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!$any_doc_found): ?><p style="color: #a0aec0; text-align:center;">Belum ada berkas dokumen produktivitas yang tersimpan.</p><?php endif; ?>
        </div>
    </div>

    <!-- TAB 6: DAFTAR LINK -->
    <div id="tautan" class="tab-content">
        <h2>🔗 Pusat Pencarian Link Cepat</h2>
        <table class="link-table">
            <thead><tr><th>Folder / Grup</th><th>Judul Catatan</th><th>Tautan Website</th><th>Aksi</th></tr></thead>
            <tbody id="linkTableBody" class="sortable-container" data-zone="file">
                <?php 
                $has_links = false;
                foreach ($notes as $note) {
                    if (!empty($note['link'])) {
                        $has_links = true;
                        ?>
                        <tr id="folder-tautan-<?= md5($note['folder']) ?>" data-noteid="<?= $note['id'] ?>" data-date="<?= substr($note['created_at'], 0, 10) ?>" data-notetitle="<?= htmlspecialchars($note['title']) ?>" data-foldername="<?= htmlspecialchars($note['folder']) ?>" draggable="true">
                            <td class="folder-cell-link"><span><?= $note['folder'] ?? 'Umum' ?></span></td>
                            <td><strong class="editable-note-title" ondblclick="makeTitleEditable(event, this, '<?= $note['id'] ?>', '<?= addslashes($note['title']) ?>')"><span><?= $note['title'] ?></span></strong></td>
                            <td><code onclick="copyUrlToClipboard(this)" title="Klik untuk Salin Link Tautan"><?= $note['link'] ?></code></td>
                            <td><a href="<?= $note['link'] ?>" target="_blank" style="background: #3182ce; color: #fff; text-decoration: none; padding: 6px 12px; border-radius: 4px; font-size: 12px; font-weight: bold;">🚀 Kunjungi</a></td>
                        </tr>
                        <?php
                    }
                }
                if (!$has_links) { echo '<tr class="no-links-row"><td colspan="4" style="text-align: center; color: #a0aec0;">Belum ada tautan link website yang tersimpan.</td></tr>'; }
                ?>
            </tbody>
        </table>
    </div>
</div>

<!-- JAVASCRIPT SYSTEM APPS -->
<script>
    function copyUrlToClipboard(element) {
        const urlText = element.innerText;
        navigator.clipboard.writeText(urlText).then(() => {
            const originalBg = element.style.background;
            element.style.background = "#48bb78";
            element.style.color = "#ffffff";
            alert("📋 Link berhasil disalin: \n" + urlText);
            setTimeout(() => {
                element.style.background = originalBg;
                element.style.color = "";
            }, 500);
        }).catch(err => {
            console.error("Gagal menyalin tautan: ", err);
        });
    }

    document.addEventListener("DOMContentLoaded", function() {
        const activeTab = sessionStorage.getItem("active_tab") || "semua";
        switchTab(activeTab);
        initDragAndDrop();
        
        const savedTheme = localStorage.getItem("notepad_theme") || "light";
        document.documentElement.setAttribute("data-theme", savedTheme);
        
        const themeBtn = document.getElementById("themeToggleBtn");
        if (savedTheme === "dark") {
            themeBtn.innerText = "🌙 Dark Mode";
        } else {
            themeBtn.innerText = "☀️ Light Mode";
        }

        document.addEventListener("click", function(e) {
            if (!e.target.closest('#searchQuery') && !e.target.closest('#searchSuggestions')) {
                document.getElementById('searchSuggestions').style.display = "none";
            }
        });
    });

    function toggleThemeSystem() {
        const currentTheme = document.documentElement.getAttribute("data-theme");
        const themeBtn = document.getElementById("themeToggleBtn");
        let targetTheme = "light";

        if (currentTheme === "light") {
            targetTheme = "dark";
            themeBtn.innerText = "🌙 Dark Mode";
        } else {
            targetTheme = "light";
            themeBtn.innerText = "☀️ Light Mode";
        }

        document.documentElement.setAttribute("data-theme", targetTheme);
        localStorage.setItem("notepad_theme", targetTheme);
    }

    // Koreksi penanganan Tab agar update filter sinkron
    function switchTab(tabId) {
        const contents = document.querySelectorAll('.tab-content');
        contents.forEach(content => content.classList.remove('active'));
        const buttons = document.querySelectorAll('.tab-btn');
        buttons.forEach(btn => btn.classList.remove('active'));
        
        document.getElementById(tabId).classList.add('active');
        const activeBtn = document.getElementById('btn-tab-' + tabId);
        if(activeBtn) activeBtn.classList.add('active');
        
        sessionStorage.setItem("active_tab", tabId);
        applyFiltersAndSorting();
    }

    function initDragAndDrop() {
        const containers = document.querySelectorAll('.sortable-container');
        
        containers.forEach(container => {
            container.addEventListener('dragstart', function(e) {
                const isFolderHandle = e.target.closest('.drag-folder-handle');
                const isFileHandle = e.target.closest('.drag-file-title-handle');
                const isTableTrack = e.target.tagName === 'TR';

                if (isFolderHandle) {
                    const targetWrapper = e.target.closest('.grup-wrapper');
                    targetWrapper.classList.add('dragging-item');
                } else if (isFileHandle) {
                    const targetCard = e.target.closest('.note-card') || e.target.closest('.album-section');
                    targetCard.classList.add('dragging-item');
                } else if (isTableTrack) {
                    e.target.classList.add('dragging-item');
                } else {
                    e.preventDefault();
                    return;
                }
                e.stopPropagation();
            });

            container.addEventListener('dragend', function(e) {
                const draggingItem = document.querySelector('.dragging-item');
                if(draggingItem) draggingItem.classList.remove('dragging-item');
                e.stopPropagation();
                saveNewCustomOrder();
            });

            container.addEventListener('dragover', function(e) {
                e.preventDefault();
                const zoneType = container.getAttribute('data-zone');
                const draggingItem = document.querySelector('.dragging-item');
                if (!draggingItem) return;

                const currentZoneItem = draggingItem.closest('.sortable-container');
                if (currentZoneItem !== container) return;

                const afterElement = getDragAfterElement(container, e.clientY, zoneType === 'folder' ? '.grup-wrapper' : '.note-card, .album-section, tr');
                if (afterElement == null) {
                    container.appendChild(draggingItem);
                } else {
                    container.insertBefore(draggingItem, afterElement);
                }
            });
        });
    }

    function getDragAfterElement(container, y, selector) {
        const draggableElements = [...container.querySelectorAll(`${selector}:not(.dragging-item)`)];
        
        return draggableElements.reduce((closest, child) => {
            const box = child.getBoundingClientRect();
            const offset = y - box.top - box.height / 2;
            if (offset < 0 && offset > closest.offset) {
                return { offset: offset, element: child };
            } else {
                return closest;
            }
        }, { offset: Number.NEGATIVE_INFINITY }).element;
    }

    function saveNewCustomOrder() {
        const allNotesElements = document.querySelectorAll('[data-noteid]');
        const newOrderIds = [];
        
        allNotesElements.forEach(el => {
            const id = el.getAttribute('data-noteid');
            if (id && !newOrderIds.includes(id)) {
                newOrderIds.push(id);
            }
        });

        fetch("notpad.php?action=save_order", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ order: newOrderIds })
        });
    }

    function applyFiltersAndSorting() {
        const searchText = document.getElementById('searchQuery').value.toLowerCase().trim();
        const selectedDate = document.getElementById('filterDate').value;
        const sortOrder = document.getElementById('sortOrder').value;
        const activeTabId = sessionStorage.getItem("active_tab") || "semua";
        const activeTabContent = document.getElementById(activeTabId);
        
        const suggestionsDropdown = document.getElementById('searchSuggestions');
        suggestionsDropdown.innerHTML = ""; 

        let suggestionsData = [];

        if (!activeTabContent) return;

        if (activeTabId === 'tautan') {
            const rows = activeTabContent.querySelectorAll('tbody tr:not(.no-links-row)');
            rows.forEach(row => {
                const rowDate = row.getAttribute('data-date');
                const folderName = row.getAttribute('data-foldername');
                const noteTitle = row.getAttribute('data-notetitle');
                const noteId = row.getAttribute('data-noteid');
                
                const matchesDate = (selectedDate === "" || rowDate === selectedDate);
                const matchesSearch = (searchText === "" || folderName.toLowerCase().includes(searchText) || noteTitle.toLowerCase().includes(searchText));
                
                if (matchesDate && matchesSearch) { 
                    row.style.display = ""; 
                    
                    if (searchText !== "") {
                        if (folderName.toLowerCase().includes(searchText) && !suggestionsData.some(s => s.name === folderName && s.type === 'folder')) {
                            suggestionsData.push({ type: 'folder', name: folderName, targetId: folderName });
                        }
                        if (noteTitle.toLowerCase().includes(searchText)) {
                            suggestionsData.push({ type: 'file', name: noteTitle, targetId: noteId });
                        }
                    }
                } else { 
                    row.style.display = "none"; 
                }
            });
        } else {
            const folderWrappers = activeTabContent.querySelectorAll('.grup-wrapper');
            folderWrappers.forEach(wrapper => {
                const folderName = wrapper.getAttribute('data-foldername');
                const innerCards = wrapper.querySelectorAll('.note-card, .album-section');
                let visibleCardsCount = 0;
                
                innerCards.forEach(card => {
                    const cardDate = card.getAttribute('data-date');
                    const cardTitle = card.getAttribute('data-notetitle') ? card.getAttribute('data-notetitle') : '';
                    const noteId = card.getAttribute('data-noteid');
                    
                    const matchesDate = (selectedDate === "" || cardDate === selectedDate);
                    const matchesSearch = (searchText === "" || cardTitle.toLowerCase().includes(searchText) || folderName.toLowerCase().includes(searchText));
                    
                    if (matchesDate && matchesSearch) {
                        card.style.display = "";
                        visibleCardsCount++;

                        if (searchText !== "") {
                            if (cardTitle.toLowerCase().includes(searchText)) {
                                suggestionsData.push({ type: 'file', name: cardTitle, targetId: noteId, folderRef: folderName });
                            }
                        }
                    } else {
                        card.style.display = "none";
                    }
                });
                
                if (visibleCardsCount > 0 || (searchText !== "" && folderName.toLowerCase().includes(searchText))) { 
                    wrapper.style.display = ""; 
                    if (searchText !== "" && folderName.toLowerCase().includes(searchText) && !suggestionsData.some(s => s.name === folderName && s.type === 'folder')) {
                        suggestionsData.push({ type: 'folder', name: folderName, targetId: folderName });
                    }
                } else { 
                    wrapper.style.display = "none"; 
                }
            });
        }

        if (suggestionsData.length > 0 && searchText !== "") {
            suggestionsDropdown.style.display = "block";
            suggestionsData.forEach(item => {
                const li = document.createElement('li');
                if (item.type === 'folder') {
                    li.innerText = "📁 " + item.name;
                    li.setAttribute('onclick', `navigateToTargetFolder('${item.targetId.replace(/'/g, "\\'")}', '${activeTabId}')`);
                } else {
                    li.innerText = "📄 " + item.name + (item.folderRef ? ` (${item.folderRef})` : '');
                    li.setAttribute('onclick', `navigateToTargetFile('${item.targetId}', '${activeTabId}')`);
                }
                suggestionsDropdown.appendChild(li);
            });
        } else {
            suggestionsDropdown.style.display = "none";
        }

        if (sortOrder !== "default") {
            if (activeTabId === 'tautan') {
                const tbody = document.getElementById('linkTableBody');
                if (tbody) {
                    const rowsArray = Array.from(tbody.querySelectorAll('tr:not(.no-links-row)'));
                    rowsArray.sort((a, b) => {
                        const nameA = a.getAttribute('data-foldername').toLowerCase();
                        const nameB = b.getAttribute('data-foldername').toLowerCase();
                        return sortOrder === 'az' ? nameA.localeCompare(nameB) : nameB.localeCompare(nameA);
                    });
                    rowsArray.forEach(row => tbody.appendChild(row));
                }
            } else {
                const wrappersArray = Array.from(activeTabContent.querySelectorAll('.grup-wrapper'));
                if (wrappersArray.length > 0) {
                    wrappersArray.sort((a, b) => {
                        const nameA = a.getAttribute('data-foldername').toLowerCase();
                        const nameB = b.getAttribute('data-foldername').toLowerCase();
                        return sortOrder === 'az' ? nameA.localeCompare(nameB) : nameB.localeCompare(nameA);
                    });
                    wrappersArray.forEach(wrap => { if (wrap.parentElement) wrap.parentElement.appendChild(wrap); });
                }
            }
        }
    }

    function navigateToTargetFolder(folderName, currentTab) {
        document.getElementById('searchSuggestions').style.display = "none";
        let targetId = (currentTab === 'tautan') ? "folder-tautan-" + md5(folderName) : "folder-" + currentTab + "-" + md5(folderName);
        const targetElement = document.getElementById(targetId);

        if (targetElement) {
            targetElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
            highlightElementEffect(targetElement);
            if (currentTab !== 'tautan') {
                const bodySection = targetElement.querySelector('.grup-body');
                const toggleBtn = targetElement.querySelector('.btn-toggle-grup');
                if (bodySection && !bodySection.classList.contains('is-open')) {
                    bodySection.classList.add('is-open');
                    if (toggleBtn) toggleBtn.innerText = "📁 Tutup Folder";
                }
            }
        }
    }

    function navigateToTargetFile(noteId, currentTab) {
        document.getElementById('searchSuggestions').style.display = "none";
        let targetId = "card-" + currentTab + "-" + noteId;
        let targetElement = document.getElementById(targetId);

        if (currentTab === 'tautan') {
            targetElement = document.querySelector(`tr[data-noteid="${noteId}"]`);
        }

        if (targetElement) {
            targetElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
            highlightElementEffect(targetElement);

            if (currentTab !== 'tautan') {
                const parentWrapper = targetElement.closest('.grup-wrapper');
                if (parentWrapper) {
                    const folderBody = parentWrapper.querySelector('.grup-body');
                    const folderBtn = parentWrapper.querySelector('.btn-toggle-grup');
                    if (folderBody && !folderBody.classList.contains('is-open')) {
                        folderBody.classList.add('is-open');
                        if (folderBtn) folderBtn.innerText = "📁 Tutup Folder";
                    }
                }

                const bodyContent = targetElement.querySelector('.note-body-content') || targetElement.querySelector('.album-content');
                const toggleBtn = targetElement.querySelector('.btn-toggle-note') || targetElement.querySelector('.btn-toggle-album');
                
                if (bodyContent && !bodyContent.classList.contains('is-open')) {
                    bodyContent.classList.add('is-open');
                    if (toggleBtn) {
                        toggleBtn.innerText = toggleBtn.classList.contains('btn-toggle-album') ? "🔼 Tutup Album" : "🔼 Tutup Catatan";
                    }
                }
            }
        }
    }

    function highlightElementEffect(element) {
        const originalBg = element.style.background;
        element.style.transition = "background 0.5s";
        element.style.background = "var(--border-color)";
        setTimeout(() => { element.style.background = originalBg; }, 1500);
    }

    function md5(string) {
        return btoa(unescape(encodeURIComponent(string))).replace(/=/g, "").substr(0, 10);
    }

    function resetAllFilters() {
        document.getElementById('searchQuery').value = "";
        document.getElementById('filterDate').value = "";
        document.getElementById('sortOrder').value = "default";
        document.getElementById('searchSuggestions').style.display = "none";
        const allWrappers = document.querySelectorAll('.grup-wrapper, .note-card, .album-section, tr');
        allWrappers.forEach(el => el.style.display = "");
        location.reload();
    }

    function deleteFolderMassal(folderName, tabType) {
        if(event) event.stopPropagation(); 
        const konfirmasi = confirm("⚠️ PERINGATAN: Apakah Anda yakin ingin menghapus folder '" + folderName + "' beserta SELURUH isi catatan di dalamnya?");
        if (konfirmasi) {
            fetch("notpad.php?action=delete_folder&folder=" + encodeURIComponent(folderName) + "&type=" + tabType)
            .then(response => response.text())
            .then(data => {
                if (data.trim() === "success") {
                    const targets = document.querySelectorAll(`[data-tabtype="${tabType}"][data-foldername="${folderName.replace(/"/g, '\\"')}"]`);
                    targets.forEach(el => el.remove());
                    const tabSection = document.getElementById(tabType);
                    const remainingFolders = tabSection.querySelectorAll('.grup-wrapper');
                    if (remainingFolders.length === 0) { location.reload(); }
                }
            });
        }
    }

    function makeFolderEditable(element, oldName, tabType) {
        if(event) event.stopPropagation();
        const input = document.createElement('input');
        input.type = 'text';
        input.value = oldName;
        input.className = 'inline-edit-input';
        
        element.replaceWith(input);
        input.focus();
        input.select();
        
        function saveChange() {
            const newName = input.value.trim();
            if (newName !== "" && newName !== oldName) {
                fetch("notpad.php?action=rename_folder&old=" + encodeURIComponent(oldName) + "&new=" + encodeURIComponent(newName) + "&type=" + tabType)
                .then(response => response.text())
                .then(data => {
                    if(data.trim() === "success") {
                        const matchingWrappers = document.querySelectorAll(`[data-tabtype="${tabType}"][data-foldername="${oldName.replace(/"/g, '\\"')}"]`);
                        matchingWrappers.forEach(wrap => {
                            wrap.setAttribute('data-foldername', newName);
                            wrap.id = "folder-" + tabType + "-" + md5(newName);
                            const titleSpan = wrap.querySelector('.editable-folder-title span');
                            if(titleSpan) titleSpan.innerText = newName;
                            const delBtn = wrap.querySelector('.btn-delete-folder');
                            if(delBtn) delBtn.setAttribute('onclick', `deleteFolderMassal('${newName.replace(/'/g, "\\'")}', '${tabType}')`);
                        });
                        
                        input.replaceWith(element);
                        element.querySelector('span').innerText = newName;
                        element.setAttribute('ondblclick', `makeFolderEditable(this, '${newName.replace(/'/g, "\\'")}', '${tabType}')`);
                        applyFiltersAndSorting();
                    }
                });
            } else { input.replaceWith(element); }
        }
        input.addEventListener('keydown', e => { if (e.key === 'Enter') saveChange(); });
        input.addEventListener('blur', saveChange);
    }

    function makeTitleEditable(evt, element, noteId, oldTitle) {
        if(evt) evt.stopPropagation();
        const input = document.createElement('input');
        input.type = 'text';
        input.value = oldTitle;
        input.className = 'inline-edit-input';
        input.style.width = "100%";
        
        element.replaceWith(input);
        input.focus();
        input.select();
        
        function saveTitleChange() {
            const newTitle = input.value.trim();
            if (newTitle !== "" && newTitle !== oldTitle) {
                fetch("notpad.php?action=rename_title&id=" + noteId + "&new=" + encodeURIComponent(newTitle))
                .then(response => response.text())
                .then(data => {
                    if(data.trim() === "success") {
                        const matchingNotes = document.querySelectorAll(`[data-noteid="${noteId}"]`);
                        matchingNotes.forEach(noteCard => {
                            const titleSpan = noteCard.querySelector('.editable-note-title span');
                            if(titleSpan) titleSpan.innerText = newTitle;
                        });
                        input.replaceWith(element);
                        element.querySelector('span').innerText = newTitle;
                        element.setAttribute('ondblclick', `makeTitleEditable(event, this, '${noteId}', '${newTitle.replace(/'/g, "\\'")}')`);
                    }
                });
            } else { input.replaceWith(element); }
        }
        input.addEventListener('keydown', e => { if (e.key === 'Enter') saveTitleChange(); });
        input.addEventListener('blur', saveTitleChange);
    }

    function toggleGroupSection(e, buttonElement) {
        if(e) { e.stopPropagation(); e.preventDefault(); }
        const wrapper = buttonElement.closest('.grup-wrapper');
        const body = wrapper.querySelector('.grup-body');
        
        body.classList.toggle('is-open');
        buttonElement.innerText = body.classList.contains('is-open') ? "📁 Tutup Folder" : "📂 Buka Folder";
    }

    // REVISI TOTAL PENANGANAN ELEMEN: Mengekstrak parameter pemicu klik secara akurat dari tombol aslinya
    function toggleNoteDetails(e, triggerElement) {
        if(e) { e.stopPropagation(); e.preventDefault(); }
        
        // Cari container kartu catatan terdekat
        const noteCard = triggerElement.closest('.note-card');
        if (!noteCard) return;

        const bodyContent = noteCard.querySelector('.note-body-content');
        const btn = noteCard.querySelector('.btn-toggle-note');
        
        if (bodyContent) {
            bodyContent.classList.toggle('is-open');
            if (btn) btn.innerText = bodyContent.classList.contains('is-open') ? "🔼 Tutup Catatan" : "🔽 Baca Selengkapnya";
        }
    }

    // REVISI TOTAL PENANGANAN ELEMEN: Memisahkan penargetan klik tombol album agar mandiri
    function toggleAlbumContents(e, buttonElement) {
        if(e) { e.stopPropagation(); e.preventDefault(); }
        
        const albumSection = buttonElement.closest('.album-section');
        if (!albumSection) return;

        const contentArea = albumSection.querySelector('.album-content');
        const btn = albumSection.querySelector('.btn-toggle-album');
        
        if (contentArea) {
            contentArea.classList.toggle('is-open');
            if (btn) btn.innerText = contentArea.classList.contains('is-open') ? "🔼 Tutup Album" : "🔽 Buka Album";
        }
    }

    const photoInput = document.getElementById('photoInput');
    const videoInput = document.getElementById('videoInput');
    const docInput = document.getElementById('docInput');
    const previewContainer = document.getElementById('previewContainer');

    function renderPreviews() {
        previewContainer.innerHTML = ""; 
        if (photoInput.files) {
            Array.from(photoInput.files).forEach(file => {
                if (file.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    previewContainer.appendChild(img);
                }
            });
        }
        if (videoInput.files) {
            Array.from(videoInput.files).forEach(file => {
                if (file.type.startsWith('video/')) {
                    const vid = document.createElement('video');
                    vid.src = URL.createObjectURL(file);
                    previewContainer.appendChild(vid);
                }
            });
        }
        if (docInput.files) {
            Array.from(docInput.files).forEach(file => {
                const box = document.createElement('div');
                box.className = 'preview-box';
                box.innerText = "📄\n" + file.name;
                previewContainer.appendChild(box);
            });
        }
    }
    photoInput.onchange = renderPreviews;
    videoInput.onchange = renderPreviews;
    docInput.onchange = renderPreviews;
</script>
</body>
</html>