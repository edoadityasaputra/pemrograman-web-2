<?php
/**
 * Auth Middleware
 * Cek apakah user sudah login & punya akses
 */

// ⚠️ WAJIB load .env dulu, biar APP_URL kebaca
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Session.php';
require_once __DIR__ . '/../helpers/response.php';

class AuthMiddleware {

    /**
     * Wajib login — kalau belum, redirect / response 401
     */
    public static function requireLogin() {
        Session::start();

        if (!Session::isLoggedIn()) {
            // Kalau request AJAX/API → response JSON
            if (self::isAjax()) {
                unauthorized('Silakan login terlebih dahulu');
            }
            // Kalau halaman biasa → redirect
            header('Location: ' . self::baseUrl() . '/login.php');
            exit;
        }

        // Cek session timeout
        self::checkTimeout();
    }

    /**
     * Wajib role tertentu
     * @param array|string $roles
     */
    public static function requireRole($roles) {
        self::requireLogin();

        if (is_string($roles)) $roles = array($roles);

        $userRole = Session::get('role');
        if (!in_array($userRole, $roles)) {
            if (self::isAjax()) {
                forbidden('Anda tidak memiliki akses ke halaman ini');
            }
            http_response_code(403);
            echo 'Akses ditolak. Role Anda: ' . htmlspecialchars($userRole);
            exit;
        }
    }

    /**
     * Cek apakah user punya permission tertentu
     * @param string $modul
     * @param string $aksi  view|create|edit|delete|export
     */
    public static function can($modul, $aksi = 'view') {
        Session::start();

        if (!Session::isLoggedIn()) return false;

        $role = Session::get('role');

        // Admin selalu boleh
        if ($role === 'admin') return true;

        // Cek dari database
        $db = getDB();

        $kolom = 'can_' . $aksi;
        $allowed = array('can_view','can_create','can_edit','can_delete','can_export');
        if (!in_array($kolom, $allowed)) return false;

        $stmt = $db->prepare("SELECT $kolom FROM permissions WHERE role = ? AND modul = ? LIMIT 1");
        $stmt->bind_param('ss', $role, $modul);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) return false;

        $row = $result->fetch_assoc();
        return (bool) $row[$kolom];
    }

    /**
     * Wajib punya permission — kalau tidak, tolak
     */
    public static function requirePermission($modul, $aksi = 'view') {
        self::requireLogin();

        if (!self::can($modul, $aksi)) {
            if (self::isAjax()) {
                forbidden('Anda tidak punya izin: ' . $modul . '.' . $aksi);
            }
            http_response_code(403);
            echo 'Akses ditolak.';
            exit;
        }
    }

    /**
     * Cek session timeout
     */
    private static function checkTimeout() {
        $lifetime = isset($_ENV['SESSION_LIFETIME'])
            ? (int) $_ENV['SESSION_LIFETIME'] * 60
            : 1800;

        $lastActivity = Session::get('last_activity');

        if ($lastActivity && (time() - $lastActivity) > $lifetime) {
            Session::destroy();
            if (self::isAjax()) {
                unauthorized('Session berakhir. Silakan login kembali.');
            }
            header('Location: ' . self::baseUrl() . '/login.php?expired=1');
            exit;
        }

        Session::set('last_activity', time());
    }

    /**
     * Deteksi request AJAX/API
     */
    private static function isAjax() {
        // Cek header X-Requested-With
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            return true;
        }
        // Cek Accept: application/json
        if (isset($_SERVER['HTTP_ACCEPT'])
            && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
            return true;
        }
        // Cek Content-Type JSON
        if (isset($_SERVER['CONTENT_TYPE'])
            && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
            return true;
        }
        return false;
    }

    /**
     * Base URL aplikasi
     */
    private static function baseUrl() {
        // Prioritas 1: dari .env
        if (isset($_ENV['APP_URL']) && $_ENV['APP_URL'] !== '') {
            return rtrim($_ENV['APP_URL'], '/');
        }

        // Prioritas 2: fallback — auto-detect dari request
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';

        // Deteksi base path (kalau app di subfolder)
        $script = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
        $basePath = '';
        if (strpos($script, '/public/') !== false) {
            $basePath = substr($script, 0, strpos($script, '/public/')) . '/public';
        } elseif (strpos($script, '/api/') !== false) {
            $basePath = substr($script, 0, strpos($script, '/api/'));
        }

        return $protocol . '://' . $host . $basePath;
    }
}