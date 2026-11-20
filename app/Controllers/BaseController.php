<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\SettingModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected $helpers = ['form', 'url'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    /**
     * Centralized audit trail logger.
     */
    protected function recordLog(string $activity, ?int $userId = null): void
    {
        try {
            $logModel = new ActivityLogModel();
            $logModel->insert([
                'user_id'    => $userId ?? session()->get('id'),
                'activity'   => mb_substr($activity, 0, 255),
                'ip_address' => $this->request->getIPAddress(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Failed to record activity log: ' . $e->getMessage());
        }
    }

    /**
     * Fetch shop settings with safe fallback defaults.
     */
    protected function getShopSetting(): array
    {
        $settingModel = new SettingModel();
        $setting      = $settingModel->find(1);

        return array_merge([
            'id'             => 1,
            'shop_name'      => 'Barber App',
            'address'        => '-',
            'phone'          => '-',
            'social_media'   => '',
            'ppn_percentage' => 0.00,
            'receipt_footer' => 'Terima kasih atas kunjungan Anda!',
            'logo'           => null,
        ], is_array($setting) ? $setting : []);
    }

    /**
     * Safely parse numeric / currency input without 100x decimal corruption.
     */
    protected function parseAmountInput($raw): float
    {
        $str = trim((string) ($raw ?? '0'));
        if ($str === '') {
            return 0.0;
        }

        // Remove currency symbols and spaces
        $str = preg_replace('/[^0-9,.\-]/', '', $str) ?? '0';

        // If string contains both '.' and ',' -> assume '.' is thousand sep and ',' is decimal (Indonesian)
        if (str_contains($str, '.') && str_contains($str, ',')) {
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);
        } elseif (str_contains($str, ',') && ! str_contains($str, '.')) {
            // Single comma with 1-2 trailing digits -> decimal; otherwise thousand separator
            if (preg_match('/,\d{1,2}$/', $str)) {
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif (substr_count($str, '.') > 1) {
            // Multiple dots like 1.500.000 -> thousand separators
            $str = str_replace('.', '', $str);
        } elseif (preg_match('/^\-?\d{1,3}\.\d{3}$/', $str)) {
            // Exact thousand format like 50.000 -> strip dot (whereas 50000.00 has 2 decimals and is preserved)
            $str = str_replace('.', '', $str);
        }

        return (float) $str;
    }

    /**
     * Return a UTF-8 BOM CSV download response for Excel compatibility.
     */
    protected function csvResponse(string $filename, array $headers, array $rows): ResponseInterface
    {
        $fp = fopen('php://temp', 'r+');
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, $headers, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($fp, $row, ',', '"', '');
        }
        rewind($fp);
        $csv = stream_get_contents($fp);
        fclose($fp);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody((string) $csv);
    }

    /**
     * Validate YYYY-MM-DD date string or return null.
     */
    protected function sanitizeDate(?string $date): ?string
    {
        $date = trim((string) ($date ?? ''));
        if ($date === '') {
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }
        return null;
    }
}
