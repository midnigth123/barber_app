<?php
namespace App\Controllers\Admin\Employee;

use App\Controllers\BaseController;

class ReportController extends BaseController
{
    public function lateness()
    {
        $data = ['title' => 'Laporan Keterlambatan Pegawai'];
        return view('admin/employee/lateness', $data);
    }

    public function salaryReport()
    {
        $data = ['title' => 'Laporan Gaji Pegawai'];
        return view('admin/employee/salary_report', $data);
    }
}