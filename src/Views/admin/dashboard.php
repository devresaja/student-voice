<?php
/**
 * @var array $counts
 */
?>
<header class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="muted">Ringkasan pengelolaan aspirasi</p>
    </div>
    <span class="muted small">RAPAT BERIKUTNYA 30 NOV 2026</span>
</header>

<div class="stat-grid">
    <div class="stat-cell">
        <span class="label">MASUK</span>
        <strong class="accent"><?= e((int) ($counts['masuk'] ?? 0)) ?></strong>
        <span class="sub">PERLU DITINJAU</span>
    </div>
    <div class="stat-cell">
        <span class="label">DRAFT</span>
        <strong><?= e((int) ($counts['draft'] ?? 0)) ?></strong>
        <span class="sub">SIAP DIRILIS</span>
    </div>
    <div class="stat-cell">
        <span class="label">RILIS</span>
        <strong><?= e((int) ($counts['rilis'] ?? 0)) ?></strong>
        <span class="sub">TAYANG PUBLIK</span>
    </div>
</div>
