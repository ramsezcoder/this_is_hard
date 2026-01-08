<?php
declare(strict_types=1);
require __DIR__ . '/../_bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  respond(false, 'Method not allowed', [], 405);
}

// Auth: only Admin/Author/Superadmin can create
$user = require_auth($config, ['Admin','Author','Superadmin']);

// ---------- INPUT ----------
$title = trim((string)($_POST['title'] ?? ''));
$slug = trim((string)($_POST['slug'] ?? ''));
$content = trim((string)($_POST['content'] ?? ''));
$excerpt = trim((string)($_POST['excerpt'] ?? ''));
$category = trim((string)($_POST['category'] ?? ''));
$status = trim((string)($_POST['status'] ?? 'draft'));
$seoTitle = trim((string)($_POST['seo_title'] ?? ''));
$seoDescription = trim((string)($_POST['seo_description'] ?? ''));
$featuredImageAlt = trim((string)($_POST['featured_image_alt'] ?? ''));

// ---------- VALIDATION ----------
if ($title === '' || $content === '') {
  respond(false, 'Title and content required', [], 400);
}

// ---------- SLUG ----------
if ($slug === '') {
  $slug = strtolower(trim(preg_replace('/[^a-z0-9\-]+/i', '-', $title), '-'));
}
$slug = preg_replace('/[^a-z0-9\-]/i', '', $slug) ?: 'article-' . time();

// ---------- TAGS ----------
$tagsRaw = $_POST['tags'] ?? '[]';
$tagsDecoded = json_decode($tagsRaw, true);
$tags = is_array($tagsDecoded) ? json_encode($tagsDecoded, JSON_UNESCAPED_UNICODE) : '[]';

// ---------- NORMALISE ----------
$excerpt = $excerpt !== '' ? $excerpt : null;
$category = $category !== '' ? $category : null;
$seoTitle = $seoTitle !== '' ? $seoTitle : null;
$seoDescription = $seoDescription !== '' ? $seoDescription : null;
$featuredImageAlt = $featuredImageAlt !== '' ? $featuredImageAlt : null;

// ---------- IMAGE UPLOAD ----------
$featuredImage = null;

if (isset($_FILES['featured_image'])) {
  $errorCode = $_FILES['featured_image']['error'] ?? UPLOAD_ERR_NO_FILE;

  if ($errorCode === UPLOAD_ERR_OK) {

    $uploadsDir = $config['uploads']['articles'] ?? '';
    error_log('ARTICLE CONFIG PATH: ' . $uploadsDir);

    if ($uploadsDir === '') {
      respond(false, 'Uploads directory not configured', [], 500);
    }

    if (!is_dir($uploadsDir)) {
      @mkdir($uploadsDir, 0775, true);
    }

    $htaccessPath = rtrim($uploadsDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($htaccessPath)) {
      @file_put_contents($htaccessPath, "Options -Indexes\nphp_flag engine off\n");
    }

    if (!is_writable($uploadsDir)) {
      error_log('ARTICLE UPLOAD WRITABLE: NO');
      respond(false, 'Uploads directory is not writable', [], 500);
    }

    $file = $_FILES['featured_image'];

    if (!isset($file['size']) || (int)$file['size'] <= 0) {
      respond(false, 'Invalid upload size', [], 400);
    }

    $tmpPath = $file['tmp_name'] ?? '';

    $isImage = false;
    if ($tmpPath && function_exists('exif_imagetype')) {
      $type = @exif_imagetype($tmpPath);
      $isImage = $type !== false;
    } else {
      $info = @getimagesize($tmpPath);
      $isImage = $info !== false;
    }

    if (!$isImage) {
      respond(false, 'Only image uploads are allowed', [], 400);
    }

    $check = validate_image_upload($_FILES['featured_image']);
    if (!$check['ok']) {
      respond(false, $check['error'], [], 400);
    }

    $pathinfo = pathinfo($_FILES['featured_image']['name']);
    $ext = strtolower($pathinfo['extension'] ?? 'jpg');
    $baseSlug = slugify($title);

    [$featuredImage, $target] = unique_filename(
      $uploadsDir,
      $baseSlug,
      $ext
    );

    error_log('ARTICLE UPLOAD PATH: ' . $target);

    if (!@move_uploaded_file($_FILES['featured_image']['tmp_name'], $target)) {
      @unlink($_FILES['featured_image']['tmp_name'] ?? '');
      respond(false, 'Failed to save featured image', [], 500);
    }
  }
}

// ---------- DB ----------
try {
  $pdo->beginTransaction();

  $maxSort = (int)$pdo
    ->query('SELECT IFNULL(MAX(sort_order), 0) FROM articles')
    ->fetchColumn();

  $publishedAt = ($status === 'published')
    ? date('Y-m-d H:i:s')
    : null;

  $stmt = $pdo->prepare(
    'INSERT INTO articles (
      title,
      slug,
      content_html,
      excerpt,
      category,
      tags_json,
      status,
      featured_image,
      featured_image_alt,
      author_id,
      seo_title,
      seo_description,
      sort_order,
      published_at
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
  );

  $stmt->execute([
    $title,
    $slug,
    $content,
    $excerpt,
    $category,
    $tags,
    $status,
    $featuredImage ?: null,
    $featuredImageAlt,
    (int)$user['sub'],
    $seoTitle,
    $seoDescription,
    $maxSort + 1,
    $publishedAt
  ]);

  $id = (int)$pdo->lastInsertId();

  $pdo->commit();

  respond(true, 'Article created', [
    'id' => $id,
    'slug' => $slug,
    'featured_image' => $featuredImage,
    'featured_image_url' => $featuredImage ? '/uploads/articles/' . $featuredImage : null,
    'featured_image_alt' => $featuredImageAlt
  ]);

} catch (Throwable $e) {

  if ($pdo->inTransaction()) {
    $pdo->rollBack();
  }

  if ($featuredImage) {
    @unlink($config['uploads']['articles'] . DIRECTORY_SEPARATOR . $featuredImage);
  }

  error_log("ARTICLE CREATE ERROR: " . $e->getMessage());

  respond(false, 'Create failed', [
    'error' => $e->getMessage()
  ], 500);
}
