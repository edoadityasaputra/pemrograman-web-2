<?php
/**
 * API Books — Options (dropdown)
 * GET /api/books/options.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

$categories = array();
$res = $db->query("SELECT id, nama FROM categories WHERE status = 'aktif' AND deleted_at IS NULL ORDER BY nama ASC");
if ($res) while ($row = $res->fetch_assoc()) $categories[] = $row;

$authors = array();
$res = $db->query("SELECT id, nama FROM authors WHERE status = 'aktif' AND deleted_at IS NULL ORDER BY nama ASC");
if ($res) while ($row = $res->fetch_assoc()) $authors[] = $row;

$publishers = array();
$res = $db->query("SELECT id, nama FROM publishers WHERE status = 'aktif' AND deleted_at IS NULL ORDER BY nama ASC");
if ($res) while ($row = $res->fetch_assoc()) $publishers[] = $row;

success('Data options', array(
    'categories' => $categories,
    'authors'    => $authors,
    'publishers' => $publishers
));