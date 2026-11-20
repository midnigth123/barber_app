<?php

namespace App\Models;

use CodeIgniter\Model;

class TenantModel extends Model
{
    /**
     * Always query the central Landlord database regardless of active tenant switch.
     */
    protected $DBGroup       = 'landlord';
    protected $table         = 'tenants';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tenant_code',
        'slug',
        'name',
        'owner_name',
        'owner_email',
        'phone',
        'db_hostname',
        'db_port',
        'db_name',
        'db_username',
        'db_password',
        'plan',
        'max_users',
        'max_products',
        'status',
        'trial_ends_at',
        'subscription_ends_at',
        'is_default',
    ];

    public const PLAN_DEFAULTS = [
        'starter'    => ['label' => 'Starter',    'max_users' => 5,   'max_products' => 100],
        'pro'        => ['label' => 'Pro',        'max_users' => 20,  'max_products' => 1000],
        'enterprise' => ['label' => 'Enterprise', 'max_users' => 999, 'max_products' => 99999],
    ];
}
