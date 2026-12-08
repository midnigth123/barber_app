<?php

namespace App\Controllers\Admin\HR;

use App\Controllers\BaseController;
use App\Models\EmployeeModel;

class MediaController extends BaseController
{
    /**
     * Serve tenant-isolated employee face & attendance photos behind auth + RBAC.
     */
    public function show(string $type, string $filename)
    {
        $type = strtolower(trim($type));
        if (! in_array($type, ['faces', 'attendance'], true)) {
            return $this->response->setStatusCode(404)->setBody('Not Found');
        }

        if (! preg_match('/^[a-zA-Z0-9._\-]+$/', $filename) || str_contains($filename, '..')) {
            return $this->response->setStatusCode(400)->setBody('Invalid filename');
        }

        // Non-HR users (attendance_self only) may only access their own employee media
        if (! $this->hasPermission('employees')) {
            $empModel = new EmployeeModel();
            $myEmp    = $empModel->select('id')->where('user_id', (int) session()->get('id'))->first();
            if (! $myEmp) {
                return $this->response->setStatusCode(403)->setBody('Forbidden');
            }
            $empId = (int) $myEmp['id'];
            $owned = str_starts_with($filename, 'emp_' . $empId . '_')
                || str_contains($filename, '_emp' . $empId . '_');
            if (! $owned) {
                return $this->response->setStatusCode(403)->setBody('Forbidden');
            }
        }

        $rawSlug    = (string) (session()->get('tenant_slug') ?? 'default');
        $tenantSlug = preg_replace('/[^a-z0-9\-_]/', '', strtolower($rawSlug)) ?: 'default';

        $privatePath = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $tenantSlug . DIRECTORY_SEPARATOR . $type . DIRECTORY_SEPARATOR . $filename;
        $legacyPath  = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . $type . DIRECTORY_SEPARATOR . $filename;

        $targetPath = is_file($privatePath) ? $privatePath : (is_file($legacyPath) ? $legacyPath : null);
        if ($targetPath === null) {
            return $this->response->setStatusCode(404)->setBody('Not Found');
        }

        $ext  = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png'  => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        $content = @file_get_contents($targetPath);
        if ($content === false) {
            return $this->response->setStatusCode(500)->setBody('Unable to read media');
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=3600')
            ->setBody($content);
    }
}
