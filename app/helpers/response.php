<?php
/**
 * Helper Response JSON
 * E-Library MIKHB
 */

function jsonResponse($success, $message, $data = null, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');

    $response = [
        'success' => (bool) $success,
        'message' => $message,
    ];

    if ($data !== null) {
        $response['data'] = $data;
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function success($message = 'Berhasil', $data = null, $code = 200) {
    jsonResponse(true, $message, $data, $code);
}

function error($message = 'Terjadi kesalahan', $code = 400, $data = null) {
    jsonResponse(false, $message, $data, $code);
}

function validationError($errors = []) {
    jsonResponse(false, 'Validasi gagal', ['errors' => $errors], 422);
}

function unauthorized($message = 'Silakan login terlebih dahulu') {
    jsonResponse(false, $message, null, 401);
}

function forbidden($message = 'Anda tidak memiliki akses') {
    jsonResponse(false, $message, null, 403);
}

function notFound($message = 'Data tidak ditemukan') {
    jsonResponse(false, $message, null, 404);
}

function getJsonInput() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function getInput() {
    if (!empty($_POST)) return $_POST;
    return getJsonInput();
}