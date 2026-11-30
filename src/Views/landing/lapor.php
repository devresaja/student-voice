<?php
/** @var array $errors */
/** @var array $old */
/** @var string|null $flash */

$kategori = (string) ($old['kategori'] ?? 'saran');
$tampilNama = (bool) ($old['tampilNama'] ?? false);
?>
<div class="page form-page">
    <div class="form-layout">
        <form class="form-col" method="post" action="/lapor" novalidate>
            <div class="page-head">
                <h1 class="page-title">Sampaikan Aspirasi</h1>
                <p class="page-lead">Lima kolom saja. Tidak perlu akun.</p>
            </div>

            <?php if (is_string($flash) && $flash !== ''): ?>
                <div class="notice" role="status"><?= e($flash) ?></div>
            <?php endif; ?>

            <?php if (isset($errors['form'])): ?>
                <div class="notice notice-error" role="alert"><?= e($errors['form']) ?></div>
            <?php elseif ($errors !== []): ?>
                <div class="notice notice-error" role="alert">Ada kolom yang perlu diperbaiki sebelum lanjut.</div>
            <?php endif; ?>

            <?= csrf_field() ?>

            <fieldset class="field<?= isset($errors['kategori']) ? ' is-invalid' : '' ?>">
                <legend class="field-label">
                    KATEGORI
                    <span class="field-hint field-hint-req">WAJIB</span>
                </legend>
                <div class="segmented">
                    <?php foreach (KATEGORI_PUBLIK as $value => $label): ?>
                        <label class="segment">
                            <input type="radio" name="kategori" value="<?= e($value) ?>"<?= $kategori === $value ? ' checked' : '' ?>>
                            <span><?= e(strtoupper($label)) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if (isset($errors['kategori'])): ?>
                    <span class="field-error" role="alert"><?= e($errors['kategori']) ?></span>
                <?php endif; ?>
            </fieldset>

            <div class="field<?= isset($errors['judul']) ? ' is-invalid' : '' ?>">
                <label class="field-label" for="judul">
                    JUDUL ASPIRASI
                    <span class="field-hint field-hint-req">WAJIB</span>
                </label>
                <input class="input" id="judul" name="judul" type="text" maxlength="150" required
                       placeholder="Jam istirahat terlalu singkat"
                       value="<?= e($old['judul'] ?? '') ?>">
                <?php if (isset($errors['judul'])): ?>
                    <span class="field-error" role="alert"><?= e($errors['judul']) ?></span>
                <?php endif; ?>
            </div>

            <div class="field<?= isset($errors['isi']) ? ' is-invalid' : '' ?>">
                <label class="field-label" for="isi">
                    ISI ASPIRASI
                    <span class="field-hint field-hint-req">WAJIB</span>
                </label>
                <textarea class="input input-area" id="isi" name="isi" rows="5" maxlength="5000" required
                          placeholder="Tulis situasinya dan usulanmu."><?= e($old['isi'] ?? '') ?></textarea>
                <?php if (isset($errors['isi'])): ?>
                    <span class="field-error" role="alert"><?= e($errors['isi']) ?></span>
                <?php endif; ?>
            </div>

            <div class="field<?= isset($errors['nama']) ? ' is-invalid' : '' ?>">
                <label class="field-label" for="nama">
                    NAMA
                    <span class="field-hint">OPSIONAL</span>
                </label>
                <input class="input" id="nama" name="nama" type="text" maxlength="100"
                       placeholder="Nama lengkap"
                       value="<?= e($old['nama'] ?? '') ?>">
                <?php if (isset($errors['nama'])): ?>
                    <span class="field-error" role="alert"><?= e($errors['nama']) ?></span>
                <?php endif; ?>
            </div>

            <div class="field<?= isset($errors['kelas']) ? ' is-invalid' : '' ?>">
                <label class="field-label" for="kelas">
                    KELAS / UNIT
                    <span class="field-hint">OPSIONAL</span>
                </label>
                <input class="input" id="kelas" name="kelas" type="text" maxlength="50"
                       placeholder="Contoh: XI RPL 2"
                       value="<?= e($old['kelas'] ?? '') ?>">
                <?php if (isset($errors['kelas'])): ?>
                    <span class="field-error" role="alert"><?= e($errors['kelas']) ?></span>
                <?php endif; ?>
            </div>

            <div class="toggle-card">
                <label class="switch">
                    <input type="checkbox" name="tampil_nama" value="1"<?= $tampilNama ? ' checked' : '' ?>>
                    <span class="switch-track"><span class="switch-knob"></span></span>
                    <span class="switch-copy">
                        <strong>Tampilkan nama saya di publik</strong>
                        <small>Kalau dimatikan, namamu hanya terlihat OSIS.</small>
                    </span>
                </label>
                <div class="toggle-rule"></div>
                <p class="toggle-note">Aspirasi yang dirilis tampil di halaman publik. Nama ikut tampil hanya jika kamu izinkan.</p>
            </div>

            <div class="form-actions">
                <a class="btn btn-outline btn-batal" href="/">BATAL</a>
                <button class="btn btn-solid btn-next" type="submit">TINJAU &rarr;</button>
            </div>
        </form>

        <aside class="form-aside" aria-label="Catatan sebelum mengirim">
            <div class="note-dark">
                <span class="note-dark-label">SEBELUM MENGIRIM</span>
                <ul class="dash-list">
                    <li>Satu topik per aspirasi.</li>
                    <li>Setelah terkirim tidak bisa diubah.</li>
                    <li>Kode pelacakan muncul sekali.</li>
                    <li>Nama tampil publik hanya jika kamu izinkan.</li>
                </ul>
            </div>

            <div class="side-card">
                <span class="side-label">TIGA KATEGORI</span>
                <?php
                $deskripsiKategori = [
                    'Saran' => 'Usulan konkret untuk perbaikan.',
                    'Harapan' => 'Keinginan untuk kondisi sekolah ke depan.',
                    'Kritik' => 'Hal yang dinilai kurang dan perlu diperbaiki. Dibaca pengurus OSIS, tidak tampil di halaman publik.',
                ];
                ?>
                <?php foreach (KATEGORI_PUBLIK as $label): ?>
                    <div class="side-block">
                        <strong><?= e($label) ?></strong>
                        <small><?= e($deskripsiKategori[$label] ?? '') ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        </aside>
    </div>
</div>
