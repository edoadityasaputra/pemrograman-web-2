<?php
/**
 * API Permissions — Update
 * POST /api/permissions/update.php
 * Body: { role, modul, can_view, can_create, can_edit, can_delete, can_export }
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') {
    forbidden('Hanya admin yang dapat mengubah hak akses');
}

$input = getInput();
$db = getDB();

// Mode 1: Update satu permission
if (isset($input['role']) && isset($input['modul'])) {
    $role = $input['role'];
    $modul = $input['modul'];

    $allowed_roles = array('admin','petugas','pimpinan');
    if (!in_array($role, $allowed_roles)) error('Role tidak valid', 422);

    $can_view   = !empty($input['can_view'])   ? 1 : 0;
    $can_create = !empty($input['can_create']) ? 1 : 0;
    $can_edit   = !empty($input['can_edit'])   ? 1 : 0;
    $can_delete = !empty($input['can_delete']) ? 1 : 0;
    $can_export = !empty($input['can_export']) ? 1 : 0;

    // Cek ada
    $stmt = $db->prepare("SELECT id FROM permissions WHERE role = ? AND modul = ? LIMIT 1");
    $stmt->bind_param('ss', $role, $modul);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $stmt = $db->prepare("
            UPDATE permissions SET
                can_view = ?, can_create = ?, can_edit = ?, can_delete = ?, can_export = ?
            WHERE role = ? AND modul = ?
        ");
        // 5 integer + 2 string = 'iiiiiss'
        $stmt->bind_param('iiiiiss', $can_view, $can_create, $can_edit, $can_delete, $can_export, $role, $modul);
    } else {
        $stmt = $db->prepare("
            INSERT INTO permissions (role, modul, can_view, can_create, can_edit, can_delete, can_export)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        // 2 string + 5 integer = 'ssiiiii'
        $stmt->bind_param('ssiiiii', $role, $modul, $can_view, $can_create, $can_edit, $can_delete, $can_export);
    }

    if (!$stmt->execute()) error('Gagal update: ' . $stmt->error, 500);

    $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
    $log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'update', 'permissions', ?)");
    $ket = "Update hak akses $role → $modul";
    $log->bind_param('is', $userId, $ket);
    $log->execute();

    success('Hak akses berhasil diupdate');
}

// Mode 2: Update batch (semua role × modul sekaligus)
if (isset($input['permissions']) && is_array($input['permissions'])) {
    $permissions = $input['permissions'];
    $db->begin_transaction();

    try {
        $updated = 0;
        foreach ($permissions as $item) {
            if (!isset($item['role']) || !isset($item['modul'])) continue;

            $role = $item['role'];
            $modul = $item['modul'];
            $can_view   = !empty($item['can_view'])   ? 1 : 0;
            $can_create = !empty($item['can_create']) ? 1 : 0;
            $can_edit   = !empty($item['can_edit'])   ? 1 : 0;
            $can_delete = !empty($item['can_delete']) ? 1 : 0;
            $can_export = !empty($item['can_export']) ? 1 : 0;

            $stmt = $db->prepare("SELECT id FROM permissions WHERE role = ? AND modul = ? LIMIT 1");
            $stmt->bind_param('ss', $role, $modul);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($res->num_rows > 0) {
                $stmt = $db->prepare("
                    UPDATE permissions SET
                        can_view = ?, can_create = ?, can_edit = ?, can_delete = ?, can_export = ?
                    WHERE role = ? AND modul = ?
                ");
                // FIX: 'iiiiiss' (5 int + 2 string)
                $stmt->bind_param('iiiiiss', $can_view, $can_create, $can_edit, $can_delete, $can_export, $role, $modul);
            } else {
                $stmt = $db->prepare("
                    INSERT INTO permissions (role, modul, can_view, can_create, can_edit, can_delete, can_export)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param('ssiiiii', $role, $modul, $can_view, $can_create, $can_edit, $can_delete, $can_export);
            }

            if (!$stmt->execute()) throw new Exception('Gagal update ' . $role . '/' . $modul);
            $updated++;
        }

        $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
        $log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'update', 'permissions', ?)");
        $ket = "Update batch hak akses ($updated item)";
        $log->bind_param('is', $userId, $ket);
        $log->execute();

        $db->commit();
        success("Berhasil update $updated hak akses");
    } catch (Exception $e) {
        $db->rollback();
        error('Gagal: ' . $e->getMessage(), 500);
    }
}

error('Data tidak valid', 422);