<?php

namespace App\Controllers\Admin\Master;

use App\Controllers\BaseController;
use App\Models\ServiceModel;

class ServiceCommissionController extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $services = $db->table('services s')
            ->select('s.*, sc.category_name')
            ->join('service_categories sc', 'sc.id = s.category_id', 'left')
            ->where('s.is_active', 1)
            ->orderBy('s.service_name', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/services/commissions', [
            'title'    => 'Pengaturan Komisi Layanan',
            'services' => $services,
        ]);
    }

    public function update($id)
    {
        $id           = (int) $id;
        $serviceModel = new ServiceModel();
        $service      = $serviceModel->find($id);

        if (! $service) {
            return redirect()->to('/admin/services/commissions')->with('error', 'Layanan tidak ditemukan.');
        }

        if (! $this->validate([
            'commission_rate' => 'required|decimal|greater_than_equal_to[0]|less_than_equal_to[100]',
        ])) {
            return redirect()->to('/admin/services/commissions')->with('error', 'Persentase komisi harus bernilai antara 0% sampai 100%.');
        }

        $commissionRate = round((float) $this->request->getPost('commission_rate'), 2);
        $serviceModel->update($id, ['commission_rate' => $commissionRate]);

        $this->recordLog('Memperbarui komisi layanan "' . $service['service_name'] . '" menjadi ' . $commissionRate . '%');

        return redirect()->to('/admin/services/commissions')->with('success', 'Komisi layanan "' . $service['service_name'] . '" berhasil diperbarui menjadi ' . $commissionRate . '%!');
    }
}
