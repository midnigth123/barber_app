<?php

namespace App\Models;

use CodeIgniter\Model;

class ExpenseReportModel extends Model
{
    protected $table            = 'expenses';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'user_id',
        'expense_date',
        'title',
        'category',
        'amount',
        'description',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getFilteredExpenses(?string $startDate = null, ?string $endDate = null): array
    {
        $builder = $this->select('expenses.*, users.name as created_by_name')
            ->join('users', 'users.id = expenses.user_id', 'left');

        if (! empty($startDate)) {
            $builder->where('expenses.expense_date >=', $startDate);
        }
        if (! empty($endDate)) {
            $builder->where('expenses.expense_date <=', $endDate);
        }

        return $builder->orderBy('expenses.expense_date', 'DESC')
            ->orderBy('expenses.id', 'DESC')
            ->findAll();
    }
}
