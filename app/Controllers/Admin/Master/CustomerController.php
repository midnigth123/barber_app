<?php

namespace App\Controllers\Admin\Master;

use App\Controllers\BaseController;
use App\Models\CustomerModel;

class CustomerController extends BaseController
{
    public function index()
    {
        $model   = new CustomerModel();
        $keyword = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $model;
        if ($keyword !== '') {
            $builder = $builder->groupStart()
                ->like('name', $keyword)
                ->orLike('phone', $keyword)
                ->orLike('customer_code', $keyword)
                ->orLike('haircut_preference', $keyword)
                ->groupEnd();
        }

        $customers = $builder->orderBy('is_active', 'DESC')->orderBy('total_visits', 'DESC')->orderBy('name', 'ASC')->findAll();

        return view('admin/customers/index', [
            'title'     => 'Pelanggan / Member & Poin Loyalitas',
            'customers' => $customers,
            'keyword'   => $keyword,
        ]);
    }

    public function store()
    {
        $rules = [
            'name'  => 'required|min_length[2]|max_length[120]',
            'phone' => 'permit_empty|max_length[30]',
            'email' => 'permit_empty|valid_email|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/customers')->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $model = new CustomerModel();
        $code  = 'MBR-' . date('ym') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $name  = trim((string) $this->request->getPost('name'));

        // Only Admin may set non-zero initial points to prevent arbitrary point minting
        $initialPoints = strtolower((string) session()->get('role')) === 'admin'
            ? max(0, (int) ($this->request->getPost('points') ?? 0))
            : 0;

        $model->insert([
            'customer_code'      => $code,
            'name'               => $name,
            'phone'              => trim((string) ($this->request->getPost('phone') ?? '')) ?: null,
            'email'              => trim((string) ($this->request->getPost('email') ?? '')) ?: null,
            'haircut_preference' => trim((string) ($this->request->getPost('haircut_preference') ?? '')) ?: null,
            'points'             => $initialPoints,
            'total_visits'       => 0,
            'total_spent'        => 0.00,
            'is_active'          => 1,
        ]);

        $this->recordLog('Menambahkan member pelanggan baru: ' . $name . ' (' . $code . ', poin awal: ' . $initialPoints . ')');

        return redirect()->to('/admin/customers')->with('success', 'Member ' . $name . ' (' . $code . ') berhasil ditambahkan!');
    }

    public function update($id)
    {
        $id       = (int) $id;
        $model    = new CustomerModel();
        $existing = $model->find($id);

        if (! $existing) {
            return redirect()->to('/admin/customers')->with('error', 'Data pelanggan tidak ditemukan.');
        }

        if (! $this->validate([
            'name'  => 'required|min_length[2]|max_length[120]',
            'phone' => 'permit_empty|max_length[30]',
            'email' => 'permit_empty|valid_email|max_length[100]',
        ])) {
            return redirect()->to('/admin/customers')->with('error', implode(' ', $this->validator->getErrors()));
        }

        $name = trim((string) $this->request->getPost('name'));
        $model->update($id, [
            'name'               => $name,
            'phone'              => trim((string) ($this->request->getPost('phone') ?? '')) ?: null,
            'email'              => trim((string) ($this->request->getPost('email') ?? '')) ?: null,
            'haircut_preference' => trim((string) ($this->request->getPost('haircut_preference') ?? '')) ?: null,
        ]);

        $this->recordLog('Memperbarui data member: ' . $name);

        return redirect()->to('/admin/customers')->with('success', 'Data pelanggan ' . $name . ' berhasil diperbarui!');
    }

    public function redeem($id)
    {
        $id     = (int) $id;
        $points = (int) $this->request->getPost('points_to_redeem');
        $reward = mb_substr(trim((string) ($this->request->getPost('reward_note') ?: 'Tukar Poin Loyalitas')), 0, 150);

        if ($points <= 0) {
            return redirect()->to('/admin/customers')->with('error', 'Jumlah poin yang ditukar harus lebih dari 0.');
        }

        // Atomic locked point deduction to prevent concurrent double-spend & inactive member redemption
        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            $customer = $db->query('SELECT id, name, points, is_active FROM customers WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if (! $customer) {
                $db->transRollback();
                return redirect()->to('/admin/customers')->with('error', 'Pelanggan tidak ditemukan.');
            }
            if ((int) $customer['is_active'] !== 1) {
                $db->transRollback();
                return redirect()->to('/admin/customers')->with('error', 'Member nonaktif tidak dapat menukarkan poin.');
            }
            if ($points > (int) $customer['points']) {
                $db->transRollback();
                return redirect()->to('/admin/customers')->with('error', 'Jumlah poin tidak valid atau melebihi saldo poin pelanggan (' . (int) $customer['points'] . ').');
            }

            $db->query(
                'UPDATE customers SET points = points - ?, updated_at = ? WHERE id = ? AND points >= ?',
                [$points, date('Y-m-d H:i:s'), $id, $points]
            );
            if ($db->affectedRows() !== 1 || $db->transStatus() === false) {
                $db->transRollback();
                return redirect()->to('/admin/customers')->with('error', 'Gagal menukarkan poin. Silakan coba lagi.');
            }

            $db->transCommit();
            $this->recordLog('Tukar ' . $points . ' poin member ' . $customer['name'] . ' (' . $reward . ')');

            return redirect()->to('/admin/customers')->with('success', $points . ' poin milik ' . $customer['name'] . ' berhasil ditukarkan (' . $reward . ')!');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Customer redeem error: ' . $e->getMessage());
            return redirect()->to('/admin/customers')->with('error', 'Terjadi kesalahan saat menukarkan poin.');
        }
    }

    public function delete($id)
    {
        $id       = (int) $id;
        $model    = new CustomerModel();
        $existing = $model->find($id);

        if (! $existing) {
            return redirect()->to('/admin/customers')->with('error', 'Pelanggan tidak ditemukan.');
        }

        $newStatus = ((int) $existing['is_active'] === 1) ? 0 : 1;
        $model->update($id, ['is_active' => $newStatus]);

        $label = $newStatus === 1 ? 'Mengaktifkan kembali' : 'Menonaktifkan';
        $this->recordLog($label . ' member: ' . $existing['name']);

        return redirect()->to('/admin/customers')->with('success', $label . ' member "' . $existing['name'] . '" berhasil!');
    }
}
