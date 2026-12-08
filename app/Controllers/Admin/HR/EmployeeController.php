<?php

namespace App\Controllers\Admin\HR;

use App\Controllers\BaseController;
use App\Models\EmployeeModel;
use App\Models\UserModel;

class EmployeeController extends BaseController
{
    public function index()
    {
        $db        = \Config\Database::connect();
        $userModel = new UserModel();

        // Exclude LONGTEXT face_descriptor and user password hashes from list payload
        $employees = $db->table('employees e')
            ->select("e.id, e.user_id, e.employee_code, e.name, e.position, e.phone, e.join_date, e.base_salary, e.allowance, e.shift_start, e.shift_end, e.late_penalty_per_day, e.absent_penalty_per_day, e.overtime_rate_per_hour, e.is_active, e.face_photo, e.face_enrolled_at, (e.face_descriptor IS NOT NULL AND e.face_descriptor != '') as has_face, u.username, u.role as user_role", false)
            ->join('users u', 'u.id = e.user_id', 'left')
            ->orderBy('e.is_active', 'DESC')
            ->orderBy('e.name', 'ASC')
            ->get()
            ->getResultArray();

        $users = $userModel
            ->select('id, name, username, role')
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();

        return view('admin/employees/index', [
            'title'     => 'Data Pegawai & Skema Gaji',
            'employees' => $employees,
            'users'     => $users,
        ]);
    }

    public function store()
    {
        $rules = [
            'name'                   => 'required|min_length[2]|max_length[120]',
            'position'               => 'required|max_length[80]',
            'user_id'                => 'permit_empty|is_natural_no_zero|is_unique[employees.user_id]',
            'phone'                  => 'permit_empty|max_length[30]',
            'join_date'              => 'permit_empty|valid_date[Y-m-d]',
            'base_salary'            => 'required',
            'allowance'              => 'permit_empty',
            'late_penalty_per_day'   => 'permit_empty',
            'absent_penalty_per_day' => 'permit_empty',
            'overtime_rate_per_hour' => 'permit_empty',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/employees')->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $model = new EmployeeModel();
        $code  = 'EMP-' . date('ym') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $name  = trim((string) $this->request->getPost('name'));

        $model->insert([
            'user_id'                => $this->request->getPost('user_id') ? (int) $this->request->getPost('user_id') : null,
            'employee_code'          => $code,
            'name'                   => $name,
            'position'               => trim((string) $this->request->getPost('position')),
            'phone'                  => trim((string) ($this->request->getPost('phone') ?? '')) ?: null,
            'join_date'              => $this->sanitizeDate($this->request->getPost('join_date')) ?? date('Y-m-d'),
            'base_salary'            => max(0, $this->parseAmountInput($this->request->getPost('base_salary'))),
            'allowance'              => max(0, $this->parseAmountInput($this->request->getPost('allowance') ?? 0)),
            'shift_start'            => trim((string) ($this->request->getPost('shift_start') ?: '09:00')) . ':00',
            'shift_end'              => trim((string) ($this->request->getPost('shift_end') ?: '18:00')) . ':00',
            'late_penalty_per_day'   => max(0, $this->parseAmountInput($this->request->getPost('late_penalty_per_day') ?? 10000)),
            'absent_penalty_per_day' => max(0, $this->parseAmountInput($this->request->getPost('absent_penalty_per_day') ?? 50000)),
            'overtime_rate_per_hour' => max(0, $this->parseAmountInput($this->request->getPost('overtime_rate_per_hour') ?? 20000)),
            'is_active'              => 1,
        ]);

        $this->recordLog('Menambahkan data pegawai baru: ' . $name . ' (' . $code . ')');

        return redirect()->to('/admin/employees')->with('success', 'Data pegawai ' . $name . ' berhasil ditambahkan!');
    }

    public function update($id)
    {
        $id       = (int) $id;
        $model    = new EmployeeModel();
        $existing = $model->find($id);

        if (! $existing) {
            return redirect()->to('/admin/employees')->with('error', 'Data pegawai tidak ditemukan.');
        }

        $rules = [
            'name'     => 'required|min_length[2]|max_length[120]',
            'position' => 'required|max_length[80]',
            'user_id'  => "permit_empty|is_natural_no_zero|is_unique[employees.user_id,id,{$id}]",
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/employees')->with('error', implode(' ', $this->validator->getErrors()));
        }

        $shiftStart = trim((string) ($this->request->getPost('shift_start') ?: '09:00'));
        $shiftEnd   = trim((string) ($this->request->getPost('shift_end') ?: '18:00'));
        if (strlen($shiftStart) === 5) {
            $shiftStart .= ':00';
        }
        if (strlen($shiftEnd) === 5) {
            $shiftEnd .= ':00';
        }

        $name = trim((string) $this->request->getPost('name'));
        $model->update($id, [
            'user_id'                => $this->request->getPost('user_id') ? (int) $this->request->getPost('user_id') : null,
            'name'                   => $name,
            'position'               => trim((string) $this->request->getPost('position')),
            'phone'                  => trim((string) ($this->request->getPost('phone') ?? '')) ?: null,
            'join_date'              => $this->sanitizeDate($this->request->getPost('join_date')) ?? $existing['join_date'],
            'base_salary'            => max(0, $this->parseAmountInput($this->request->getPost('base_salary'))),
            'allowance'              => max(0, $this->parseAmountInput($this->request->getPost('allowance') ?? 0)),
            'shift_start'            => $shiftStart,
            'shift_end'              => $shiftEnd,
            'late_penalty_per_day'   => max(0, $this->parseAmountInput($this->request->getPost('late_penalty_per_day') ?? 0)),
            'absent_penalty_per_day' => max(0, $this->parseAmountInput($this->request->getPost('absent_penalty_per_day') ?? 0)),
            'overtime_rate_per_hour' => max(0, $this->parseAmountInput($this->request->getPost('overtime_rate_per_hour') ?? 0)),
        ]);

        $this->recordLog('Memperbarui data pegawai: ' . $name);

        return redirect()->to('/admin/employees')->with('success', 'Data pegawai ' . $name . ' berhasil diperbarui!');
    }

    public function delete($id)
    {
        $id       = (int) $id;
        $model    = new EmployeeModel();
        $existing = $model->find($id);

        if (! $existing) {
            return redirect()->to('/admin/employees')->with('error', 'Data pegawai tidak ditemukan.');
        }

        $newStatus = ((int) $existing['is_active'] === 1) ? 0 : 1;
        $model->update($id, ['is_active' => $newStatus]);

        $label = $newStatus === 1 ? 'Mengaktifkan kembali' : 'Menonaktifkan';
        $this->recordLog($label . ' pegawai: ' . $existing['name']);

        return redirect()->to('/admin/employees')->with('success', $label . ' pegawai "' . $existing['name'] . '" berhasil!');
    }

    public function enrollFace($id)
    {
        $id       = (int) $id;
        $model    = new EmployeeModel();
        $employee = $model->find($id);

        if (! $employee) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'    => 'error',
                'message'   => 'Data pegawai tidak ditemukan.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $rawDescriptor = (string) ($this->request->getPost('descriptor') ?? '');
        $decoded       = json_decode($rawDescriptor, true);

        if (! is_array($decoded) || count($decoded) !== 128) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'    => 'error',
                'message'   => 'Data biometrik wajah tidak valid (harus 128 dimensi). Silakan scan ulang.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $descriptor = [];
        foreach ($decoded as $val) {
            if (! is_numeric($val) || ! is_finite((float) $val)) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'    => 'error',
                    'message'   => 'Data vektor wajah rusak. Silakan ulangi pendaftaran wajah.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            $descriptor[] = round((float) $val, 6);
        }

        $photoData = (string) ($this->request->getPost('photo') ?? '');
        $savedPath = $employee['face_photo'] ?? null;

        if ($photoData !== '') {
            if (! preg_match('/^data:image\/(jpeg|jpg|png);base64,(.+)$/i', $photoData, $m)) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'    => 'error',
                    'message'   => 'Format foto wajah harus JPEG atau PNG.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }

            $binary = base64_decode($m[2], true);
            if ($binary === false || strlen($binary) > 2 * 1024 * 1024 || @getimagesizefromstring($binary) === false) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'    => 'error',
                    'message'   => 'File gambar wajah tidak valid atau melebihi 2MB.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }

            $rawSlug    = (string) (session()->get('tenant_slug') ?? 'default');
            $tenantSlug = preg_replace('/[^a-z0-9\-_]/', '', strtolower($rawSlug)) ?: 'default';
            $uploadDir  = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $tenantSlug . DIRECTORY_SEPARATOR . 'faces';
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $ext      = strtolower($m[1]) === 'png' ? 'png' : 'jpg';
            $fileName = 'emp_' . $id . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            if (@file_put_contents($uploadDir . DIRECTORY_SEPARATOR . $fileName, $binary) === false) {
                log_message('error', 'Failed to write enrolled face photo: ' . $fileName);
                return $this->response->setStatusCode(500)->setJSON([
                    'status'    => 'error',
                    'message'   => 'Gagal menyimpan file foto wajah ke server.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }

            if (! empty($employee['face_photo'])) {
                $oldBase    = basename((string) $employee['face_photo']);
                $oldPrivate = $uploadDir . DIRECTORY_SEPARATOR . $oldBase;
                $oldLegacy  = FCPATH . ltrim((string) $employee['face_photo'], '/');
                if (is_file($oldPrivate)) {
                    @unlink($oldPrivate);
                }
                if (is_file($oldLegacy)) {
                    @unlink($oldLegacy);
                }
            }

            $savedPath = 'private/faces/' . $fileName;
        }

        $now = date('Y-m-d H:i:s');
        $model->update($id, [
            'face_descriptor'  => json_encode($descriptor),
            'face_photo'       => $savedPath,
            'face_enrolled_at' => $now,
        ]);

        $this->recordLog('Mendaftarkan data wajah pegawai: ' . $employee['name'] . ' (' . $employee['employee_code'] . ')');

        return $this->response->setJSON([
            'status'      => 'ok',
            'message'     => 'Data wajah ' . $employee['name'] . ' berhasil didaftarkan! Sekarang dapat digunakan untuk absensi scan wajah.',
            'photo_url'   => $savedPath ? media_url($savedPath) : null,
            'enrolled_at' => date('d M Y H:i', strtotime($now)),
            'csrf_hash'   => csrf_hash(),
        ]);
    }

    public function resetFace($id)
    {
        $id       = (int) $id;
        $model    = new EmployeeModel();
        $employee = $model->find($id);

        if (! $employee) {
            return redirect()->to('/admin/employees')->with('error', 'Data pegawai tidak ditemukan.');
        }

        if (! empty($employee['face_photo'])) {
            $rawSlug    = (string) (session()->get('tenant_slug') ?? 'default');
            $tenantSlug = preg_replace('/[^a-z0-9\-_]/', '', strtolower($rawSlug)) ?: 'default';
            $oldPrivate = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $tenantSlug . DIRECTORY_SEPARATOR . 'faces' . DIRECTORY_SEPARATOR . basename((string) $employee['face_photo']);
            $oldLegacy  = FCPATH . ltrim((string) $employee['face_photo'], '/');
            if (is_file($oldPrivate)) {
                @unlink($oldPrivate);
            }
            if (is_file($oldLegacy)) {
                @unlink($oldLegacy);
            }
        }

        $model->update($id, [
            'face_descriptor'  => null,
            'face_photo'       => null,
            'face_enrolled_at' => null,
        ]);

        $this->recordLog('Mereset data wajah pegawai: ' . $employee['name']);

        return redirect()->to('/admin/employees')->with('success', 'Data biometrik wajah ' . $employee['name'] . ' telah dihapus.');
    }
}
