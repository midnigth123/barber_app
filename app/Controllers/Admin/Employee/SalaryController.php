<?php
namespace App\Controllers\Admin\Employee;

use App\Controllers\BaseController;

class SalaryController extends BaseController
{
    public function index()
    {
        $data = ['title' => 'Gaji Pegawai'];
        return view('admin/employee/salary', $data);
    }
}