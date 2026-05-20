<?php
include 'db.php';

$error = "";

$allowedGenres = ["ACTION", "BIOGRAPHY", "HORROR", "FANTASY", "ROMANCE"];
$uploadDir = "uploads/";
$maxSize = 5 * 1024 * 1024;

if(isset($_POST['submit'])){

    $title  = trim($_POST['title']);
    $genre  = strtoupper(trim($_POST['genre']));
    $author = trim($_POST['author']);
    $story  = trim($_POST['story']);

    $coverName = NULL;
    $errors = [];

    if($title === "")  $errors[] = "Novel title is required.";
    if($genre === "" || !in_array($genre, $allowedGenres)) $errors[] = "Please select a valid genre.";
    if($author === "") $errors[] = "Author name is required.";

    if(!isset($_FILES['cover']) || $_FILES['cover']['error'] == UPLOAD_ERR_NO_FILE || $_FILES['cover']['size'] == 0){
        $errors[] = "A cover image is required.";
    } else {
        $fileTmp  = $_FILES['cover']['tmp_name'];
        $fileName = $_FILES['cover']['name'];
        $fileSize = $_FILES['cover']['size'];

        if($_FILES['cover']['error'] !== UPLOAD_ERR_OK){
            $errors[] = "File upload failed. Please try again.";
        } else {
            $fileMime = mime_content_type($fileTmp);
            if(strpos($fileMime, "image/") !== 0){
                $errors[] = "Only image files are allowed.";
            } elseif($fileSize > $maxSize){
                $errors[] = "Cover image must be less than 5MB.";
            } else {
                $fileExt   = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $coverName = time() . "_" . uniqid() . "." . $fileExt;
                if(!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                if(!move_uploaded_file($fileTmp, $uploadDir . $coverName)){
                    $errors[] = "Failed to save cover image.";
                    $coverName = NULL;
                }
            }
        }
    }

    if(empty($errors)){
        $stmt = $conn->prepare(
            "INSERT INTO novels (title, genre, author, cover, story) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("sssss", $title, $genre, $author, $coverName, $story);
        if($stmt->execute()){
            header("Location: index.php");
            exit();
        } else {
            $errors[] = "Database error: " . $conn->error;
        }
    }

    $error = implode("<br>", $errors);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Novel</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<style>
body {
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding: 40px 20px 60px;
    min-height: 100vh;
}

.container {
    width: 100%;
    max-width: 680px;
}

/* ── PAGE HEADER ── */
.create-header {
    margin-bottom: 32px;
}
.create-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 42px; letter-spacing: .04em; color: #fff;
    display: flex; align-items: center; gap: 14px;
    margin-bottom: 6px;
}
.create-title-icon {
    width: 46px; height: 46px; border-radius: 12px;
    background: var(--red); display: flex; align-items: center;
    justify-content: center; font-size: 22px;
    box-shadow: 0 4px 18px var(--red-glow);
}
.create-sub { color: var(--muted); font-size: 14px; }

/* ── ALERT ── */
.alert-error {
    background: rgba(229,9,20,.1);
    border: 1px solid rgba(229,9,20,.35);
    color: #fca5a5;
    padding: 14px 18px; border-radius: 10px;
    margin-bottom: 24px; font-size: 14px; line-height: 1.7;
}
.alert-error::before { content: '⚠ '; font-weight: 700; }

/* ── FORM CARDS ── */
.form-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px; overflow: hidden;
    margin-bottom: 18px;
}
.form-card-head {
    padding: 16px 26px;
    background: var(--surface2);
    border-bottom: 1px solid var(--border);
    font-family: 'Bebas Neue', sans-serif;
    font-size: 17px; letter-spacing: .08em; color: #fff;
    display: flex; align-items: center; gap: 10px;
}
.form-card-body { padding: 26px; }

/* ── FIELDS ── */
.field { display: flex; flex-direction: column; gap: 7px; margin-bottom: 20px; }
.field:last-child { margin-bottom: 0; }
.field-row { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 20px; }
@media (max-width: 520px) { .field-row { grid-template-columns: 1fr; } }

.field-label {
    font-size: 11px; font-weight: 700; color: var(--muted);
    letter-spacing: .1em; text-transform: uppercase;
}
.field-label .req { color: var(--red); margin-left: 2px; }

.field input[type="text"],
.field select,
.field textarea {
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 12px 16px;
    font-size: 14px; color: var(--text);
    font-family: 'DM Sans', sans-serif;
    outline: none; transition: .22s; width: 100%;
}
.field input[type="text"]:focus,
.field select:focus,
.field textarea:focus {
    border-color: var(--red);
    box-shadow: 0 0 0 3px var(--red-soft);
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
    min-height: 260px;
    line-height: 1.8;
    font-size: 14px;
}
.story-hint {
    font-size: 11px; color: var(--dim); margin-top: 6px; line-height: 1.6;
}

/* ── GENRE COLOR CHIPS ── */
.genre-chips {
    display: flex; gap: 8px; flex-wrap: wrap; margin-top: 4px;
}
.genre-chip {
    padding: 5px 14px; border-radius: 99px; border: none;
    font-size: 11px; font-weight: 800; cursor: pointer;
    font-family: 'DM Sans', sans-serif; color: rgba(255,255,255,.75);
    letter-spacing: .06em; transition: .18s; text-transform: uppercase;
}
.genre-chip:hover { color: #fff; transform: translateY(-1px); }
.genre-chip.action    { background: #d97706; }
.genre-chip.biography { background: #4f46e5; }
.genre-chip.horror    { background: #dc2626; }
.genre-chip.fantasy   { background: #21ad67; }
.genre-chip.romance   { background: #db2777; }
.genre-chip.selected  { outline: 2px solid #fff; color: #fff; }

/* ── FILE UPLOAD ── */
.file-zone {
    position: relative;
    border: 2px dashed rgba(229,9,20,.3);
    border-radius: 12px; padding: 28px 16px;
    text-align: center; cursor: pointer;
    transition: border-color .2s, background .2s;
    background: rgba(229,9,20,.04);
}
.file-zone:hover { border-color: var(--red); background: var(--red-soft); }
.file-zone input[type="file"] {
    position: absolute; inset: 0; opacity: 0;
    cursor: pointer; width: 100%; height: 100%;
}
.file-zone-icon { font-size: 30px; margin-bottom: 8px; }
.file-zone-text { font-size: 13px; color: var(--muted); line-height: 1.6; }
.file-zone-text strong { color: var(--red); }

.preview-wrap {
    margin-top: 16px; display: none;
    justify-content: center; align-items: center; gap: 16px;
}
.preview-wrap img {
    width: 90px; height: 120px; object-fit: cover;
    border-radius: 9px; border: 1px solid var(--border);
    box-shadow: 0 6px 20px rgba(0,0,0,.5);
}
.preview-info { text-align: left; }
.preview-name { font-size: 12px; color: var(--text); font-weight: 600; margin-bottom: 4px; word-break: break-all; }
.preview-size { font-size: 11px; color: var(--muted); }
.preview-ok   { font-size: 11px; color: #4ade80; margin-top: 4px; font-weight: 600; }

/* ── FORM ACTIONS ── */
.form-actions {
    display: flex; gap: 12px; align-items: center;
    padding: 20px 26px;
    background: var(--surface2);
    border-top: 1px solid var(--border);
}
.btn-save {
    display: inline-flex; align-items: center; gap: 8px;
    background: var(--red); color: #fff;
    padding: 13px 32px; border-radius: 10px;
    font-weight: 700; font-size: 15px; border: none;
    cursor: pointer; transition: .2s; font-family: 'DM Sans', sans-serif;
    box-shadow: 0 4px 18px var(--red-glow);
}
.btn-save:hover { filter: brightness(1.15); transform: translateY(-2px); }
.btn-back-link {
    display: inline-flex; align-items: center; gap: 6px;
    color: var(--muted); font-size: 13px; font-weight: 500;
    text-decoration: none; transition: color .2s;
}
.btn-back-link:hover { color: #fff; }

/* char counter */
.char-count { font-size: 11px; color: var(--dim); margin-top: 5px; text-align: right; }
</style>
</head>
<body>
<div class="page" style="padding-top:0">
<div class="container">

    <!-- TOPBAR -->
    <div class="topbar" style="margin-bottom:32px">
        <div class="brand">
            <div class="brand-icon">📚</div>
            <div>
                <div class="brand-name">Digital Novel Repository</div>
                <div class="brand-sub">Add New Novel</div>
            </div>
        </div>
        <a href="index.php" style="
            display:inline-flex;align-items:center;gap:8px;
            background:rgba(255,255,255,.08);color:var(--text);
            padding:9px 18px;border-radius:8px;font-weight:600;
            font-size:13px;text-decoration:none;
            border:1px solid var(--border);transition:.2s;
            font-family:'DM Sans',sans-serif;">
            ← Library
        </a>
    </div>

    <?php if($error != ""): ?>
        <div class="alert-error"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="createForm">

        <!-- BASIC INFO -->
        <div class="form-card">
            <div class="form-card-head">📋 Basic Information</div>
            <div class="form-card-body">
                <div class="field-row">
                    <div class="field">
                        <label class="field-label">Novel Title <span class="req">*</span></label>
                        <input type="text" name="title"
                               placeholder="e.g. The Midnight Library"
                               value="<?= isset($_POST['title']) ? htmlspecialchars($_POST['title']) : '' ?>"
                               required>
                    </div>
                    <div class="field">
                        <label class="field-label">Author <span class="req">*</span></label>
                        <input type="text" name="author"
                               placeholder="e.g. Matt Haig"
                               value="<?= isset($_POST['author']) ? htmlspecialchars($_POST['author']) : '' ?>"
                               required>
                    </div>
                </div>
                <div class="field">
                    <label class="field-label">Genre <span class="req">*</span></label>
                    <select name="genre" id="genreSelect" required onchange="syncChips(this.value)">
                        <option value="">-- Select Genre --</option>
                        <?php foreach($allowedGenres as $g): ?>
                            <option value="<?= $g ?>"
                                <?= (isset($_POST['genre']) && strtoupper($_POST['genre'])===$g) ? 'selected' : '' ?>>
                                <?= $g ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="genre-chips">
                       
                </div>
            </div>
        </div>

        <!-- COVER IMAGE -->
        <div class="form-card">
            <div class="form-card-head">🖼️ Cover Image</div>
            <div class="form-card-body">
                <div class="file-zone" id="fileZone">
                    <input type="file" name="cover" accept="image/*"
                           onchange="previewImage(event)" id="coverInput" required>
                    <div class="file-zone-icon">🖼️</div>
                    <div class="file-zone-text">
                        <strong>Click to upload</strong> or drag & drop<br>
                        JPG, PNG, GIF, WEBP — max 5 MB
                    </div>
                </div>
                <div class="preview-wrap" id="previewWrap">
                    <img id="preview" src="" alt="Preview">
                    <div class="preview-info">
                        <div class="preview-name" id="previewName"></div>
                        <div class="preview-size" id="previewSize"></div>
                        <div class="preview-ok">✅ Ready to upload</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- STORY -->
        <div class="form-card">
            <div class="form-card-head">📜 Story Content</div>
            <div class="form-card-body">
                <div class="field">
                    <label class="field-label">Story / Novel Content
                        <span style="color:var(--dim);font-weight:400;text-transform:none;letter-spacing:0;font-size:11px;margin-left:6px">
                            (optional — can be added later via Edit)
                        </span>
                    </label>
                    <textarea name="story" id="storyField"
                              placeholder="Write the novel's story here...&#10;&#10;You can write as much as you want. Each paragraph will be displayed beautifully on the reading page.&#10;&#10;Leave blank if you want to add the story later."
                              oninput="updateCharCount()"><?= isset($_POST['story']) ? htmlspecialchars($_POST['story']) : '' ?></textarea>
                    <div class="char-count" id="charCount">0 characters · 0 words</div>
                    <div class="story-hint">
                        💡 Tip: Press Enter twice to create a new paragraph. Your story will be displayed with a beautiful reading interface including font controls and a progress bar.
                    </div>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="submit" class="btn-save">💾 Save Novel</button>
                
            </div>
        </div>

    </form>

</div>
</div>

<script>
/* Genre quick-pick chips */
function pickGenre(val) {
    document.getElementById('genreSelect').value = val;
    syncChips(val);
}
function syncChips(val) {
    document.querySelectorAll('.genre-chip').forEach(c => {
        c.classList.toggle('selected', c.textContent.trim().toUpperCase().includes(val));
    });
}

/* Sync chips on load if genre was pre-selected (after error) */
const preSelected = document.getElementById('genreSelect').value;
if (preSelected) syncChips(preSelected);

/* Cover preview */
function previewImage(event) {
    const file = event.target.files[0];
    if (!file) return;
    const img  = document.getElementById('preview');
    const wrap = document.getElementById('previewWrap');
    img.src = URL.createObjectURL(file);
    document.getElementById('previewName').textContent = file.name;
    document.getElementById('previewSize').textContent = (file.size / 1024).toFixed(1) + ' KB';
    wrap.style.display = 'flex';
    document.getElementById('fileZone').style.borderColor = '#4ade80';
}

/* Character / word counter */
function updateCharCount() {
    const txt   = document.getElementById('storyField').value;
    const chars = txt.length;
    const words = txt.trim() === '' ? 0 : txt.trim().split(/\s+/).length;
    document.getElementById('charCount').textContent =
        chars.toLocaleString() + ' characters · ' + words.toLocaleString() + ' words';
}
updateCharCount();

/* Fade in */
document.body.style.opacity = '0';
document.body.style.transition = 'opacity .35s';
requestAnimationFrame(() => { document.body.style.opacity = '1'; });
</script>
</body>
</html>