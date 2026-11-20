<?php

namespace App\Controllers\Admin\User;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use App\Models\UserModel;

class LogController extends BaseController
{
    public function index()
    {
        $logModel  = new ActivityLogModel();
        $userModel = new UserModel();

        $startDate = $this->sanitizeDate($this->request->getGet('start_date'));
        $endDate   = $this->sanitizeDate($this->request->getGet('end_date'));
        $userId    = $this->request->getGet('user_id');
        $keyword   = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $logModel->select('activity_logs.*, users.name as user_name, users.role')
            ->join('users', 'users.id = activity_logs.user_id', 'left');

        if ($startDate) {
            $builder->where('activity_logs.created_at >=', $startDate . ' 00:00:00');
        }
        if ($endDate) {
            $builder->where('activity_logs.created_at <=', $endDate . ' 23:59:59');
        }
        if ($userId !== null && $userId !== '') {
            $builder->where('activity_logs.user_id', (int) $userId);
        }
        if ($keyword !== '') {
            $builder->groupStart()
                ->like('activity_logs.activity', $keyword)
                ->orLike('users.name', $keyword)
                ->orLike('activity_logs.ip_address', $keyword)
                ->groupEnd();
        }

        $logs  = $builder->orderBy('activity_logs.created_at', 'DESC')->paginate(25, 'logs');
        $pager = $logModel->pager;

        return view('admin/users/logs', [
            'title'      => 'Log Aktivitas Sistem',
            'logs'       => $logs,
            'pager'      => $pager,
            'users'      => $userModel->orderBy('name', 'ASC')->findAll(),
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'user_id'    => $userId,
            'keyword'    => $keyword,
        ]);
    }
}
