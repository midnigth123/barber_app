<?php

namespace App\Controllers\Admin\HR;

use App\Controllers\BaseController;
use App\Models\EmployeeAttendanceModel;
use App\Models\EmployeeModel;

class AttendanceController extends BaseController
{
    private const FACE_MATCH_THRESHOLD = 0.50;

    private function isHrAdmin(): bool
    {
        return $this->hasPermission('employees');
    }

    private function calculateLateMinutes(string $shiftStart, ?string $checkIn): int
    {
        if (empty($checkIn)) {
            return 0;
        }
        $shiftTs = strtotime('1970-01-01 ' . $shiftStart);
        $inTs    = strtotime('1970-01-01 ' . $checkIn);
        if ($inTs > $shiftTs) {
            return (int) floor(($inTs - $shiftTs) / 60);
        }

        return 0;
    }

    private function euclideanDistance(array $a, array $b): float
    {
        $sum = 0.0;
        for ($i = 0; $i < 128; $i++) {
            $diff = ((float) $a[$i]) - ((float) $b[$i]);
            $sum += $diff * $diff;
        }

        return sqrt($sum);
    }

    private function saveAttendancePhoto(string $photoData, int $employeeId, string $suffix): ?string
    {
        if (! preg_match('/^data:image\/(jpeg|jpg|png);base64,(.+)$/i', $photoData, $m)) {
            return null;
        }

        $binary = base64_decode($m[2], true);
        if ($binary === false || strlen($binary) > 2 * 1024 * 1024 || @getimagesizefromstring($binary) === false) {
            return null;
        }

        $rawSlug    = (string) (session()->get('tenant_slug') ?? 'default');
        $tenantSlug = preg_replace('/[^a-z0-9\-_]/', '', strtolower($rawSlug)) ?: 'default';
        $uploadDir  = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $tenantSlug . DIRECTORY_SEPARATOR . 'attendance';
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $ext      = strtolower($m[1]) === 'png' ? 'png' : 'jpg';
        $fileName = date('Ymd_His') . '_emp' . $employeeId . '_' . $suffix . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $written  = @file_put_contents($uploadDir . DIRECTORY_SEPARATOR . $fileName, $binary);
        if ($written === false) {
            log_message('error', 'Failed to write attendance proof photo: ' . $fileName);
            return null;
        }

        return 'private/attendance/' . $fileName;
    }

    public function index()
    {
        $db         = \Config\Database::connect();
        $empModel   = new EmployeeModel();
        $attModel   = new EmployeeAttendanceModel();
        $isHrAdmin  = $this->isHrAdmin();
        $currentUid = (int) session()->get('id');
        $filterDate = $this->sanitizeDate($this->request->getGet('date')) ?? date('Y-m-d');

        $myEmployee = $empModel->where('user_id', $currentUid)->where('is_active', 1)->first();
        $myTodayAtt = $myEmployee
            ? $attModel->where('employee_id', $myEmployee['id'])->where('attendance_date', date('Y-m-d'))->first()
            : null;

        $builder = $db->table('employee_attendances ea')
            ->select('ea.*, e.name as employee_name, e.employee_code, e.position, e.shift_start, e.face_photo')
            ->join('employees e', 'e.id = ea.employee_id', 'inner')
            ->where('ea.attendance_date', $filterDate);

        if (! $isHrAdmin) {
            $builder->where('ea.employee_id', $myEmployee ? (int) $myEmployee['id'] : 0);
        }

        $attendances = $builder->orderBy('ea.check_in', 'ASC')->get()->getResultArray();

        $totalActiveEmployees = (int) $db->table('employees')->where('is_active', 1)->countAllResults();
        $enrolledCount        = (int) $db->table('employees')
            ->where('is_active', 1)
            ->where('face_descriptor IS NOT NULL', null, false)
            ->where('face_descriptor !=', '')
            ->countAllResults();

        return view('admin/employees/attendance', [
            'title'                  => 'Absensi Scan Wajah',
            'attendances'            => $attendances,
            'my_employee'            => $myEmployee,
            'my_today_att'           => $myTodayAtt,
            'filter_date'            => $filterDate,
            'is_hr_admin'            => $isHrAdmin,
            'total_active_employees' => $totalActiveEmployees,
            'enrolled_count'         => $enrolledCount,
        ]);
    }

    public function faceScan()
    {
        $empModel   = new EmployeeModel();
        $isHrAdmin  = $this->isHrAdmin();
        $currentUid = (int) session()->get('id');

        // Rate limiting to prevent biometric brute-force / probing
        $throttler = \Config\Services::throttler();
        $rateKey   = 'facescan_' . md5($this->request->getIPAddress() . '|' . $currentUid);
        if ($throttler->check($rateKey, 20, MINUTE) === false) {
            return $this->response->setStatusCode(429)->setJSON([
                'status'    => 'error',
                'message'   => 'Terlalu banyak percobaan scan wajah. Tunggu 1 menit lalu coba lagi.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $rawDescriptor = (string) ($this->request->getPost('descriptor') ?? '');
        $photoData     = (string) ($this->request->getPost('photo') ?? '');
        $mode          = strtolower(trim((string) ($this->request->getPost('mode') ?? 'auto')));
        if (! in_array($mode, ['auto', 'in', 'out'], true)) {
            $mode = 'auto';
        }

        $decoded = json_decode($rawDescriptor, true);
        if (! is_array($decoded) || count($decoded) !== 128) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'    => 'error',
                'message'   => 'Data biometrik wajah tidak terbaca. Posisikan wajah tepat di depan kamera dan coba lagi.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $probe   = [];
        $normSq  = 0.0;
        foreach ($decoded as $val) {
            if (! is_numeric($val) || ! is_finite((float) $val)) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'    => 'error',
                    'message'   => 'Vektor wajah tidak valid. Ulangi pemindaian wajah.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            $f       = (float) $val;
            $probe[] = $f;
            $normSq += $f * $f;
        }

        // Reject degenerate zero or extreme vectors
        $norm = sqrt($normSq);
        if ($norm < 0.1 || $norm > 3.0) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'    => 'error',
                'message'   => 'Vektor biometrik wajah tidak valid. Pastikan pencahayaan cukup dan ulangi scan.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ($photoData === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'status'    => 'error',
                'message'   => 'Foto bukti scan wajah wajib terekam dari kamera.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        // Load candidate enrolled employees
        $candidates = [];
        if ($isHrAdmin) {
            $candidates = $empModel
                ->where('is_active', 1)
                ->where('face_descriptor IS NOT NULL', null, false)
                ->where('face_descriptor !=', '')
                ->findAll();
        } else {
            $myEmp = $empModel->where('user_id', $currentUid)->where('is_active', 1)->first();
            if (! $myEmp) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'    => 'error',
                    'message'   => 'Akun Anda belum ditautkan ke Data Pegawai oleh Admin.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            if (empty($myEmp['face_descriptor'])) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'    => 'error',
                    'message'   => 'Wajah Anda belum didaftarkan. Hubungi Admin untuk mendaftarkan wajah di menu Data Pegawai.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            $candidates = [$myEmp];
        }

        if ($candidates === []) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'    => 'error',
                'message'   => 'Belum ada pegawai yang mendaftarkan wajah. Daftarkan wajah terlebih dahulu di menu Data Pegawai.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $bestEmployee = null;
        $bestDistance = PHP_FLOAT_MAX;

        foreach ($candidates as $cand) {
            $stored = json_decode((string) $cand['face_descriptor'], true);
            if (! is_array($stored) || count($stored) !== 128) {
                continue;
            }
            $dist = $this->euclideanDistance($probe, $stored);
            if ($dist < $bestDistance) {
                $bestDistance = $dist;
                $bestEmployee = $cand;
            }
        }

        if ($bestEmployee === null || $bestDistance > self::FACE_MATCH_THRESHOLD) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'    => 'error',
                'message'   => $isHrAdmin
                    ? 'Wajah tidak dikenali / belum terdaftar di Data Pegawai. Pastikan pencahayaan cukup dan wajah menghadap kamera.'
                    : 'Wajah tidak cocok dengan data biometrik akun Anda. Silakan hadapkan wajah langsung ke kamera.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $matchScore = round(max(0.0, min(100.0, (1.0 - $bestDistance) * 100.0)), 1);
        $today      = date('Y-m-d');
        $nowTime    = date('H:i:s');
        $empId      = (int) $bestEmployee['id'];

        // Wrap check-in/out in DB transaction with employee row lock to prevent concurrent double-scan race
        $db = \Config\Database::connect();
        $db->transBegin();
        $savedPhoto = null;
        try {
            $db->query('SELECT id FROM employees WHERE id = ? FOR UPDATE', [$empId]);
            $existing = $db->table('employee_attendances')
                ->where('employee_id', $empId)
                ->where('attendance_date', $today)
                ->get()
                ->getRowArray();

            $doCheckIn = ($mode === 'in') || ($mode === 'auto' && (! $existing || empty($existing['check_in'])));

            if ($doCheckIn) {
                if ($existing && ! empty($existing['check_in'])) {
                    $db->transRollback();
                    return $this->response->setStatusCode(422)->setJSON([
                        'status'    => 'error',
                        'message'   => $bestEmployee['name'] . ' sudah melakukan absen masuk hari ini pukul ' . substr((string) $existing['check_in'], 0, 5) . ' WIB.',
                        'csrf_hash' => csrf_hash(),
                    ]);
                }

                $savedPhoto = $this->saveAttendancePhoto($photoData, $empId, 'in');
                if ($savedPhoto === null) {
                    $db->transRollback();
                    return $this->response->setStatusCode(422)->setJSON([
                        'status'    => 'error',
                        'message'   => 'Gagal memproses foto bukti kamera. Silakan coba lagi.',
                        'csrf_hash' => csrf_hash(),
                    ]);
                }

                $shiftStart  = (string) ($bestEmployee['shift_start'] ?? '09:00:00');
                $lateMinutes = $this->calculateLateMinutes($shiftStart, $nowTime);
                $attStatus   = $lateMinutes > 0 ? 'late' : 'present';
                $nowFull     = date('Y-m-d H:i:s');

                $payload = [
                    'employee_id'         => $empId,
                    'attendance_date'     => $today,
                    'check_in'            => $nowTime,
                    'status'              => $attStatus,
                    'late_minutes'        => $lateMinutes,
                    'check_in_photo'      => $savedPhoto,
                    'face_match_score'    => $matchScore,
                    'verification_method' => 'face_scan',
                    'notes'               => $lateMinutes > 0
                        ? 'Scan wajah masuk (terlambat ' . $lateMinutes . ' menit)'
                        : 'Scan wajah masuk tepat waktu',
                    'recorded_by'         => $currentUid,
                    'updated_at'          => $nowFull,
                ];

                if ($existing) {
                    $db->table('employee_attendances')->where('id', (int) $existing['id'])->update($payload);
                } else {
                    $payload['created_at'] = $nowFull;
                    $db->table('employee_attendances')->insert($payload);
                }

                if ($db->transStatus() === false) {
                    throw new \RuntimeException('DB transaction failed on check-in');
                }
                $db->transCommit();

                $this->recordLog(
                    'Absen masuk scan wajah: ' . $bestEmployee['name'] . ' (' . substr($nowTime, 0, 5) . ', '
                    . ($lateMinutes > 0 ? 'telat ' . $lateMinutes . ' mnt' : 'tepat waktu') . ', skor ' . $matchScore . '%)'
                );

                $msg = $lateMinutes > 0
                    ? 'Absen MASUK ' . $bestEmployee['name'] . ' berhasil (' . substr($nowTime, 0, 5) . ' WIB) — Terlambat ' . $lateMinutes . ' menit.'
                    : 'Absen MASUK ' . $bestEmployee['name'] . ' berhasil (' . substr($nowTime, 0, 5) . ' WIB) — Tepat Waktu!';

                return $this->response->setJSON([
                    'status'        => 'ok',
                    'action'        => 'check_in',
                    'employee_name' => $bestEmployee['name'],
                    'position'      => $bestEmployee['position'],
                    'time'          => substr($nowTime, 0, 5),
                    'att_status'    => $attStatus,
                    'late_minutes'  => $lateMinutes,
                    'match_score'   => $matchScore,
                    'photo_url'     => media_url($savedPhoto),
                    'message'       => $msg,
                    'csrf_hash'     => csrf_hash(),
                ]);
            }

            // Check-Out via Face Scan
            if (! $existing || empty($existing['check_in'])) {
                $db->transRollback();
                return $this->response->setStatusCode(422)->setJSON([
                    'status'    => 'error',
                    'message'   => $bestEmployee['name'] . ' belum melakukan absen masuk hari ini.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }

            if (! empty($existing['check_out'])) {
                $db->transRollback();
                return $this->response->setStatusCode(422)->setJSON([
                    'status'    => 'error',
                    'message'   => $bestEmployee['name'] . ' sudah melengkapi absensi hari ini (Masuk ' . substr((string) $existing['check_in'], 0, 5) . ' · Pulang ' . substr((string) $existing['check_out'], 0, 5) . ').',
                    'csrf_hash' => csrf_hash(),
                ]);
            }

            if ($mode === 'auto') {
                $elapsed = strtotime($today . ' ' . $nowTime) - strtotime($today . ' ' . $existing['check_in']);
                if ($elapsed >= 0 && $elapsed < 60) {
                    $db->transRollback();
                    return $this->response->setStatusCode(422)->setJSON([
                        'status'    => 'error',
                        'message'   => $bestEmployee['name'] . ' baru saja absen masuk pukul ' . substr((string) $existing['check_in'], 0, 5) . ' WIB. Pilih mode "Absen Pulang" jika memang ingin langsung pulang.',
                        'csrf_hash' => csrf_hash(),
                    ]);
                }
            }

            $savedPhoto = $this->saveAttendancePhoto($photoData, $empId, 'out');
            if ($savedPhoto === null) {
                $db->transRollback();
                return $this->response->setStatusCode(422)->setJSON([
                    'status'    => 'error',
                    'message'   => 'Gagal memproses foto bukti pulang. Silakan coba lagi.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }

            $db->table('employee_attendances')->where('id', (int) $existing['id'])->update([
                'check_out'       => $nowTime,
                'check_out_photo' => $savedPhoto,
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('DB transaction failed on check-out');
            }
            $db->transCommit();

            $this->recordLog('Absen pulang scan wajah: ' . $bestEmployee['name'] . ' (' . substr($nowTime, 0, 5) . ', skor ' . $matchScore . '%)');

            return $this->response->setJSON([
                'status'        => 'ok',
                'action'        => 'check_out',
                'employee_name' => $bestEmployee['name'],
                'position'      => $bestEmployee['position'],
                'time'          => substr($nowTime, 0, 5),
                'att_status'    => $existing['status'],
                'late_minutes'  => (int) $existing['late_minutes'],
                'match_score'   => $matchScore,
                'photo_url'     => media_url($savedPhoto),
                'message'       => 'Absen PULANG ' . $bestEmployee['name'] . ' berhasil tercatat pukul ' . substr($nowTime, 0, 5) . ' WIB!',
                'csrf_hash'     => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            if ($savedPhoto !== null) {
                $rawSlug    = (string) (session()->get('tenant_slug') ?? 'default');
                $tenantSlug = preg_replace('/[^a-z0-9\-_]/', '', strtolower($rawSlug)) ?: 'default';
                $abs        = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $tenantSlug . DIRECTORY_SEPARATOR . 'attendance' . DIRECTORY_SEPARATOR . basename($savedPhoto);
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }
            log_message('error', 'Face scan error: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'status'    => 'error',
                'message'   => 'Gagal menyimpan absensi scan wajah. Silakan coba lagi.',
                'csrf_hash' => csrf_hash(),
            ]);
        }
    }

    private function buildReportRows(string $startDate, string $endDate, ?int $employeeId = null, bool $lateOnly = false): array
    {
        $db = \Config\Database::connect();

        $builder = $db->table('employees e')
            ->select("
                e.id, e.employee_code, e.name, e.position, e.shift_start, e.late_penalty_per_day, e.face_enrolled_at,
                SUM(CASE WHEN ea.status = 'present' THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN ea.status = 'late' THEN 1 ELSE 0 END) as late_days,
                SUM(CASE WHEN ea.status = 'permit' THEN 1 ELSE 0 END) as permit_days,
                SUM(CASE WHEN ea.status = 'sick' THEN 1 ELSE 0 END) as sick_days,
                SUM(CASE WHEN ea.status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                COALESCE(SUM(ea.late_minutes), 0) as total_late_minutes
            ", false)
            ->join(
                'employee_attendances ea',
                'ea.employee_id = e.id AND ea.attendance_date >= ' . $db->escape($startDate) . ' AND ea.attendance_date <= ' . $db->escape($endDate),
                'left',
                false
            )
            ->where('e.is_active', 1);

        if ($employeeId !== null && $employeeId > 0) {
            $builder->where('e.id', $employeeId);
        }

        $rows = $builder->groupBy('e.id')
            ->orderBy('total_late_minutes', 'DESC')
            ->orderBy('e.name', 'ASC')
            ->get()
            ->getResultArray();

        $result = [];
        foreach ($rows as $r) {
            $present = (int) ($r['present_days'] ?? 0);
            $late    = (int) ($r['late_days'] ?? 0);
            $totAtt  = $present + $late;
            $totMin  = (int) ($r['total_late_minutes'] ?? 0);
            $avgMin  = $late > 0 ? round($totMin / $late, 1) : 0.0;
            $penalty = round($late * (float) ($r['late_penalty_per_day'] ?? 0), 2);
            $onTime  = $totAtt > 0 ? round(($present / $totAtt) * 100, 1) : 100.0;

            if ($lateOnly && $late === 0 && $totMin === 0) {
                continue;
            }

            $r['present_days']           = $present;
            $r['late_days']              = $late;
            $r['total_attendance_days']  = $totAtt;
            $r['total_late_minutes']     = $totMin;
            $r['avg_late_minutes']       = $avgMin;
            $r['estimated_late_penalty'] = $penalty;
            $r['on_time_rate']           = $onTime;
            $result[]                    = $r;
        }

        return $result;
    }

    public function report()
    {
        if (! $this->isHrAdmin()) {
            return redirect()->to('/admin/employees/attendance')->with('error', 'Akses ditolak: hanya Admin/HR yang dapat melihat rekap keterlambatan.');
        }

        $db         = \Config\Database::connect();
        $empModel   = new EmployeeModel();
        $startDate  = $this->sanitizeDate($this->request->getGet('start_date')) ?? date('Y-m-01');
        $endDate    = $this->sanitizeDate($this->request->getGet('end_date')) ?? date('Y-m-d');
        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }
        $employeeId = (int) ($this->request->getGet('employee_id') ?? 0);
        $lateOnly   = ($this->request->getGet('late_only') === '1');

        $rows = $this->buildReportRows($startDate, $endDate, $employeeId > 0 ? $employeeId : null, $lateOnly);

        $lateLogBuilder = $db->table('employee_attendances ea')
            ->select('ea.*, e.name as employee_name, e.employee_code, e.position, e.shift_start')
            ->join('employees e', 'e.id = ea.employee_id', 'inner')
            ->where('ea.attendance_date >=', $startDate)
            ->where('ea.attendance_date <=', $endDate)
            ->groupStart()
                ->where('ea.status', 'late')
                ->orWhere('ea.late_minutes >', 0)
            ->groupEnd();

        if ($employeeId > 0) {
            $lateLogBuilder->where('ea.employee_id', $employeeId);
        }

        $lateLogs = $lateLogBuilder
            ->orderBy('ea.attendance_date', 'DESC')
            ->orderBy('ea.late_minutes', 'DESC')
            ->limit(200)
            ->get()
            ->getResultArray();

        $summary = [
            'total_employees'    => count($rows),
            'total_attendance'   => 0,
            'total_present'      => 0,
            'total_late_events'  => 0,
            'total_late_minutes' => 0,
            'total_late_penalty' => 0.0,
        ];
        foreach ($rows as $r) {
            $summary['total_attendance']   += (int) $r['total_attendance_days'];
            $summary['total_present']      += (int) $r['present_days'];
            $summary['total_late_events']  += (int) $r['late_days'];
            $summary['total_late_minutes'] += (int) $r['total_late_minutes'];
            $summary['total_late_penalty'] += (float) $r['estimated_late_penalty'];
        }

        return view('admin/employees/attendance_report', [
            'title'       => 'Rekap Absensi & Keterlambatan',
            'rows'        => $rows,
            'late_logs'   => $lateLogs,
            'summary'     => $summary,
            'employees'   => $empModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
            'employee_id' => $employeeId,
            'late_only'   => $lateOnly,
            'start_date'  => $startDate,
            'end_date'    => $endDate,
            'setting'     => $this->getShopSetting(),
        ]);
    }

    public function exportCsv()
    {
        if (! $this->isHrAdmin()) {
            return redirect()->to('/admin/employees/attendance')->with('error', 'Akses ditolak.');
        }

        $startDate  = $this->sanitizeDate($this->request->getGet('start_date')) ?? date('Y-m-01');
        $endDate    = $this->sanitizeDate($this->request->getGet('end_date')) ?? date('Y-m-d');
        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }
        $employeeId = (int) ($this->request->getGet('employee_id') ?? 0);
        $lateOnly   = ($this->request->getGet('late_only') === '1');
        $rows       = $this->buildReportRows($startDate, $endDate, $employeeId > 0 ? $employeeId : null, $lateOnly);

        $headers = [
            'Kode',
            'Nama Pegawai',
            'Jabatan',
            'Jadwal Masuk',
            'Total Hadir',
            'Hadir Tepat',
            'Frekuensi Telat',
            'Total Menit Telat',
            'Rata-rata Telat (Menit)',
            'Estimasi Potongan Telat (Rp)',
            'Ketepatan Waktu (%)',
        ];
        $csvRows = [];
        foreach ($rows as $r) {
            $csvRows[] = [
                $r['employee_code'],
                $r['name'],
                $r['position'],
                substr((string) $r['shift_start'], 0, 5),
                (int) $r['total_attendance_days'],
                (int) $r['present_days'],
                (int) $r['late_days'],
                (int) $r['total_late_minutes'],
                $r['avg_late_minutes'],
                round((float) $r['estimated_late_penalty'], 0),
                $r['on_time_rate'],
            ];
        }

        return $this->csvResponse("rekap-keterlambatan-{$startDate}-sd-{$endDate}.csv", $headers, $csvRows);
    }
}
