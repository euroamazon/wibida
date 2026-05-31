<?php
/**
 * CabExpert — Custom PSR-4 autoloader for vendored mPDF.
 *
 * Pas besoin de dépendance Composer en runtime : on charge nos namespaces
 * manuellement. Suffit pour mPDF + ses deps.
 */

// Trait & class loader (PSR-4)
spl_autoload_register(function ($class) {
    static $prefixes = null;

    if ($prefixes === null) {
        $vendorDir = __DIR__;
        $prefixes = [
            // mPDF core
            'Mpdf\\PsrHttpMessageShim\\' => $vendorDir . '/mpdf/psr-http-message-shim/src/',
            'Mpdf\\PsrLogAwareTrait\\'   => $vendorDir . '/mpdf/psr-log-aware-trait/src/',
            'Mpdf\\'                     => $vendorDir . '/mpdf/mpdf/src/',

            // PSR
            'Psr\\Http\\Message\\'        => $vendorDir . '/psr/http-message/src/',
            'Psr\\Log\\'                  => $vendorDir . '/psr/log/Psr/Log/',

            // FPDI (pour import PDF)
            'setasign\\Fpdi\\'           => $vendorDir . '/setasign/fpdi/src/',

            // DeepCopy
            'DeepCopy\\'                 => $vendorDir . '/myclabs/deep-copy/src/DeepCopy/',

            // PHPMailer (Vague 3 — Email)
            'PHPMailer\\PHPMailer\\'     => $vendorDir . '/phpmailer/phpmailer/src/',
        ];
    }

    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue;
        }
        $relativeClass = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
        if (file_exists($file)) {
            require $file;
            return;
        }
    }
});

// Files autoload (équivalent de "files" dans composer.json)
require_once __DIR__ . '/mpdf/mpdf/src/functions.php';
require_once __DIR__ . '/myclabs/deep-copy/src/DeepCopy/deep_copy.php';
require_once __DIR__ . '/paragonie/random_compat/lib/random.php';
