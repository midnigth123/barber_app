<?php

namespace App\Controllers\Admin\Transaksi;

use App\Controllers\BaseController;
use App\Models\BarberCommissionPayoutModel;

class BarberCommissionController extends BaseController
{
    private function buildSummary(?string $startDate, ?string $endDate, ?int $filterBarberId = null): array
    {
        $db = \Config\Database::connect();

        // Barbers who have role='barber' OR appear in transaction_details.barber_id
        $barberQuery = $db->table('users')
            ->select('id, name, username, role, is_active')
            ->groupStart()
                ->where('role', 'barber')
                ->orWhereIn('id', static function ($sub) {
                    return $sub->select('barber_id')->from('transaction_details')->where('barber_id IS NOT NULL', null, false);
                })
            ->groupEnd()
            ->orderBy('name', 'ASC');

        if ($filterBarberId !== null) {
            $barberQuery->where('id', $filterBarberId);
        }

        $barbers = $barberQuery->get()->getResultArray();

        // Earned commissions in selected period (active, non-cancelled transactions only)
        $earnBuilder = $db->table('transaction_details td')
            ->select('td.barber_id, COUNT(td.id) as service_lines, COALESCE(SUM(td.quantity), 0) as total_qty, COALESCE(SUM(td.price * td.quantity), 0) as total_omzet, COALESCE(SUM(td.commission_earned), 0) as total_commission, COALESCE(SUM(td.shop_revenue), 0) as total_shop_share')
            ->join('transactions t', 't.id = td.transaction_id', 'inner')
            ->where('td.item_type', 'service')
            ->where('td.barber_id IS NOT NULL', null, false)
            ->where('td.is_active', 1)
            ->where('t.status !=', 'cancelled')
            ->where('t.is_active', 1);

        if ($startDate) {
            $earnBuilder->where('t.created_at >=', $startDate . ' 00:00:00');
        }
        if ($endDate) {
            $earnBuilder->where('t.created_at <=', $endDate . ' 23:59:59');
        }
        if ($filterBarberId !== null) {
            $earnBuilder->where('td.barber_id', $filterBarberId);
        }

        $earnedRows = $earnBuilder->groupBy('td.barber_id')->get()->getResultArray();
        $earnedMap  = [];
        foreach ($earnedRows as $r) {
            $earnedMap[(int) $r['barber_id']] = $r;
        }

        // All-time earned vs all-time paid out (scoped to $filterBarberId when viewing personal page)
        $allEarnedBuilder = $db->table('transaction_details td')
            ->select('td.barber_id, COALESCE(SUM(td.commission_earned), 0) as lifetime_earned')
            ->join('transactions t', 't.id = td.transaction_id', 'inner')
            ->where('td.item_type', 'service')
            ->where('td.barber_id IS NOT NULL', null, false)
            ->where('td.is_active', 1)
            ->where('t.status !=', 'cancelled')
            ->where('t.is_active', 1);
        if ($filterBarberId !== null) {
            $allEarnedBuilder->where('td.barber_id', $filterBarberId);
        }
        $allEarnedRows  = $allEarnedBuilder->groupBy('td.barber_id')->get()->getResultArray();
        $lifetimeEarned = [];
        foreach ($allEarnedRows as $r) {
            $lifetimeEarned[(int) $r['barber_id']] = (float) $r['lifetime_earned'];
        }

        $allPaidBuilder = $db->table('barber_commission_payouts')
            ->select('barber_id, COALESCE(SUM(total_commission), 0) as lifetime_paid');
        if ($filterBarberId !== null) {
            $allPaidBuilder->where('barber_id', $filterBarberId);
        }
        $allPaidRows  = $allPaidBuilder->groupBy('barber_id')->get()->getResultArray();
        $lifetimePaid = [];
        foreach ($allPaidRows as $r) {
            $lifetimePaid[(int) $r['barber_id']] = (float) $r['lifetime_paid'];
        }

        $summary = [];
        foreach ($barbers as $b) {
            $bid          = (int) $b['id'];
            $e            = $earnedMap[$bid] ?? null;
            $lifeEarn     = $lifetimeEarned[$bid] ?? 0.0;
            $lifePay      = $lifetimePaid[$bid] ?? 0.0;
            $summary[]    = [
                'barber_id'          => $bid,
                'barber_name'        => $b['name'],
                'username'           => $b['username'],
                'is_active'          => (int) $b['is_active'],
                'total_services'     => (int) ($e['total_qty'] ?? 0),
                'total_omzet'        => (float) ($e['total_omzet'] ?? 0),
                'period_commission'  => (float) ($e['total_commission'] ?? 0),
                'shop_share'         => (float) ($e['total_shop_share'] ?? 0),
                'lifetime_earned'    => $lifeEarn,
                'lifetime_paid'      => $lifePay,
                'unpaid_balance'     => max(0, round($lifeEarn - $lifePay, 2)),
            ];
        }

        // Payout history
        $payoutBuilder = $db->table('barber_commission_payouts bcp')
            ->select('bcp.*, u.name as barber_name, c.name as created_by_name')
            ->join('users u', 'u.id = bcp.barber_id', 'left')
            ->join('users c', 'c.id = bcp.created_by', 'left');

        if ($filterBarberId !== null) {
            $payoutBuilder->where('bcp.barber_id', $filterBarberId);
        }

        $payouts = $payoutBuilder->orderBy('bcp.paid_at', 'DESC')->limit(50)->get()->getResultArray();

        // Recent service details in period
        $detailBuilder = $db->table('transaction_details td')
            ->select("td.*, t.invoice_code, t.customer_name, t.created_at, u.name as barber_name, COALESCE(td.item_name_snapshot, s.service_name) as service_name")
            ->join('transactions t', 't.id = td.transaction_id', 'inner')
            ->join('users u', 'u.id = td.barber_id', 'left')
            ->join('services s', 's.id = td.item_id', 'left')
            ->where('td.item_type', 'service')
            ->where('td.barber_id IS NOT NULL', null, false)
            ->where('td.is_active', 1)
            ->where('t.status !=', 'cancelled')
            ->where('t.is_active', 1);

        if ($startDate) {
            $detailBuilder->where('t.created_at >=', $startDate . ' 00:00:00');
        }
        if ($endDate) {
            $detailBuilder->where('t.created_at <=', $endDate . ' 23:59:59');
        }
        if ($filterBarberId !== null) {
            $detailBuilder->where('td.barber_id', $filterBarberId);
        }

        $details = $detailBuilder->orderBy('t.created_at', 'DESC')->limit(100)->get()->getResultArray();

        return [
            'summary' => $summary,
            'payouts' => $payouts,
            'details' => $details,
        ];
    }

    public function index()
    {
        $startDate = $this->sanitizeDate($this->request->getGet('start_date')) ?? date('Y-m-01');
        $endDate   = $this->sanitizeDate($this->request->getGet('end_date')) ?? date('Y-m-d');

        $role           = strtolower((string) session()->get('role'));
        $filterBarberId = ($role === 'barber') ? (int) session()->get('id') : null;

        $result = $this->buildSummary($startDate, $endDate, $filterBarberId);

        return view('admin/barbers/commissions', [
            'title'      => 'Performa & Komisi Kapster',
            'summary'    => $result['summary'],
            'payouts'    => $result['payouts'],
            'details'    => $result['details'],
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'is_barber'  => ($role === 'barber'),
            'setting'    => $this->getShopSetting(),
        ]);
    }

    public function payout()
    {
        if (strtolower((string) session()->get('role')) !== 'admin') {
            return redirect()->to('/admin/barbers/commissions')->with('error', 'Hanya Administrator yang dapat mencatat pencairan komisi.');
        }

        $rules = [
            'barber_id'        => 'required|is_natural_no_zero',
            'period_start'     => 'required|valid_date[Y-m-d]',
            'period_end'       => 'required|valid_date[Y-m-d]',
            'total_commission' => 'required',
            'payment_method'   => 'required|in_list[Cash,Transfer,QRIS]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/barbers/commissions')->with('error', implode(' ', $this->validator->getErrors()));
        }

        $barberId   = (int) $this->request->getPost('barber_id');
        $amount     = $this->parseAmountInput($this->request->getPost('total_commission'));
        $totalSrv   = max(0, (int) ($this->request->getPost('total_services') ?? 0));
        $method     = (string) $this->request->getPost('payment_method');
        $notes      = trim((string) ($this->request->getPost('notes') ?? ''));

        if ($amount <= 0) {
            return redirect()->to('/admin/barbers/commissions')->with('error', 'Nominal pencairan komisi harus lebih besar dari 0.');
        }

        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            // Lock barber user row to prevent concurrent double-payout race conditions
            $barber = $db->query('SELECT id, name FROM users WHERE id = ? FOR UPDATE', [$barberId])->getRowArray();
            if (! $barber) {
                $db->transRollback();
                return redirect()->to('/admin/barbers/commissions')->with('error', 'Data kapster tidak ditemukan.');
            }

            // Verify actual unpaid balance inside transaction so payouts cannot exceed earned commissions
            $earnedRow = $db->table('transaction_details td')
                ->select('COALESCE(SUM(td.commission_earned), 0) as total_earned', false)
                ->join('transactions t', 't.id = td.transaction_id', 'inner')
                ->where('td.barber_id', $barberId)
                ->where('td.item_type', 'service')
                ->where('td.is_active', 1)
                ->where('t.status !=', 'cancelled')
                ->where('t.is_active', 1)
                ->get()
                ->getRowArray();

            $paidRow = $db->table('barber_commission_payouts')
                ->select('COALESCE(SUM(total_commission), 0) as total_paid', false)
                ->where('barber_id', $barberId)
                ->get()
                ->getRowArray();

            $unpaidBalance = round(max(0.0, (float) ($earnedRow['total_earned'] ?? 0) - (float) ($paidRow['total_paid'] ?? 0)), 2);
            if ($unpaidBalance <= 0) {
                $db->transRollback();
                return redirect()->to('/admin/barbers/commissions')->with('error', 'Kapster ' . $barber['name'] . ' tidak memiliki saldo komisi belum dibayar.');
            }
            if ($amount > $unpaidBalance + 0.01) {
                $db->transRollback();
                return redirect()->to('/admin/barbers/commissions')->with('error', 'Nominal pencairan (Rp ' . number_format($amount, 0, ',', '.') . ') melebihi saldo komisi belum dibayar (Rp ' . number_format($unpaidBalance, 0, ',', '.') . ').');
            }

            $payoutCode = 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $now        = date('Y-m-d H:i:s');
            $db->table('barber_commission_payouts')->insert([
                'payout_code'      => $payoutCode,
                'barber_id'        => $barberId,
                'period_start'     => (string) $this->request->getPost('period_start'),
                'period_end'       => (string) $this->request->getPost('period_end'),
                'total_services'   => $totalSrv,
                'total_commission' => $amount,
                'payment_method'   => $method,
                'paid_at'          => $now,
                'notes'            => $notes ?: null,
                'created_by'       => session()->get('id'),
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->to('/admin/barbers/commissions')->with('error', 'Gagal menyimpan pencairan komisi.');
            }

            $db->transCommit();
            $this->recordLog('Mencairkan komisi kapster ' . $barber['name'] . ' sebesar Rp ' . number_format($amount, 0, ',', '.') . ' (' . $payoutCode . ')');

            return redirect()->to('/admin/barbers/commissions')->with('success', 'Pencairan komisi ' . $barber['name'] . ' sebesar Rp ' . number_format($amount, 0, ',', '.') . ' berhasil dicatat!');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'BarberCommission payout error: ' . $e->getMessage());
            return redirect()->to('/admin/barbers/commissions')->with('error', 'Terjadi kesalahan saat mencairkan komisi.');
        }
    }

    public function exportCsv()
    {
        $startDate = $this->sanitizeDate($this->request->getGet('start_date')) ?? date('Y-m-01');
        $endDate   = $this->sanitizeDate($this->request->getGet('end_date')) ?? date('Y-m-d');

        $role           = strtolower((string) session()->get('role'));
        $filterBarberId = ($role === 'barber') ? (int) session()->get('id') : null;
        $result         = $this->buildSummary($startDate, $endDate, $filterBarberId);

        $headers = ['Nama Kapster', 'Jumlah Layanan (Periode)', 'Omzet Jasa (Periode)', 'Komisi Diperoleh (Periode)', 'Bagian Toko (Periode)', 'Total Komisi Cair (All-Time)', 'Sisa Belum Cair'];
        $rows    = [];
        foreach ($result['summary'] as $s) {
            $rows[] = [
                $s['barber_name'],
                $s['total_services'],
                $s['total_omzet'],
                $s['period_commission'],
                $s['shop_share'],
                $s['lifetime_paid'],
                $s['unpaid_balance'],
            ];
        }

        return $this->csvResponse("komisi-kapster-{$startDate}-sd-{$endDate}.csv", $headers, $rows);
    }
}
