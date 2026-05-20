<?php
include 'db.php';

$result = $conn->query("SELECT * FROM novels ORDER BY id DESC");
$total  = $conn->query("SELECT COUNT(*) AS cnt FROM novels")->fetch_assoc()['cnt'];

$genres = ['ACTION', 'BIOGRAPHY', 'HORROR', 'FANTASY', 'ROMANCE'];

$all_novels = [];
while ($row = $result->fetch_assoc()) {
    $all_novels[] = $row;
}

$genreCount  = $conn->query("SELECT COUNT(DISTINCT genre) AS cnt FROM novels")->fetch_assoc()['cnt'];
$authorCount = $conn->query("SELECT COUNT(DISTINCT author) AS cnt FROM novels")->fetch_assoc()['cnt'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Digital Novel Repository</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">

<style>
/* ── LANDING PAGE ADDITIONS ── */
/* These styles are added on top of your existing style.css */

/* ── NAVBAR ── */
.topbar {
    position: sticky;
    top: 0;
    z-index: 100;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 40px;
    height: 64px;
    background: linear-gradient(to bottom, rgba(10,10,10,0.98) 0%, rgba(10,10,10,0.85) 100%);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border-bottom: 1px solid rgba(255,255,255,0.07);
    box-shadow: 0 4px 24px rgba(0,0,0,0.4);
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
}
.brand-icon {
    width: 38px; height: 38px;
    background: #E50914;
    border-radius: 9px;
    display: flex; align-items: center; justify-content: center;
    font-size: 19px;
    flex-shrink: 0;
    box-shadow: 0 0 16px rgba(229,9,20,0.45);
}
.brand-name {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 22px;
    letter-spacing: 2px;
    color: #fff;
    line-height: 1;
}
.brand-sub {
    font-size: 11px;
    color: #888;
    letter-spacing: 0.5px;
    margin-top: 2px;
}

/* Nav links (new) */
.nav-links {
    display: flex;
    gap: 28px;
    list-style: none;
    margin-left: 32px;
}
.nav-links a {
    color: #999;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: color .2s;
    letter-spacing: 0.3px;
}
.nav-links a:hover, .nav-links a.active { color: #fff; }

.topbar-left { display: flex; align-items: center; }
.topbar-right { display: flex; align-items: center; gap: 14px; }

/* Theme button styling */
#themeBtn {
    background: rgba(255,255,255,0.07);
    border: 1px solid rgba(255,255,255,0.12);
    color: #ccc;
    font-size: 13px;
    padding: 7px 14px;
    border-radius: 6px;
    cursor: pointer;
    font-family: 'DM Sans', sans-serif;
    transition: background .2s;
}
#themeBtn:hover { background: rgba(255,255,255,0.14); }

.btn-add {
    display: inline-flex; align-items: center; gap: 7px;
    background: #E50914; color: #fff;
    text-decoration: none; font-size: 13px; font-weight: 700;
    padding: 9px 20px; border-radius: 6px;
    transition: background .2s, transform .15s;
    white-space: nowrap;
    letter-spacing: 0.3px;
    box-shadow: 0 4px 14px rgba(229,9,20,0.35);
}
.btn-add:hover { background: #B20710; transform: translateY(-1px); }

/* ── HERO BANNER ── */
.hero {
    position: relative;
    height: 480px;
    overflow: hidden;
    background: linear-gradient(135deg, #1a0a00 0%, #0d0d1a 60%, #0A0A0A 100%);
    display: flex; align-items: flex-end;
    padding: 0 40px 52px;
}
.hero-bg {
    position: absolute; inset: 0;
    background:
        radial-gradient(ellipse 60% 80% at 80% 40%, rgba(229,9,20,0.13) 0%, transparent 60%),
        radial-gradient(ellipse 40% 60% at 20% 70%, rgba(245,197,24,0.07) 0%, transparent 60%),
        radial-gradient(ellipse 30% 50% at 50% 20%, rgba(100,50,200,0.06) 0%, transparent 60%);
}
.hero-vignette {
    position: absolute; inset: 0;
    background:
        linear-gradient(to right, rgba(10,10,10,0.92) 35%, rgba(10,10,10,0.15) 100%),
        linear-gradient(to top, rgba(10,10,10,1) 0%, transparent 55%);
}
.hero-content {
    position: relative; z-index: 2; max-width: 580px;
}
.hero-badge {
    display: inline-flex; align-items: center; gap: 6px;
    background: rgba(229,9,20,0.18);
    border: 1px solid rgba(229,9,20,0.4);
    color: #ff6b6b;
    font-size: 11px; font-weight: 700; letter-spacing: 1.5px;
    padding: 5px 13px; border-radius: 20px; margin-bottom: 16px;
    text-transform: uppercase;
}
.hero-meta {
    display: flex; align-items: center; gap: 12px;
    margin-bottom: 12px; flex-wrap: wrap;
}
.hero-meta-tag { font-size: 12px; color: #888; letter-spacing: 0.5px; }
.hero-meta-dot { width: 3px; height: 3px; border-radius: 50%; background: #555; }
.hero-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 72px; line-height: 0.93;
    letter-spacing: 3px;
    margin-bottom: 16px;
    text-shadow: 0 4px 24px rgba(0,0,0,0.6);
    color: #fff;
}
.hero-title span { color: #E50914; }
.hero-desc {
    font-size: 14px; color: #999;
    max-width: 460px; margin-bottom: 26px; line-height: 1.65;
}
.hero-rating {
    display: flex; align-items: center; gap: 8px; margin-bottom: 28px;
}
.hero-stars { color: #F5C518; font-size: 17px; letter-spacing: 1px; }
.hero-score { font-size: 19px; font-weight: 700; color: #fff; }
.hero-score-label { font-size: 13px; color: #888; }

.hero-actions { display: flex; gap: 12px; flex-wrap: wrap; }
.btn-browse {
    display: inline-flex; align-items: center; gap: 8px;
    background: #E50914; color: #fff;
    text-decoration: none; font-size: 14px; font-weight: 700;
    padding: 13px 26px; border-radius: 6px;
    transition: background .2s, transform .15s;
    letter-spacing: 0.3px;
    box-shadow: 0 6px 20px rgba(229,9,20,0.4);
}
.btn-browse:hover { background: #B20710; transform: translateY(-1px); }
.btn-add-hero {
    display: inline-flex; align-items: center; gap: 8px;
    background: rgba(255,255,255,0.1); color: #fff;
    text-decoration: none; font-size: 14px; font-weight: 600;
    padding: 13px 26px; border-radius: 6px;
    border: 1px solid rgba(255,255,255,0.18);
    transition: background .2s;
    letter-spacing: 0.3px;
}
.btn-add-hero:hover { background: rgba(255,255,255,0.18); }

/* Floating book covers decoration */
.hero-books-preview {
    position: absolute;
    right: 5%;
    top: 50%;
    transform: translateY(-50%);
    display: flex;
    gap: 12px;
    align-items: center;
    z-index: 1;
    opacity: 0.35;
}
.hero-book-thumb {
    border-radius: 6px;
    object-fit: cover;
    box-shadow: 0 8px 24px rgba(0,0,0,0.8);
}
.hero-book-thumb:nth-child(1) { width: 80px; height: 120px; transform: rotate(-4deg) translateY(10px); }
.hero-book-thumb:nth-child(2) { width: 90px; height: 135px; transform: rotate(1deg); }
.hero-book-thumb:nth-child(3) { width: 80px; height: 120px; transform: rotate(4deg) translateY(10px); }

/* ── STATS ROW ── */
.stats {
    display: flex;
    gap: 1px;
    background: rgba(255,255,255,0.06);
    border-top: 1px solid rgba(255,255,255,0.07);
    border-bottom: 1px solid rgba(255,255,255,0.07);
}
.stat {
    flex: 1;
    padding: 22px 32px;
    background: #141414;
    display: flex; flex-direction: column; align-items: center;
    gap: 4px; text-align: center;
    transition: background .2s;
}
.stat:hover { background: #1a1a1a; }
.stat-label {
    font-size: 10px; letter-spacing: 1.8px; color: #555; font-weight: 700;
    text-transform: uppercase;
}
.stat-value {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 44px; line-height: 1;
    color: #fff;
}
.stat-sub { font-size: 12px; color: #777; }

/* ── SECTION HEADERS ── */
.sec-header {
    display: flex; align-items: center; justify-content: space-between;
    padding: 32px 40px 0;
    flex-wrap: wrap; gap: 12px;
}
.sec-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 28px;
    letter-spacing: 1.5px;
    color: #fff;
    display: flex; align-items: center; gap: 10px;
}

/* ── GENRE BAR ── */
.genre-bar {
    display: flex; gap: 8px;
    padding: 20px 40px 4px;
    overflow-x: auto;
    scrollbar-width: none;
}
.genre-bar::-webkit-scrollbar { display: none; }

/* ── POPULAR SCROLL (horizontal shelf) ── */
.popular-scroll {
    display: flex; gap: 16px;
    overflow-x: auto; padding: 20px 40px 28px;
    scrollbar-width: none;
}
.popular-scroll::-webkit-scrollbar { display: none; }

/* ── TOOLBAR ── */
.toolbar {
    display: flex; align-items: center; gap: 12px;
    padding: 28px 40px 0;
    flex-wrap: wrap;
}
.search-wrap {
    display: flex; align-items: center; gap: 9px;
    background: #222; border: 1px solid rgba(255,255,255,0.09);
    border-radius: 6px; padding: 9px 16px; flex: 1; min-width: 200px;
    transition: border-color .2s;
}
.search-wrap:focus-within { border-color: rgba(229,9,20,0.5); }
.search-wrap input {
    background: none; border: none; outline: none;
    color: #fff; font-size: 14px; width: 100%;
    font-family: 'DM Sans', sans-serif;
}
.search-wrap input::placeholder { color: #555; }

#genreFilter {
    background: #222; border: 1px solid rgba(255,255,255,0.09);
    color: #ccc; font-size: 14px;
    padding: 9px 16px; border-radius: 6px;
    font-family: 'DM Sans', sans-serif;
    cursor: pointer; outline: none;
    transition: border-color .2s;
}
#genreFilter:focus { border-color: rgba(229,9,20,0.5); }

/* ── LIBRARY LABEL ── */
.library-label {
    padding: 28px 40px 8px;
    font-family: 'Bebas Neue', sans-serif;
    font-size: 28px; letter-spacing: 1.5px;
    color: #fff;
    display: flex; align-items: center; gap: 10px;
}
.library-label::before { content: "📋"; font-size: 22px; }

/* ── PAGE INFO ── */
.page-info {
    padding: 0 40px 10px;
    font-size: 13px; color: #666;
}

/* ── NOVEL GRID ── */
.novel-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(148px, 1fr));
    gap: 20px;
    padding: 12px 40px 40px;
}

/* ── FOOTER ── */
.site-footer {
    background: #111;
    border-top: 1px solid rgba(255,255,255,0.07);
    padding: 44px 40px 28px;
    margin-top: 20px;
}
.footer-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 32px;
    margin-bottom: 36px;
}
.footer-col-title {
    font-size: 11px; font-weight: 700; letter-spacing: 1.5px;
    color: #fff; margin-bottom: 14px; text-transform: uppercase;
}
.footer-links { list-style: none; display: flex; flex-direction: column; gap: 9px; }
.footer-links a {
    color: #777; text-decoration: none; font-size: 13px;
    transition: color .2s;
}
.footer-links a:hover { color: #fff; }
.footer-newsletter p { font-size: 13px; color: #777; margin-bottom: 14px; line-height: 1.6; }
.newsletter-row { display: flex; gap: 8px; }
.newsletter-row input {
    flex: 1; background: #1c1c1c; border: 1px solid rgba(255,255,255,0.1);
    border-radius: 6px; color: #fff; font-size: 13px;
    padding: 9px 13px; outline: none; font-family: 'DM Sans', sans-serif;
    transition: border-color .2s;
}
.newsletter-row input:focus { border-color: rgba(229,9,20,0.5); }
.newsletter-row button {
    background: #E50914; border: none; color: #fff;
    font-size: 13px; font-weight: 700; padding: 9px 18px;
    border-radius: 6px; cursor: pointer;
    font-family: 'DM Sans', sans-serif;
    transition: background .2s;
    white-space: nowrap;
}
.newsletter-row button:hover { background: #B20710; }
.footer-bottom {
    border-top: 1px solid rgba(255,255,255,0.07);
    padding-top: 22px;
    display: flex; align-items: center; justify-content: space-between;
    flex-wrap: wrap; gap: 12px;
}
.footer-copy { font-size: 12px; color: #444; }
.footer-contact { font-size: 12px; color: #666; }

/* ── DIVIDER ── */
.section-divider {
    height: 1px;
    background: rgba(255,255,255,0.06);
    margin: 8px 40px 0;
}

/* ── RESPONSIVE ── */
@media (max-width: 768px) {
    .topbar { padding: 0 16px; height: 56px; }
    .nav-links { display: none; }
    .hero { padding: 16px 16px 40px; height: auto; min-height: 380px; }
    .hero-title { font-size: 52px; }
    .hero-books-preview { display: none; }
    .stats { flex-direction: column; gap: 1px; }
    .sec-header, .genre-bar, .popular-scroll,
    .toolbar, .library-label, .page-info,
    .novel-grid { padding-left: 16px; padding-right: 16px; }
    .novel-grid { grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 14px; }
    .site-footer { padding: 32px 16px 20px; }
    .stat { padding: 16px 12px; }
    .stat-value { font-size: 36px; }
}
</style>
</head>
<body>
<div class="page">

    <!-- ══ TOPBAR (ENHANCED) ══ -->
    <div class="topbar">
        <div class="topbar-left">
            <a href="index.php" class="brand">
                <div class="brand-icon">📚</div>
                <div>
                    <div class="brand-name">Digital Novel Repository</div>
                    <div class="brand-sub">Manage your collection</div>
                </div>
            </a>
            <ul class="nav-links">
                <li><a href="index.php" class="active">Home</a></li>
                <li><a href="#popular">Popular</a></li>
                <li><a href="#arrivals">New Arrivals</a></li>
                <li><a href="#library">Library</a></li>
            </ul>
        </div>
    </div>

    <!-- ══ HERO BANNER (NEW) ══ -->
    <div class="hero">
        <div class="hero-bg"></div>
        <div class="hero-vignette"></div>

        <!-- Decorative floating covers -->
        <?php
        $previewCovers = array_slice($all_novels, 0, 3);
        if (count($previewCovers) >= 1): ?>
        <div class="hero-books-preview">
            <?php foreach ($previewCovers as $pc):
                $pc_cover = !empty($pc['cover']) ? 'uploads/'.htmlspecialchars($pc['cover']) : 'uploads/default-cover.png';
            ?>
                <img src="<?= $pc_cover ?>" class="hero-book-thumb" alt="">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="hero-content">
            <div class="hero-badge">✦ Featured Collection</div>
            <div class="hero-meta">
                <span class="hero-meta-tag"><?= $total ?> NOVELS</span>
                <div class="hero-meta-dot"></div>
                <span class="hero-meta-tag"><?= $genreCount ?> GENRES</span>
                <div class="hero-meta-dot"></div>
                <span class="hero-meta-tag"><?= $authorCount ?> AUTHORS</span>
            </div>
            <div class="hero-title">DIGITAL<br><span>NOVEL</span><br>REPOSITORY</div>
            <div class="hero-desc">Your curated collection of stories, adventures, and worlds. Discover new favorites, track your reading list, and dive into extraordinary narratives.</div>
            <div class="hero-rating">
                <span class="hero-stars">★★★★★</span>
                <span class="hero-score">9.4</span>
                <span class="hero-score-label">· Highly rated collection</span>
            </div>
            <div class="hero-actions">
                <a href="#popular" class="btn-browse">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><polygon points="5,3 19,12 5,21"/></svg>
                    Browse Now
                </a>
                <a href="create.php" class="btn-add-hero">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                    Add to Collection
                </a>
            </div>
        </div>
    </div>

    <!-- ══ STATS (ENHANCED) ══ -->
    <div class="stats">
        <div class="stat">
            <div class="stat-label">TOTAL NOVELS</div>
            <div class="stat-value"><?= $total ?></div>
            <div class="stat-sub">in the repository</div>
        </div>
        <div class="stat">
            <div class="stat-label">GENRES</div>
            <div class="stat-value"><?= $genreCount ?></div>
            <div class="stat-sub">unique categories</div>
        </div>
        <div class="stat">
            <div class="stat-label">AUTHORS</div>
            <div class="stat-value"><?= $authorCount ?></div>
            <div class="stat-sub">unique authors</div>
        </div>
    </div>

    <!-- ══ GENRE BAR (ORIGINAL — untouched logic) ══ -->
    <div class="genre-bar">
        <button class="genre-btn all active-genre" onclick="setGenre('')">ALL</button>
        <button class="genre-btn action"    onclick="setGenre('ACTION')">ACTION</button>
        <button class="genre-btn biography" onclick="setGenre('BIOGRAPHY')">BIOGRAPHY</button>
        <button class="genre-btn horror"    onclick="setGenre('HORROR')">HORROR</button>
        <button class="genre-btn fantasy"   onclick="setGenre('FANTASY')">FANTASY</button>
        <button class="genre-btn romance"   onclick="setGenre('ROMANCE')">ROMANCE</button>
    </div>

    <!-- ══ POPULAR BOOKS (ORIGINAL — untouched logic) ══ -->
    <div class="sec-header" id="popular">
        <div class="sec-title">🔥 Popular Books</div>
    </div>
    <div class="popular-scroll" id="popularGrid">
    <?php
    $popNovels = array_slice($all_novels, 0, 10);
    if (empty($popNovels)): ?>
        <div class="empty-state"><span>📭</span>No novels yet. Add some!</div>
    <?php else:
        foreach ($popNovels as $i => $n):
            $cover   = !empty($n['cover']) ? 'uploads/'.htmlspecialchars($n['cover']) : 'uploads/default-cover.png';
            $rankCls = $i===0?'gold':($i===1?'silver':($i===2?'bronze':''));
    ?>
    <div class="bcard" data-genre="<?= strtoupper($n['genre']) ?>" style="animation-delay:<?= $i*.05 ?>s">
        <div class="bcard-wrap">
            <img src="<?= $cover ?>" class="bcard-cover" alt="Cover">
            <div class="bcard-rank <?= $rankCls ?>"><?= $i+1 ?></div>
        </div>
        <div class="bcard-title"><?= htmlspecialchars($n['title']) ?></div>
        <div class="bcard-author"><?= htmlspecialchars($n['author']) ?></div>
        <a href="read.php?id=<?= $n['id'] ?>" class="bcard-read">📖 Read Now</a>
    </div>
    <?php endforeach; endif; ?>
    </div>

    <div class="section-divider"></div>

    <!-- ══ NEW ARRIVALS (ORIGINAL — untouched logic) ══ -->
    <div class="sec-header" id="arrivals">
        <div class="sec-title">🆕 New Arrivals</div>
    </div>
    <div class="popular-scroll" id="arrivalsRow">
    <?php
    $newArrivals = array_slice($all_novels, 0, 10);
    if (empty($newArrivals)): ?>
        <div class="empty-state"><span>📭</span>No novels yet.</div>
    <?php else:
        foreach ($newArrivals as $i => $n):
            $cover = !empty($n['cover']) ? 'uploads/'.htmlspecialchars($n['cover']) : 'uploads/default-cover.png';
    ?>
    <div class="bcard" data-genre="<?= strtoupper($n['genre']) ?>" style="animation-delay:<?= $i*.04 ?>s">
        <div class="bcard-wrap">
            <img src="<?= $cover ?>" class="bcard-cover" alt="Cover">
            <div class="bcard-new">NEW</div>
        </div>
        <div class="bcard-title"><?= htmlspecialchars($n['title']) ?></div>
        <div class="bcard-author"><?= htmlspecialchars($n['author']) ?></div>
        <a href="read.php?id=<?= $n['id'] ?>" class="bcard-read">📖 Read Now</a>
    </div>
    <?php endforeach; endif; ?>
    </div>

    <div class="section-divider"></div>

    <!-- ══ TOOLBAR (ORIGINAL — untouched logic) ══ -->
    <div class="toolbar" id="library">
        <div class="search-wrap">
            <span>🔍</span>
            <input type="text" id="searchInput" placeholder="Search by title or author..." onkeyup="filterGrid()">
        </div>
        <select id="genreFilter" onchange="filterGrid()">
            <option value="">All Genres</option>
            <?php foreach($genres as $g): ?>
                <option value="<?= $g ?>"><?= $g ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- ══ FULL LIBRARY GRID (ORIGINAL — untouched logic) ══ -->
    <div class="library-label">Full Library</div>

    <div class="page-info" id="pageInfo"></div>

    <div class="novel-grid" id="novelGrid">
    <?php foreach ($all_novels as $i => $row):
        $cover = !empty($row['cover']) ? 'uploads/'.htmlspecialchars($row['cover']) : 'uploads/default-cover.png';
    ?>
        <div class="novel-card"
             data-title="<?= strtolower($row['title']) ?>"
             data-author="<?= strtolower($row['author']) ?>"
             data-genre="<?= strtoupper($row['genre']) ?>"
             data-index="<?= $i ?>"
             style="animation-delay:<?= $i * .04 ?>s">

            <img src="<?= $cover ?>" class="novel-card-cover" alt="<?= htmlspecialchars($row['title']) ?>">

            <div class="novel-card-actions">
                <a href="edit.php?id=<?= $row['id'] ?>" class="nc-btn nc-btn-edit" title="Edit">✏️</a>
                <a href="delete.php?id=<?= $row['id'] ?>" class="nc-btn nc-btn-delete" title="Delete"
                   onclick="return confirm('Delete this novel?')">🗑️</a>
            </div>

            <div class="novel-card-footer">
                <div class="novel-card-title"><?= htmlspecialchars($row['title']) ?></div>
                <div class="novel-card-author"><?= htmlspecialchars($row['author']) ?></div>
                <div class="novel-card-genre-text"><?= htmlspecialchars($row['genre']) ?></div>
                <a href="read.php?id=<?= $row['id'] ?>" class="novel-card-read">📖 Read Now</a>
            </div>
        </div>
    <?php endforeach; ?>
    </div>

    <div class="pagination-wrap" id="paginationWrap"></div>

    <!-- ══ FOOTER (NEW) ══ -->
    <footer class="site-footer">
        <div class="footer-grid">
            <div>
                <div class="footer-col-title">Explore</div>
                <ul class="footer-links">
                    <li><a href="#">Browse Novels</a></li>
                    <li><a href="#">Top Rated</a></li>
                    <li><a href="#">New Arrivals</a></li>
                    <li><a href="#">By Genre</a></li>
                </ul>
            </div>
            <div>
                <div class="footer-col-title">Manage</div>
                <ul class="footer-links">
                    <li><a href="create.php">Add Novel</a></li>
                    <li><a href="#">My Collection</a></li>
                    <li><a href="#">Reading List</a></li>
                </ul>
            </div>
            <div>
                <div class="footer-col-title">Legal</div>
                <ul class="footer-links">
                    <li><a href="#">Terms of Use</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Help Center</a></li>
                </ul>
            </div>
            <div class="footer-newsletter">
                <div class="footer-col-title">Stay Updated</div>
                <p>Subscribe to get the latest novels and updates delivered to your inbox.</p>
                <div class="newsletter-row">
                    <input type="email" placeholder="your@email.com">
                    <button type="button">Subscribe</button>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="footer-copy">© 2024 Digital Novel Repository · All Rights Reserved.</div>
            <div class="footer-contact">Questions? Contact us at support@novelrepository.com</div>
        </div>
    </footer>

</div><!-- end .page -->

<script>
/* ══════════════════════════════════════════
   ALL ORIGINAL JS — 100% UNTOUCHED
══════════════════════════════════════════ */


(function () {
    const saved = localStorage.getItem('dnr-theme');
    if (saved === 'light') {
        document.documentElement.setAttribute('data-theme', 'light');
        const btn = document.getElementById('themeBtn');
        if (btn) btn.textContent = '🌙 Dark Mode';
    }
})();

/* GENRE BUTTONS — only affect Popular & New Arrivals */
let activeGenre = '';

function setGenre(genre) {
    activeGenre = genre;
    document.querySelectorAll('.genre-btn').forEach(btn => {
        btn.classList.remove('active-genre');
        const t = btn.textContent.trim();
        if ((genre === '' && t === 'ALL') || t === genre) btn.classList.add('active-genre');
    });
    filterCards('#popularGrid .bcard', 'popularGrid', genre);
    filterCards('#arrivalsRow .bcard', 'arrivalsRow', genre);
    /* Full Library intentionally NOT touched */
}

function filterCards(selector, containerId, genre) {
    let visible = 0;
    document.querySelectorAll(selector).forEach(card => {
        const show = genre === '' || card.getAttribute('data-genre') === genre;
        card.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    const wrap = document.getElementById(containerId);
    let emp = wrap.querySelector('.empty-state');
    if (visible === 0) {
        if (!emp) { emp = document.createElement('div'); emp.className = 'empty-state'; wrap.appendChild(emp); }
        emp.innerHTML = '<span>🔍</span>No ' + (genre ? genre.toLowerCase() : '') + ' novels found.';
        emp.style.display = '';
    } else {
        if (emp) emp.style.display = 'none';
    }
}

/* FULL LIBRARY — search + dropdown only, genre buttons excluded */
const PER_PAGE  = 18;
let currentPage = 1;
let allCards    = [];

function getVisibleCards() {
    const query     = document.getElementById('searchInput').value.toLowerCase();
    const genreDrop = document.getElementById('genreFilter').value;
    return allCards.filter(card => {
        const titleOk  = card.getAttribute('data-title').includes(query);
        const authorOk = card.getAttribute('data-author').includes(query);
        const genreOk  = genreDrop === '' || card.getAttribute('data-genre') === genreDrop;
        return (titleOk || authorOk) && genreOk;
    });
}

function renderLibrary() {
    const visible    = getVisibleCards();
    const totalPages = Math.max(1, Math.ceil(visible.length / PER_PAGE));
    if (currentPage > totalPages) currentPage = totalPages;
    const start = (currentPage - 1) * PER_PAGE;

    allCards.forEach(card => card.style.display = 'none');
    visible.forEach((card, idx) => {
        card.style.display = (idx >= start && idx < start + PER_PAGE) ? '' : 'none';
    });

    let emp = document.getElementById('gridEmpty');
    if (visible.length === 0) {
        if (!emp) {
            emp = document.createElement('div');
            emp.id = 'gridEmpty'; emp.className = 'empty-state grid-empty';
            emp.innerHTML = '<span>🔍</span>No novels match your search.';
            document.getElementById('novelGrid').appendChild(emp);
        }
        emp.style.display = '';
    } else {
        if (emp) emp.style.display = 'none';
    }

    const showing = Math.min(PER_PAGE, visible.length - start);
    document.getElementById('pageInfo').innerHTML = visible.length === 0 ? '' :
        `Showing <strong>${start + 1}–${start + showing}</strong> of <strong>${visible.length}</strong> novels &nbsp;·&nbsp; Page <strong>${currentPage}</strong> of <strong>${totalPages}</strong>`;

    renderPagination(totalPages);
}

function renderPagination(totalPages) {
    const wrap = document.getElementById('paginationWrap');
    wrap.innerHTML = '';
    if (totalPages <= 1) return;

    const makeBtn = (label, page, isActive, isDisabled, isDots) => {
        if (isDots) { const d = document.createElement('span'); d.className = 'pg-dots'; d.textContent = '…'; return d; }
        const b = document.createElement('button');
        b.className = 'pg-btn' + (isActive ? ' active' : '');
        b.textContent = label; b.disabled = isDisabled;
        if (!isDisabled && !isActive) b.onclick = () => { currentPage = page; renderLibrary(); };
        return b;
    };

    const prev = makeBtn('‹ Prev', currentPage - 1, false, currentPage === 1);
    prev.onclick = () => { if (currentPage > 1) { currentPage--; renderLibrary(); } };
    wrap.appendChild(prev);

    buildPageNumbers(currentPage, totalPages).forEach(p => {
        wrap.appendChild(p === '…' ? makeBtn('…', null, false, false, true) : makeBtn(p, p, p === currentPage, p === currentPage));
    });

    const next = makeBtn('Next ›', currentPage + 1, false, currentPage === totalPages);
    next.onclick = () => { if (currentPage < totalPages) { currentPage++; renderLibrary(); } };
    wrap.appendChild(next);
}

function buildPageNumbers(cur, total) {
    if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
    const pages = [], left = Math.max(2, cur - 2), right = Math.min(total - 1, cur + 2);
    pages.push(1);
    if (left > 2) pages.push('…');
    for (let p = left; p <= right; p++) pages.push(p);
    if (right < total - 1) pages.push('…');
    pages.push(total);
    return pages;
}

function filterGrid() { currentPage = 1; renderLibrary(); }

document.addEventListener('DOMContentLoaded', () => {
    allCards = Array.from(document.querySelectorAll('#novelGrid .novel-card'));
    setGenre('');
    renderLibrary();
});
</script>

<script src="assets/js/script.js"></script>
</body>
</html>