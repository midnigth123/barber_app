<?php

namespace App\Controllers\Admin\HR;

use App\Controllers\BaseController;
use App\Models\BarberCommissionPayoutModel;
use App\Models\EmployeeModel;
use App\Models\EmployeePayrollModel;

class PayrollController extends BaseController
{
    private function isHrAdmin(): bool
    {
        // Strictly require 'payroll' permission (admin always passes via hasPermission)
        return $this->hasPermission('payroll');
    }

    private function sanitizeMonth(?string $month): string
    {
        $month = trim((string) ($month ?? ''));
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $month)) {
            return $month;
        }
        return date('Y-m');
    }

    public function index()
    {
        $db         = \Config\Database::connect();
        $empModel   = new EmployeeModel();
        $isHrAdmin  = $this->isHrAdmin();
        $currentUid = (int) session()->get('id');
        $month      = $this->sanitizeMonth($this->request->getGet('month'));

        $myEmployee = $empModel->where('user_id', $currentUid)->first();

        $builder = $db->table('employee_payrolls ep')
            ->select('ep.*, e.name as employee_name, e.employee_code, e.position')
            ->join('employees e', 'e.id = ep.employee_id', 'inner')
            ->where('ep.period_month', $month);

        if (! $isHrAdmin) {
            $builder->where('ep.employee_id', $myEmployee ? (int) $myEmployee['id'] : 0);
        }

        $payrolls = $builder->orderBy('ep.id', 'DESC')->get()->getResultArray();

        $totalDraft = 0.0;
        $totalPaid  = 0.0;
        foreach ($payrolls as $p) {
            if ($p['status'] === 'paid') {
                $totalPaid += (float) $p['net_salary'];
            } else {
                $totalDraft += (float) $p['net_salary'];
            }
        }

        $employees = $isHrAdmin
            ? $empModel->select('id, name, position')->where('is_active', 1)->orderBy('name', 'ASC')->findAll()
            : [];

        return view('admin/employees/payroll', [
            'title'       => 'Penggajian & Slip Gaji (Payroll)',
            'payrolls'    => $payrolls,
            'employees'   => $employees,
            'month'       => $month,
            'total_draft' => $totalDraft,
            'total_paid'  => $totalPaid,
            'is_hr_admin' => $isHrAdmin,
        ]);
    }

    public function generate()
    {
        if (! $this->isHrAdmin()) {
            return redirect()->to('/admin/employees/payroll')->with('error', 'Hanya Admin/HR yang dapat membuat penggajian.');
        }

        $db           = \Config\Database::connect();
        $empModel     = new EmployeeModel();
        $payrollModel = new EmployeePayrollModel();

        $month      = $this->sanitizeMonth($this->request->getPost('period_month'));
        $employeeId = $this->request->getPost('employee_id') ? (int) $this->request->getPost('employee_id') : null;
        $bonusInput = max(0, $this->parseAmountInput($this->request->getPost('bonus_amount') ?? 0));
        $notes      = trim((string) ($this->request->getPost('notes') ?? ''));

        $periodStart = $month . '-01';
        $periodEnd   = date('Y-m-t', strtotime($periodStart));

        $empCols = 'id, user_id, employee_code, name, position, base_salary, allowance, late_penalty_per_day, absent_penalty_per_day, overtime_rate_per_hour, is_active';
        $targetEmployees = $employeeId
            ? array_filter([$empModel->select($empCols)->where('is_active', 1)->find($employeeId)])
            : $empModel->select($empCols)->where('is_active', 1)->findAll();

        if ($targetEmployees === []) {
            return redirect()->to('/admin/employees/payroll?month=' . urlencode($month))
                ->with('error', 'Belum ada data pegawai aktif untuk digenerate.');
        }

        $empIds  = array_map(static fn ($e) => (int) $e['id'], $targetEmployees);
        $userIds = array_values(array_filter(array_map(static fn ($e) => ! empty($e['user_id']) ? (int) $e['user_id'] : null, $targetEmployees)));

        // Pre-aggregate attendance, overtime, earned commissions, and already-paid payouts in bulk (eliminates 5N queries)
        $attMap = [];
        foreach (
            $db->table('employee_attendances')
                ->select("employee_id, SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END) as present_days, SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days, SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days", false)
                ->whereIn('employee_id', $empIds)
                ->where('attendance_date >=', $periodStart)
                ->where('attendance_date <=', $periodEnd)
                ->groupBy('employee_id')
                ->get()
                ->getResultArray() as $r
        ) {
            $attMap[(int) $r['employee_id']] = $r;
        }

        $otMap = [];
        foreach (
            $db->table('employee_overtimes')
                ->select('employee_id, COALESCE(SUM(total_pay), 0) as ot_total', false)
                ->whereIn('employee_id', $empIds)
                ->where('status', 'approved')
                ->where('overtime_date >=', $periodStart)
                ->where('overtime_date <=', $periodEnd)
                ->groupBy('employee_id')
                ->get()
                ->getResultArray() as $r
        ) {
            $otMap[(int) $r['employee_id']] = (float) ($r['ot_total'] ?? 0);
        }

        // Prevent commission double-counting: cap monthly commission by barber's remaining unpaid lifetime balance
        $periodCommMap = [];
        $lifeEarnedMap = [];
        $lifePaidMap   = [];
        if ($userIds !== []) {
            foreach (
                $db->table('transaction_details td')
                    ->select('td.barber_id, COALESCE(SUM(td.commission_earned), 0) as comm_total', false)
                    ->join('transactions t', 't.id = td.transaction_id', 'inner')
                    ->whereIn('td.barber_id', $userIds)
                    ->where('td.item_type', 'service')
                    ->where('td.is_active', 1)
                    ->where('t.status !=', 'cancelled')
                    ->where('t.is_active', 1)
                    ->where('t.created_at >=', $periodStart . ' 00:00:00')
                    ->where('t.created_at <=', $periodEnd . ' 23:59:59')
                    ->groupBy('td.barber_id')
                    ->get()
                    ->getResultArray() as $r
            ) {
                $periodCommMap[(int) $r['barber_id']] = (float) ($r['comm_total'] ?? 0);
            }

            foreach (
                $db->table('transaction_details td')
                    ->select('td.barber_id, COALESCE(SUM(td.commission_earned), 0) as total_earned', false)
                    ->join('transactions t', 't.id = td.transaction_id', 'inner')
                    ->whereIn('td.barber_id', $userIds)
                    ->where('td.item_type', 'service')
                    ->where('td.is_active', 1)
                    ->where('t.status !=', 'cancelled')
                    ->where('t.is_active', 1)
                    ->groupBy('td.barber_id')
                    ->get()
                    ->getResultArray() as $r
            ) {
                $lifeEarnedMap[(int) $r['barber_id']] = (float) ($r['total_earned'] ?? 0);
            }

            foreach (
                $db->table('barber_commission_payouts')
                    ->select('barber_id, COALESCE(SUM(total_commission), 0) as total_paid', false)
                    ->whereIn('barber_id', $userIds)
                    ->groupBy('barber_id')
                    ->get()
                    ->getResultArray() as $r
            ) {
                $lifePaidMap[(int) $r['barber_id']] = (float) ($r['total_paid'] ?? 0);
            }
        }

        $generated = 0;
        $skipped   = 0;
        $now       = date('Y-m-d H:i:s');

        $db->transBegin();
        try {
            foreach ($targetEmployees as $emp) {
                $eid = (int) $emp['id'];

                // Lock existing period slip to prevent reverting a concurrently paid slip back to draft
                $existing = $db->query(
                    'SELECT id, status, bonus_amount, notes FROM employee_payrolls WHERE employee_id = ? AND period_month = ? FOR UPDATE',
                    [$eid, $month]
                )->getRowArray();

                if ($existing && $existing['status'] === 'paid') {
                    $skipped++;
                    continue;
                }

                $attRow         = $attMap[$eid] ?? [];
                $presentDays    = (int) ($attRow['present_days'] ?? 0);
                $lateDays       = (int) ($attRow['late_days'] ?? 0);
                $absentDays     = (int) ($attRow['absent_days'] ?? 0);
                $overtimeAmount = (float) ($otMap[$eid] ?? 0.0);

                $commissionAmount = 0.0;
                if (! empty($emp['user_id'])) {
                    $uid              = (int) $emp['user_id'];
                    $periodComm       = (float) ($periodCommMap[$uid] ?? 0.0);
                    $unpaidComm       = max(0.0, ($lifeEarnedMap[$uid] ?? 0.0) - ($lifePaidMap[$uid] ?? 0.0));
                    $commissionAmount = round(min($periodComm, $unpaidComm), 2);
                }

                $baseSalary = (float) $emp['base_salary'];
                $allowance  = (float) $emp['allowance'];
                $deduction  = ($lateDays * (float) $emp['late_penalty_per_day']) + ($absentDays * (float) $emp['absent_penalty_per_day']);
                // Preserve existing draft bonus/notes during bulk regeneration
                $bonus      = $employeeId ? $bonusInput : (float) ($existing['bonus_amount'] ?? 0.0);
                $finalNotes = $notes !== '' ? $notes : ($existing['notes'] ?? null);
                $netSalary  = max(0, round($baseSalary + $allowance + $commissionAmount + $overtimeAmount + $bonus - $deduction, 2));

                $payload = [
                    'employee_id'       => $eid,
                    'period_month'      => $month,
                    'period_start'      => $periodStart,
                    'period_end'        => $periodEnd,
                    'present_days'      => $presentDays,
                    'late_days'         => $lateDays,
                    'absent_days'       => $absentDays,
                    'base_salary'       => $baseSalary,
                    'allowance'         => $allowance,
                    'commission_amount' => $commissionAmount,
                    'overtime_amount'   => $overtimeAmount,
                    'bonus_amount'      => $bonus,
                    'deduction_amount'  => $deduction,
                    'net_salary'        => $netSalary,
                    'status'            => 'draft',
                    'notes'             => $finalNotes,
                    'created_by'        => session()->get('id'),
                    'updated_at'        => $now,
                ];

                if ($existing) {
                    $db->table('employee_payrolls')
                        ->where('id', (int) $existing['id'])
                        ->where('status', 'draft')
                        ->update($payload);
                } else {
                    $payload['payroll_code'] = 'PRL-' . str_replace('-', '', $month) . '-' . strtoupper(bin2hex(random_bytes(4)));
                    $payload['created_at']   = $now;
                    $db->table('employee_payrolls')->insert($payload);
                }

                $generated++;
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->to('/admin/employees/payroll?month=' . urlencode($month))
                    ->with('error', 'Gagal memproses generate slip gaji.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Payroll generate error: ' . $e->getMessage());
            return redirect()->to('/admin/employees/payroll?month=' . urlencode($month))
                ->with('error', 'Terjadi kesalahan saat generate slip gaji.');
        }

        $this->recordLog('Generate payroll periode ' . $month . ' (' . $generated . ' slip dibuat/diperbarui)');

        $msg = "Berhasil generate {$generated} slip gaji untuk periode {$month}.";
        if ($skipped > 0) {
            $msg .= " ({$skipped} slip sudah berstatus Dibayar dan dilewati.)";
        }

        return redirect()->to('/admin/employees/payroll?month=' . urlencode($month))->with('success', $msg);
    }

    public function pay($id)
    {
        if (! $this->isHrAdmin()) {
            return redirect()->to('/admin/employees/payroll')->with('error', 'Hanya Admin/HR yang dapat membayar gaji.');
        }

        $id     = (int) $id;
        $method = trim((string) ($this->request->getPost('payment_method') ?: 'Cash'));
        if (! in_array($method, ['Cash', 'Transfer', 'QRIS'], true)) {
            $method = 'Cash';
        }

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            $payroll = $db->query('SELECT * FROM employee_payrolls WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if (! $payroll) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Data slip gaji tidak ditemukan.');
            }
            if ($payroll['status'] === 'paid') {
                $db->transRollback();
                return redirect()->back()->with('error', 'Slip gaji ini sudah dibayarkan sebelumnya.');
            }

            $now = date('Y-m-d H:i:s');
            $db->table('employee_payrolls')->where('id', $id)->update([
                'status'         => 'paid',
                'payment_method' => $method,
                'paid_at'        => $now,
                'updated_at'     => $now,
            ]);

            $emp = $db->table('employees')->where('id', (int) $payroll['employee_id'])->get()->getRowArray();

            // Sync included barber commission into barber_commission_payouts so Balance Sheet & Commission Board stay 100% consistent
            if ($emp && ! empty($emp['user_id']) && (float) $payroll['commission_amount'] > 0) {
                $payoutModel = new BarberCommissionPayoutModel();
                $payoutModel->insert([
                    'payout_code'      => 'PAY-PRL-' . strtoupper(bin2hex(random_bytes(3))),
                    'barber_id'        => (int) $emp['user_id'],
                    'period_start'     => $payroll['period_start'],
                    'period_end'       => $payroll['period_end'],
                    'total_services'   => 0,
                    'total_commission' => (float) $payroll['commission_amount'],
                    'payment_method'   => $method,
                    'paid_at'          => $now,
                    'notes'            => 'Dibayar bersama Slip Gaji ' . $payroll['payroll_code'],
                    'created_by'       => session()->get('id'),
                ]);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Gagal memproses pembayaran gaji.');
            }

            $db->transCommit();
            $empName = $emp['name'] ?? ('#' . $payroll['employee_id']);
            $this->recordLog('Membayar gaji ' . $empName . ' (' . $payroll['payroll_code'] . ') sebesar Rp ' . number_format((float) $payroll['net_salary'], 0, ',', '.'));

            return redirect()->to('/admin/employees/payroll?month=' . urlencode($payroll['period_month']))
                ->with('success', 'Pembayaran gaji ' . $empName . ' berhasil dicatat!');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Payroll pay error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat membayar gaji.');
        }
    }

    public function delete($id)
    {
        if (! $this->isHrAdmin()) {
            return redirect()->to('/admin/employees/payroll')->with('error', 'Akses ditolak.');
        }

        $id           = (int) $id;
        $payrollModel = new EmployeePayrollModel();
        $payroll      = $payrollModel->find($id);

        if (! $payroll) {
            return redirect()->back()->with('error', 'Slip gaji tidak ditemukan.');
        }
        if ($payroll['status'] === 'paid') {
            return redirect()->back()->with('error', 'Slip gaji yang sudah dibayar tidak dapat dihapus.');
        }

        $payrollModel->delete($id);
        $this->recordLog('Menghapus draft slip gaji ' . $payroll['payroll_code']);

        return redirect()->back()->with('success', 'Draft slip gaji berhasil dihapus.');
    }

    public function slip($id)
    {
        $db      = \Config\Database::connect();
        $payroll = $db->table('employee_payrolls ep')
            ->select('ep.*, e.name as employee_name, e.employee_code, e.position, e.phone, e.user_id')
            ->join('employees e', 'e.id = ep.employee_id', 'inner')
            ->where('ep.id', (int) $id)
            ->get()
            ->getRowArray();

        if (! $payroll) {
            return redirect()->to('/admin/employees/payroll')->with('error', 'Slip gaji tidak ditemukan.');
        }

        if (! $this->isHrAdmin() && (int) ($payroll['user_id'] ?? 0) !== (int) session()->get('id')) {
            return redirect()->to('/admin/employees/payroll')->with('error', 'Anda hanya dapat melihat slip gaji Anda sendiri.');
        }

        return view('admin/employees/payroll_slip', [
            'title'   => 'Slip Gaji ' . $payroll['payroll_code'],
            'payroll' => $payroll,
            'setting' => $this->getShopSetting(),
        ]);
    }

    public function exportCsv()
    {
        if (! $this->isHrAdmin()) {
            return redirect()->to('/admin/employees/payroll')->with('error', 'Akses ditolak.');
        }

        $db    = \Config\Database::connect();
        $month = $this->sanitizeMonth($this->request->getGet('month'));

        $rows = $db->table('employee_payrolls ep')
            ->select('ep.*, e.name as employee_name, e.employee_code, e.position')
            ->join('employees e', 'e.id = ep.employee_id', 'inner')
            ->where('ep.period_month', $month)
            ->orderBy('e.name', 'ASC')
            ->get()
            ->getResultArray();

        $headers = ['Kode Slip', 'Periode', 'Pegawai', 'Jabatan', 'Hadir', 'Telat', 'Alpha', 'Gaji Pokok', 'Tunjangan', 'Komisi', 'Lembur', 'Bonus', 'Potongan', 'Gaji Bersih', 'Status', 'Metode'];
        $csvRows = [];
        foreach ($rows as $r) {
            $csvRows[] = [
                $r['payroll_code'],
                $r['period_month'],
                $r['employee_name'],
                $r['position'],
                $r['present_days'],
                $r['late_days'],
                $r['absent_days'],
                $r['base_salary'],
                $r['allowance'],
                $r['commission_amount'],
                $r['overtime_amount'],
                $r['bonus_amount'],
                $r['deduction_amount'],
                $r['net_salary'],
                $r['status'],
                $r['payment_method'],
            ];
        }

        return $this->csvResponse("laporan-gaji-{$month}.csv", $headers, $csvRows);
    }
}
