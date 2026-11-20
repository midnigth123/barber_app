<?php
namespace App\Controllers\Admin\Employee;

use App\Controllers\BaseController;

class AttendanceController extends BaseController
{
    public function index()
    {
        $data = ['title' => 'Absensi Pegawai'];
        return view('admin/employee/attendance', $data);
    }
}