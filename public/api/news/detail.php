<?php
header("HTTP/1.1 410 Gone");
header("Content-Type: application/json");
echo json_encode([
  "success" => false,
  "error" => "DEPRECATED",
  "message" => "This endpoint is deprecated. Use /api/articles/detail.php instead."
]);
exit;
$slug = null;
$id = null;

// Check query parameters first
if (isset($_GET['slug']) && trim($_GET['slug']) !== '') {
  $slug = trim((string)$_GET['slug']);
} elseif (isset($_GET['id'])) {
  $id = (int)$_GET['id'];
}

// Fallback: try to parse from URI path
if (!$slug && !$id) {
  $uri = $_SERVER['REQUEST_URI'] ?? '';
  $parts = explode('/', trim($uri, '/'));
  $last = end($parts);
  if ($last && $last !== 'detail.php' && $last !== 'detail') {
    // Could be slug or numeric ID
    $slug = is_numeric($last) ? null : $last;
    $id = is_numeric($last) ? (int)$last : null;
  }
}

try {
  $row = null;
  
  // Priority 1: Slug-based query (modern routing)
  if ($slug) {
    error_log('NEWS_DETAIL: Fetching by slug=' . $slug);
    $stmt = $pdo->prepare('SELECT id, title, slug, content_html, excerpt, featured_image, featured_image_alt, author_name, category, published_at, created_at FROM articles WHERE slug = ? AND status = "published" LIMIT 1');
    $stmt->execute([$slug]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
  }
  
  // Priority 2: ID-based query (backward compatibility)
  if (!$row && $id) {
    error_log('NEWS_DETAIL: Fetching by id=' . $id);
    $stmt = $pdo->prepare('SELECT id, title, slug, content_html, excerpt, featured_image, featured_image_alt, author_name, category, published_at, created_at FROM articles WHERE id = ? AND status = "published" LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
  }

  if (!$row) {
    error_log('NEWS_DETAIL: Not found - slug=' . ($slug ?: 'N/A') . ', id=' . ($id ?: 'N/A'));
    respond(false, 'Artikel tidak ditemukan', [], 404);
  }

  $baseUrl = '/uploads/articles/';
  $record = [
    'id' => (int)$row['id'],
    'title' => $row['title'],
    'slug' => $row['slug'],
    'content' => $row['content_html'],
    'content_html' => $row['content_html'],
    'excerpt' => $row['excerpt'],
    'featuredImage' => $row['featured_image'] ? $baseUrl . $row['featured_image'] : null,
    'featuredImageAlt' => $row['featured_image_alt'] ?: null,
    'authorName' => $row['author_name'] ?: 'Redaksi',
    'category' => $row['category'] ?: null,
    'publishedAt' => $row['published_at'],
    'createdAt' => $row['created_at'],
  ];

  http_response_code(200);
  echo json_encode(['record' => $record], JSON_UNESCAPED_SLASHES);
  exit;
} catch (Throwable $e) {
  error_log('NEWS_DETAIL: Exception - ' . $e->getMessage());
  respond(false, 'Gagal memuat artikel', [], 500);
}

