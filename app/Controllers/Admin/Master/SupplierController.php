<?php

namespace App\Controllers\Admin\Master;

use App\Controllers\BaseController;
use App\Models\SupplierModel;

class SupplierController extends BaseController
{
    public function index()
    {
        $db        = \Config\Database::connect();
        $suppliers = $db->table('suppliers s')
            ->select("s.*, COUNT(pp.id) as purchase_count, COALESCE(SUM(CASE WHEN pp.status = 'confirmed' THEN pp.qty_received * pp.purchase_price ELSE 0 END), 0) as total_purchased", false)
            ->join('product_purchases pp', 'pp.supplier_id = s.id', 'left')
            ->groupBy('s.id')
            ->orderBy('s.is_active', 'DESC')
            ->orderBy('s.name', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/suppliers/index', [
            'title'     => 'Master Supplier / Pemasok',
            'suppliers' => $suppliers,
        ]);
    }

    public function store()
    {
        if (! $this->validate([
            'name'  => 'required|min_length[2]|max_length[120]',
            'phone' => 'permit_empty|max_length[30]',
            'email' => 'permit_empty|valid_email|max_length[100]',
        ])) {
            return redirect()->to('/admin/suppliers')->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $model = new SupplierModel();
        $code  = 'SUP-' . date('ym') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $name  = trim((string) $this->request->getPost('name'));

        $model->insert([
            'supplier_code'  => $code,
            'name'           => $name,
            'contact_person' => trim((string) ($this->request->getPost('contact_person') ?? '')) ?: null,
            'phone'          => trim((string) ($this->request->getPost('phone') ?? '')) ?: null,
            'email'          => trim((string) ($this->request->getPost('email') ?? '')) ?: null,
            'address'        => trim((string) ($this->request->getPost('address') ?? '')) ?: null,
            'notes'          => trim((string) ($this->request->getPost('notes') ?? '')) ?: null,
            'is_active'      => 1,
        ]);

        $this->recordLog('Menambahkan supplier baru: ' . $name . ' (' . $code . ')');

        return redirect()->to('/admin/suppliers')->with('success', 'Supplier ' . $name . ' berhasil ditambahkan!');
    }

    public function update($id)
    {
        $id       = (int) $id;
        $model    = new SupplierModel();
        $existing = $model->find($id);

        if (! $existing) {
            return redirect()->to('/admin/suppliers')->with('error', 'Supplier tidak ditemukan.');
        }

        if (! $this->validate([
            'name'  => 'required|min_length[2]|max_length[120]',
            'phone' => 'permit_empty|max_length[30]',
            'email' => 'permit_empty|valid_email|max_length[100]',
        ])) {
            return redirect()->to('/admin/suppliers')->with('error', implode(' ', $this->validator->getErrors()));
        }

        $name = trim((string) $this->request->getPost('name'));
        $model->update($id, [
            'name'           => $name,
            'contact_person' => trim((string) ($this->request->getPost('contact_person') ?? '')) ?: null,
            'phone'          => trim((string) ($this->request->getPost('phone') ?? '')) ?: null,
            'email'          => trim((string) ($this->request->getPost('email') ?? '')) ?: null,
            'address'        => trim((string) ($this->request->getPost('address') ?? '')) ?: null,
            'notes'          => trim((string) ($this->request->getPost('notes') ?? '')) ?: null,
        ]);

        $this->recordLog('Memperbarui supplier: ' . $name);

        return redirect()->to('/admin/suppliers')->with('success', 'Data supplier ' . $name . ' berhasil diperbarui!');
    }

    public function delete($id)
    {
        $id       = (int) $id;
        $model    = new SupplierModel();
        $existing = $model->find($id);

        if (! $existing) {
            return redirect()->to('/admin/suppliers')->with('error', 'Supplier tidak ditemukan.');
        }

        $newStatus = ((int) $existing['is_active'] === 1) ? 0 : 1;
        $model->update($id, ['is_active' => $newStatus]);

        $label = $newStatus === 1 ? 'Mengaktifkan kembali' : 'Menonaktifkan';
        $this->recordLog($label . ' supplier: ' . $existing['name']);

        return redirect()->to('/admin/suppliers')->with('success', $label . ' supplier "' . $existing['name'] . '" berhasil!');
    }
}
