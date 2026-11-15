<?php
namespace App\Controllers\Admin\Employee;

use App\Controllers\BaseController;
use App\Models\EmployeeModel;

class MasterController extends BaseController
{
    protected $employeeModel;

    public function __construct()
    {
        $this->employeeModel = new EmployeeModel();
    }

    public function index()
    {
        $data = [
            'title'     => 'Master Pegawai',
            'employees' => $this->employeeModel->findAll() // Mengambil data asli dari database
        ];
        return view('admin/employee/index', $data);
    }

    public function store()
    {
        $this->employeeModel->save([
            'name'     => $this->request->getPost('name'),
            'position' => $this->request->getPost('position'),
            'phone'    => $this->request->getPost('phone'),
            'status'   => $this->request->getPost('status'),
        ]);

        return redirect()->to(base_url('admin/employees'))->with('success', 'Pegawai baru berhasil ditambahkan!');
    }

    public function update($id)
    {
        $this->employeeModel->update($id, [
            'name'     => $this->request->getPost('name'),
            'position' => $this->request->getPost('position'),
            'phone'    => $this->request->getPost('phone'),
            'status'   => $this->request->getPost('status'),
        ]);

        return redirect()->to(base_url('admin/employees'))->with('success', 'Data pegawai berhasil diperbarui!');
    }

    public function delete($id)
    {
        $this->employeeModel->delete($id);

        return redirect()->to(base_url('admin/employees'))->with('success', 'Pegawai berhasil dihapus dari sistem!');
    }
}