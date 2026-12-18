<?php
/**
 * API Member — Books Options (dropdown filter)
 * GET /api/member/books-options.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';

$db = getDB();

$categories = array();
$res = $db->query("SELECT id, nama FROM categories WHERE status = 'aktif' AND deleted_at IS NULL ORDER BY nama ASC");
if ($res) while ($row = $res->fetch_assoc()) $categories[] = $row;

$authors = array();
$res = $db->query("SELECT id, nama FROM authors WHERE status = 'aktif' AND deleted_at IS NULL ORDER BY nama ASC");
if ($res) while ($row = $res->fetch_assoc()) $authors[] = $row;

success('Options', array(
    'categories' => $categories,
    'authors'    => $authors
));