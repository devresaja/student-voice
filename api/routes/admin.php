<?php

declare(strict_types=1);

use App\Core\ApiException;
use App\Core\Auth;
use App\Core\Input;
use App\Core\Json;
use App\Core\Request;
use App\Models\ActivityLog;
use App\Models\Aspiration;
use App\Models\StatusMaster;
use App\Models\User;

$adminFindAspiration = static function (int $id): array {
    $row = Aspiration::find($id);

    if ($row === null) {
        throw new ApiException('Aspirasi tidak ditemukan.', 404);
    }

    return $row;
};

$adminRespondAspiration = static function (int $id): void {
    $row = Aspiration::find($id);

    if ($row === null) {
        throw new ApiException('Aspirasi tidak ditemukan.', 404);
    }

    Json::ok(api_admin_aspiration_payload($row, ActivityLog::forAspiration($id)));
};

$adminValidatePermissions = static function (array $permissions): array {
    $invalid = array_diff($permissions, User::PERMISSIONS);

    if ($invalid !== []) {
        throw new ApiException('Izin tidak dikenal: ' . implode(', ', $invalid) . '.', 422);
    }

    return array_values($permissions);
};

$adminValidateUsername = static function (string $username): string {
    if (preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username) !== 1) {
        throw new ApiException('Username 3-50 karakter, hanya huruf, angka, titik, garis bawah, atau strip.', 422);
    }

    return $username;
};

$adminConfirmationCode = static function (): string {
    $raw = strtoupper(bin2hex(random_bytes(4)));

    return substr($raw, 0, 4) . '-' . substr($raw, 4, 4);
};

$router->get('/v1/admin/summary', api_route(static function (): void {
    if (Auth::user() === null) {
        throw new ApiException('Silakan masuk terlebih dahulu.', 401);
    }

    $stages = [];

    foreach (Aspiration::TAHAP as $tahap) {
        if (Auth::can(api_stage_permission($tahap))) {
            $stages[] = $tahap;
        }
    }

    if ($stages === []) {
        Auth::require('lihat.masuk');
    }

    Json::ok(Aspiration::countsByStage($stages));
}));

$router->get('/v1/admin/aspirations', api_route(static function (): void {
    $tahap = Request::query('tahap');
    $allowedStages = [];

    foreach (Aspiration::TAHAP as $stage) {
        if (Auth::can(api_stage_permission($stage))) {
            $allowedStages[] = $stage;
        }
    }

    if ($tahap !== '') {
        if (!in_array($tahap, Aspiration::TAHAP, true)) {
            throw new ApiException('Tahap tidak valid.', 422);
        }

        Auth::require(api_stage_permission($tahap));
        $allowedStages = [$tahap];
    } elseif ($allowedStages === []) {
        Auth::require('lihat.masuk');
    }

    $kategori = Request::query('kategori');
    $kategori = $kategori === '' ? null : $kategori;

    if ($kategori !== null && !in_array($kategori, Aspiration::KATEGORI, true)) {
        throw new ApiException('Kategori tidak valid.', 422);
    }

    $rows = Aspiration::adminList($allowedStages, Request::query('q'), $kategori);
    $logs = ActivityLog::forItems(array_column($rows, 'id'));
    $items = [];

    foreach ($rows as $row) {
        $items[] = api_admin_aspiration_payload($row, $logs[(int) $row['id']] ?? []);
    }

    Json::ok(['items' => $items, 'total' => count($items)]);
}));

$router->get('/v1/admin/aspirations/trash-code', api_route(static function () use ($adminConfirmationCode): void {
    Auth::require('hapus.semua');

    $tahap = Request::query('tahap');

    if (!in_array($tahap, ['masuk', 'draft'], true)) {
        throw new ApiException('Kode konfirmasi hanya untuk tahap masuk atau draft.', 422);
    }

    $kode = $adminConfirmationCode();
    $expiresAt = time() + 600;

    $_SESSION['_trash_confirmation'] = [
        'kode' => $kode,
        'tahap' => $tahap,
        'expires_at' => $expiresAt,
    ];

    Json::ok([
        'kode' => $kode,
        'tahap' => $tahap,
        'expires_at' => date('c', $expiresAt),
    ]);
}));

$router->get('/v1/admin/aspirations/{id}', api_route(static function (string $id) use ($adminFindAspiration): void {
    if (!Auth::can('lihat.masuk') && !Auth::can('lihat.draft') && !Auth::can('lihat.rilis')) {
        Auth::require('lihat.masuk');
    }

    $row = $adminFindAspiration((int) $id);

    Auth::require(api_stage_permission((string) $row['tahap']));

    Json::ok(api_admin_aspiration_payload($row, ActivityLog::forAspiration((int) $row['id'])));
}));

$router->post('/v1/admin/aspirations/{id}/to-draft', api_route(static function (string $id) use ($adminFindAspiration, $adminRespondAspiration): void {
    Auth::require('pindah.draft');

    $row = $adminFindAspiration((int) $id);

    if ($row['tahap'] !== 'masuk') {
        throw new ApiException('Hanya item tahap masuk yang bisa dipindah ke draft.', 409);
    }

    Aspiration::moveToDraft((int) $row['id'], Auth::user());
    $adminRespondAspiration((int) $row['id']);
}));

$router->post('/v1/admin/aspirations/{id}/release', api_route(static function (string $id) use ($adminFindAspiration, $adminRespondAspiration): void {
    Auth::require('pindah.rilis');

    $row = $adminFindAspiration((int) $id);

    if ($row['tahap'] !== 'draft') {
        throw new ApiException('Hanya item tahap draft yang bisa dirilis.', 409);
    }

    $body = Request::json();
    $statusId = Input::requiredInteger($body, 'status_id', 'Status');
    $status = StatusMaster::find($statusId);

    if ($status === null || (int) $status['aktif'] !== 1) {
        throw new ApiException('Status tidak valid atau tidak aktif.', 422);
    }

    Aspiration::release((int) $row['id'], $statusId, (string) $status['nama'], Auth::user());
    $adminRespondAspiration((int) $row['id']);
}));

$router->post('/v1/admin/aspirations/{id}/status', api_route(static function (string $id) use ($adminFindAspiration, $adminRespondAspiration): void {
    Auth::require('ubah.status');

    $row = $adminFindAspiration((int) $id);

    if ($row['tahap'] !== 'rilis') {
        throw new ApiException('Status kerja hanya berlaku untuk item rilis.', 409);
    }

    $body = Request::json();
    $statusId = Input::requiredInteger($body, 'status_id', 'Status');
    $status = StatusMaster::find($statusId);

    if ($status === null || (int) $status['aktif'] !== 1) {
        throw new ApiException('Status tidak valid atau tidak aktif.', 422);
    }

    Aspiration::changeStatus(
        (int) $row['id'],
        $statusId,
        $row['status_nama'] === null ? null : (string) $row['status_nama'],
        (string) $status['nama'],
        Auth::user()
    );
    $adminRespondAspiration((int) $row['id']);
}));

$router->post('/v1/admin/aspirations/{id}/visibility', api_route(static function (string $id) use ($adminFindAspiration, $adminRespondAspiration): void {
    Auth::require('toggle.publik');

    $row = $adminFindAspiration((int) $id);

    if ($row['tahap'] !== 'rilis') {
        throw new ApiException('Visibilitas publik hanya untuk item rilis.', 409);
    }

    $body = Request::json();

    if (!Input::has($body, 'tampil_publik')) {
        throw new ApiException('tampil_publik wajib diisi.', 422);
    }

    $visible = Input::boolean($body, 'tampil_publik');

    Aspiration::setVisibility((int) $row['id'], (bool) $visible, Auth::user());
    $adminRespondAspiration((int) $row['id']);
}));

$router->post('/v1/admin/aspirations/{id}/notes', api_route(static function (string $id) use ($adminFindAspiration, $adminRespondAspiration): void {
    Auth::require('catatan.internal');

    $row = $adminFindAspiration((int) $id);
    $body = Request::json();
    $publicProvided = Input::has($body, 'catatan_publik');
    $internalProvided = Input::has($body, 'catatan_internal');

    if (!$publicProvided && !$internalProvided) {
        throw new ApiException('Tidak ada catatan yang dikirim.', 422);
    }

    Aspiration::updateNotes(
        (int) $row['id'],
        $publicProvided,
        $publicProvided ? Input::optionalString($body, 'catatan_publik', 20000) : null,
        $internalProvided,
        $internalProvided ? Input::optionalString($body, 'catatan_internal', 20000) : null,
        Auth::user()
    );
    $adminRespondAspiration((int) $row['id']);
}));

$router->post('/v1/admin/aspirations/{id}/delete', api_route(static function (string $id) use ($adminFindAspiration): void {
    Auth::require('hapus.item');

    $row = $adminFindAspiration((int) $id);

    if ($row['tahap'] === 'rilis') {
        throw new ApiException('Item rilis tidak bisa dihapus. Sembunyikan lewat visibilitas.', 409);
    }

    Aspiration::deleteItem((int) $row['id'], Auth::user());

    Json::ok(['deleted' => true, 'id' => (int) $row['id'], 'kode' => $row['kode']]);
}));

$router->post('/v1/admin/aspirations/trash-all', api_route(static function (): void {
    Auth::require('hapus.semua');

    $body = Request::json();
    $tahap = Input::requiredString($body, 'tahap', 'Tahap');

    if (!in_array($tahap, ['masuk', 'draft'], true)) {
        throw new ApiException('Hapus semua hanya untuk tahap masuk atau draft.', 422);
    }

    $kode = strtoupper(Input::requiredString($body, 'kode_konfirmasi', 'Kode konfirmasi'));
    $confirmation = $_SESSION['_trash_confirmation'] ?? null;

    if (
        !is_array($confirmation)
        || ($confirmation['tahap'] ?? null) !== $tahap
        || time() > (int) ($confirmation['expires_at'] ?? 0)
        || !hash_equals((string) ($confirmation['kode'] ?? ''), $kode)
    ) {
        throw new ApiException('Kode konfirmasi tidak cocok atau sudah kedaluwarsa.', 422);
    }

    $deleted = Aspiration::trashAllInStage($tahap, Auth::user());
    unset($_SESSION['_trash_confirmation']);

    Json::ok(['deleted' => $deleted, 'tahap' => $tahap]);
}));

$router->get('/v1/admin/users', api_route(static function (): void {
    Auth::requireRole('Ketua', 'Wakil');

    $items = array_map('api_admin_user_payload', User::all());

    Json::ok(['items' => $items, 'total' => count($items)]);
}));

$router->post('/v1/admin/users', api_route(static function () use ($adminValidatePermissions, $adminValidateUsername): void {
    Auth::requireRole('Ketua', 'Wakil');

    $body = Request::json();
    $nama = Input::requiredString($body, 'nama', 'Nama', 100);
    $username = $adminValidateUsername(Input::requiredString($body, 'username', 'Username', 50));
    $password = Input::requiredString($body, 'password', 'Password');
    $labelRole = 'Admin';
    $aktif = Input::boolean($body, 'aktif', true);
    $permissions = $adminValidatePermissions(Input::stringList($body, 'permissions') ?? []);

    if (User::usernameExists($username)) {
        throw new ApiException('Username sudah dipakai.', 422);
    }

    if (strlen($password) < 8) {
        throw new ApiException('Password minimal 8 karakter.', 422);
    }

    if ($labelRole === 'Ketua') {
        $permissions = User::PERMISSIONS;
    }

    $id = User::create([
        'nama' => $nama,
        'username' => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'label_role' => $labelRole,
        'aktif' => (bool) $aktif,
    ], $permissions);

    Json::ok(api_admin_user_payload(User::find($id)));
}));

$router->post('/v1/admin/users/{id}', api_route(static function (string $id) use ($adminValidatePermissions, $adminValidateUsername): void {
    Auth::requireRole('Ketua', 'Wakil');

    $targetId = (int) $id;
    $target = User::find($targetId);

    if ($target === null) {
        throw new ApiException('Pengguna tidak ditemukan.', 404);
    }

    $current = Auth::user();
    $isSelf = (int) $current['id'] === $targetId;
    $actorRole = (string) ($current['label_role'] ?? '');
    $targetRole = (string) ($target['label_role'] ?? '');

    if ($actorRole === 'Wakil' && $targetRole === 'Ketua') {
        throw new ApiException('Wakil tidak bisa mengubah akun Ketua.', 403);
    }
    $body = Request::json();
    $fields = [];

    if (Input::has($body, 'nama')) {
        $fields['nama'] = Input::requiredString($body, 'nama', 'Nama', 100);
    }

    if (Input::has($body, 'username')) {
        $username = $adminValidateUsername(Input::requiredString($body, 'username', 'Username', 50));

        if (User::usernameExists($username, $targetId)) {
            throw new ApiException('Username sudah dipakai.', 422);
        }

        $fields['username'] = $username;
    }

    if (Input::has($body, 'label_role')) {
        // Peran tidak bisa diubah dari panel; hanya Ketua dan Wakil yang punya peran khusus.
        unset($body['label_role']);
    }

    if (Input::has($body, 'password')) {
        $password = Input::string($body, 'password');

        if ($password !== null && $password !== '') {
            if (strlen($password) < 8) {
                throw new ApiException('Password minimal 8 karakter.', 422);
            }

            $fields['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
    }

    $targetStaysActive = (int) $target['aktif'] === 1;

    if (Input::has($body, 'aktif')) {
        $aktif = Input::boolean($body, 'aktif');

        if ($aktif === null) {
            throw new ApiException('Nilai aktif tidak valid.', 422);
        }

        if ($isSelf && !$aktif) {
            throw new ApiException('Tidak bisa menonaktifkan akun sendiri.', 422);
        }

        $targetStaysActive = $aktif;
        $fields['aktif'] = $aktif;
    }

    $permissions = null;

    if (Input::has($body, 'permissions')) {
        if ($isSelf) {
            throw new ApiException('Tidak bisa mengubah izin sendiri.', 422);
        }

        if ($targetRole === 'Ketua') {
            throw new ApiException('Izin Ketua selalu penuh dan tidak bisa diubah.', 422);
        }

        $permissions = $adminValidatePermissions(Input::stringList($body, 'permissions') ?? []);
    }

    $losesKelolaUser = $targetStaysActive
        && User::hasPermission($targetId, 'kelola.user')
        && ($permissions !== null
            ? !in_array('kelola.user', $permissions, true)
            : false);

    $deactivatedLeader = !$targetStaysActive
        && (int) $target['aktif'] === 1
        && User::hasPermission($targetId, 'kelola.user');

    if (($losesKelolaUser || $deactivatedLeader)
        && User::countActiveWithPermission('kelola.user', $targetId) === 0
    ) {
        throw new ApiException('Minimal satu user aktif harus tetap memegang kelola.user.', 422);
    }

    if ($fields === [] && $permissions === null) {
        throw new ApiException('Tidak ada perubahan.', 422);
    }

    if (($fields['label_role'] ?? $targetRole) === 'Ketua') {
        $permissions = User::PERMISSIONS;
    }

    User::update($targetId, $fields, $permissions);

    Json::ok(api_admin_user_payload(User::find($targetId)));
}));

$router->get('/v1/admin/statuses', api_route(static function (): void {
    Auth::require('ubah.status');

    $items = array_map('api_admin_status_payload', StatusMaster::all());

    Json::ok(['items' => $items, 'total' => count($items)]);
}));

$router->post('/v1/admin/statuses', api_route(static function (): void {
    Auth::require('kelola.master');

    $body = Request::json();
    $nama = Input::requiredString($body, 'nama', 'Nama status', 50);
    $warna = Input::optionalString($body, 'warna', 7) ?? '#1B4D8F';
    $kategori = Input::requiredString($body, 'kategori_sistem', 'Kategori sistem');
    $urutan = Input::integer($body, 'urutan') ?? 0;
    $aktif = Input::boolean($body, 'aktif', true);

    if (preg_match('/^#[0-9A-Fa-f]{6}$/', $warna) !== 1) {
        throw new ApiException('Warna harus format #RRGGBB.', 422);
    }

    if (!in_array($kategori, StatusMaster::KATEGORI_SISTEM, true)) {
        throw new ApiException('Kategori sistem tidak valid.', 422);
    }

    if (StatusMaster::nameExists($nama)) {
        throw new ApiException('Nama status sudah dipakai.', 422);
    }

    $id = StatusMaster::create([
        'nama' => $nama,
        'warna' => strtoupper($warna),
        'kategori_sistem' => $kategori,
        'urutan' => $urutan,
        'aktif' => (bool) $aktif,
    ]);

    Json::ok(api_admin_status_payload(StatusMaster::find($id)));
}));

$router->post('/v1/admin/statuses/{id}', api_route(static function (string $id): void {
    Auth::require('kelola.master');

    $statusId = (int) $id;
    $status = StatusMaster::find($statusId);

    if ($status === null) {
        throw new ApiException('Status tidak ditemukan.', 404);
    }

    $body = Request::json();
    $fields = [];

    if (Input::has($body, 'nama')) {
        $nama = Input::requiredString($body, 'nama', 'Nama status', 50);

        if (StatusMaster::nameExists($nama, $statusId)) {
            throw new ApiException('Nama status sudah dipakai.', 422);
        }

        $fields['nama'] = $nama;
    }

    if (Input::has($body, 'warna')) {
        $warna = Input::requiredString($body, 'warna', 'Warna', 7);

        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $warna) !== 1) {
            throw new ApiException('Warna harus format #RRGGBB.', 422);
        }

        $fields['warna'] = strtoupper($warna);
    }

    if (Input::has($body, 'kategori_sistem')) {
        $kategori = Input::requiredString($body, 'kategori_sistem', 'Kategori sistem');

        if (!in_array($kategori, StatusMaster::KATEGORI_SISTEM, true)) {
            throw new ApiException('Kategori sistem tidak valid.', 422);
        }

        $fields['kategori_sistem'] = $kategori;
    }

    if (Input::has($body, 'urutan')) {
        $fields['urutan'] = Input::requiredInteger($body, 'urutan', 'Urutan');
    }

    if (Input::has($body, 'aktif')) {
        $aktif = Input::boolean($body, 'aktif');

        if ($aktif === null) {
            throw new ApiException('Nilai aktif tidak valid.', 422);
        }

        $fields['aktif'] = $aktif;
    }

    if ($fields === []) {
        throw new ApiException('Tidak ada perubahan.', 422);
    }

    StatusMaster::update($statusId, $fields);

    Json::ok(api_admin_status_payload(StatusMaster::find($statusId)));
}));
