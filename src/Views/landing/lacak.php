<?php
/** @var string $kode */
/** @var string|null $error */
?>
<div class="page lacak-page">
    <h1 class="page-title">Masukkan kode pelacakan</h1>
    <p class="page-lead">Tanpa akun, tanpa PIN. Cukup kode yang kamu terima saat mengirim.</p>

    <?php if (is_string($error) && $error !== ''): ?>
        <div class="notice notice-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form class="lacak-form" method="get" action="/lacak">
        <div class="field">
            <label class="field-label" for="kode">KODE PELACAKAN</label>
            <input class="input input-kode" id="kode" name="kode" type="text" maxlength="20"
                   autocomplete="off" spellcheck="false" required
                   placeholder="SV-XXXX-XXXX" value="<?= e($kode) ?>">
        </div>
        <button class="btn btn-solid btn-block" type="submit">CEK STATUS &rarr;</button>
    </form>

    <div class="hairline"></div>

    <p class="fineprint">Kode hilang tidak bisa dipulihkan. Kamu tetap bisa menyampaikan aspirasi baru.</p>
</div>
