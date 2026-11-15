<?php
namespace App\Controllers\Admin\Employee;

use App\Controllers\BaseController;

class OvertimeController extends BaseController
{
    public function index()
    {
        $data = ['title' => 'Lembur & Insentif Pegawai'];
        return view('admin/employee/overtime', $data);
    }
}