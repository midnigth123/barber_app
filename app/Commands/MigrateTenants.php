<?php

namespace App\Commands;

use App\Libraries\TenantManager;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class MigrateTenants extends BaseCommand
{
    protected $group       = 'SaaS';
    protected $name        = 'tenants:migrate';
    protected $description = 'Menjalankan migrasi database ke seluruh tenant SaaS yang terdaftar.';

    public function run(array $params)
    {
        CLI::write('Menjalankan migrasi ke seluruh database tenant SaaS...', 'yellow');

        $results = TenantManager::migrateAllTenants();
        if ($results === []) {
            CLI::write('Belum ada tenant terdaftar.', 'red');
            return;
        }

        foreach ($results as $r) {
            if ($r['status'] === 'ok') {
                CLI::write("  [OK]    {$r['slug']} ({$r['db']})", 'green');
            } else {
                CLI::write("  [ERROR] {$r['slug']} ({$r['db']}): {$r['message']}", 'red');
            }
        }

        CLI::write('Selesai memproses ' . count($results) . ' tenant.', 'cyan');
    }
}
