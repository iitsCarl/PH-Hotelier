<?php

use DevCarl\Admin\Models\AdminContext;
use DevCarl\Common\Services\PdfPreview;
use DevCarl\Common\Services\RateLimiter;
use DevCarl\Common\Utils\DbUtils;

if (!defined('PMS_ROUTED_HANDLER')) {
    http_response_code(404);
    exit;
}

// The picture of the first page of a PDF of a module, drawn by the browser of the administrator (PDF.js) and kept
// beside the file (PdfPreview). It only adds the picture a file lacks, never replaces one: allowed in demo mode.
try {
    $context = AdminContext::get();
    $module = $context->getModule(PMS_HANDLER_MODULE);
    if ($module === null || (int) $module->max_medias <= 0) {
        throw new RuntimeException('This module does not accept media uploads.');
    }

    $fileId = filter_var($_POST['file_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $itemId = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($fileId === false || $itemId === false) {
        throw new DomainException('Invalid media scope.');
    }

    $table = 'pm_' . PMS_HANDLER_MODULE . '_file';
    if (!DbUtils::dbTableExists($this->pms_db, $table)) {
        throw new DomainException('Invalid media scope.');
    }
    $statement = $this->pms_db->prepare(
        'SELECT `file`, `type` FROM ' . DbUtils::quoteIdentifier($table) . ' WHERE `id` = :id AND `id_item` = :item LIMIT 1'
    );
    if (!$statement || !$statement->execute([':id' => (int) $fileId, ':item' => (int) $itemId])) {
        throw new RuntimeException('Unable to read the module media record.');
    }
    $row = $statement->fetch(PDO::FETCH_ASSOC);
    $filename = is_array($row) ? basename((string) $row['file']) : '';
    if (
        !is_array($row)
        || (string) $row['type'] !== 'other'
        || !PdfPreview::isPdf($filename)
        || !is_file(SYSBASE . 'public/medias/' . PMS_HANDLER_MODULE . '/other/' . (int) $fileId . '/' . $filename)
    ) {
        throw new DomainException('This file is not a PDF of the item.');
    }

    $relative = PdfPreview::relativePath(PMS_HANDLER_MODULE, (int) $fileId, $filename);
    if (!PdfPreview::exists(PMS_HANDLER_MODULE, (int) $fileId, $filename)) {
        $upload = $_FILES['preview'] ?? null;
        if (!is_array($upload)) {
            throw new DomainException('No preview was sent.');
        }
        $rateKey = 'pdf-preview:' . (int) ($_SESSION['user']['id'] ?? 0);
        if (RateLimiter::tooManyAttempts($rateKey, 300, 3600)) {
            throw new RuntimeException('Preview rate limit exceeded.');
        }
        PdfPreview::store(PMS_HANDLER_MODULE, (int) $fileId, $filename, $upload);
        RateLimiter::hit($rateKey, 3600);
    }

    echo json_encode([
        'success' => true,
        'url' => DOCBASE . $relative . '?v=' . (int) @filemtime(SYSBASE . 'public/' . $relative)
    ]);
} catch (Throwable $exception) {
    error_log('PDF preview failed: ' . $exception->getMessage());
    http_response_code(400);
    $message = $exception instanceof DomainException ? $exception->getMessage() : 'The preview could not be kept.';
    echo json_encode(['error' => ['message' => $message]]);
}
