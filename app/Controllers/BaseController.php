<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected $helpers = ['url', 'form', 'text', 'security', 'ekiee'];
    protected \CodeIgniter\Database\BaseConnection $db;
    public const LANGS = ['fr', 'en', 'pt', 'es', 'ar', 'mg'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->db = \Config\Database::connect();
        \App\Libraries\Migrator::run();
        \App\Libraries\Guests::restore($request);
        $lang = session('lang') ?: $request->getCookie('ek_lang');
        if (! in_array($lang, self::LANGS, true)) {
            $lang = 'fr';
            foreach (explode(',', (string) $request->getHeaderLine('Accept-Language')) as $part) {
                $c = strtolower(substr(trim($part), 0, 2));
                if (in_array($c, self::LANGS, true)) {
                    $lang = $c;
                    break;
                }
            }
        }
        service('language')->setLocale($lang);
    }

    /** Données de référence communes (pays, catégories, métiers). */
    protected function refData(): array
    {
        $l = 'name_' . cur_lang();
        $countries = $this->db->query("SELECT id,iso,dial,$l AS name FROM countries WHERE active=1 ORDER BY $l")->getResultArray();
        $cats = $this->db->query("SELECT id,slug,icon,$l AS name FROM categories ORDER BY sort")->getResultArray();
        $profs = $this->db->query("SELECT id,category_id,slug,icon,$l AS name FROM professions WHERE status='active' ORDER BY $l")->getResultArray();
        $by = [];
        foreach ($profs as $p) {
            $by[$p['category_id']][] = $p;
        }
        return ['countries' => $countries, 'cats' => $cats, 'profsByCat' => $by];
    }

    protected function currentUser(): ?array
    {
        if (! uid()) {
            return null;
        }
        return $this->db->table('users')->where('id', uid())->get()->getRowArray() ?: null;
    }

    protected function fail(string $key, string $to = ''): ResponseInterface
    {
        return $to === '' ? redirect()->back()->withInput()->with('error', t($key)) : redirect()->to($to)->withInput()->with('error', t($key));
    }

    protected function json(array $d, int $code = 200): ResponseInterface
    {
        return $this->response->setStatusCode($code)->setJSON($d);
    }
}
