<?php
include 'db.php';

$id    = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$novel = $conn->query("SELECT * FROM novels WHERE id = $id")->fetch_assoc();

if (!$novel) {
    header('Location: index.php');
    exit;
}

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title  = $conn->real_escape_string(trim($_POST['title']));
    $genre  = $conn->real_escape_string(trim($_POST['genre']));
    $author = $conn->real_escape_string(trim($_POST['author']));
    $story  = $conn->real_escape_string(trim($_POST['story']));

    // Handle cover upload
    $cover = $novel['cover']; // keep existing by default
    if (!empty($_FILES['cover']['name'])) {
        $ext      = pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION);
        $filename = time() . '_' . uniqid() . '.' . $ext;
        $dest     = 'uploads/' . $filename;
        if (move_uploaded_file($_FILES['cover']['tmp_name'], $dest)) {
            $cover = $filename;
        }
    }

    $sql = "UPDATE novels SET
                title  = '$title',
                genre  = '$genre',
                author = '$author',
                story  = '$story',
                cover  = '$cover'
            WHERE id = $id";

    if ($conn->query($sql)) {
        $success = 'Novel updated successfully!';
        // Refresh novel data
        $novel = $conn->query("SELECT * FROM novels WHERE id = $id")->fetch_assoc();
    } else {
        $error = 'Update failed: ' . $conn->error;
    }
}

$genres = ['ACTION', 'BIOGRAPHY', 'HORROR', 'FANTASY', 'ROMANCE'];
$cover  = !empty($novel['cover']) ? 'uploads/' . htmlspecialchars($novel['cover']) : 'uploads/default-cover.png';

$genreColors = [
    'ACTION'    => '#d97706',
    'BIOGRAPHY' => '#27263a',
    'HORROR'    => '#dc2626',
    'FANTASY'   => '#21ad67',
    'ROMANCE'   => '#db2777',
];
$accent = $genreColors[strtoupper($novel['genre'])] ?? '#e50914';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit — <?= htmlspecialchars($novel['title']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<style>
:root {
    --accent:      <?= $accent ?>;
    --accent-glow: <?= $accent ?>44;
    --accent-soft: <?= $accent ?>18;
}

/* ── PAGE LAYOUT ── */
.edit-wrap {
    max-width: 860px;
    margin: 0 auto;
    padding: 36px 0 60px;
}

/* ── HEADER ── */
.edit-header {
    display: flex; align-items: center; gap: 24px;
    margin-bottom: 36px;
    padding-bottom: 28px;
    border-bottom: 1px solid var(--border);
}
.edit-cover-thumb {
    width: 80px; height: 108px; object-fit: cover;
    border-radius: 10px; flex-shrink: 0;
    border: 1px solid var(--border);
    box-shadow: 0 8px 28px rgba(0,0,0,.55);
}
.edit-header-info {}
.edit-badge {
    display: inline-flex; align-items: center;
    background: var(--accent); color: #fff;
    font-size: 10px; font-weight: 800; letter-spacing: .12em;
    padding: 4px 12px; border-radius: 4px;
    text-transform: uppercase; margin-bottom: 10px;
}
.edit-header-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 32px; letter-spacing: .04em; color: #fff;
    line-height: 1; margin-bottom: 6px;
}
.edit-header-sub { font-size: 13px; color: var(--muted); }

/* ── ALERTS ── */
.alert {
    padding: 14px 18px; border-radius: 10px;
    font-size: 14px; font-weight: 600; margin-bottom: 24px;
    display: flex; align-items: center; gap: 10px;
    animation: alertIn .3s ease both;
}
@keyframes alertIn { from{opacity:0;transform:translateY(-8px)} to{opacity:1;transform:translateY(0)} }
.alert-success { background: rgba(74,222,128,.12); border: 1px solid rgba(74,222,128,.35); color: #4ade80; }
.alert-error   { background: rgba(229,9,20,.12);   border: 1px solid rgba(229,9,20,.35);   color: #f87171; }

/* ── FORM CARD ── */
.form-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px; overflow: hidden;
    margin-bottom: 20px;
}
.form-card-head {
    padding: 18px 28px;
    background: var(--surface2);
    border-bottom: 1px solid var(--border);
    font-family: 'Bebas Neue', sans-serif;
    font-size: 18px; letter-spacing: .08em; color: #fff;
    display: flex; align-items: center; gap: 10px;
}
.form-card-body { padding: 28px; }

/* ── FORM FIELDS ── */
.field-group { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
@media (max-width: 600px) { .field-group { grid-template-columns: 1fr; } }

.field { display: flex; flex-direction: column; gap: 7px; margin-bottom: 20px; }
.field:last-child { margin-bottom: 0; }
.field-label {
    font-size: 11px; font-weight: 700; color: var(--muted);
    letter-spacing: .1em; text-transform: uppercase;
}
.field-label span { color: var(--accent); margin-left: 3px; }

.field input[type="text"],
.field select,
.field textarea {
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 12px 16px;
    font-size: 14px; color: var(--text);
    font-family: 'DM Sans', sans-serif;
    outline: none; transition: .22s;
    width: 100%;
}
.field input[type="text"]:focus,
.field select:focus,
.field textarea:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px var(--accent-soft);
    background: var(--surface);
}
.field input[type="text"]::placeholder,
.field textarea::placeholder { color: var(--dim); }

.field select {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%237a7d90' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 14px center;
    padding-right: 38px; cursor: pointer;
}
.field select option { background: #1c1c28; }

.field textarea {
    resize: vertical;
    min-height: 320px;
    line-height: 1.75;
    font-size: 15px;
}

/* Cover upload */
.cover-upload-wrap {
    display: flex; gap: 20px; align-items: flex-start;
}
.cover-preview-box {
    flex-shrink: 0; width: 110px; height: 148px;
    border-radius: 10px; overflow: hidden;
    border: 2px dashed var(--border);
    background: var(--surface2);
    display: flex; align-items: center; justify-content: center;
    transition: border-color .2s;
}
.cover-preview-box img {
    width: 100%; height: 100%; object-fit: cover; display: block;
}
.cover-upload-right { flex: 1; }

.file-input-wrap {
    position: relative; cursor: pointer;
}
.file-input-wrap input[type="file"] {
    position: absolute; inset: 0; opacity: 0; cursor: pointer; z-index: 2;
}
.file-input-label {
    display: flex; align-items: center; justify-content: center; gap: 8px;
    height: 44px; border-radius: 10px;
    border: 1px dashed rgba(255,255,255,.2);
    background: var(--surface2); color: var(--muted);
    font-size: 13px; font-weight: 600;
    transition: .2s; cursor: pointer;
}
.file-input-wrap:hover .file-input-label {
    border-color: var(--accent); color: var(--accent);
    background: var(--accent-soft);
}
.file-hint { font-size: 11px; color: var(--dim); margin-top: 8px; line-height: 1.5; }

/* ── FORM ACTIONS ── */
.form-actions {
    display: flex; gap: 12px; flex-wrap: wrap;
    padding: 20px 28px;
    background: var(--surface2);
    border-top: 1px solid var(--border);
}
.btn-save {
    display: inline-flex; align-items: center; gap: 8px;
    background: var(--accent); color: #fff;
    padding: 12px 28px; border-radius: 10px;
    font-weight: 700; font-size: 14px; border: none;
    cursor: pointer; transition: .2s; font-family: 'DM Sans', sans-serif;
    box-shadow: 0 4px 18px var(--accent-glow);
}
.btn-save:hover { filter: brightness(1.15); transform: translateY(-2px); }
.btn-cancel {
    display: inline-flex; align-items: center; gap: 8px;
    background: rgba(255,255,255,.08); color: var(--text);
    padding: 12px 22px; border-radius: 10px;
    font-weight: 600; font-size: 14px; text-decoration: none;
    border: 1px solid var(--border); transition: .2s;
    font-family: 'DM Sans', sans-serif;
}
.btn-cancel:hover { background: rgba(255,255,255,.15); }
.btn-read {
    display: inline-flex; align-items: center; gap: 8px;
    background: rgba(255,255,255,.08); color: #4ade80;
    padding: 12px 22px; border-radius: 10px;
    font-weight: 600; font-size: 14px; text-decoration: none;
    border: 1px solid rgba(74,222,128,.25); transition: .2s;
    font-family: 'DM Sans', sans-serif; margin-left: auto;
}
.btn-read:hover { background: rgba(74,222,128,.12); }
</style>
</head>
<body>

<div class="page">
    <!-- TOPBAR -->
    <div class="topbar">
        <div class="brand">
            <div class="brand-icon">📚</div>
            <div>
                <div class="brand-name">Digital Novel Repository</div>
                <div class="brand-sub">Edit Novel</div>
            </div>
        </div>
        <a href="index.php" class="btn-back" style="
            display:inline-flex;align-items:center;gap:8px;
            background:rgba(255,255,255,.1);color:#fff;
            padding:10px 20px;border-radius:8px;font-weight:600;
            font-size:14px;text-decoration:none;
            border:1px solid rgba(255,255,255,.18);
            font-family:'DM Sans',sans-serif;">
            ← Back to Library
        </a>
    </div>

    <div class="edit-wrap">

        <!-- HEADER -->
        <div class="edit-header">
            <img src="<?= $cover ?>" class="edit-cover-thumb" alt="Cover" id="headerThumb">
            <div class="edit-header-info">
                <div class="edit-badge">✏️ Editing</div>
                <div class="edit-header-title"><?= htmlspecialchars($novel['title']) ?></div>
                <div class="edit-header-sub">
                    by <?= htmlspecialchars($novel['author']) ?> &nbsp;·&nbsp;
                    <span style="color:var(--accent)"><?= htmlspecialchars($novel['genre']) ?></span>
                    &nbsp;·&nbsp; ID #<?= $id ?>
                </div>
            </div>
        </div>

        <?php if ($success): ?>
        <div class="alert alert-success">✅ <?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-error">❌ <?= $error ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <!-- BASIC INFO -->
            <div class="form-card">
                <div class="form-card-head">📋 Basic Information</div>
                <div class="form-card-body">
                    <div class="field-group">
                        <div class="field">
                            <label class="field-label">Title <span>*</span></label>
                            <input type="text" name="title"
                                   value="<?= htmlspecialchars($novel['title']) ?>"
                                   placeholder="Novel title..." required>
                        </div>
                        <div class="field">
                            <label class="field-label">Author <span>*</span></label>
                            <input type="text" name="author"
                                   value="<?= htmlspecialchars($novel['author']) ?>"
                                   placeholder="Author name..." required>
                        </div>
                    </div>
                    <div class="field">
                        <label class="field-label">Genre <span>*</span></label>
                        <select name="genre" required>
                            <?php foreach($genres as $g): ?>
                            <option value="<?= $g ?>" <?= strtoupper($novel['genre']) === $g ? 'selected' : '' ?>>
                                <?= $g ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- COVER IMAGE -->
            <div class="form-card">
                <div class="form-card-head">🖼️ Cover Image</div>
                <div class="form-card-body">
                    <div class="cover-upload-wrap">
                        <div class="cover-preview-box">
                            <img src="<?= $cover ?>" alt="Cover Preview" id="coverPreview">
                        </div>
                        <div class="cover-upload-right">
                            <div class="field-label" style="margin-bottom:10px">
                                Upload New Cover <span style="color:var(--dim);font-size:10px">(optional)</span>
                            </div>
                            <div class="file-input-wrap">
                                <input type="file" name="cover" id="coverFile"
                                       accept="image/*" onchange="previewCover(this)">
                                <div class="file-input-label">📂 Choose Image File</div>
                            </div>
                            <div class="file-hint">
                                Leave empty to keep current cover.<br>
                                Supported: JPG, PNG, JPEG, GIF, WEBP
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STORY -->
            <div class="form-card">
                <div class="form-card-head">📜 Story Content</div>
                <div class="form-card-body">
                    <div class="field">
                        <label class="field-label">
                            Story / Content
                            <span style="color:var(--dim);font-weight:400;text-transform:none;letter-spacing:0;font-size:11px;margin-left:6px">
                                — This is what readers will see on the Read page
                            </span>
                        </label>
                        <textarea name="story"
                                  placeholder="Write the novel's story here...&#10;&#10;You can write multiple paragraphs. Each paragraph will be displayed beautifully on the reading page."><?= htmlspecialchars($novel['story'] ?? '') ?></textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-save">💾 Save Changes</button>
                   
                </div>
            </div>

        </form>
    </div>
</div>

<script src="assets/js/script.js"></script>
<script>
function previewCover(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('coverPreview').src = e.target.result;
            document.getElementById('headerThumb').src  = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

document.body.style.opacity = '0';
document.body.style.transition = 'opacity .35s';
requestAnimationFrame(() => { document.body.style.opacity = '1'; });
</script>
</body>
</html>