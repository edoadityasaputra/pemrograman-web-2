<?php
/**
 * Member Middleware
 * Cek apakah anggota sudah login
 */

// ⚠️ WAJIB load .env dulu, biar APP_URL kebaca
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Session.php';
require_once __DIR__ . '/../helpers/response.php';

class MemberMiddleware {

    /**
     * Wajib login anggota
     */
    public static function requireLogin() {
        Session::start();

        if (!Session::has('member_id')) {
            if (self::isAjax()) {
                unauthorized('Silakan login sebagai anggota');
            }
            header('Location: ' . self::baseUrl() . '/member/login.php');
            exit;
        }

        self::checkTimeout();
    }

    /**
     * Cek session timeout
     */
    private static function checkTimeout() {
        $lifetime = isset($_ENV['SESSION_LIFETIME'])
            ? (int) $_ENV['SESSION_LIFETIME'] * 60
            : 1800;

        $lastActivity = Session::get('member_last_activity');

        if ($lastActivity && (time() - $lastActivity) > $lifetime) {
            Session::remove('member_id');
            Session::remove('member_email');
            Session::remove('member_nama');
            Session::remove('member_nomor');
            Session::remove('member_last_activity');

            if (self::isAjax()) {
                unauthorized('Session berakhir. Silakan login kembali.');
            }
            header('Location: ' . self::baseUrl() . '/member/login.php?expired=1');
            exit;
        }

        Session::set('member_last_activity', time());
    }

    /**
     * Deteksi AJAX
     */
    private static function isAjax() {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            return true;
        }
        if (isset($_SERVER['HTTP_ACCEPT'])
            && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
            return true;
        }
        return false;
    }

    /**
     * Base URL
     */
    private static function baseUrl() {
        // Prioritas 1: dari .env
        if (isset($_ENV['APP_URL']) && $_ENV['APP_URL'] !== '') {
            return rtrim($_ENV['APP_URL'], '/');
        }

        // Prioritas 2: auto-detect dari request
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';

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