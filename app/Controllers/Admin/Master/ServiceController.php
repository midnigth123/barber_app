<?php

namespace App\Controllers\Admin\Master;

use App\Controllers\BaseController;
use App\Models\ServiceModel;

class ServiceController extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        $services = $db->table('services s')
            ->select('s.*, sc.category_name')
            ->join('service_categories sc', 'sc.id = s.category_id', 'left')
            ->orderBy('s.is_active', 'DESC')
            ->orderBy('s.service_name', 'ASC')
            ->get()
            ->getResultArray();

        $categories = $db->table('service_categories')
            ->orderBy('category_name', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/services/index', [
            'title'      => 'Kelola Layanan',
            'services'   => $services,
            'categories' => $categories,
        ]);
    }

    public function create()
    {
        $rules = [
            'service_name'    => 'required|min_length[2]|max_length[255]',
            'price'           => 'required|decimal|greater_than_equal_to[0]',
            'commission_rate' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[100]',
            'category_id'     => 'permit_empty|is_natural_no_zero',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/services')->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $serviceModel = new ServiceModel();
        $serviceName  = trim((string) $this->request->getPost('service_name'));
        $price        = $this->parseAmountInput($this->request->getPost('price'));
        $commission   = $this->request->getPost('commission_rate');
        $commission   = ($commission !== null && $commission !== '') ? round((float) $commission, 2) : 30.00;
        $categoryId   = $this->request->getPost('category_id');
        $categoryId   = ($categoryId !== null && $categoryId !== '') ? (int) $categoryId : null;

        $serviceModel->insert([
            'category_id'     => $categoryId,
            'service_name'    => $serviceName,
            'price'           => $price,
            'commission_rate' => $commission,
            'is_active'       => 1,
        ]);

        $this->recordLog('Menambahkan layanan baru: ' . $serviceName . ' (Rp ' . number_format($price, 0, ',', '.') . ', komisi ' . $commission . '%)');

        return redirect()->to('/admin/services')->with('success', 'Layanan berhasil ditambahkan!');
    }

    public function update($id)
    {
        $id           = (int) $id;
        $serviceModel = new ServiceModel();
        $existing     = $serviceModel->find($id);

        if (! $existing) {
            return redirect()->to('/admin/services')->with('error', 'Layanan tidak ditemukan.');
        }

        $rules = [
            'service_name'    => 'required|min_length[2]|max_length[255]',
            'price'           => 'required|decimal|greater_than_equal_to[0]',
            'commission_rate' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[100]',
            'category_id'     => 'permit_empty|is_natural_no_zero',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/services')->with('error', implode(' ', $this->validator->getErrors()));
        }

        $serviceName = trim((string) $this->request->getPost('service_name'));
        $price       = $this->parseAmountInput($this->request->getPost('price'));
        $commission  = $this->request->getPost('commission_rate');
        $commission  = ($commission !== null && $commission !== '') ? round((float) $commission, 2) : (float) ($existing['commission_rate'] ?? 30);
        $categoryId  = $this->request->getPost('category_id');
        $categoryId  = ($categoryId !== null && $categoryId !== '') ? (int) $categoryId : null;
        $isActive    = $this->request->getPost('is_active');
        $isActive    = ($isActive !== null && $isActive !== '') ? ((int) $isActive ? 1 : 0) : (int) $existing['is_active'];

        $serviceModel->update($id, [
            'category_id'     => $categoryId,
            'service_name'    => $serviceName,
            'price'           => $price,
            'commission_rate' => $commission,
            'is_active'       => $isActive,
        ]);

        $this->recordLog('Memperbarui layanan: ' . $serviceName . ' (Rp ' . number_format($price, 0, ',', '.') . ')');

        return redirect()->to('/admin/services')->with('success', 'Layanan berhasil diperbarui!');
    }

    public function delete($id)
    {
        $id           = (int) $id;
        $serviceModel = new ServiceModel();
        $service      = $serviceModel->find($id);

        if (! $service) {
            return redirect()->to('/admin/services')->with('error', 'Layanan tidak ditemukan.');
        }

        // Toggle active status (soft-deactivate) to protect historical transactions
        $newStatus = ((int) $service['is_active'] === 1) ? 0 : 1;
        $serviceModel->update($id, ['is_active' => $newStatus]);

        $action = $newStatus === 1 ? 'Mengaktifkan kembali' : 'Menonaktifkan';
        $this->recordLog($action . ' layanan: ' . $service['service_name']);

        return redirect()->to('/admin/services')->with('success', $action . ' layanan "' . $service['service_name'] . '" berhasil!');
    }
}
