<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\SettingModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected $helpers = ['form', 'url'];

    /**
     * Per-request memoized shop settings to avoid duplicate queries across controllers & layout.
     */
    protected static ?array $cachedShopSetting = null;
    protected static ?string $cachedShopDb     = null;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    /**
     * Centralized permission check (admin always passes; otherwise matches any listed permission).
     */
    protected function hasPermission(string ...$perms): bool
    {
        $role = strtolower((string) session()->get('role'));
        if ($role === 'admin') {
            return true;
        }

        $granted = session()->get('permissions');
        if (! is_array($granted)) {
            return false;
        }

        foreach ($perms as $p) {
            if (in_array($p, $granted, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Centralized audit trail logger.
     * During Superadmin tenant impersonation, avoid cross-DB user_id collision by storing user_id = null
     * and prefixing the activity with [SUPERADMIN: @username].
     */
    protected function recordLog(string $activity, ?int $userId = null): void
    {
        try {
            $isImpersonating = (bool) session()->get('superadmin_impersonating');
            $resolvedUserId  = $userId;
            $resolvedText    = $activity;

            if ($isImpersonating && $userId === null) {
                $resolvedUserId = null;
                $actor          = (string) (session()->get('username') ?? 'superadmin');
                $resolvedText   = '[SUPERADMIN: @' . $actor . '] ' . $activity;
            } elseif ($resolvedUserId === null) {
                $resolvedUserId = session()->get('id') ? (int) session()->get('id') : null;
            }

            $logModel = new ActivityLogModel();
            $logModel->insert([
                'user_id'    => $resolvedUserId,
                'activity'   => mb_substr($resolvedText, 0, 255),
                'ip_address' => $this->request->getIPAddress(),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Failed to record activity log: ' . $e->getMessage());
        }
    }

    /**
     * Fetch shop settings with per-request DB-aware memoization and safe fallback defaults.
     */
    protected function getShopSetting(bool $forceRefresh = false): array
    {
        $activeDb = '';
        try {
            $activeDb = (string) \Config\Database::connect()->getDatabase();
        } catch (\Throwable $e) {
            $activeDb = '';
        }

        if (! $forceRefresh && self::$cachedShopSetting !== null && self::$cachedShopDb === $activeDb) {
            return self::$cachedShopSetting;
        }

        $settingModel = new SettingModel();
        $setting      = $settingModel->find(1);

        $merged = array_merge([
            'id'             => 1,
            'shop_name'      => 'Barber App',
            'address'        => '-',
            'phone'          => '-',
            'social_media'   => '',
            'ppn_percentage' => 0.00,
            'receipt_footer' => 'Terima kasih atas kunjungan Anda!',
            'logo'           => null,
        ], is_array($setting) ? $setting : []);

        self::$cachedShopSetting = $merged;
        self::$cachedShopDb      = $activeDb;

        return $merged;
    }

    /**
     * Safely parse numeric / currency input without 1000x corruption on 0.xxx decimals.
     */
    protected function parseAmountInput($raw): float
    {
        $str = trim((string) ($raw ?? '0'));
        if ($str === '') {
            return 0.0;
        }

        // Remove currency symbols and spaces
        $str = preg_replace('/[^0-9,.\-]/', '', $str) ?? '0';

        // Both '.' and ',' -> Indonesian format ('.' thousands, ',' decimal)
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
        } elseif (preg_match('/^\-?[1-9]\d{0,2}\.\d{3}$/', $str)) {
            // Thousand format like 50.000 or 200.000 (explicitly excludes 0.xxx decimals like 0.050)
            $str = str_replace('.', '', $str);
        }

        return (float) $str;
    }

    /**
     * Neutralize spreadsheet CSV formula injection (CWE-1236) on exported string cells.
     */
    protected function sanitizeCsvCell($value)
    {
        if (! is_string($value) || $value === '' || is_numeric($value)) {
            return $value;
        }

        $first = $value[0];
        if (in_array($first, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * Return a UTF-8 BOM CSV download response with formula-injection protection & safe filename.
     */
    protected function csvResponse(string $filename, array $headers, array $rows): ResponseInterface
    {
        $safeFilename = preg_replace('/[^a-zA-Z0-9._\-]/', '_', basename($filename)) ?: 'export.csv';

        $fp = fopen('php://temp', 'r+');
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, array_map([$this, 'sanitizeCsvCell'], $headers), ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($fp, array_map([$this, 'sanitizeCsvCell'], $row), ',', '"', '');
        }
        rewind($fp);
        $csv = stream_get_contents($fp);
        fclose($fp);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $safeFilename . '"')
            ->setBody((string) $csv);
    }

    /**
     * Validate calendar-valid YYYY-MM-DD date string or return null.
     */
    protected function sanitizeDate(?string $date): ?string
    {
        $date = trim((string) ($date ?? ''));
        if ($date === '' || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
            return null;
        }

        if (! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return $date;
    }
}
