<?php

namespace App\Controllers\Admin;

use App\Libraries\ExportService;
use App\Libraries\UploadService;
use App\Models\ActivityLogModel;
use App\Models\BrandModel;
use App\Models\CategoryModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use App\Models\ProductVariantModel;
use App\Models\StockMovementModel;

class ProductController extends AdminBaseController
{
    public function index(): string
    {
        $productModel = new ProductModel();
        $q            = trim((string) $this->request->getGet('q'));
        $categoryId   = trim((string) $this->request->getGet('category_id'));
        $brandId      = trim((string) $this->request->getGet('brand_id'));
        $stockFilter  = trim((string) $this->request->getGet('stock_filter'));
        $status       = trim((string) $this->request->getGet('status'));

        $builder = $productModel->baseCatalogBuilder();
        if ($q !== '') {
            $builder->groupStart()
                ->like('products.name', $q)
                ->orLike('products.sku', $q)
                ->orLike('products.barcode', $q)
                ->orLike('brands.name', $q)
                ->groupEnd();
        }
        if ($categoryId !== '' && is_numeric($categoryId)) {
            $builder->where('products.category_id', (int) $categoryId);
        }
        if ($brandId !== '' && is_numeric($brandId)) {
            $builder->where('products.brand_id', (int) $brandId);
        }
        if ($stockFilter === 'available') {
            $builder->where('products.stock > products.low_stock_alert', null, false);
        } elseif ($stockFilter === 'low') {
            $builder->where('products.stock >', 0)->where('products.stock <= products.low_stock_alert', null, false);
        } elseif ($stockFilter === 'out') {
            $builder->where('products.stock <=', 0);
        }
        if ($status !== '') {
            $builder->where('products.status', $status);
        }

        $products = $builder->orderBy('products.id', 'DESC')->paginate(15);

        return $this->renderAdmin('admin/products/index', [
            'pageTitle'  => 'Data Produk Kosmetik',
            'activeMenu' => 'products',
            'products'   => $products,
            'pager'      => $productModel->pager,
            'categories' => (new CategoryModel())->orderBy('name', 'ASC')->findAll(),
            'brands'     => (new BrandModel())->orderBy('name', 'ASC')->findAll(),
            'filters'    => [
                'q'            => $q,
                'category_id'  => $categoryId,
                'brand_id'     => $brandId,
                'stock_filter' => $stockFilter,
                'status'       => $status,
            ],
        ]);
    }

    public function show(int $id)
    {
        $product = (new ProductModel())->baseCatalogBuilder()->where('products.id', $id)->first();
        if (! $product) {
            return redirect()->to(site_url('admin/products'))->with('error', 'Produk tidak ditemukan.');
        }

        $images    = (new ProductImageModel())->getByProduct($id);
        $variants  = (new ProductVariantModel())->where('product_id', $id)->findAll();
        $movements = (new StockMovementModel())->getFilteredMovements(['product_id' => $id], 10)['movements'];

        return $this->renderAdmin('admin/products/detail', [
            'pageTitle'  => 'Detail Produk: ' . $product['name'],
            'activeMenu' => 'products',
            'product'    => $product,
            'images'     => $images,
            'variants'   => $variants,
            'movements'  => $movements,
        ]);
    }

    public function create(): string
    {
        return $this->renderAdmin('admin/products/form', [
            'pageTitle'  => 'Tambah Produk Baru',
            'activeMenu' => 'products',
            'product'    => null,
            'images'     => [],
            'variants'   => [],
            'categories' => (new CategoryModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
            'brands'     => (new BrandModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
            'skinTypes'  => ProductModel::SKIN_TYPES,
        ]);
    }

    public function store()
    {
        $rules = [
            'name'         => 'required|min_length[3]|max_length[180]',
            'sku'          => 'required|max_length[60]|is_unique[products.sku]',
            'category_id'  => 'required|integer',
            'brand_id'     => 'required|integer',
            'normal_price' => 'required|numeric|greater_than[0]',
            'stock'        => 'required|integer|greater_than_equal_to[0]',
            'weight_gram'  => 'required|integer|greater_than[0]',
            'description'  => 'required|min_length[10]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $productModel  = new ProductModel();
        $name          = trim((string) $this->request->getPost('name'));
        $slug          = $this->generateUniqueSlug($name);
        $normalPrice   = (float) $this->request->getPost('normal_price');
        $discountRaw   = trim((string) $this->request->getPost('discount_price'));
        $discountPrice = ($discountRaw !== '' && (float) $discountRaw > 0 && (float) $discountRaw < $normalPrice) ? (float) $discountRaw : null;
        $initialStock  = (int) $this->request->getPost('stock');

        $productId = (int) $productModel->insert([
            'category_id'       => (int) $this->request->getPost('category_id'),
            'brand_id'          => (int) $this->request->getPost('brand_id'),
            'sku'               => strtoupper(trim((string) $this->request->getPost('sku'))),
            'barcode'           => trim((string) $this->request->getPost('barcode')) ?: null,
            'name'              => $name,
            'slug'              => $slug,
            'short_description' => trim((string) $this->request->getPost('short_description')),
            'description'       => trim((string) $this->request->getPost('description')),
            'ingredients'       => trim((string) $this->request->getPost('ingredients')),
            'how_to_use'        => trim((string) $this->request->getPost('how_to_use')),
            'normal_price'      => $normalPrice,
            'discount_price'    => $discountPrice,
            'stock'             => $initialStock,
            'low_stock_alert'   => max(1, (int) ($this->request->getPost('low_stock_alert') ?: 10)),
            'weight_gram'       => (int) $this->request->getPost('weight_gram'),
            'skin_type'         => trim((string) ($this->request->getPost('skin_type') ?: 'Semua Jenis Kulit')),
            'bpom_number'       => trim((string) $this->request->getPost('bpom_number')) ?: null,
            'is_featured'       => $this->request->getPost('is_featured') ? 1 : 0,
            'is_recommended'    => $this->request->getPost('is_recommended') ? 1 : 0,
            'is_new'            => $this->request->getPost('is_new') ? 1 : 0,
            'status'            => (string) ($this->request->getPost('status') ?: 'active'),
        ]);

        if ($initialStock > 0) {
            (new StockMovementModel())->insert([
                'product_id'     => $productId,
                'movement_type'  => 'in',
                'quantity'       => $initialStock,
                'stock_before'   => 0,
                'stock_after'    => $initialStock,
                'reference_type' => 'initial',
                'reason'         => 'Stok awal saat pembuatan produk baru',
                'created_by'     => current_user()['id'] ?? null,
                'created_at'     => date('Y-m-d H:i:s'),
            ]);
        }

        $this->handleMultipleImages($productId, $name, true);
        $this->syncVariants($productId);

        ActivityLogModel::record('admin_product_created', "Menambahkan produk {$name}", 'product', $productId);

        return redirect()->to(site_url('admin/products'))->with('success', 'Produk baru berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $product = (new ProductModel())->find($id);
        if (! $product) {
            return redirect()->to(site_url('admin/products'))->with('error', 'Produk tidak ditemukan.');
        }

        return $this->renderAdmin('admin/products/form', [
            'pageTitle'  => 'Edit Produk: ' . $product['name'],
            'activeMenu' => 'products',
            'product'    => $product,
            'images'     => (new ProductImageModel())->getByProduct($id),
            'variants'   => (new ProductVariantModel())->where('product_id', $id)->findAll(),
            'categories' => (new CategoryModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
            'brands'     => (new BrandModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
            'skinTypes'  => ProductModel::SKIN_TYPES,
        ]);
    }

    public function update(int $id)
    {
        $productModel = new ProductModel();
        $product      = $productModel->find($id);
        if (! $product) {
            return redirect()->to(site_url('admin/products'))->with('error', 'Produk tidak ditemukan.');
        }

        $rules = [
            'name'         => 'required|min_length[3]|max_length[180]',
            'sku'          => "required|max_length[60]|is_unique[products.sku,id,{$id}]",
            'category_id'  => 'required|integer',
            'brand_id'     => 'required|integer',
            'normal_price' => 'required|numeric|greater_than[0]',
            'stock'        => 'required|integer|greater_than_equal_to[0]',
            'weight_gram'  => 'required|integer|greater_than[0]',
            'description'  => 'required|min_length[10]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $name          = trim((string) $this->request->getPost('name'));
        $normalPrice   = (float) $this->request->getPost('normal_price');
        $discountRaw   = trim((string) $this->request->getPost('discount_price'));
        $discountPrice = ($discountRaw !== '' && (float) $discountRaw > 0 && (float) $discountRaw < $normalPrice) ? (float) $discountRaw : null;
        $oldStock      = (int) $product['stock'];
        $newStock      = (int) $this->request->getPost('stock');

        $productModel->update($id, [
            'category_id'       => (int) $this->request->getPost('category_id'),
            'brand_id'          => (int) $this->request->getPost('brand_id'),
            'sku'               => strtoupper(trim((string) $this->request->getPost('sku'))),
            'barcode'           => trim((string) $this->request->getPost('barcode')) ?: null,
            'name'              => $name,
            'short_description' => trim((string) $this->request->getPost('short_description')),
            'description'       => trim((string) $this->request->getPost('description')),
            'ingredients'       => trim((string) $this->request->getPost('ingredients')),
            'how_to_use'        => trim((string) $this->request->getPost('how_to_use')),
            'normal_price'      => $normalPrice,
            'discount_price'    => $discountPrice,
            'stock'             => $newStock,
            'low_stock_alert'   => max(1, (int) ($this->request->getPost('low_stock_alert') ?: 10)),
            'weight_gram'       => (int) $this->request->getPost('weight_gram'),
            'skin_type'         => trim((string) ($this->request->getPost('skin_type') ?: 'Semua Jenis Kulit')),
            'bpom_number'       => trim((string) $this->request->getPost('bpom_number')) ?: null,
            'is_featured'       => $this->request->getPost('is_featured') ? 1 : 0,
            'is_recommended'    => $this->request->getPost('is_recommended') ? 1 : 0,
            'is_new'            => $this->request->getPost('is_new') ? 1 : 0,
            'status'            => (string) ($this->request->getPost('status') ?: 'active'),
        ]);

        if ($newStock !== $oldStock) {
            (new StockMovementModel())->insert([
                'product_id'     => $id,
                'movement_type'  => 'adjustment',
                'quantity'       => abs($newStock - $oldStock),
                'stock_before'   => $oldStock,
                'stock_after'    => $newStock,
                'reference_type' => 'edit_product',
                'reason'         => 'Penyesuaian stok melalui formulir edit produk',
                'created_by'     => current_user()['id'] ?? null,
                'created_at'     => date('Y-m-d H:i:s'),
            ]);
        }

        $hasPrimary = (new ProductImageModel())->where('product_id', $id)->where('is_primary', 1)->countAllResults() > 0;
        $this->handleMultipleImages($id, $name, ! $hasPrimary);
        $this->syncVariants($id);

        ActivityLogModel::record('admin_product_updated', "Memperbarui produk {$name}", 'product', $id);

        return redirect()->to(site_url('admin/products/' . $id . '/edit'))->with('success', 'Data produk berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $productModel = new ProductModel();
        $product      = $productModel->find($id);
        if (! $product) {
            return redirect()->to(site_url('admin/products'))->with('error', 'Produk tidak ditemukan.');
        }

        $productModel->delete($id);
        ActivityLogModel::record('admin_product_deleted', "Menghapus produk {$product['name']}", 'product', $id);

        return redirect()->to(site_url('admin/products'))->with('success', 'Produk berhasil dihapus.');
    }

    /**
     * Bulk Delete & Bulk Status Update
     */
    public function bulkAction()
    {
        $ids    = (array) $this->request->getPost('product_ids');
        $action = trim((string) $this->request->getPost('bulk_action'));

        $cleanIds = array_values(array_filter(array_map('intval', $ids), fn($v) => $v > 0));
        if (empty($cleanIds)) {
            return redirect()->back()->with('error', 'Pilih minimal satu produk terlebih dahulu.');
        }

        $productModel = new ProductModel();
        if ($action === 'delete') {
            $productModel->whereIn('id', $cleanIds)->delete();
            ActivityLogModel::record('admin_products_bulk_delete', 'Bulk delete ' . count($cleanIds) . ' produk', 'product', null);
            return redirect()->to(site_url('admin/products'))->with('success', count($cleanIds) . ' produk berhasil dihapus.');
        }

        if (in_array($action, ['active', 'draft', 'out_of_stock', 'archived'], true)) {
            $productModel->whereIn('id', $cleanIds)->set(['status' => $action])->update();
            ActivityLogModel::record('admin_products_bulk_status', "Bulk status -> {$action} untuk " . count($cleanIds) . ' produk', 'product', null);
            return redirect()->to(site_url('admin/products'))->with('success', 'Status ' . count($cleanIds) . ' produk berhasil diperbarui menjadi ' . $action . '.');
        }

        return redirect()->back()->with('error', 'Pilih aksi massal yang valid.');
    }

    /**
     * Export Products to Excel (.xls)
     */
    public function exportExcel()
    {
        $rows = (new ProductModel())->baseCatalogBuilder()->orderBy('products.id', 'ASC')->findAll();
        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                $r['sku'],
                $r['barcode'] ?? '',
                $r['name'],
                $r['category_name'],
                $r['brand_name'],
                (float) $r['normal_price'],
                $r['discount_price'] !== null ? (float) $r['discount_price'] : '',
                (int) $r['stock'],
                (int) $r['weight_gram'],
                $r['skin_type'],
                $r['bpom_number'] ?? '',
                $r['status'],
            ];
        }

        return ExportService::downloadExcel(
            'data-produk-glow-beauty-' . date('Ymd') . '.xls',
            'Data Produk',
            ['SKU', 'Barcode', 'Nama Produk', 'Kategori', 'Brand', 'Harga Normal', 'Harga Diskon', 'Stok', 'Berat (gr)', 'Jenis Kulit', 'No BPOM', 'Status'],
            $data
        );
    }

    public function downloadImportTemplate()
    {
        $csv = "sku,barcode,name,category_slug,brand_slug,normal_price,discount_price,stock,weight_gram,skin_type,bpom_number,short_description\n"
             . "GBS-NEW-901,8997026000901,Glow Rose Mist Serum,serum,lumiere-rose,195000,165000,40,150,Semua Jenis Kulit,NA18260100901,Face mist serum menyegarkan sepanjang hari\n";

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="template-import-produk-glow.csv"')
            ->setBody("\xEF\xBB\xBF" . $csv);
    }

    /**
     * Import Excel/CSV with strict server-side validation & DB transaction
     */
    public function importExcel()
    {
        $file = $this->request->getFile('import_file');
        if (! $file || ! $file->isValid()) {
            return redirect()->back()->with('error', 'Pilih file CSV / Excel yang valid terlebih dahulu.');
        }

        $ext = strtolower($file->getClientExtension());
        if (! in_array($ext, ['csv', 'txt', 'xls'], true)) {
            return redirect()->back()->with('error', 'Format file import harus .csv atau .xls (sesuai template).');
        }

        $rawRows = [];
        $content = (string) file_get_contents($file->getTempName());
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        if ($ext === 'xls' && str_contains($content, '<Workbook')) {
            $xml = @simplexml_load_string($content);
            if (! $xml) {
                return redirect()->back()->with('error', 'File XML Excel tidak dapat dibaca.');
            }
            $xml->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
            foreach ($xml->xpath('//ss:Row') as $rNode) {
                $cells = [];
                foreach ($rNode->Cell as $cNode) {
                    $cells[] = trim((string) $cNode->Data);
                }
                if (! empty(array_filter($cells, fn($v) => $v !== ''))) {
                    $rawRows[] = $cells;
                }
            }
        } else {
            $fp = fopen($file->getTempName(), 'r');
            while (($line = fgetcsv($fp)) !== false) {
                $line[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($line[0] ?? ''));
                if (! empty(array_filter($line, fn($v) => trim((string) $v) !== ''))) {
                    $rawRows[] = $line;
                }
            }
            fclose($fp);
        }

        if (count($rawRows) < 2) {
            return redirect()->back()->with('error', 'File import kosong atau tidak memiliki baris data.');
        }

        $catMap = [];
        foreach ((new CategoryModel())->findAll() as $c) {
            $catMap[strtolower($c['slug'])] = (int) $c['id'];
            $catMap[strtolower($c['name'])] = (int) $c['id'];
        }
        $defaultCatId = reset($catMap) ?: 1;

        $brandMap = [];
        foreach ((new BrandModel())->findAll() as $b) {
            $brandMap[strtolower($b['slug'])] = (int) $b['id'];
            $brandMap[strtolower($b['name'])] = (int) $b['id'];
        }
        $defaultBrandId = reset($brandMap) ?: 1;

        $db = \Config\Database::connect();
        $db->transBegin();

        $imported = 0;
        $updated  = 0;
        $skipped  = 0;
        $productModel = new ProductModel();
        $stockModel   = new StockMovementModel();

        try {
            // Skip header row
            for ($i = 1, $total = count($rawRows); $i < $total; $i++) {
                $r           = $rawRows[$i];
                $sku         = strtoupper(trim((string) ($r[0] ?? '')));
                $barcode     = trim((string) ($r[1] ?? '')) ?: null;
                $name        = trim((string) ($r[2] ?? ''));
                $catKey      = strtolower(trim((string) ($r[3] ?? '')));
                $brandKey    = strtolower(trim((string) ($r[4] ?? '')));
                $normalPrice = (float) ($r[5] ?? 0);
                $discPrice   = isset($r[6]) && trim((string) $r[6]) !== '' && (float) $r[6] > 0 ? (float) $r[6] : null;
                $stock       = max(0, (int) ($r[7] ?? 0));
                $weight      = max(10, (int) ($r[8] ?? 150));
                $skinType    = trim((string) ($r[9] ?? 'Semua Jenis Kulit')) ?: 'Semua Jenis Kulit';
                $bpom        = trim((string) ($r[10] ?? '')) ?: null;
                $shortDesc   = trim((string) ($r[11] ?? ''));

                if ($sku === '' || strlen($name) < 3 || $normalPrice <= 0) {
                    $skipped++;
                    continue;
                }

                $catId   = $catMap[$catKey] ?? $defaultCatId;
                $brandId = $brandMap[$brandKey] ?? $defaultBrandId;

                $existing = $productModel->withDeleted()->where('sku', $sku)->first();
                if ($existing) {
                    $oldStock = (int) $existing['stock'];
                    $productModel->update($existing['id'], [
                        'barcode'           => $barcode ?: $existing['barcode'],
                        'name'              => $name,
                        'category_id'       => $catId,
                        'brand_id'          => $brandId,
                        'normal_price'      => $normalPrice,
                        'discount_price'    => $discPrice,
                        'stock'             => $stock,
                        'weight_gram'       => $weight,
                        'skin_type'         => $skinType,
                        'bpom_number'       => $bpom ?: $existing['bpom_number'],
                        'deleted_at'        => null,
                        'status'            => $stock > 0 ? 'active' : 'out_of_stock',
                    ]);
                    if ($stock !== $oldStock) {
                        $stockModel->insert([
                            'product_id'     => (int) $existing['id'],
                            'movement_type'  => 'adjustment',
                            'quantity'       => abs($stock - $oldStock),
                            'stock_before'   => $oldStock,
                            'stock_after'    => $stock,
                            'reference_type' => 'import',
                            'reason'         => 'Import Excel/CSV produk',
                            'created_by'     => current_user()['id'] ?? null,
                            'created_at'     => date('Y-m-d H:i:s'),
                        ]);
                    }
                    $updated++;
                } else {
                    $pid = (int) $productModel->insert([
                        'category_id'       => $catId,
                        'brand_id'          => $brandId,
                        'sku'               => $sku,
                        'barcode'           => $barcode,
                        'name'              => $name,
                        'slug'              => $this->generateUniqueSlug($name),
                        'short_description' => $shortDesc ?: $name,
                        'description'       => $shortDesc ?: ('Produk kosmetik original ' . $name),
                        'normal_price'      => $normalPrice,
                        'discount_price'    => $discPrice,
                        'stock'             => $stock,
                        'low_stock_alert'   => 10,
                        'weight_gram'       => $weight,
                        'skin_type'         => $skinType,
                        'bpom_number'       => $bpom,
                        'is_new'            => 1,
                        'status'            => $stock > 0 ? 'active' : 'out_of_stock',
                    ]);
                    if ($stock > 0) {
                        $stockModel->insert([
                            'product_id'     => $pid,
                            'movement_type'  => 'in',
                            'quantity'       => $stock,
                            'stock_before'   => 0,
                            'stock_after'    => $stock,
                            'reference_type' => 'import',
                            'reason'         => 'Stok awal dari Import Excel/CSV',
                            'created_by'     => current_user()['id'] ?? null,
                            'created_at'     => date('Y-m-d H:i:s'),
                        ]);
                    }
                    $imported++;
                }
            }

            $db->transCommit();
            ActivityLogModel::record('admin_products_imported', "Import produk selesai: {$imported} baru, {$updated} diperbarui, {$skipped} dilewati", 'product', null);

            return redirect()->to(site_url('admin/products'))
                ->with('success', "Import selesai: {$imported} produk baru ditambahkan, {$updated} diperbarui, {$skipped} baris dilewati.");
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Gagal memproses import: ' . $e->getMessage());
        }
    }

    public function deleteImage(int $imageId)
    {
        $imgModel = new ProductImageModel();
        $img      = $imgModel->find($imageId);
        if (! $img) {
            return redirect()->back()->with('error', 'Foto produk tidak ditemukan.');
        }

        $productId = (int) $img['product_id'];
        $imgModel->delete($imageId);

        if ((int) $img['is_primary'] === 1) {
            $next = $imgModel->where('product_id', $productId)->orderBy('id', 'ASC')->first();
            if ($next) {
                $imgModel->update($next['id'], ['is_primary' => 1]);
            }
        }

        return redirect()->to(site_url('admin/products/' . $productId . '/edit'))->with('success', 'Foto produk dihapus.');
    }

    public function setPrimaryImage(int $imageId)
    {
        $imgModel = new ProductImageModel();
        $img      = $imgModel->find($imageId);
        if (! $img) {
            return redirect()->back()->with('error', 'Foto produk tidak ditemukan.');
        }
        $imgModel->where('product_id', $img['product_id'])->set(['is_primary' => 0])->update();
        $imgModel->update($imageId, ['is_primary' => 1]);

        return redirect()->to(site_url('admin/products/' . $img['product_id'] . '/edit'))->with('success', 'Foto utama produk diperbarui.');
    }

    // =====================================================================
    // MENU 5: VARIAN PRODUK (Dedicated Cross-Product Variant Manager)
    // =====================================================================
    public function variants(): string
    {
        $productId    = trim((string) $this->request->getGet('product_id'));
        $q            = trim((string) $this->request->getGet('q'));
        $variantModel = new ProductVariantModel();

        $builder = $variantModel->select('product_variants.*, products.name as product_name, products.sku as product_sku')
            ->join('products', 'products.id = product_variants.product_id')
            ->where('products.deleted_at IS NULL', null, false)
            ->where('product_variants.is_active', 1);

        if ($productId !== '' && is_numeric($productId)) {
            $builder->where('product_variants.product_id', (int) $productId);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('product_variants.variant_name', $q)
                ->orLike('product_variants.sku', $q)
                ->orLike('products.name', $q)
                ->groupEnd();
        }

        $variants = $builder->orderBy('product_variants.product_id', 'ASC')->paginate(20);

        return $this->renderAdmin('admin/products/variants', [
            'pageTitle'  => 'Manajemen Varian Produk',
            'activeMenu' => 'variants',
            'variants'   => $variants,
            'pager'      => $variantModel->pager,
            'products'   => (new ProductModel())->orderBy('name', 'ASC')->findAll(),
            'filters'    => ['product_id' => $productId, 'q' => $q],
        ]);
    }

    public function saveVariant()
    {
        $rules = [
            'product_id'   => 'required|integer',
            'variant_type' => 'required|max_length[50]',
            'variant_name' => 'required|max_length[100]',
            'stock'        => 'required|integer|greater_than_equal_to[0]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $variantModel = new ProductVariantModel();
        $id           = (int) $this->request->getPost('id');
        $productId    = (int) $this->request->getPost('product_id');
        $sku          = strtoupper(trim((string) $this->request->getPost('sku'))) ?: ('VAR-' . $productId . '-' . random_int(100, 999));
        $priceRaw     = trim((string) $this->request->getPost('price'));
        $discRaw      = trim((string) $this->request->getPost('discount_price'));

        $data = [
            'product_id'     => $productId,
            'variant_type'   => trim((string) $this->request->getPost('variant_type')),
            'variant_name'   => trim((string) $this->request->getPost('variant_name')),
            'sku'            => $sku,
            'price'          => $priceRaw !== '' ? (float) $priceRaw : null,
            'discount_price' => ($discRaw !== '' && (float) $discRaw > 0) ? (float) $discRaw : null,
            'stock'          => max(0, (int) $this->request->getPost('stock')),
            'color_hex'      => trim((string) $this->request->getPost('color_hex')) ?: null,
            'is_active'      => 1,
        ];

        if ($id > 0) {
            $variantModel->update($id, $data);
            ActivityLogModel::record('admin_variant_updated', "Varian {$data['variant_name']} diperbarui", 'product_variant', $id);
            return redirect()->to(site_url('admin/variants'))->with('success', 'Varian produk diperbarui.');
        }

        $newId = (int) $variantModel->insert($data);
        ActivityLogModel::record('admin_variant_created', "Varian {$data['variant_name']} ditambahkan", 'product_variant', $newId);
        return redirect()->to(site_url('admin/variants'))->with('success', 'Varian produk baru berhasil ditambahkan.');
    }

    public function deleteVariant(int $id)
    {
        (new ProductVariantModel())->update($id, ['is_active' => 0]);
        ActivityLogModel::record('admin_variant_deleted', "Varian #{$id} dinonaktifkan", 'product_variant', $id);
        return redirect()->to(site_url('admin/variants'))->with('success', 'Varian berhasil dihapus.');
    }

    // =====================================================================
    // MENUS 6, 7, 8: INVENTORI, STOK MASUK & STOK KELUAR
    // =====================================================================
    public function stocks(): string
    {
        $productModel = new ProductModel();
        $filter       = trim((string) $this->request->getGet('filter'));
        $q            = trim((string) $this->request->getGet('q'));

        $db = \Config\Database::connect();
        $invSummary = $db->query("
            SELECT
                COALESCE(SUM(stock), 0) AS total_units,
                COALESCE(SUM(CASE WHEN stock > low_stock_alert THEN 1 ELSE 0 END), 0) AS available_products,
                COALESCE(SUM(CASE WHEN stock > 0 AND stock <= low_stock_alert THEN 1 ELSE 0 END), 0) AS low_stock_products,
                COALESCE(SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END), 0) AS out_of_stock_products
            FROM products
            WHERE deleted_at IS NULL
        ")->getRowArray();

        $builder = $productModel->baseCatalogBuilder();
        if ($filter === 'low') {
            $builder->where('products.stock >', 0)->where('products.stock <= products.low_stock_alert', null, false);
        } elseif ($filter === 'out') {
            $builder->where('products.stock <=', 0);
        } elseif ($filter === 'available') {
            $builder->where('products.stock > products.low_stock_alert', null, false);
        }
        if ($q !== '') {
            $builder->groupStart()->like('products.name', $q)->orLike('products.sku', $q)->groupEnd();
        }

        $products  = $builder->orderBy('products.stock', 'ASC')->findAll();
        $movResult = (new StockMovementModel())->getFilteredMovements([], 12);

        return $this->renderAdmin('admin/products/stocks', [
            'pageTitle'  => 'Stok dan Inventori',
            'activeMenu' => 'stocks',
            'invSummary' => $invSummary,
            'products'   => $products,
            'movements'  => $movResult['movements'],
            'filter'     => $filter,
            'q'          => $q,
        ]);
    }

    public function stocksIn(): string
    {
        $movModel = new StockMovementModel();
        $result   = $movModel->getFilteredMovements([
            'type'      => 'in',
            'q'         => trim((string) $this->request->getGet('q')),
            'date_from' => trim((string) $this->request->getGet('date_from')),
            'date_to'   => trim((string) $this->request->getGet('date_to')),
        ], 15);

        return $this->renderAdmin('admin/products/stocks_movement', [
            'pageTitle'    => 'Riwayat & Pencatatan Stok Masuk',
            'activeMenu'   => 'stocks_in',
            'movementType' => 'in',
            'movements'    => $result['movements'],
            'pager'        => $result['pager'],
            'products'     => (new ProductModel())->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function stocksOut(): string
    {
        $movModel = new StockMovementModel();
        $result   = $movModel->getFilteredMovements([
            'type'      => 'out',
            'q'         => trim((string) $this->request->getGet('q')),
            'date_from' => trim((string) $this->request->getGet('date_from')),
            'date_to'   => trim((string) $this->request->getGet('date_to')),
        ], 15);

        return $this->renderAdmin('admin/products/stocks_movement', [
            'pageTitle'    => 'Riwayat & Pencatatan Stok Keluar',
            'activeMenu'   => 'stocks_out',
            'movementType' => 'out',
            'movements'    => $result['movements'],
            'pager'        => $result['pager'],
            'products'     => (new ProductModel())->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function recordStockMovement()
    {
        $rules = [
            'product_id'    => 'required|integer',
            'movement_type' => 'required|in_list[in,out,adjustment]',
            'quantity'      => 'required|integer|greater_than_equal_to[0]',
            'reason'        => 'required|min_length[3]|max_length[190]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $productId = (int) $this->request->getPost('product_id');
        $type      = (string) $this->request->getPost('movement_type');
        $qty       = (int) $this->request->getPost('quantity');
        $reason    = trim((string) $this->request->getPost('reason'));
        $notes     = trim((string) $this->request->getPost('notes')) ?: null;

        if ($type !== 'adjustment' && $qty <= 0) {
            return redirect()->back()->with('error', 'Jumlah stok masuk/keluar harus lebih dari 0.');
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $product = $db->query('SELECT * FROM products WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$productId])->getRowArray();
            if (! $product) {
                throw new \RuntimeException('Produk tidak ditemukan.');
            }

            $before = (int) $product['stock'];
            if ($type === 'in') {
                $after     = $before + $qty;
                $changeQty = $qty;
            } elseif ($type === 'out') {
                if ($qty > $before) {
                    throw new \RuntimeException("Stok keluar ({$qty}) melebihi stok tersedia saat ini ({$before} pcs).");
                }
                $after     = $before - $qty;
                $changeQty = $qty;
            } else {
                // adjustment sets exact physical count
                $after     = max(0, $qty);
                $changeQty = abs($after - $before);
            }

            $newStatus = $product['status'];
            if ($after === 0 && $newStatus === 'active') {
                $newStatus = 'out_of_stock';
            } elseif ($after > 0 && $newStatus === 'out_of_stock') {
                $newStatus = 'active';
            }

            (new ProductModel())->update($productId, [
                'stock'  => $after,
                'status' => $newStatus,
            ]);

            (new StockMovementModel())->insert([
                'product_id'     => $productId,
                'movement_type'  => $type,
                'quantity'       => $changeQty,
                'stock_before'   => $before,
                'stock_after'    => $after,
                'reference_type' => 'manual',
                'reason'         => $reason,
                'notes'          => $notes,
                'created_by'     => current_user()['id'] ?? null,
                'created_at'     => date('Y-m-d H:i:s'),
            ]);

            $db->transCommit();
            ActivityLogModel::record('admin_stock_' . $type, "Pergerakan stok ({$type}) {$product['name']}: {$before} -> {$after} ({$reason})", 'product', $productId);

            return redirect()->back()->with('success', "Stok \"{$product['name']}\" berhasil diperbarui ({$before} → {$after} pcs).");
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function updateStock(int $id)
    {
        $stock        = max(0, (int) $this->request->getPost('stock'));
        $lowAlert     = max(1, (int) ($this->request->getPost('low_stock_alert') ?: 10));
        $reason       = trim((string) ($this->request->getPost('reason') ?: 'Penyesuaian stok cepat melalui halaman inventori'));
        $productModel = new ProductModel();
        $product      = $productModel->find($id);

        if (! $product) {
            return redirect()->back()->with('error', 'Produk tidak ditemukan.');
        }

        $before    = (int) $product['stock'];
        $newStatus = $product['status'];
        if ($stock === 0 && $newStatus === 'active') {
            $newStatus = 'out_of_stock';
        } elseif ($stock > 0 && $newStatus === 'out_of_stock') {
            $newStatus = 'active';
        }

        $productModel->update($id, [
            'stock'           => $stock,
            'low_stock_alert' => $lowAlert,
            'status'          => $newStatus,
        ]);

        if ($stock !== $before) {
            (new StockMovementModel())->insert([
                'product_id'     => $id,
                'movement_type'  => 'adjustment',
                'quantity'       => abs($stock - $before),
                'stock_before'   => $before,
                'stock_after'    => $stock,
                'reference_type' => 'manual',
                'reason'         => $reason,
                'created_by'     => current_user()['id'] ?? null,
                'created_at'     => date('Y-m-d H:i:s'),
            ]);
        }

        ActivityLogModel::record('admin_stock_updated', "Update stok {$product['name']}: {$before} -> {$stock} ({$reason})", 'product', $id);

        return redirect()->back()->with('success', "Stok \"{$product['name']}\" diperbarui menjadi {$stock} pcs.");
    }

    protected function handleMultipleImages(int $productId, string $altText, bool $makeFirstPrimary): void
    {
        $files = $this->request->getFileMultiple('images');
        if (empty($files)) {
            return;
        }

        $imgModel = new ProductImageModel();
        $idx      = 0;
        foreach ($files as $file) {
            if (! $file->isValid() || $file->hasMoved()) {
                continue;
            }
            $up = UploadService::uploadImage($file, 'products', 4096);
            if ($up['status']) {
                $imgModel->insert([
                    'product_id' => $productId,
                    'image_path' => $up['path'],
                    'alt_text'   => $altText,
                    'is_primary' => ($makeFirstPrimary && $idx === 0) ? 1 : 0,
                    'sort_order' => $idx + 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                $idx++;
            }
        }
    }

    protected function syncVariants(int $productId): void
    {
        $variantNames = $this->request->getPost('variant_name');
        if (! is_array($variantNames)) {
            return;
        }

        $variantIds       = (array) $this->request->getPost('variant_id');
        $variantTypes     = (array) $this->request->getPost('variant_type');
        $variantSkus      = (array) $this->request->getPost('variant_sku');
        $variantPrices    = (array) $this->request->getPost('variant_price');
        $variantDiscounts = (array) $this->request->getPost('variant_discount');
        $variantStocks    = (array) $this->request->getPost('variant_stock');
        $variantColors    = (array) $this->request->getPost('variant_color');

        $variantModel = new ProductVariantModel();
        $keepIds      = [];

        foreach ($variantNames as $i => $vName) {
            $vName = trim((string) $vName);
            if ($vName === '') {
                continue;
            }
            $vid   = (int) ($variantIds[$i] ?? 0);
            $vSku  = strtoupper(trim((string) ($variantSkus[$i] ?? ''))) ?: ('VAR-' . $productId . '-' . ($i + 1) . '-' . random_int(10, 99));
            $price = isset($variantPrices[$i]) && $variantPrices[$i] !== '' ? (float) $variantPrices[$i] : null;
            $disc  = isset($variantDiscounts[$i]) && $variantDiscounts[$i] !== '' && (float) $variantDiscounts[$i] > 0 ? (float) $variantDiscounts[$i] : null;
            $data  = [
                'product_id'     => $productId,
                'variant_type'   => trim((string) ($variantTypes[$i] ?? 'Varian')) ?: 'Varian',
                'variant_name'   => $vName,
                'sku'            => $vSku,
                'price'          => $price,
                'discount_price' => $disc,
                'stock'          => max(0, (int) ($variantStocks[$i] ?? 0)),
                'color_hex'      => trim((string) ($variantColors[$i] ?? '')) ?: null,
                'is_active'      => 1,
            ];

            if ($vid > 0) {
                $variantModel->update($vid, $data);
                $keepIds[] = $vid;
            } else {
                $newId     = (int) $variantModel->insert($data);
                $keepIds[] = $newId;
            }
        }

        $existing = $variantModel->where('product_id', $productId)->findAll();
        foreach ($existing as $ex) {
            if (! in_array((int) $ex['id'], $keepIds, true)) {
                $variantModel->update($ex['id'], ['is_active' => 0]);
            }
        }
    }

    protected function generateUniqueSlug(string $name): string
    {
        $base = url_title(strtolower($name), '-', true);
        if ($base === '') {
            $base = 'produk-' . time();
        }
        $slug  = $base;
        $count = 1;
        $model = new ProductModel();
        while ($model->withDeleted()->where('slug', $slug)->countAllResults() > 0) {
            $slug = $base . '-' . $count++;
        }
        return $slug;
    }
}
