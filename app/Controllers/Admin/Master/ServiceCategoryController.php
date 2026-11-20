<?php

namespace App\Controllers\Admin\Master;

use App\Controllers\BaseController;

class ServiceCategoryController extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        $categories = $db->table('service_categories sc')
            ->select('sc.*, COUNT(s.id) as service_count')
            ->join('services s', 's.category_id = sc.id', 'left')
            ->groupBy('sc.id')
            ->orderBy('sc.category_name', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/services/categories', [
            'title'      => 'Kategori Layanan',
            'categories' => $categories,
        ]);
    }

    public function create()
    {
        if (! $this->validate(['category_name' => 'required|min_length[2]|max_length[100]'])) {
            return redirect()->to('/admin/services/categories')->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db           = \Config\Database::connect();
        $categoryName = trim((string) $this->request->getPost('category_name'));

        $db->table('service_categories')->insert([
            'category_name' => $categoryName,
            'description'   => trim((string) $this->request->getPost('description')) ?: null,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        $this->recordLog('Menambahkan kategori layanan: ' . $categoryName);

        return redirect()->to('/admin/services/categories')->with('success', 'Kategori layanan berhasil ditambahkan!');
    }

    public function update($id)
    {
        $id = (int) $id;
        $db = \Config\Database::connect();

        $existing = $db->table('service_categories')->where('id', $id)->get()->getRowArray();
        if (! $existing) {
            return redirect()->to('/admin/services/categories')->with('error', 'Kategori layanan tidak ditemukan.');
        }

        if (! $this->validate(['category_name' => 'required|min_length[2]|max_length[100]'])) {
            return redirect()->to('/admin/services/categories')->with('error', implode(' ', $this->validator->getErrors()));
        }

        $categoryName = trim((string) $this->request->getPost('category_name'));

        $db->table('service_categories')->where('id', $id)->update([
            'category_name' => $categoryName,
            'description'   => trim((string) $this->request->getPost('description')) ?: null,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        $this->recordLog('Memperbarui kategori layanan: ' . $categoryName);

        return redirect()->to('/admin/services/categories')->with('success', 'Kategori layanan berhasil diperbarui!');
    }

    public function delete($id)
    {
        $id = (int) $id;
        $db = \Config\Database::connect();

        $category = $db->table('service_categories')->where('id', $id)->get()->getRowArray();
        if (! $category) {
            return redirect()->to('/admin/services/categories')->with('error', 'Kategori layanan tidak ditemukan.');
        }

        // Unlink services safely instead of leaving broken IDs
        $db->table('services')->where('category_id', $id)->update(['category_id' => null]);
        $db->table('service_categories')->where('id', $id)->delete();

        $this->recordLog('Menghapus kategori layanan: ' . $category['category_name']);

        return redirect()->to('/admin/services/categories')->with('success', 'Kategori layanan berhasil dihapus!');
    }
}
