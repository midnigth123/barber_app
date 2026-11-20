<?php

namespace App\Models;

use CodeIgniter\Model;

class ServiceQueueModel extends Model
{
    protected $table            = 'service_queues';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'queue_code',
        'queue_type',
        'customer_name',
        'customer_phone',
        'service_id',
        'barber_id',
        'scheduled_at',
        'status',
        'notes',
        'transaction_id',
        'created_by',
    ];
}
