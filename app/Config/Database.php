<?php

namespace Config;

use CodeIgniter\Database\Config;

class Database extends Config
{
    public string $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;

    public string $defaultGroup = 'default';

    /**
     * Active Tenant connection (dynamically switched per request by TenantFilter).
     */
    public array $default = [
        'DSN'          => '',
        'hostname'     => 'localhost',
        'username'     => '',
        'password'     => '',
        'database'     => '',
        'DBDriver'     => 'MySQLi',
        'DBPrefix'     => '',
        'pConnect'     => false,
        'DBDebug'      => true,
        'charset'      => 'utf8mb4',
        'DBCollat'     => 'utf8mb4_general_ci',
        'swapPre'      => '',
        'encrypt'      => false,
        'compress'     => false,
        'strictOn'     => false,
        'failover'     => [],
        'port'         => 3306,
        'numberNative' => false,
        'foundRows'    => false,
        'dateFormat'   => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    /**
     * Central SaaS Landlord connection (always stays pinned to master db_barber).
     */
    public array $landlord = [];

    public array $tests = [
        'DSN'         => '',
        'hostname'    => '127.0.0.1',
        'username'    => '',
        'password'    => '',
        'database'    => ':memory:',
        'DBDriver'    => 'SQLite3',
        'DBPrefix'    => 'db_',
        'pConnect'    => false,
        'DBDebug'     => true,
        'charset'     => 'utf8',
        'DBCollat'    => '',
        'swapPre'     => '',
        'encrypt'     => false,
        'compress'    => false,
        'strictOn'    => true,
        'failover'    => [],
        'port'        => 3306,
        'foreignKeys' => true,
        'busyTimeout' => 1000,
        'synchronous' => null,
        'dateFormat'  => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    public function __construct()
    {
        parent::__construct();

        // Only expose verbose SQL errors outside production
        $this->default['DBDebug'] = (ENVIRONMENT !== 'production');

        // Snapshot initial .env connection as immutable landlord config
        if ($this->landlord === []) {
            $this->landlord = $this->default;
        }

        if (ENVIRONMENT === 'testing') {
            $this->defaultGroup = 'tests';
        }
    }

    /**
     * Dynamically switch the shared 'default' database connection to an isolated tenant database.
     */
    public static function switchTenantDatabase(
        string $dbName,
        ?string $hostname = null,
        ?int $port = null,
        ?string $username = null,
        ?string $password = null
    ): void {
        $dbConfig = config(self::class);
        $base     = $dbConfig->landlord !== [] ? $dbConfig->landlord : $dbConfig->default;

        $target             = $base;
        $target['database'] = $dbName;
        if (! empty($hostname)) {
            $target['hostname'] = $hostname;
        }
        if (! empty($port)) {
            $target['port'] = (int) $port;
        }
        if ($username !== null && $username !== '') {
            $target['username'] = $username;
        }
        if ($password !== null && $password !== '') {
            $target['password'] = $password;
        }

        // Skip reconnect only if every connection parameter matches the exact same tenant DB
        if (
            isset(static::$instances['default'])
            && ($dbConfig->default['database'] ?? '') === $target['database']
            && ($dbConfig->default['hostname'] ?? '') === $target['hostname']
            && (int) ($dbConfig->default['port'] ?? 3306) === (int) ($target['port'] ?? 3306)
            && ($dbConfig->default['username'] ?? '') === ($target['username'] ?? '')
            && ($dbConfig->default['password'] ?? '') === ($target['password'] ?? '')
        ) {
            return;
        }

        if (isset(static::$instances['default'])) {
            try {
                static::$instances['default']->close();
            } catch (\Throwable $e) {
                log_message('warning', 'Database::switchTenantDatabase close error: ' . $e->getMessage());
            }
            unset(static::$instances['default']);
        }

        $dbConfig->default = $target;
    }

    /**
     * Reset the 'default' connection back to the central Landlord database.
     */
    public static function resetToLandlord(): void
    {
        $dbConfig = config(self::class);
        if ($dbConfig->landlord !== []) {
            static::switchTenantDatabase(
                (string) $dbConfig->landlord['database'],
                (string) $dbConfig->landlord['hostname'],
                (int) $dbConfig->landlord['port'],
                (string) $dbConfig->landlord['username'],
                (string) $dbConfig->landlord['password']
            );
        }
    }
}
