<?php

namespace App\Controllers\Admin\Transaksi;

use App\Controllers\BaseController;
use App\Models\ServiceModel;
use App\Models\ServiceQueueModel;
use App\Models\UserModel;

class QueueController extends BaseController
{
    public function index()
    {
        $db           = \Config\Database::connect();
        $serviceModel = new ServiceModel();
        $userModel    = new UserModel();

        $filterDate   = $this->sanitizeDate($this->request->getGet('date')) ?? date('Y-m-d');
        $filterStatus = trim((string) ($this->request->getGet('status') ?? ''));
        $filterType   = trim((string) ($this->request->getGet('type') ?? ''));

        $dayStart = $filterDate . ' 00:00:00';
        $dayEnd   = $filterDate . ' 23:59:59';

        $builder = $db->table('service_queues sq')
            ->select('sq.*, s.service_name, s.price as service_price, u.name as barber_name, t.invoice_code')
            ->join('services s', 's.id = sq.service_id', 'left')
            ->join('users u', 'u.id = sq.barber_id', 'left')
            ->join('transactions t', 't.id = sq.transaction_id', 'left')
            ->groupStart()
                ->groupStart()
                    ->where('sq.scheduled_at >=', $dayStart)
                    ->where('sq.scheduled_at <=', $dayEnd)
                ->groupEnd()
                ->orGroupStart()
                    ->where('sq.scheduled_at IS NULL', null, false)
                    ->where('sq.created_at >=', $dayStart)
                    ->where('sq.created_at <=', $dayEnd)
                ->groupEnd()
            ->groupEnd();

        // If logged in as barber, highlight/optionally filter own queue if requested
        $onlyMine = $this->request->getGet('mine') === '1';
        if ($onlyMine) {
            $builder->where('sq.barber_id', (int) session()->get('id'));
        }

        if (in_array($filterStatus, ['waiting', 'in_service', 'completed', 'cancelled'], true)) {
            $builder->where('sq.status', $filterStatus);
        }
        if (in_array($filterType, ['walk_in', 'booking'], true)) {
            $builder->where('sq.queue_type', $filterType);
        }

        $queues = $builder
            ->orderBy("FIELD(sq.status, 'in_service', 'waiting', 'completed', 'cancelled')", '', false)
            ->orderBy('COALESCE(sq.scheduled_at, sq.created_at)', 'ASC', false)
            ->get()
            ->getResultArray();

        // Status counts for selected date
        $countRows = $db->table('service_queues')
            ->select('status, COUNT(id) as total')
            ->groupStart()
                ->groupStart()
                    ->where('scheduled_at >=', $dayStart)
                    ->where('scheduled_at <=', $dayEnd)
                ->groupEnd()
                ->orGroupStart()
                    ->where('scheduled_at IS NULL', null, false)
                    ->where('created_at >=', $dayStart)
                    ->where('created_at <=', $dayEnd)
                ->groupEnd()
            ->groupEnd()
            ->groupBy('status')
            ->get()
            ->getResultArray();

        $counts = [
            'waiting'    => 0,
            'in_service' => 0,
            'completed'  => 0,
            'cancelled'  => 0,
        ];
        foreach ($countRows as $r) {
            if (isset($counts[$r['status']])) {
                $counts[$r['status']] = (int) $r['total'];
            }
        }

        $barbers = $userModel->where('role', 'barber')->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        if ($barbers === []) {
            $barbers = $userModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        }

        return view('admin/queues/index', [
            'title'         => 'Antrean & Booking Layanan',
            'queues'        => $queues,
            'counts'        => $counts,
            'services'      => $serviceModel->where('is_active', 1)->orderBy('service_name', 'ASC')->findAll(),
            'barbers'       => $barbers,
            'filter_date'   => $filterDate,
            'filter_status' => $filterStatus,
            'filter_type'   => $filterType,
            'only_mine'     => $onlyMine,
        ]);
    }

    public function store()
    {
        $rules = [
            'customer_name' => 'required|min_length[2]|max_length[100]',
            'queue_type'    => 'required|in_list[walk_in,booking]',
            'customer_phone'=> 'permit_empty|max_length[30]',
            'service_id'    => 'permit_empty|is_natural_no_zero',
            'barber_id'     => 'permit_empty|is_natural_no_zero',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/queues')->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $queueModel   = new ServiceQueueModel();
        $queueType    = (string) $this->request->getPost('queue_type');
        $customerName = trim((string) $this->request->getPost('customer_name'));
        $phone        = trim((string) ($this->request->getPost('customer_phone') ?? ''));
        $serviceId    = $this->request->getPost('service_id') ? (int) $this->request->getPost('service_id') : null;
        $barberId     = $this->request->getPost('barber_id') ? (int) $this->request->getPost('barber_id') : null;
        $notes        = trim((string) ($this->request->getPost('notes') ?? ''));

        $db = \Config\Database::connect();
        if ($serviceId !== null && ! $db->table('services')->select('id')->where('id', $serviceId)->where('is_active', 1)->get()->getRowArray()) {
            return redirect()->to('/admin/queues')->withInput()->with('error', 'Layanan yang dipilih tidak ditemukan atau nonaktif.');
        }
        if ($barberId !== null && ! $db->table('users')->select('id')->where('id', $barberId)->where('is_active', 1)->get()->getRowArray()) {
            return redirect()->to('/admin/queues')->withInput()->with('error', 'Kapster yang dipilih tidak ditemukan atau nonaktif.');
        }

        $scheduledDate = $this->sanitizeDate($this->request->getPost('scheduled_date')) ?? date('Y-m-d');
        $scheduledTime = trim((string) ($this->request->getPost('scheduled_time') ?? ''));
        if ($queueType === 'booking' && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $scheduledTime)) {
            $scheduledAt = $scheduledDate . ' ' . $scheduledTime . ':00';
        } else {
            $scheduledAt = date('Y-m-d H:i:s');
        }

        $prefix    = $queueType === 'booking' ? 'BK' : 'AN';
        $queueCode = $prefix . '-' . date('Ymd', strtotime($scheduledAt)) . '-' . strtoupper(bin2hex(random_bytes(4)));

        $queueModel->insert([
            'queue_code'     => $queueCode,
            'queue_type'     => $queueType,
            'customer_name'  => $customerName,
            'customer_phone' => $phone ?: null,
            'service_id'     => $serviceId,
            'barber_id'      => $barberId,
            'scheduled_at'   => $scheduledAt,
            'status'         => 'waiting',
            'notes'          => $notes ?: null,
            'created_by'     => session()->get('id'),
        ]);

        $this->recordLog('Menambahkan antrean ' . $queueCode . ' (' . $queueType . ') - Pelanggan: ' . $customerName);

        return redirect()->to('/admin/queues?date=' . date('Y-m-d', strtotime($scheduledAt)))
            ->with('success', 'Antrean ' . $queueCode . ' atas nama ' . $customerName . ' berhasil dibuat!');
    }

    public function updateStatus($id)
    {
        $id         = (int) $id;
        $queueModel = new ServiceQueueModel();
        $queue      = $queueModel->find($id);

        if (! $queue) {
            return redirect()->back()->with('error', 'Data antrean tidak ditemukan.');
        }

        $role      = strtolower((string) session()->get('role'));
        $currentId = (int) session()->get('id');

        // Prevent IDOR: barbers may only update status of queues assigned to themselves
        if ($role === 'barber' && (int) ($queue['barber_id'] ?? 0) !== $currentId) {
            return redirect()->back()->with('error', 'Anda hanya dapat memperbarui status antrean yang ditugaskan kepada Anda.');
        }

        // Prevent tampering with completed or POS-billed queues
        if (($queue['status'] ?? '') === 'completed' || ! empty($queue['transaction_id'])) {
            return redirect()->back()->with('error', 'Antrean yang sudah selesai / dibayar di POS tidak dapat diubah statusnya.');
        }

        $newStatus = trim((string) $this->request->getPost('status'));
        if (! in_array($newStatus, ['waiting', 'in_service', 'completed', 'cancelled'], true)) {
            return redirect()->back()->with('error', 'Status antrean tidak valid.');
        }

        $queueModel->update($id, ['status' => $newStatus]);
        $this->recordLog('Mengubah status antrean ' . $queue['queue_code'] . ' menjadi ' . strtoupper($newStatus));

        return redirect()->back()->with('success', 'Status antrean ' . $queue['queue_code'] . ' diperbarui menjadi ' . strtoupper(str_replace('_', ' ', $newStatus)) . '.');
    }

    public function delete($id)
    {
        $role = strtolower((string) session()->get('role'));
        if (! in_array($role, ['admin', 'cashier'], true)) {
            return redirect()->back()->with('error', 'Hanya Admin atau Kasir yang dapat menghapus data antrean.');
        }

        $id         = (int) $id;
        $queueModel = new ServiceQueueModel();
        $queue      = $queueModel->find($id);

        if (! $queue) {
            return redirect()->back()->with('error', 'Data antrean tidak ditemukan.');
        }

        if (! empty($queue['transaction_id'])) {
            return redirect()->back()->with('error', 'Antrean yang sudah terhubung ke transaksi POS tidak dapat dihapus.');
        }

        if (($queue['status'] ?? '') !== 'cancelled') {
            return redirect()->back()->with('error', 'Batalkan antrean terlebih dahulu sebelum menghapusnya.');
        }

        $queueModel->delete($id);
        $this->recordLog('Menghapus antrean ' . $queue['queue_code'] . ' (' . $queue['customer_name'] . ')');

        return redirect()->back()->with('success', 'Antrean ' . $queue['queue_code'] . ' berhasil dihapus.');
    }
}
