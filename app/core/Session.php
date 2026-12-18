<?php
/**
 * Session Manager
 * E-Library MIKHB — PHP 7.4 compatible
 */

class Session {

    /**
     * Mulai session dengan konfigurasi aman
     */
    public static function start() {
        if (session_status() === PHP_SESSION_NONE) {
            // Konfigurasi cookie session
            $lifetime = isset($_ENV['SESSION_LIFETIME'])
                ? (int) $_ENV['SESSION_LIFETIME'] * 60
                : 1800; // default 30 menit

            ini_set('session.gc_maxlifetime', $lifetime);
            ini_set('session.cookie_lifetime', $lifetime);
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_samesite', 'Lax');

            // Kalau HTTPS, aktifkan secure cookie
            if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
                ini_set('session.cookie_secure', 1);
            }

            session_start();
        }
    }

    /**
     * Set nilai session
     */
    public static function set($key, $value) {
        self::start();
        $_SESSION[$key] = $value;
    }

    /**
     * Ambil nilai session
     */
    public static function get($key, $default = null) {
        self::start();
        return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
    }

    /**
     * Cek apakah session ada
     */
    public static function has($key) {
        self::start();
        return isset($_SESSION[$key]);
    }

    /**
     * Hapus satu session
     */
    public static function remove($key) {
        self::start();
        unset($_SESSION[$key]);
    }

    /**
     * Hapus semua session (logout)
     */
    public static function destroy() {
        self::start();
        $_SESSION = array();

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();
    }

    /**
     * Regenerate ID (untuk mencegah session fixation)
     */
    public static function regenerate() {
        self::start();
        session_regenerate_id(true);
    }

    /**
     * Cek apakah user sudah login
     */
    public static function isLoggedIn() {
        return self::has('user_id');
    }

    /**
     * Ambil data user yang login
     */
    public static function user() {
        if (!self::isLoggedIn()) return null;

        return array(
            'id'       => self::get('user_id'),
            'nama'     => self::get('nama'),
            'username' => self::get('username'),
            'email'    => self::get('email'),
            'role'     => self::get('role'),
            'foto_url' => self::get('foto_url'),
        );
    }

    /**
     * Set flash message (pesan sekali pakai)
     */
    public static function flash($key, $message = null) {
        self::start();

        if ($message === null) {
            // Ambil & hapus
            $msg = isset($_SESSION['_flash'][$key]) ? $_SESSION['_flash'][$key] : null;
            unset($_SESSION['_flash'][$key]);
            return $msg;
        }

        // Set
        $_SESSION['_flash'][$key] = $message;
    }
}