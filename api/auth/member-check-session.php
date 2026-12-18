<?php
/**
 * API Member — Check Session
 * GET /api/auth/member-check-session.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/core/Session.php';

Session::start();

if (!Session::has('member_id')) {
    unauthorized('Belum login');
}

success('Sudah login', array(
    'member' => array(
        'id'            => Session::get('member_id'),
        'nomor_anggota' => Session::get('member_nomor'),
        'nama'          => Session::get('member_nama'),
        'email'         => Session::get('member_email'),
        'foto_url'      => Session::get('member_foto')
    )
));