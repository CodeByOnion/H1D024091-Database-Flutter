<?php

namespace App\Controllers;

use App\Models\MProduk;

class ProdukController extends RestfulController
{
    private function parseValidatedProdukInput(): ?array
    {
        $input = $this->request->getJSON(true) ?? [];

        $data = [
            'kode_produk' => trim($input['kode_produk'] ?? ''),
            'nama_produk' => trim($input['nama_produk'] ?? ''),
            'harga'       => $input['harga'] ?? null,
        ];

        if (
            $data['kode_produk'] === '' ||
            $data['nama_produk'] === '' ||
            !is_numeric($data['harga']) ||
            (int) $data['harga'] < 0
        ) {
            return null;
        }

        $data['harga'] = (int) $data['harga'];

        return $data;
    }

    public function create()
    {
        $data = $this->parseValidatedProdukInput();
        if ($data === null) {
            return $this->responseHasil(400, false, 'Kode, nama, dan harga produk harus diisi dengan benar');
        }

        $model = new MProduk();
        $model->insert($data);

        $produk = $model->find($model->getInsertID());

        return $this->responseHasil(201, true, $produk);
    }

    public function list()
    {
        $model = new MProduk();
        $produk = $model->findAll();

        return $this->responseHasil(200, true, $produk);
    }

    public function detail($id)
    {
        $model = new MProduk();
        $produk = $model->find($id);

        if (!$produk) {
            return $this->responseHasil(404, false, 'Produk tidak ditemukan');
        }

        return $this->responseHasil(200, true, $produk);
    }

    public function ubah($id)
    {
        $model = new MProduk();
        $produk = $model->find($id);

        if (!$produk) {
            return $this->responseHasil(404, false, 'Produk tidak ditemukan');
        }

        $data = $this->parseValidatedProdukInput();
        if ($data === null) {
            return $this->responseHasil(400, false, 'Kode, nama, dan harga produk harus diisi dengan benar');
        }

        $model->update($id, $data);

        return $this->responseHasil(200, true, $model->find($id));
    }

    public function hapus($id)
    {
        $model = new MProduk();
        $produk = $model->find($id);

        if (!$produk) {
            return $this->responseHasil(404, false, 'Produk tidak ditemukan');
        }

        $model->delete($id);

        return $this->responseHasil(200, true, true);
    }
}
