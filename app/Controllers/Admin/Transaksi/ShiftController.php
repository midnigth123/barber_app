<?php

namespace App\Controllers\Admin\Transaksi;

use App\Controllers\BaseController;
use App\Models\CashierShiftModel;

class ShiftController extends BaseController
{
    public function index()
    {
        $db         = \Config\Database::connect();
        $shiftModel = new CashierShiftModel();
        $userId     = (int) session()->get('id');
        $role       = strtolower((string) session()->get('role'));

        $activeShift = $shiftModel->where('user_id', $userId)->where('status', 'open')->first();

        // Compute live sales summary for the currently open shift
        $liveStats = [
            'trx_count'      => 0,
            'cash_sales'     => 0.0,
            'non_cash_sales' => 0.0,
            'expected_cash'  => 0.0,
        ];
        if ($activeShift) {
            $row = $db->table('transactions')
                ->select("
                    COUNT(id) as trx_count,
                    COALESCE(SUM(CASE WHEN payment_method = 'Cash' THEN total_amount ELSE 0 END), 0) as cash_sales,
                    COALESCE(SUM(CASE WHEN payment_method != 'Cash' THEN total_amount ELSE 0 END), 0) as non_cash_sales
                ", false)
                ->where('shift_id', (int) $activeShift['id'])
                ->where('status !=', 'cancelled')
                ->where('is_active', 1)
                ->get()
                ->getRowArray();

            $liveStats['trx_count']      = (int) ($row['trx_count'] ?? 0);
            $liveStats['cash_sales']     = (float) ($row['cash_sales'] ?? 0);
            $liveStats['non_cash_sales'] = (float) ($row['non_cash_sales'] ?? 0);
            $liveStats['expected_cash']  = (float) $activeShift['opening_cash'] + $liveStats['cash_sales'];
        }

        $histBuilder = $db->table('cashier_shifts cs')
            ->select('cs.*, u.name as cashier_name')
            ->join('users u', 'u.id = cs.user_id', 'left');

        if ($role !== 'admin') {
            $histBuilder->where('cs.user_id', $userId);
        }

        $shifts = $histBuilder->orderBy('cs.opened_at', 'DESC')->limit(50)->get()->getResultArray();

        return view('admin/shifts/index', [
            'title'        => 'Riwayat Shift Kasir',
            'active_shift' => $activeShift,
            'live_stats'   => $liveStats,
            'shifts'       => $shifts,
        ]);
    }

    public function open()
    {
        $db         = \Config\Database::connect();
        $userId     = (int) session()->get('id');
        $redirectTo = trim((string) ($this->request->getPost('redirect_to') ?? ''));
        $queueId    = (int) ($this->request->getPost('queue_id') ?? 0);
        $target     = ($redirectTo === 'shifts') ? '/admin/shifts' : ('/admin/pos' . ($queueId > 0 ? '?queue_id=' . $queueId : ''));

        $openingCash = max(0, $this->parseAmountInput($this->request->getPost('opening_cash') ?? 0));
        $notes       = trim((string) ($this->request->getPost('notes') ?? ''));

        $db->transBegin();
        try {
            // Lock user row to prevent concurrent double shift creation
            $db->query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
            $alreadyOpen = $db->table('cashier_shifts')
                ->where('user_id', $userId)
                ->where('status', 'open')
                ->get()
                ->getRowArray();

            if ($alreadyOpen) {
                $db->transRollback();
                return redirect()->to($target)->with('error', 'Anda masih memiliki shift kasir aktif (' . $alreadyOpen['shift_code'] . '). Tutup shift terlebih dahulu.');
            }

            $code = 'SHF-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $now  = date('Y-m-d H:i:s');
            $db->table('cashier_shifts')->insert([
                'shift_code'    => $code,
                'user_id'       => $userId,
                'opened_at'     => $now,
                'opening_cash'  => $openingCash,
                'expected_cash' => $openingCash,
                'status'        => 'open',
                'notes'         => $notes ?: null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->to($target)->with('error', 'Gagal membuka shift kasir.');
            }

            $db->transCommit();
            $this->recordLog('Membuka shift kasir ' . $code . ' (Modal awal: Rp ' . number_format($openingCash, 0, ',', '.') . ')');

            return redirect()->to($target)->with('success', 'Shift kasir ' . $code . ' dibuka (Modal awal: Rp ' . number_format($openingCash, 0, ',', '.') . '). Selamat bertugas!');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Open shift error: ' . $e->getMessage());
            return redirect()->to($target)->with('error', 'Terjadi kesalahan saat membuka shift kasir.');
        }
    }

    public function close($id)
    {
        $id     = (int) $id;
        $userId = (int) session()->get('id');
        $role   = strtolower((string) session()->get('role'));
        $db     = \Config\Database::connect();

        $db->transBegin();
        try {
            $shift = $db->query('SELECT * FROM cashier_shifts WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if (! $shift) {
                $db->transRollback();
                return redirect()->to('/admin/shifts')->with('error', 'Data shift tidak ditemukan.');
            }
            if ($shift['status'] === 'closed') {
                $db->transRollback();
                return redirect()->to('/admin/shifts')->with('error', 'Shift ini sudah ditutup sebelumnya.');
            }
            if ($role !== 'admin' && (int) $shift['user_id'] !== $userId) {
                $db->transRollback();
                return redirect()->to('/admin/shifts')->with('error', 'Anda hanya dapat menutup shift Anda sendiri.');
            }

            $rawActualCash = trim((string) ($this->request->getPost('actual_cash') ?? ''));
            if ($rawActualCash === '' || ! is_numeric(str_replace(['.', ',', ' '], '', $rawActualCash))) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Jumlah uang tunai fisik di laci wajib diisi dengan angka yang valid.');
            }
            $actualCash = max(0, $this->parseAmountInput($rawActualCash));
            $notes      = trim((string) ($this->request->getPost('notes') ?? ''));

            $row = $db->table('transactions')
                ->select("
                    COUNT(id) as trx_count,
                    COALESCE(SUM(CASE WHEN payment_method = 'Cash' THEN total_amount ELSE 0 END), 0) as cash_sales,
                    COALESCE(SUM(CASE WHEN payment_method != 'Cash' THEN total_amount ELSE 0 END), 0) as non_cash_sales
                ", false)
                ->where('shift_id', $id)
                ->where('status !=', 'cancelled')
                ->where('is_active', 1)
                ->get()
                ->getRowArray();

            $trxCount     = (int) ($row['trx_count'] ?? 0);
            $cashSales    = (float) ($row['cash_sales'] ?? 0);
            $nonCashSales = (float) ($row['non_cash_sales'] ?? 0);
            $expectedCash = round((float) $shift['opening_cash'] + $cashSales, 2);
            $difference   = round($actualCash - $expectedCash, 2);
            $now          = date('Y-m-d H:i:s');

            $db->table('cashier_shifts')->where('id', $id)->update([
                'closed_at'            => $now,
                'expected_cash'        => $expectedCash,
                'actual_cash'          => $actualCash,
                'cash_difference'      => $difference,
                'total_cash_sales'     => $cashSales,
                'total_non_cash_sales' => $nonCashSales,
                'total_transactions'   => $trxCount,
                'status'               => 'closed',
                'notes'                => $notes !== '' ? $notes : $shift['notes'],
                'updated_at'           => $now,
            ]);

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->to('/admin/shifts')->with('error', 'Gagal menutup shift kasir.');
            }

            $db->transCommit();
            $diffLabel = $difference == 0 ? 'Pas (Rp 0)' : (($difference > 0 ? '+' : '') . 'Rp ' . number_format($difference, 0, ',', '.'));
            $this->recordLog('Menutup shift kasir ' . $shift['shift_code'] . ' (Kas ekspektasi: Rp ' . number_format($expectedCash, 0, ',', '.') . ', fisik: Rp ' . number_format($actualCash, 0, ',', '.') . ', selisih: ' . $diffLabel . ')');

            $andLogout  = $this->request->getPost('and_logout') === '1';
            $redirectTo = trim((string) ($this->request->getPost('redirect_to') ?? ''));
            $summaryMsg = 'Shift ' . $shift['shift_code'] . ' ditutup! Ekspektasi: Rp ' . number_format($expectedCash, 0, ',', '.') . ' | Fisik: Rp ' . number_format($actualCash, 0, ',', '.') . ' | Selisih: ' . $diffLabel;

            if ($andLogout) {
                $this->recordLog('Logout setelah tutup kasir (' . session()->get('username') . ')');
                \App\Libraries\TenantManager::clearAuthSession();
                return redirect()->to('/login')->with('success', $summaryMsg . ' Anda telah berhasil logout.');
            }

            $target = ($redirectTo === 'dashboard') ? '/admin/dashboard' : '/admin/shifts';
            return redirect()->to($target)->with('success', $summaryMsg);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Close shift error: ' . $e->getMessage());
            return redirect()->to('/admin/shifts')->with('error', 'Terjadi kesalahan saat menutup shift.');
        }
    }
}
