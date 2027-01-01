<?php
/**
 * Offline checks on an audit-only ZIP. Pass the path to its manifest.json.
 * Run from a disposable checkout after the no-dev package build.
 */
declare(strict_types=1);

function check_package(bool $ok, string $reason): void {
    if (!$ok) {
        throw new RuntimeException($reason);
    }
}

$path = $argv[1] ?? '';
check_package(is_file($path), 'Missing audit manifest');
$manifest = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
check_package(true === $manifest['audit_only'] && null === $manifest['source_commit'], 'Not an audit fixture');
$file = dirname($path) . '/local-audit-only.zip';
check_package(hash_file('sha256', $file) === $manifest['zip_sha256'], 'Archive digest mismatch');
$zip = new ZipArchive();
check_package(true === $zip->open($file), 'Unreadable ZIP');
check_package($zip->numFiles === count($manifest['files']), 'Entry count mismatch');
$seen = array();
foreach ($manifest['files'] as $index => $entry) {
    $name = $zip->getNameIndex($index);
    check_package($name === $entry['path'] && str_starts_with($name, 'wepuu-auto-connector/'), 'Invalid path');
    check_package(!isset($seen[strtolower($name)]), 'Duplicate path');
    $seen[strtolower($name)] = true;
    check_package(!str_contains($name, '\\') && !preg_match('#/(?:\\.{1,2}|\\.git|\\.github|node_modules|tests|fixtures|tools|docs)/|/(?:\\.env|AGENTS\\.md)$|\\.(?:zip|log|key|pfx|pem|bak)$#', $name), 'Unexpected package file');
    $bytes = $zip->getFromIndex($index);
    check_package(is_string($bytes) && hash('sha256', $bytes) === $entry['sha256'], 'Entry digest mismatch');
    $relative = substr($name, strlen('wepuu-auto-connector/'));
    if (!str_starts_with($relative, 'vendor/')) {
        check_package(hash_file('sha256', dirname(__DIR__) . '/' . $relative) === $entry['sha256'], 'Stale package input');
    }
}
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__) . '/src', FilesystemIterator::SKIP_DOTS)) as $item) {
    $relative = str_replace('\\', '/', substr($item->getPathname(), strlen(dirname(__DIR__)) + 1));
    check_package(false !== $zip->locateName('wepuu-auto-connector/' . $relative), 'Missing source');
}
check_package(false === $zip->locateName('wepuu-auto-connector/vendor/wordpress/mcp-adapter/mcp-adapter.php'), 'Extra plugin entry');
$zip->close();
echo "Verified {$manifest['file_count']} files in the audit-only package.\n";
