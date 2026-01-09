<?php
header("HTTP/1.1 410 Gone");
header("Content-Type: application/json");
echo json_encode([
  "success" => false,
  "error" => "DEPRECATED",
  "message" => "This endpoint is deprecated. Use /api/articles/list.php instead."
]);
exit;
