<?php

namespace Config;

/**
 * Chemins de l'application. Détecte automatiquement le framework
 * installé via Composer (vendor/) ou en installation manuelle (system/).
 */
class Paths
{
    public string $systemDirectory = __DIR__ . '/../../vendor/codeigniter4/framework/system';
    public string $appDirectory = __DIR__ . '/..';
    public string $writableDirectory = __DIR__ . '/../../writable';
    public string $testsDirectory = __DIR__ . '/../../tests';
    public string $viewDirectory = __DIR__ . '/../Views';

    public function __construct()
    {
        if (! is_dir($this->systemDirectory) && is_dir(__DIR__ . '/../../system')) {
            $this->systemDirectory = __DIR__ . '/../../system';
        }
    }
}
