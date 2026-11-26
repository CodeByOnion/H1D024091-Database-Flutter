<?php

namespace App\Controllers;

use App\Models\MRegistrasi;

class RegistrasiController extends RestfulController
{
    public function registrasi()
    {
        $input = $this->request->getJSON(true) ?? [];

        $nama = trim($input['nama'] ?? '');
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';

        if ($nama === '' || $email === '' || $password === '') {
            return $this->responseHasil(400, false, 'Nama, email, dan password wajib diisi');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->responseHasil(400, false, 'Format email tidak valid');
        }

        if (strlen($password) < 6) {
            return $this->responseHasil(400, false, 'Password minimal 6 karakter');
        }

        $model = new MRegistrasi();

        if ($model->where('email', $email)->first()) {
            return $this->responseHasil(409, false, 'Email sudah terdaftar');
        }

        $model->insert([
            'nama'     => $nama,
            'email'    => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        return $this->responseHasil(201, true, 'Registrasi Berhasil');
    }
}
