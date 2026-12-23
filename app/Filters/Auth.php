<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class Auth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        \App\Libraries\Guests::restore($request); // une personne sans compte qui revient est reconnue par son cookie (avant le contrôle de connexion)
        $uid = session('user_id');
        if (! $uid) {
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(401)->setJSON(['error' => 'auth']);
            }
            session()->set('intended', current_url());
            return redirect()->to('/login');
        }
        $row = \Config\Database::connect()->table('users')->select('status,role')->where('id', $uid)->get()->getRowArray();
        if (! $row || $row['status'] !== 'active') {
            helper('ekiee');
            $msg = $row ? t('auth.blocked') : '';
            session()->destroy();
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(401)->setJSON(['error' => 'auth']);
            }
            session()->setFlashdata('error', $msg);
            return redirect()->to('/login');
        }
        if ($row['role'] !== session('role')) {
            session()->set('role', $row['role']); // rôle modifié par l'administrateur
        }
        if ($arguments && ! in_array(session('role'), $arguments, true)) {
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(403)->setJSON(['error' => 'forbidden']);
            }
            return redirect()->to('/')->with('error', 'forbidden');
        }
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
