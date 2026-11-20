<?php

namespace App\Controllers\Admin\HR;

use App\Controllers\BaseController;
use App\Models\EmployeeModel;
use App\Models\EmployeeOvertimeModel;

class OvertimeController extends BaseController
{
    private function isHrAdmin(): bool
    {
        $role  = strtolower((string) session()->get('role'));
        $perms = session()->get('permissions');
        return $role === 'admin' || (is_array($perms) && (in_array('overtime', $perms, true) || in_array('employees', $perms, true)));
    }

    public function index()
    {
        $db         = \Config\Database::connect();
        $empModel   = new EmployeeModel();
        $isHrAdmin  = $this->isHrAdmin();
        $currentUid = (int) session()->get('id');
        $myEmployee = $empModel->where('user_id', $currentUid)->where('is_active', 1)->first();

        $builder = $db->table('employee_overtimes eo')
            ->select('eo.*, e.name as employee_name, e.employee_code, e.position, u.name as approver_name')
            ->join('employees e', 'e.id = eo.employee_id', 'inner')
            ->join('users u', 'u.id = eo.approved_by', 'left');

        if (! $isHrAdmin) {
            $builder->where('eo.employee_id', $myEmployee ? (int) $myEmployee['id'] : 0);
        }

        $overtimes = $builder->orderBy('eo.overtime_date', 'DESC')->orderBy('eo.id', 'DESC')->get()->getResultArray();
        $employees = $isHrAdmin ? $empModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll() : ($myEmployee ? [$myEmployee] : []);

        return view('admin/employees/overtime', [
            'title'       => 'Manajemen Lembur (Overtime)',
            'overtimes'   => $overtimes,
            'employees'   => $employees,
            'is_hr_admin' => $isHrAdmin,
        ]);
    }

    public function store()
    {
        $rules = [
            'employee_id'   => 'required|is_natural_no_zero',
            'overtime_date' => 'required|valid_date[Y-m-d]',
            'hours'         => 'required|decimal|greater_than[0]|less_than_equal_to[24]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/employees/overtime')->with('error', implode(' ', $this->validator->getErrors()));
        }

        $empModel   = new EmployeeModel();
        $otModel    = new EmployeeOvertimeModel();
        $isHrAdmin  = $this->isHrAdmin();
        $currentUid = (int) session()->get('id');

        $employeeId = (int) $this->request->getPost('employee_id');
        $employee   = $empModel->find($employeeId);

        if (! $employee) {
            return redirect()->to('/admin/employees/overtime')->with('error', 'Data pegawai tidak ditemukan.');
        }

        if (! $isHrAdmin && (int) ($employee['user_id'] ?? 0) !== $currentUid) {
            return redirect()->to('/admin/employees/overtime')->with('error', 'Anda hanya dapat mengajukan lembur untuk diri sendiri.');
        }

        $hours = round((float) $this->request->getPost('hours'), 2);
        $rate  = (float) ($employee['overtime_rate_per_hour'] ?? 20000);
        $pay   = round($hours * $rate, 2);

        $otModel->insert([
            'employee_id'   => $employeeId,
            'overtime_date' => (string) $this->request->getPost('overtime_date'),
            'hours'         => $hours,
            'rate_per_hour' => $rate,
            'total_pay'     => $pay,
            'reason'        => trim((string) ($this->request->getPost('reason') ?? '')) ?: null,
            'status'        => $isHrAdmin ? 'approved' : 'pending',
            'approved_by'   => $isHrAdmin ? $currentUid : null,
        ]);

        $this->recordLog('Mencatat lembur ' . $employee['name'] . ' (' . $hours . ' jam, Rp ' . number_format($pay, 0, ',', '.') . ')');

        return redirect()->to('/admin/employees/overtime')->with('success', 'Data lembur berhasil dicatat!');
    }

    public function updateStatus($id)
    {
        if (! $this->isHrAdmin()) {
            return redirect()->to('/admin/employees/overtime')->with('error', 'Hanya Admin/HR yang dapat menyetujui lembur.');
        }

        $id       = (int) $id;
        $otModel  = new EmployeeOvertimeModel();
        $existing = $otModel->find($id);
        $status   = trim((string) $this->request->getPost('status'));

        if (! $existing || ! in_array($status, ['approved', 'rejected'], true)) {
            return redirect()->to('/admin/employees/overtime')->with('error', 'Data lembur atau status tidak valid.');
        }

        $otModel->update($id, [
            'status'      => $status,
            'approved_by' => session()->get('id'),
        ]);

        $this->recordLog('Mengubah status lembur #' . $id . ' menjadi ' . strtoupper($status));

        return redirect()->to('/admin/employees/overtime')->with('success', 'Status pengajuan lembur diperbarui menjadi ' . strtoupper($status) . '.');
    }

    public function delete($id)
    {
        if (! $this->isHrAdmin()) {
            return redirect()->to('/admin/employees/overtime')->with('error', 'Akses ditolak.');
        }

        $id      = (int) $id;
        $otModel = new EmployeeOvertimeModel();
        if ($otModel->find($id)) {
            $otModel->delete($id);
            $this->recordLog('Menghapus data lembur #' . $id);
        }

        return redirect()->to('/admin/employees/overtime')->with('success', 'Data lembur berhasil dihapus.');
    }
}
