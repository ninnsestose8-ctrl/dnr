<?php
include 'db.php';

$id    = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$novel = $conn->query("SELECT * FROM novels WHERE id = $id")->fetch_assoc();

if (!$novel) { header('Location: index.php'); exit; }

$conn->query("UPDATE novels SET views = views + 1 WHERE id = $id");

$cover  = !empty($novel['cover']) ? 'uploads/' . htmlspecialchars($novel['cover']) : 'uploads/default-cover.png';
$title  = htmlspecialchars($novel['title']);
$author = htmlspecialchars($novel['author']);
$genre  = strtoupper(htmlspecialchars($novel['genre']));

$storyRaw = $novel['story'] ?? $novel['content'] ?? $novel['description'] ?? $novel['synopsis'] ?? '';
$hasStory = trim($storyRaw) !== '';

$genreColors = [
    'ACTION'    => '#d97706',
    'BIOGRAPHY' => '#4f46e5',
    'HORROR'    => '#dc2626',
    'FANTASY'   => '#21ad67',
    'ROMANCE'   => '#db2777',
];
$accent = $genreColors[$genre] ?? '#e50914';

$chapters = [];

if ($hasStory) {
    $pattern = '/(?m)^((?:Chapter|CHAPTER)\s+\d+[^\n]*)\n?/';
    $parts = preg_split($pattern, $storyRaw, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

    $headingPattern = '/^(?:Chapter|CHAPTER)\s+\d+/i';
    $i = 0;

    if (!empty($parts[0]) && !preg_match($headingPattern, $parts[0])) {
        $i = 1;
    }

    while ($i < count($parts)) {
        $heading = trim($parts[$i]);
        if (!preg_match($headingPattern, $heading)) { $i++; continue; }

        $body = isset($parts[$i + 1]) ? trim($parts[$i + 1]) : '';

        if (preg_match($headingPattern, $body)) {
            $chapters[] = ['title' => $heading, 'body' => ''];
            $i++;
            continue;
        }

        $chapters[] = ['title' => $heading, 'body' => $body];
        $i += 2;
    }

    if (empty($chapters)) {
        $allWords  = preg_split('/\s+/', $storyRaw);
        $chunkSize = 400;
        $chunkNum  = 1;
        for ($j = 0; $j < count($allWords); $j += $chunkSize) {
            $chapters[] = [
                'title' => 'Chapter ' . $chunkNum,
                'body'  => implode(' ', array_slice($allWords, $j, $chunkSize)),
            ];
            $chunkNum++;
        }
    }
}

$totalChapters  = count($chapters);
$currentChapter = isset($_GET['ch']) ? max(1, min((int)$_GET['ch'], $totalChapters)) : 1;
$ch             = $totalChapters > 0 ? $chapters[$currentChapter - 1] : null;

$chWords = $ch ? count(preg_split('/\s+/', trim($ch['body']))) : 0;
$chMins  = max(1, round($chWords / 200));
$pct     = $totalChapters > 0 ? round(($currentChapter / $totalChapters) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $title ?> — <?= $ch ? htmlspecialchars($ch['title']) : 'Read' ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Lora:ital,wght@0,400;0,600;1,400;1,600&family=DM+Sans:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,700;1,400;1,700&family=EB+Garamond:ital,wght@0,400;0,500;1,400;1,500&family=Merriweather:ital,wght@0,300;0,400;1,300;1,400&family=Crimson+Text:ital,wght@0,400;0,600;1,400;1,600&family=Source+Serif+4:ital,wght@0,300;0,400;1,300;1,400&family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<style>
:root {
    --accent:      <?= $accent ?>;
    --accent-glow: <?= $accent ?>44;
    --accent-soft: <?= $accent ?>18;
    --sidebar-w:   220px;
    --topbar-h:    52px;
    --read-font:   'Lora', Georgia, serif;
}

* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    overflow-x: hidden;
}

/* ══ TOPBAR ══ */
.read-topbar {
    position: fixed; top:0; left:0; right:0;
    height: var(--topbar-h);
    background: rgba(11,11,15,.97);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center;
    padding: 0 20px; gap: 14px; z-index: 200;
    transition: transform .4s cubic-bezier(.22,.61,.36,1), opacity .4s;
}
.read-topbar.hidden-bar {
    transform: translateY(-100%);
    opacity: 0;
    pointer-events: none;
}
.tb-left { display:flex; flex-direction:column; min-width:0; }
.tb-book-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 17px; letter-spacing:.04em; color:#fff;
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
    max-width:260px;
}
.tb-book-author { font-size:11px; color:var(--muted); }

.tb-center {
    flex:1; display:flex;
    justify-content:center; align-items:center; gap:10px;
}
.prog-bar-wrap {
    width:160px; height:3px; background:var(--surface3);
    border-radius:99px; overflow:hidden;
}
.prog-bar-fill {
    height:100%;
    background: linear-gradient(to right, var(--accent), color-mix(in srgb, var(--accent) 60%, #fff));
    border-radius:99px;
    width:<?= $pct ?>%;
}
.prog-label { font-size:11px; color:var(--muted); font-weight:600; white-space:nowrap; }

.tb-right { display:flex; align-items:center; gap:7px; margin-left:auto; }

.tb-btn {
    height:30px; padding:0 11px; border-radius:7px;
    border:1px solid var(--border); background:var(--surface);
    color:var(--muted); font-size:12px; font-weight:600;
    cursor:pointer; transition:.18s; text-decoration:none;
    font-family:'DM Sans',sans-serif;
    display:inline-flex; align-items:center; gap:5px;
    white-space:nowrap;
}
.tb-btn:hover { background:var(--surface2); color:var(--text); }
.tb-btn.active { background:var(--accent-soft); color:var(--accent); border-color:var(--accent); }

.fc-wrap { display:flex; gap:3px; }
.fc-btn {
    width:28px; height:28px; border-radius:6px;
    border:1px solid var(--border); background:var(--surface);
    color:var(--muted); font-size:11px; font-weight:800;
    cursor:pointer; transition:.18s;
    display:flex; align-items:center; justify-content:center;
}
.fc-btn:hover { background:var(--accent); color:#fff; border-color:var(--accent); }

/* ══ IMMERSIVE TOGGLE BUTTON (floating, always visible) ══ */
.immersive-fab {
    position: fixed;
    bottom: 28px;
    right: 28px;
    width: 46px;
    height: 46px;
    border-radius: 50%;
    background: rgba(11,11,15,.92);
    border: 1px solid var(--border);
    backdrop-filter: blur(16px);
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; z-index: 300;
    transition: background .2s, box-shadow .2s, transform .2s;
    box-shadow: 0 4px 20px rgba(0,0,0,.5);
    color: var(--muted);
}
.immersive-fab:hover {
    background: var(--accent);
    color: #fff;
    border-color: var(--accent);
    box-shadow: 0 4px 24px var(--accent-glow);
    transform: scale(1.08);
}
.immersive-fab svg { width:18px; height:18px; stroke:currentColor; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }

/* Immersive peek trigger — hover top edge to reveal bar */
.topbar-peek {
    position: fixed; top: 0; left: 0; right: 0;
    height: 8px; z-index: 199;
    cursor: pointer;
}

/* ══ FONT PICKER PANEL ══ */
.font-panel {
    position: fixed;
    top: calc(var(--topbar-h) + 8px);
    right: 20px;
    background: rgba(11,11,15,.98);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 16px;
    width: 270px;
    z-index: 250;
    backdrop-filter: blur(24px);
    box-shadow: 0 16px 48px rgba(0,0,0,.7);
    transform: translateY(-8px) scale(.97);
    opacity: 0;
    pointer-events: none;
    transition: transform .22s cubic-bezier(.34,1.56,.64,1), opacity .18s;
}
.font-panel.open {
    transform: translateY(0) scale(1);
    opacity: 1;
    pointer-events: all;
}
.fp-title {
    font-size: 10px; font-weight: 700; letter-spacing: .14em;
    text-transform: uppercase; color: var(--muted);
    margin-bottom: 12px;
    display: flex; align-items: center; gap: 8px;
}
.fp-title::after {
    content:''; flex:1; height:1px; background: var(--border);
}
.fp-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 7px;
}
.fp-option {
    padding: 11px 12px;
    border-radius: 9px;
    border: 1px solid var(--border);
    background: var(--surface);
    cursor: pointer;
    transition: .18s;
    text-align: center;
}
.fp-option:hover {
    background: var(--surface2);
    border-color: var(--accent);
}
.fp-option.selected {
    background: var(--accent-soft);
    border-color: var(--accent);
}
.fp-font-name {
    font-size: 11px;
    font-weight: 700;
    color: var(--muted);
    margin-bottom: 4px;
    letter-spacing: .03em;
}
.fp-option.selected .fp-font-name { color: var(--accent); }
.fp-sample {
    font-size: 15px;
    color: var(--text);
    line-height: 1.3;
}

/* ══ LAYOUT ══ */
.read-layout {
    display:flex;
    padding-top: var(--topbar-h);
    min-height:100vh;
    transition: padding-top .4s cubic-bezier(.22,.61,.36,1);
}
.read-layout.immersive {
    padding-top: 0;
}

/* ══ SIDEBAR ══ */
.chapters-sidebar {
    position:fixed;
    top:var(--topbar-h); left:0;
    width:var(--sidebar-w);
    height:calc(100vh - var(--topbar-h));
    background:var(--surface);
    border-right:1px solid var(--border);
    overflow-y:auto; z-index:100;
    display:flex; flex-direction:column;
    scrollbar-width:thin;
    scrollbar-color:var(--surface3) transparent;
    transition:transform .35s cubic-bezier(.22,.61,.36,1), top .4s cubic-bezier(.22,.61,.36,1), height .4s cubic-bezier(.22,.61,.36,1);
}

/* Hidden state — sidebar slides off left */
.chapters-sidebar.hidden {
    transform:translateX(-100%);
}
.chapters-sidebar.mob-open { transform:translateX(0); }

/* Immersive: sidebar starts from top:0 */
.read-layout.immersive .chapters-sidebar {
    top: 0;
    height: 100vh;
}

.sb-head {
    padding:16px 18px 12px;
    border-bottom:1px solid var(--border);
    position:sticky; top:0;
    background:var(--surface2); z-index:2;
}
.sb-head-label {
    font-size:10px; font-weight:700; letter-spacing:.12em;
    text-transform:uppercase; color:var(--muted); margin-bottom:8px;
}
.sb-book { display:flex; gap:10px; align-items:center; }
.sb-cover {
    width:36px; height:48px; object-fit:cover;
    border-radius:6px; flex-shrink:0;
    border:1px solid var(--border);
}
.sb-book-name  { font-size:12px; font-weight:700; color:#fff; line-height:1.3; }
.sb-book-author{ font-size:10px; color:var(--muted); margin-top:2px; }

.sb-chapter-count {
    margin-top: 10px;
    font-size: 11px;
    color: var(--muted);
    display: flex;
    align-items: center;
    gap: 6px;
}
.sb-chapter-count span {
    background: var(--accent-soft);
    color: var(--accent);
    border: 1px solid var(--accent);
    border-radius: 5px;
    padding: 1px 7px;
    font-weight: 700;
    font-size: 11px;
}

.ch-list { padding:8px 0; flex:1; }

.ch-item {
    display:flex; align-items:center; gap:10px;
    padding:10px 18px;
    border-left:3px solid transparent;
    transition:.18s; text-decoration:none;
    color:var(--muted); cursor:pointer;
}
.ch-item:hover { background:var(--surface2); color:var(--text); }
.ch-item.active {
    background:var(--accent-soft);
    border-left-color:var(--accent);
    color:#fff;
}
.ch-num {
    font-family:'Bebas Neue',sans-serif;
    font-size:18px; color:var(--dim);
    line-height:1; flex-shrink:0; min-width:26px;
}
.ch-item.active .ch-num { color:var(--accent); }
.ch-name {
    font-size:12px; font-weight:600; line-height:1.35;
    overflow:hidden;
    display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical;
}

/* ══ MAIN ══ */
.read-main {
    margin-left:var(--sidebar-w);
    flex:1;
    display:flex;
    justify-content:center;
    padding:0 32px 100px;
    transition:margin-left .35s cubic-bezier(.22,.61,.36,1);
}
.read-main.no-sidebar { margin-left:0; }

.read-content {
    width:100%;
    max-width:700px;
    padding-top:48px;
}

/* Chapter header */
.ch-header { margin-bottom:36px; }
.ch-eyebrow {
    font-size:11px; font-weight:700; letter-spacing:.15em;
    color:var(--accent); text-transform:uppercase;
    margin-bottom:10px;
    display:flex; align-items:center; gap:8px;
}
.ch-eyebrow::after {
    content:''; flex:1; height:1px;
    background:linear-gradient(to right, var(--accent-soft), transparent);
}
.ch-title {
    font-family:'Lora',Georgia,serif;
    font-size:clamp(26px,4vw,40px);
    font-weight:600; color:#fff;
    line-height:1.2; margin-bottom:14px;
}
.ch-meta {
    display:flex; align-items:center; gap:6px;
    font-size:13px; color:var(--muted); flex-wrap:wrap;
}
.meta-dot {
    width:3px; height:3px; border-radius:50%;
    background:var(--dim); flex-shrink:0;
}
.ch-divider {
    height:1px; background:var(--border);
    margin:22px 0 38px;
}

/* Story body */
.story-body {
    font-family: var(--read-font);
    font-size:18px; line-height:1.95;
    color:rgba(232,234,242,.84);
    transition:font-size .2s, font-family .25s;
}
.story-body > p:first-child::first-letter {
    font-family: var(--read-font);
    font-size:5em; font-weight:600;
    float:left; line-height:.82;
    margin-right:10px; margin-top:8px;
    color:var(--accent);
}
.story-body p { margin-bottom:0; text-indent:2em; }
.story-body p:first-child { text-indent:0; }
.story-body p + p { margin-top:1.55em; }

/* Chapter nav */
.ch-nav {
    display:flex; align-items:center; justify-content:space-between;
    margin-top:64px; padding-top:28px;
    border-top:1px solid var(--border);
    gap:14px; flex-wrap:wrap;
}
.ch-nav-info {
    text-align:center; font-size:12px;
    color:var(--muted); font-weight:600;
}
.ch-nav-info strong { color:var(--accent); }
.btn-nav {
    display:inline-flex; align-items:center; gap:8px;
    padding:11px 22px; border-radius:10px;
    font-size:14px; font-weight:700; text-decoration:none;
    transition:.2s; font-family:'DM Sans',sans-serif;
    border:1px solid var(--border); background:var(--surface);
    color:var(--text);
}
.btn-nav:hover:not(.off) { background:var(--surface2); transform:translateY(-2px); }
.btn-nav.next {
    background:var(--accent); color:#fff; border-color:var(--accent);
    box-shadow:0 4px 16px var(--accent-glow);
}
.btn-nav.next:hover { filter:brightness(1.12); transform:translateY(-2px); }
.btn-nav.off { opacity:.3; pointer-events:none; }

/* No story */
.no-story { text-align:center; padding:100px 20px; color:var(--muted); }
.no-story .icon { font-size:52px; display:block; margin-bottom:18px; }
.no-story h3 { font-size:22px; color:var(--text); margin-bottom:10px; font-weight:700; }
.no-story p  { font-size:15px; line-height:1.7; max-width:380px; margin:0 auto 24px; }
.btn-add-story {
    display:inline-flex; align-items:center; gap:8px;
    background:var(--accent); color:#fff;
    padding:12px 26px; border-radius:10px; font-weight:700;
    text-decoration:none; font-size:14px; transition:.2s;
    box-shadow:0 4px 16px var(--accent-glow);
}
.btn-add-story:hover { filter:brightness(1.12); transform:translateY(-2px); }

/* Mobile overlay */
.mob-overlay {
    display:none; position:fixed; inset:0;
    background:rgba(0,0,0,.65); z-index:99;
    backdrop-filter:blur(3px);
}
.mob-overlay.show { display:block; }

/* Immersive mode ambient glow in bg */
body.immersive-mode::before {
    content:'';
    position:fixed; inset:0;
    background: radial-gradient(ellipse 60% 40% at 50% 0%, <?= $accent ?>0d 0%, transparent 70%);
    pointer-events:none; z-index:0;
    opacity:0; transition:opacity .6s;
}
body.immersive-mode.glow-ready::before { opacity:1; }

/* Scrollbar */
::-webkit-scrollbar       { width:5px; }
::-webkit-scrollbar-track { background:transparent; }
::-webkit-scrollbar-thumb { background:var(--surface3); border-radius:99px; }

/* Tooltip */
[data-tip] { position:relative; }
[data-tip]::after {
    content: attr(data-tip);
    position:absolute; bottom:calc(100% + 8px); left:50%;
    transform:translateX(-50%);
    background:rgba(11,11,15,.95);
    border:1px solid var(--border);
    color:var(--text); font-size:11px; font-weight:600;
    padding:4px 9px; border-radius:6px; white-space:nowrap;
    opacity:0; pointer-events:none;
    transition:opacity .15s;
}
[data-tip]:hover::after { opacity:1; }

/* Responsive */
@media (max-width:768px) {
    :root { --sidebar-w:240px; }
    .chapters-sidebar { transform:translateX(-100%); }
    .read-main        { margin-left:0; }
    .prog-bar-wrap, .prog-label { display:none; }
    .story-body { font-size:16px; }
    .read-content { padding-top:28px; }
    .tb-book-title { max-width:140px; }
    .fp-grid { grid-template-columns: 1fr 1fr; }
}
</style>
</head>
<body>

<!-- ══ TOP BAR ══ -->
<div class="read-topbar" id="readTopbar">
    <div class="tb-left">
        <div class="tb-book-title"><?= $title ?></div>
        <div class="tb-book-author">by <?= $author ?></div>
    </div>

    <div class="tb-center">
        <?php if ($totalChapters > 0): ?>
        <div class="prog-bar-wrap">
            <div class="prog-bar-fill"></div>
        </div>
        <div class="prog-label">Chapter <?= $currentChapter ?> of <?= $totalChapters ?></div>
        <?php endif; ?>
    </div>

    <div class="tb-right">
        <div class="fc-wrap">
            <button class="fc-btn" onclick="chSize(-1)" data-tip="Smaller text">A−</button>
            <button class="fc-btn" onclick="chSize(+1)" data-tip="Larger text">A+</button>
        </div>

        <!-- Font picker button -->
        <button class="tb-btn" id="fontBtn" onclick="toggleFontPanel(event)" data-tip="Reading font">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/></svg>
            Font
        </button>

        <!-- Sidebar toggle -->
        <button class="tb-btn" id="sidebarToggleBtn" onclick="toggleSidebar()" data-tip="Toggle chapters">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
            Chapters
        </button>

        <!-- Immersive mode toggle -->
        <button class="tb-btn" id="immersiveBtn" onclick="toggleImmersive()" data-tip="Focus mode">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/></svg>
            Focus
        </button>

        <a href="index.php" class="tb-btn">← Library</a>
    </div>
</div>

<!-- Peek zone — hover top edge in immersive mode to show bar -->
<div class="topbar-peek" id="topbarPeek" onmouseenter="peekTopbar()"></div>

<!-- Font picker panel -->
<div class="font-panel" id="fontPanel">
    <div class="fp-title">Choose Reading Font</div>
    <div class="fp-grid" id="fontGrid">
        <!-- populated by JS -->
    </div>
</div>

<!-- Mobile overlay -->
<div class="mob-overlay" id="mobOverlay" onclick="toggleSidebar()"></div>

<!-- Immersive FAB -->
<button class="immersive-fab" id="immersiveFab" onclick="toggleImmersive()" data-tip="Exit focus" style="display:none">
    <svg viewBox="0 0 24 24"><path d="M8 3v3a2 2 0 0 1-2 2H3m18 0h-3a2 2 0 0 1-2-2V3m0 18v-3a2 2 0 0 1 2-2h3M3 16h3a2 2 0 0 1 2 2v3"/></svg>
</button>

<div class="read-layout" id="readLayout">

    <!-- ══ SIDEBAR ══ -->
    <aside class="chapters-sidebar" id="sidebar">
        <div class="sb-head">
            <div class="sb-head-label">Table of Contents</div>
            <div class="sb-book">
                <img src="<?= $cover ?>" class="sb-cover" alt="Cover">
                <div>
                    <div class="sb-book-name"><?= $title ?></div>
                    <div class="sb-book-author">by <?= $author ?></div>
                </div>
            </div>
            <?php if ($totalChapters > 0): ?>
            <div class="sb-chapter-count">
                <span><?= $totalChapters ?></span>
                Chapter<?= $totalChapters !== 1 ? 's' : '' ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="ch-list">
            <?php if ($totalChapters > 0): ?>
                <?php foreach ($chapters as $i => $c): ?>
                <a href="read.php?id=<?= $id ?>&ch=<?= $i + 1 ?>"
                   class="ch-item <?= ($i + 1 === $currentChapter) ? 'active' : '' ?>">
                    <span class="ch-num"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span>
                    <span class="ch-name"><?= htmlspecialchars($c['title']) ?></span>
                </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="padding:24px 18px;color:var(--muted);font-size:13px;text-align:center;">
                    No chapters yet.<br>
                    <a href="edit.php?id=<?= $id ?>" style="color:var(--accent)">Add story →</a>
                </div>
            <?php endif; ?>
        </div>
    </aside>

    <!-- ══ MAIN READING AREA ══ -->
    <main class="read-main" id="readMain">
        <div class="read-content">

            <?php if (!$hasStory): ?>
            <div class="no-story">
                <span class="icon">📭</span>
                <h3>No Story Added Yet</h3>
                <p>This novel doesn't have story content yet. Add it through the edit page.</p>
                <a href="edit.php?id=<?= $id ?>" class="btn-add-story">✏️ Add Story Now</a>
            </div>

            <?php elseif ($ch): ?>

            <div class="ch-header">
                <div class="ch-eyebrow">Chapter <?= $currentChapter ?> of <?= $totalChapters ?></div>
                <h1 class="ch-title"><?= htmlspecialchars($ch['title']) ?></h1>
                <div class="ch-meta">
                    <span><?= $author ?></span>
                    <span class="meta-dot"></span>
                    <span style="color:var(--accent)"><?= $genre ?></span>
                    <span class="meta-dot"></span>
                    <span>~<?= number_format($chWords) ?> words</span>
                    <span class="meta-dot"></span>
                    <span><?= $chMins ?> min read</span>
                </div>
            </div>
            <div class="ch-divider"></div>

            <div class="story-body" id="storyBody">
                <?php
                $paragraphs = preg_split('/\n{2,}/', trim($ch['body']));
                foreach ($paragraphs as $para) {
                    $para = trim($para);
                    if ($para !== '') {
                        echo '<p>' . nl2br(htmlspecialchars($para)) . '</p>' . "\n";
                    }
                }
                ?>
            </div>

            <div class="ch-nav">
                <?php if ($currentChapter > 1): ?>
                    <a href="read.php?id=<?= $id ?>&ch=<?= $currentChapter - 1 ?>" class="btn-nav prev">← Previous</a>
                <?php else: ?>
                    <span class="btn-nav off">← Previous</span>
                <?php endif; ?>

                <div class="ch-nav-info">
                    Chapter <strong><?= $currentChapter ?></strong> of <strong><?= $totalChapters ?></strong>
                    &nbsp;·&nbsp;
                    <strong><?= $pct ?>%</strong> complete
                </div>

                <?php if ($currentChapter < $totalChapters): ?>
                    <a href="read.php?id=<?= $id ?>&ch=<?= $currentChapter + 1 ?>" class="btn-nav next">Next Chapter →</a>
                <?php else: ?>
                    <span class="btn-nav next off">Finished ✓</span>
                <?php endif; ?>
            </div>

            <?php endif; ?>
        </div>
    </main>

</div>

<script src="assets/js/script.js"></script>
<script>
/* ══════════════════════════════════════════
   FONT PICKER
   ══════════════════════════════════════════ */
const FONTS = [
    { key: 'lora',        name: 'Lora',            stack: "'Lora', Georgia, serif",            sample: 'Aa' },
    { key: 'playfair',    name: 'Playfair',         stack: "'Playfair Display', Georgia, serif", sample: 'Aa' },
    { key: 'garamond',    name: 'EB Garamond',      stack: "'EB Garamond', Georgia, serif",      sample: 'Aa' },
    { key: 'merriweather',name: 'Merriweather',     stack: "'Merriweather', Georgia, serif",     sample: 'Aa' },
    { key: 'crimson',     name: 'Crimson Text',     stack: "'Crimson Text', Georgia, serif",     sample: 'Aa' },
    { key: 'source-serif',name: 'Source Serif',     stack: "'Source Serif 4', Georgia, serif",   sample: 'Aa' },
    { key: 'baskerville', name: 'Libre Baskerville',stack: "'Libre Baskerville', Georgia, serif",sample: 'Aa' },
    { key: 'dm-sans',     name: 'DM Sans',          stack: "'DM Sans', sans-serif",              sample: 'Aa' },
];

const FONT_SAMPLES = {
    'lora':         'The oak stands tall.',
    'playfair':     'The oak stands tall.',
    'garamond':     'The oak stands tall.',
    'merriweather': 'The oak stands tall.',
    'crimson':      'The oak stands tall.',
    'source-serif': 'The oak stands tall.',
    'baskerville':  'The oak stands tall.',
    'dm-sans':      'The oak stands tall.',
};

let currentFont = localStorage.getItem('dnr_font') || 'lora';
const fontGrid = document.getElementById('fontGrid');
const fontPanel = document.getElementById('fontPanel');
const fontBtn   = document.getElementById('fontBtn');
const storyBody = document.getElementById('storyBody');

function applyFont(key) {
    const f = FONTS.find(x => x.key === key);
    if (!f) return;
    currentFont = key;
    document.documentElement.style.setProperty('--read-font', f.stack);
    if (storyBody) storyBody.style.fontFamily = f.stack;
    localStorage.setItem('dnr_font', key);
    document.querySelectorAll('.fp-option').forEach(el => {
        el.classList.toggle('selected', el.dataset.fontKey === key);
    });
}

function buildFontGrid() {
    fontGrid.innerHTML = '';
    FONTS.forEach(f => {
        const btn = document.createElement('button');
        btn.className = 'fp-option' + (f.key === currentFont ? ' selected' : '');
        btn.dataset.fontKey = f.key;
        btn.innerHTML = `
            <div class="fp-font-name">${f.name}</div>
            <div class="fp-sample" style="font-family:${f.stack}">${f.sample}</div>
        `;
        btn.onclick = () => { applyFont(f.key); };
        fontGrid.appendChild(btn);
    });
}

function toggleFontPanel(e) {
    e.stopPropagation();
    fontPanel.classList.toggle('open');
    fontBtn.classList.toggle('active', fontPanel.classList.contains('open'));
}

document.addEventListener('click', (e) => {
    if (!fontPanel.contains(e.target) && e.target !== fontBtn) {
        fontPanel.classList.remove('open');
        fontBtn.classList.remove('active');
    }
});

buildFontGrid();
applyFont(currentFont);

/* ══════════════════════════════════════════
   FONT SIZE
   ══════════════════════════════════════════ */
let fs = parseInt(localStorage.getItem('dnr_fs') || '18');
function chSize(d) {
    fs = Math.min(26, Math.max(13, fs + d));
    const b = document.getElementById('storyBody');
    if (b) b.style.fontSize = fs + 'px';
    localStorage.setItem('dnr_fs', fs);
}
if (storyBody) storyBody.style.fontSize = fs + 'px';

/* ══════════════════════════════════════════
   SIDEBAR TOGGLE
   ══════════════════════════════════════════ */
const sidebar        = document.getElementById('sidebar');
const readMain       = document.getElementById('readMain');
const overlay        = document.getElementById('mobOverlay');
const sidebarTogBtn  = document.getElementById('sidebarToggleBtn');
let   isOpen         = window.innerWidth >= 769;

function applyState() {
    const mobile = window.innerWidth < 769;
    if (mobile) {
        sidebar.classList.remove('hidden');
        sidebar.classList.toggle('mob-open', isOpen);
        overlay.classList.toggle('show', isOpen);
        readMain.classList.remove('no-sidebar');
    } else {
        sidebar.classList.remove('mob-open');
        sidebar.classList.toggle('hidden', !isOpen);
        readMain.classList.toggle('no-sidebar', !isOpen);
        overlay.classList.remove('show');
    }
    sidebarTogBtn && sidebarTogBtn.classList.toggle('active', isOpen);
}

function toggleSidebar() {
    isOpen = !isOpen;
    applyState();
    localStorage.setItem('dnr_sidebar', isOpen ? '1' : '0');
}

// Restore sidebar preference
const savedSidebar = localStorage.getItem('dnr_sidebar');
if (savedSidebar !== null) isOpen = savedSidebar === '1';

window.addEventListener('resize', applyState);
applyState();

/* ══════════════════════════════════════════
   IMMERSIVE / FOCUS MODE
   ══════════════════════════════════════════ */
const topbar       = document.getElementById('readTopbar');
const readLayout   = document.getElementById('readLayout');
const immersiveFab = document.getElementById('immersiveFab');
const immersiveBtn = document.getElementById('immersiveBtn');
const topbarPeek   = document.getElementById('topbarPeek');
let   immersive    = false;
let   peekTimer    = null;

function enterImmersive() {
    immersive = true;
    document.body.classList.add('immersive-mode');
    topbar.classList.add('hidden-bar');
    readLayout.classList.add('immersive');
    immersiveFab.style.display = 'flex';
    immersiveBtn.classList.add('active');
    // Hide sidebar in immersive mode
    const wasSidebarOpen = isOpen;
    if (wasSidebarOpen) { isOpen = false; applyState(); }
    immersiveFab._wasOpen = wasSidebarOpen;
    setTimeout(() => document.body.classList.add('glow-ready'), 50);
    localStorage.setItem('dnr_immersive', '1');
}

function exitImmersive() {
    immersive = false;
    document.body.classList.remove('immersive-mode', 'glow-ready');
    topbar.classList.remove('hidden-bar');
    readLayout.classList.remove('immersive');
    immersiveFab.style.display = 'none';
    immersiveBtn.classList.remove('active');
    // Restore sidebar
    if (immersiveFab._wasOpen) { isOpen = true; applyState(); }
    clearTimeout(peekTimer);
    localStorage.setItem('dnr_immersive', '0');
}

function toggleImmersive() {
    immersive ? exitImmersive() : enterImmersive();
}

// Hover top edge to peek the topbar in immersive mode
function peekTopbar() {
    if (!immersive) return;
    topbar.classList.remove('hidden-bar');
    clearTimeout(peekTimer);
    peekTimer = setTimeout(() => {
        if (immersive) topbar.classList.add('hidden-bar');
    }, 2800);
}
topbar.addEventListener('mouseleave', () => {
    if (immersive) {
        peekTimer = setTimeout(() => {
            if (immersive) topbar.classList.add('hidden-bar');
        }, 1000);
    }
});
topbar.addEventListener('mouseenter', () => clearTimeout(peekTimer));

// Keyboard shortcut: F = focus mode, [ ] = font size, Esc = exit
document.addEventListener('keydown', e => {
    if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
    if (e.key === 'f' || e.key === 'F') toggleImmersive();
    if (e.key === '[') chSize(-1);
    if (e.key === ']') chSize(+1);
    if (e.key === 'Escape' && immersive) exitImmersive();
    if (e.key === 'b' || e.key === 'B') toggleSidebar();
});

// Restore immersive on page reload (optional)
// if (localStorage.getItem('dnr_immersive') === '1') enterImmersive();

/* ══════════════════════════════════════════
   MISC
   ══════════════════════════════════════════ */
const activeChItem = document.querySelector('.ch-item.active');
if (activeChItem) activeChItem.scrollIntoView({ block: 'center', behavior: 'smooth' });

document.body.style.opacity    = '0';
document.body.style.transition = 'opacity .35s';
requestAnimationFrame(() => { document.body.style.opacity = '1'; });
</script>
</body>
</html>
