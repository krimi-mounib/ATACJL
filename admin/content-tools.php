<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

/** AJAX helper for the content editor (admin only, CSRF-protected): live preview + inline image upload. */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$fail = static function (string $message, int $code = 422): never {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $message], JSON_UNESCAPED_SLASHES);
    exit;
};
if (!post()) $fail('POST required.', 405);
verifyCsrf();

try {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'preview') {
        echo json_encode(['success' => true, 'html' => richText(mb_substr((string)($_POST['text'] ?? ''), 0, 100000))], JSON_UNESCAPED_SLASHES);
    } elseif ($action === 'upload') {
        if (empty($_FILES['image'])) $fail('No image received. It may exceed the hosting upload limit.');
        $up = imgbbUploadDetailed($_FILES['image']);
        adminAudit('upload', 'content_image', null);
        echo json_encode(['success' => true, 'url' => $up['url'], 'medium' => $up['medium']], JSON_UNESCAPED_SLASHES);
    } else {
        $fail('Unsupported action.');
    }
} catch (Throwable $e) {
    error_log('ATACJL content-tools failed: ' . $e->getMessage());
    $fail($e instanceof RuntimeException ? $e->getMessage() : 'The request could not be completed.');
}
