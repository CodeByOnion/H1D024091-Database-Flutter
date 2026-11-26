<?php

namespace App\Controllers;

use App\Models\MLogin;
use App\Models\MMember;

class LoginController extends RestfulController
{
    public function login()
    {
        $input = $this->request->getJSON(true) ?? [];

        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';

        if ($email === '' || $password === '') {
            return $this->responseHasil(400, false, 'Email dan password wajib diisi');
        }

        $memberModel = new MMember();
        $member = $memberModel->where('email', $email)->first();

        if (!$member) {
            return $this->responseHasil(401, false, 'Email tidak ditemukan');
        }

        if (!password_verify($password, $member['password'])) {
            return $this->responseHasil(401, false, 'Password tidak valid');
        }

        // Buat token acak yang aman.
        $authKey = bin2hex(random_bytes(50));

        $loginModel = new MLogin();
        $loginModel->insert([
            'member_id' => $member['id'],
            'auth_key'  => $authKey,
        ]);

        $data = [
            'token' => $authKey,
            'user'  => [
                'id'    => $member['id'],
                'email' => $member['email'],
            ],
        ];

        return $this->responseHasil(200, true, $data);
    }
}
