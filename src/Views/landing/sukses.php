<?php
/** @var string $kode */
?>
<div class="page success-page">
    <div class="success-head">
        <span class="success-mark" aria-hidden="true">&check;</span>
        <h1 class="success-title">Terima kasih</h1>
        <p class="success-lead">Aspirasi kamu masuk daftar pemeriksaan OSIS berikutnya.</p>
    </div>

    <div class="code-card">
        <span class="code-label">KODE PELACAKAN</span>
        <span class="code-value" id="kode-pelacakan"><?= e($kode) ?></span>
        <button class="code-copy" type="button" data-copy-target="kode-pelacakan">SALIN KODE</button>
    </div>

    <div class="notice">
        <span class="notice-mark">!</span>
        <span>Kode ini hanya muncul sekali. Screenshot atau simpan sekarang.</span>
    </div>

    <div class="success-actions">
        <a class="btn btn-solid" href="/lacak/<?= e(rawurlencode($kode)) ?>">LACAK ASPIRASI</a>
        <a class="btn btn-outline" href="/">KEMBALI KE BERANDA</a>
    </div>
</div>

<script>
(function () {
    var button = document.querySelector('[data-copy-target]');
    if (!button || !navigator.clipboard) {
        return;
    }
    button.addEventListener('click', function () {
        var target = document.getElementById(button.getAttribute('data-copy-target'));
        if (!target) {
            return;
        }
        navigator.clipboard.writeText(target.textContent.trim()).then(function () {
            button.textContent = 'TERSALIN';
        });
    });
})();
</script>
