<?php

namespace App\Controllers\Admin\Master;

use App\Controllers\BaseController;
use App\Models\ExpenseModel;

class Expenses extends BaseController
{
    public function index()
    {
        $db        = \Config\Database::connect();
        $startDate = $this->sanitizeDate($this->request->getGet('start_date'));
        $endDate   = $this->sanitizeDate($this->request->getGet('end_date'));

        $builder = $db->table('expenses e')
            ->select('e.*, u.name as created_by_name')
            ->join('users u', 'u.id = e.user_id', 'left');

        if ($startDate) {
            $builder->where('e.expense_date >=', $startDate);
        }
        if ($endDate) {
            $builder->where('e.expense_date <=', $endDate);
        }

        $expenses = $builder->orderBy('e.expense_date', 'DESC')
            ->orderBy('e.id', 'DESC')
            ->get()
            ->getResultArray();

        $totalExpense = 0.0;
        foreach ($expenses as $row) {
            $totalExpense += (float) $row['amount'];
        }

        return view('admin/products/expenses', [
            'title'        => 'Manajemen Pengeluaran',
            'expenses'     => $expenses,
            'totalExpense' => $totalExpense,
            'start_date'   => $startDate,
            'end_date'     => $endDate,
        ]);
    }

    public function store()
    {
        $rules = [
            'expense_date' => 'required|valid_date[Y-m-d]',
            'title'        => 'required|min_length[2]|max_length[150]',
            'category'     => 'required|max_length[50]',
            'amount'       => 'required',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/products/expenses')->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $amount = $this->parseAmountInput($this->request->getPost('amount'));
        if ($amount <= 0) {
            return redirect()->to('/admin/products/expenses')->withInput()->with('error', 'Nominal pengeluaran harus lebih besar dari 0.');
        }

        $expenseModel = new ExpenseModel();
        $title        = trim((string) $this->request->getPost('title'));

        $expenseModel->insert([
            'user_id'      => session()->get('id'),
            'expense_date' => (string) $this->request->getPost('expense_date'),
            'title'        => $title,
            'category'     => trim((string) $this->request->getPost('category')),
            'amount'       => $amount,
            'description'  => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
        ]);

        $this->recordLog('Menambahkan pengeluaran: ' . $title . ' (Rp ' . number_format($amount, 0, ',', '.') . ')');

        return redirect()->to('/admin/products/expenses')->with('success', 'Data pengeluaran berhasil ditambahkan.');
    }

    public function update($id)
    {
        $id           = (int) $id;
        $expenseModel = new ExpenseModel();
        $existing     = $expenseModel->find($id);

        if (! $existing) {
            return redirect()->to('/admin/products/expenses')->with('error', 'Data pengeluaran tidak ditemukan.');
        }

        $rules = [
            'expense_date' => 'required|valid_date[Y-m-d]',
            'title'        => 'required|min_length[2]|max_length[150]',
            'category'     => 'required|max_length[50]',
            'amount'       => 'required',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/products/expenses')->with('error', implode(' ', $this->validator->getErrors()));
        }

        $amount = $this->parseAmountInput($this->request->getPost('amount'));
        if ($amount <= 0) {
            return redirect()->to('/admin/products/expenses')->with('error', 'Nominal pengeluaran harus lebih besar dari 0.');
        }

        $title = trim((string) $this->request->getPost('title'));

        $expenseModel->update($id, [
            'expense_date' => (string) $this->request->getPost('expense_date'),
            'title'        => $title,
            'category'     => trim((string) $this->request->getPost('category')),
            'amount'       => $amount,
            'description'  => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
        ]);

        $this->recordLog('Memperbarui pengeluaran: ' . $title . ' (Rp ' . number_format($amount, 0, ',', '.') . ')');

        return redirect()->to('/admin/products/expenses')->with('success', 'Data pengeluaran berhasil diperbarui.');
    }

    public function delete($id)
    {
        $id           = (int) $id;
        $expenseModel = new ExpenseModel();
        $existing     = $expenseModel->find($id);

        if (! $existing) {
            return redirect()->to('/admin/products/expenses')->with('error', 'Data pengeluaran tidak ditemukan.');
        }

        $expenseModel->delete($id);
        $this->recordLog('Menghapus pengeluaran: ' . $existing['title'] . ' (Rp ' . number_format((float) $existing['amount'], 0, ',', '.') . ')');

        return redirect()->to('/admin/products/expenses')->with('success', 'Data pengeluaran berhasil dihapus.');
    }
}
