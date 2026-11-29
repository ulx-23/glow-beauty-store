<?php

namespace App\Controllers\Admin;

use App\Libraries\UploadService;
use App\Models\ActivityLogModel;
use App\Models\CategoryModel;

class CategoryController extends AdminBaseController
{
    public function index(): string
    {
        $categories = (new CategoryModel())
            ->select('categories.*, COUNT(products.id) as product_count')
            ->join('products', 'products.category_id = categories.id AND products.deleted_at IS NULL', 'left')
            ->groupBy('categories.id')
            ->orderBy('categories.sort_order', 'ASC')
            ->findAll();

        return $this->renderAdmin('admin/categories/index', [
            'pageTitle'  => 'Kategori Produk',
            'activeMenu' => 'categories',
            'categories' => $categories,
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
        $model = new CategoryModel();
        if ($model->withDeleted()->where('slug', $slug)->countAllResults() > 0) {
            $slug .= '-' . random_int(10, 99);
        }

        $imagePath = null;
        $file      = $this->request->getFile('image');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $up = UploadService::uploadImage($file, 'categories', 2048);
            if ($up['status']) {
                $imagePath = $up['path'];
            }
        }

        $id = (int) $model->insert([
            'name'        => $name,
            'slug'        => $slug,
            'description' => trim((string) $this->request->getPost('description')),
            'icon'        => trim((string) ($this->request->getPost('icon') ?: 'bi-stars')),
            'image'       => $imagePath,
            'sort_order'  => (int) ($this->request->getPost('sort_order') ?: 0),
            'is_featured' => $this->request->getPost('is_featured') ? 1 : 0,
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ]);

        ActivityLogModel::record('admin_category_created', "Kategori {$name} ditambahkan", 'category', $id);
        return redirect()->to(site_url('admin/categories'))->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $model = new CategoryModel();
        $cat   = $model->find($id);
        if (! $cat) {
            return redirect()->to(site_url('admin/categories'))->with('error', 'Kategori tidak ditemukan.');
        }

        $data = [
            'name'        => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')),
            'icon'        => trim((string) ($this->request->getPost('icon') ?: 'bi-stars')),
            'sort_order'  => (int) ($this->request->getPost('sort_order') ?: 0),
            'is_featured' => $this->request->getPost('is_featured') ? 1 : 0,
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ];

        $file = $this->request->getFile('image');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $up = UploadService::uploadImage($file, 'categories', 2048);
            if ($up['status']) {
                $data['image'] = $up['path'];
            }
        }

        $model->update($id, $data);
        ActivityLogModel::record('admin_category_updated', "Kategori {$data['name']} diperbarui", 'category', $id);
        return redirect()->to(site_url('admin/categories'))->with('success', 'Kategori berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $model = new CategoryModel();
        $cat   = $model->find($id);
        if (! $cat) {
            return redirect()->to(site_url('admin/categories'))->with('error', 'Kategori tidak ditemukan.');
        }
        $model->delete($id);
        ActivityLogModel::record('admin_category_deleted', "Kategori {$cat['name']} dihapus", 'category', $id);
        return redirect()->to(site_url('admin/categories'))->with('success', 'Kategori berhasil dihapus.');
    }
}
