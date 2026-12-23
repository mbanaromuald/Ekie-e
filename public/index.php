<?php

/*
 * Point d'entrée Ekié-e (CodeIgniter 4.5+).
 */

$minPhpVersion = '8.1';
if (version_compare(PHP_VERSION, $minPhpVersion, '<')) {
    header('HTTP/1.1 503 Service Unavailable');
    exit(sprintf('Ekié-e requires PHP %s or newer. Current version: %s', $minPhpVersion, PHP_VERSION));
}

// Installation non terminée : rediriger vers l'installateur
if (! is_file(__DIR__ . '/../writable/install.lock') && is_file(__DIR__ . '/install/index.php')) {
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
    header('Location: ' . $base . '/install/');
    exit;
}

define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR);

if (getcwd() . DIRECTORY_SEPARATOR !== FCPATH) {
    chdir(FCPATH);
}

require FCPATH . '../app/Config/Paths.php';

$paths = new Config\Paths();

require $paths->systemDirectory . '/Boot.php';

exit(CodeIgniter\Boot::bootWeb($paths));
