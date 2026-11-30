<?php

declare(strict_types=1);

/**
 * @var string $code
 * @var string $message
 * @var string|null $eyebrow
 */
$eyebrow = $eyebrow ?? 'TIDAK DITEMUKAN';
?>
<header class="page-head">
    <div>
        <span class="eyebrow"><?= e($eyebrow) ?></span>
        <h1 class="page-title">Ada yang tidak pas.</h1>
    </div>
</header>

<div class="error-page">
    <span class="error-code"><?= e($code) ?></span>
    <p><?= e($message) ?></p>
    <div class="btn-group" style="margin-top: 8px;">
        <a class="btn btn-solid" href="/">KE DASHBOARD</a>
    </div>
</div>
