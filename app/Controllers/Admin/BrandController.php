<?php

namespace App\Controllers\Admin;

use App\Libraries\UploadService;
use App\Models\ActivityLogModel;
use App\Models\BrandModel;

class BrandController extends AdminBaseController
{
    public function index(): string
    {
        $brands = (new BrandModel())
            ->select('brands.*, COUNT(products.id) as product_count')
            ->join('products', 'products.brand_id = brands.id AND products.deleted_at IS NULL', 'left')
            ->groupBy('brands.id')
            ->orderBy('brands.name', 'ASC')
            ->findAll();

        return $this->renderAdmin('admin/brands/index', [
            'pageTitle'  => 'Brand Kosmetik',
            'activeMenu' => 'brands',
            'brands'     => $brands,
        ]);
    }

    public function store()
    {
        $rules = ['name' => 'required|min_length[2]|max_length[100]'];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $name  = trim((string) $this->request->getPost('name'));
        $slug  = url_title(strtolower($name), '-', true);
        $model = new BrandModel();
        if ($model->withDeleted()->where('slug', $slug)->countAllResults() > 0) {
            $slug .= '-' . random_int(10, 99);
        }

        $logoPath = null;
        $file     = $this->request->getFile('logo');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $up = UploadService::uploadImage($file, 'brands', 2048);
            if ($up['status']) {
                $logoPath = $up['path'];
            }
        }

        $id = (int) $model->insert([
            'name'        => $name,
            'slug'        => $slug,
            'logo'        => $logoPath,
            'tagline'     => trim((string) $this->request->getPost('tagline')),
            'description' => trim((string) $this->request->getPost('description')),
            'is_featured' => $this->request->getPost('is_featured') ? 1 : 0,
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ]);

        ActivityLogModel::record('admin_brand_created', "Brand {$name} ditambahkan", 'brand', $id);
        return redirect()->to(site_url('admin/brands'))->with('success', 'Brand berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $model = new BrandModel();
        $brand = $model->find($id);
        if (! $brand) {
            return redirect()->to(site_url('admin/brands'))->with('error', 'Brand tidak ditemukan.');
        }

        $data = [
            'name'        => trim((string) $this->request->getPost('name')),
            'tagline'     => trim((string) $this->request->getPost('tagline')),
            'description' => trim((string) $this->request->getPost('description')),
            'is_featured' => $this->request->getPost('is_featured') ? 1 : 0,
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ];

        $file = $this->request->getFile('logo');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $up = UploadService::uploadImage($file, 'brands', 2048);
            if ($up['status']) {
                $data['logo'] = $up['path'];
            }
        }

        $model->update($id, $data);
        ActivityLogModel::record('admin_brand_updated', "Brand {$data['name']} diperbarui", 'brand', $id);
        return redirect()->to(site_url('admin/brands'))->with('success', 'Brand berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $model = new BrandModel();
        $brand = $model->find($id);
        if (! $brand) {
            return redirect()->to(site_url('admin/brands'))->with('error', 'Brand tidak ditemukan.');
        }
        $model->delete($id);
        ActivityLogModel::record('admin_brand_deleted', "Brand {$brand['name']} dihapus", 'brand', $id);
        return redirect()->to(site_url('admin/brands'))->with('success', 'Brand berhasil dihapus.');
    }
}
