<?php

namespace App\Libraries;

/**
 * Import des localités d'Afrique depuis GeoNames (https://www.geonames.org, licence CC BY 4.0).
 * Indépendant de CodeIgniter : utilisable par l'installateur comme par l'administration.
 * Fichier source : cities1000 (toutes les localités de plus de 1 000 habitants).
 */
class GeoNamesImporter
{
    public const URL = 'https://download.geonames.org/export/dump/cities1000.zip';

    /** Télécharge l'archive. @return true|string  true ou code d'erreur */
    public static function download(string $dest): bool|string
    {
        if (! function_exists('curl_init')) {
            return 'curl';
        }
        $fp = @fopen($dest, 'wb');
        if (! $fp) {
            return 'write';
        }
        $ch = curl_init(self::URL);
        curl_setopt_array($ch, [CURLOPT_FILE => $fp, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 240, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_USERAGENT => 'Ekiee/1.0']);
        $ok = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fp);
        if ($ok === false || $code !== 200 || filesize($dest) < 100000) {
            @unlink($dest);
            return 'download';
        }
        return true;
    }

    /**
     * Importe un fichier .zip (contenant cities1000.txt) ou .txt au format GeoNames.
     * @return array{rows:int,inserted:int}|string  statistiques ou code d'erreur
     */
    public static function import(\mysqli $db, string $path): array|string
    {
        @set_time_limit(0);
        @ignore_user_abort(true);
        $map = [];
        $res = $db->query('SELECT id,iso FROM countries');
        while ($r = $res->fetch_assoc()) {
            $map[$r['iso']] = (int) $r['id'];
        }
        $zip = null;
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'zip') {
            if (! class_exists(\ZipArchive::class)) {
                return 'zip';
            }
            $zip = new \ZipArchive();
            if ($zip->open($path) !== true) {
                return 'zip';
            }
            $fh = $zip->getStream('cities1000.txt');
            if (! $fh) {
                $zip->close();
                return 'format';
            }
        } else {
            $fh = @fopen($path, 'rb');
            if (! $fh) {
                return 'read';
            }
        }
        $rows = 0;
        $inserted = 0;
        $batch = [];
        $seen = [];
        $flush = static function () use (&$batch, &$inserted, $db): void {
            if (! $batch) {
                return;
            }
            $db->query('INSERT IGNORE INTO cities (country_id,name) VALUES ' . implode(',', $batch));
            $inserted += max(0, $db->affected_rows);
            $batch = [];
        };
        while (($line = fgets($fh)) !== false) {
            $c = explode("\t", rtrim($line, "\r\n"));
            if (count($c) < 15 || $c[6] !== 'P' || ! isset($map[$c[8]])) {
                continue;
            }
            $name = trim($c[1]);
            if ($name === '' || mb_strlen($name) > 90 || ! mb_check_encoding($name, 'UTF-8')) {
                continue;
            }
            $key = $c[8] . '|' . mb_strtolower($name);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = 1;
            $rows++;
            $batch[] = '(' . $map[$c[8]] . ",'" . $db->real_escape_string($name) . "')";
            if (count($batch) >= 400) {
                $flush();
            }
        }
        $flush();
        fclose($fh);
        if ($zip) {
            $zip->close();
        }
        return $rows > 0 ? ['rows' => $rows, 'inserted' => $inserted] : 'format';
    }
}
