<?php
/**
 * Standalone upload diagnostic — no Laravel framework, no middleware.
 * Protected by a one-time token. DELETE after use.
 */
$TOKEN = 'neodiag2027x';

if (($_GET['t'] ?? '') !== $TOKEN && ($_POST['t'] ?? '') !== $TOKEN) {
    http_response_code(403);
    exit('Forbidden');
}

header('Content-Type: text/plain; charset=utf-8');

echo "== PHP Upload Config ==\n";
echo 'upload_max_filesize: ' . ini_get('upload_max_filesize') . "\n";
echo 'post_max_size: '       . ini_get('post_max_size') . "\n";
echo 'max_file_uploads: '    . ini_get('max_file_uploads') . "\n";
echo 'max_input_vars: '      . ini_get('max_input_vars') . "\n";
echo 'max_execution_time: '  . ini_get('max_execution_time') . "\n";
echo 'memory_limit: '        . ini_get('memory_limit') . "\n";
echo 'file_uploads: '        . ini_get('file_uploads') . "\n";
echo 'PHP version: '         . PHP_VERSION . "\n";
echo 'SAPI: '                . PHP_SAPI . "\n";

$root = dirname(__DIR__);
$storage = $root . '/storage/app/public/uploads/site';
echo "\nstorage path: {$storage}\n";
echo 'exists: '   . (is_dir($storage) ? 'YES' : 'NO') . "\n";
echo 'writable: ' . (is_writable($storage) ? 'YES' : 'NO') . "\n";

echo "\n== REQUEST ==\n";
echo 'method: ' . $_SERVER['REQUEST_METHOD'] . "\n";
echo 'content_type: ' . ($_SERVER['CONTENT_TYPE'] ?? 'none') . "\n";
echo 'content_length: ' . ($_SERVER['CONTENT_LENGTH'] ?? 'none') . "\n";
echo 'POST keys: ' . implode(', ', array_keys($_POST)) . "\n";
echo 'FILES keys: ' . implode(', ', array_keys($_FILES)) . "\n";

if (!empty($_FILES)) {
    echo "\n== FILE UPLOADS ==\n";
    foreach ($_FILES as $name => $info) {
        echo "{$name}:\n";
        echo "  name: {$info['name']}\n";
        echo "  type: {$info['type']}\n";
        echo "  size: {$info['size']}\n";
        echo "  error: {$info['error']}";
        $errors = [0=>'OK',1=>'INI_SIZE',2=>'FORM_SIZE',3=>'PARTIAL',4=>'NO_FILE',6=>'NO_TMP',7=>'CANT_WRITE',8=>'EXTENSION'];
        echo ' (' . ($errors[$info['error']] ?? 'UNKNOWN') . ")\n";
        echo "  tmp_name: {$info['tmp_name']}\n";
        if ($info['error'] === 0) {
            $dest = $storage . '/diag-test-' . time() . '.tmp';
            $moved = @move_uploaded_file($info['tmp_name'], $dest);
            echo "  move to {$dest}: " . ($moved ? 'OK' : 'FAILED') . "\n";
            if ($moved) @unlink($dest);
        }
    }
}

// Laravel log tail
$logFile = $root . '/storage/logs/laravel.log';
if (is_file($logFile)) {
    $fh = fopen($logFile, 'r');
    if ($fh) {
        fseek($fh, max(0, filesize($logFile) - 6000));
        $tail = fread($fh, 6000);
        fclose($fh);
        echo "\n== LARAVEL LOG (tail 6 KB) ==\n" . $tail . "\n";
    }
} else {
    echo "\nNo laravel.log found.\n";
}

echo "\n== DONE ==\n";
