<?php

namespace App\Controllers\Admin\Master;

use App\Controllers\BaseController;
use App\Models\VoucherModel;

class VoucherController extends BaseController
{
    public function index()
    {
        $model = new VoucherModel();

        return view('admin/vouchers/index', [
            'title'    => 'Voucher & Promo Diskon POS',
            'vouchers' => $model->orderBy('is_active', 'DESC')->orderBy('id', 'DESC')->findAll(),
        ]);
    }

    public function store()
    {
        $rules = [
            'code'           => 'required|alpha_dash|min_length[3]|max_length[40]|is_unique[vouchers.code]',
            'name'           => 'required|min_length[2]|max_length[120]',
            'discount_type'  => 'required|in_list[percent,fixed]',
            'discount_value' => 'required',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/vouchers')->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $type  = (string) $this->request->getPost('discount_type');
        $value = $this->parseAmountInput($this->request->getPost('discount_value'));
        if ($value <= 0) {
            return redirect()->to('/admin/vouchers')->withInput()->with('error', 'Nominal atau persentase diskon harus lebih besar dari 0.');
        }
        if ($type === 'percent' && $value > 100) {
            return redirect()->to('/admin/vouchers')->with('error', 'Diskon persentase maksimal 100%.');
        }

        $code       = strtoupper(trim((string) $this->request->getPost('code')));
        $maxDiscRaw = trim((string) ($this->request->getPost('max_discount') ?? ''));
        $maxDiscVal = ($type === 'percent' && $maxDiscRaw !== '') ? max(0, $this->parseAmountInput($maxDiscRaw)) : 0.0;
        $limitRaw   = trim((string) ($this->request->getPost('usage_limit') ?? ''));
        $validFrom  = $this->sanitizeDate($this->request->getPost('valid_from'));
        $validUntil = $this->sanitizeDate($this->request->getPost('valid_until'));

        if ($validFrom && $validUntil && $validFrom > $validUntil) {
            return redirect()->to('/admin/vouchers')->withInput()->with('error', 'Tanggal mulai berlaku tidak boleh melebihi tanggal berakhir.');
        }

        $model = new VoucherModel();
        $model->insert([
            'code'           => $code,
            'name'           => trim((string) $this->request->getPost('name')),
            'discount_type'  => $type,
            'discount_value' => $value,
            'min_purchase'   => max(0, $this->parseAmountInput($this->request->getPost('min_purchase') ?? 0)),
            'max_discount'   => $maxDiscVal > 0 ? $maxDiscVal : null,
            'usage_limit'    => $limitRaw !== '' ? max(1, (int) $limitRaw) : null,
            'used_count'     => 0,
            'valid_from'     => $validFrom,
            'valid_until'    => $validUntil,
            'is_active'      => 1,
        ]);

        $this->recordLog('Membuat voucher promo baru: ' . $code);

        return redirect()->to('/admin/vouchers')->with('success', 'Voucher ' . $code . ' berhasil ditambahkan!');
    }

    public function update($id)
    {
        $id       = (int) $id;
        $model    = new VoucherModel();
        $existing = $model->find($id);

        if (! $existing) {
            return redirect()->to('/admin/vouchers')->with('error', 'Voucher tidak ditemukan.');
        }

        $rules = [
            'code'           => "required|alpha_dash|min_length[3]|max_length[40]|is_unique[vouchers.code,id,{$id}]",
            'name'           => 'required|min_length[2]|max_length[120]',
            'discount_type'  => 'required|in_list[percent,fixed]',
            'discount_value' => 'required',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/admin/vouchers')->with('error', implode(' ', $this->validator->getErrors()));
        }

        $type  = (string) $this->request->getPost('discount_type');
        $value = $this->parseAmountInput($this->request->getPost('discount_value'));
        if ($value <= 0) {
            return redirect()->to('/admin/vouchers')->with('error', 'Nominal atau persentase diskon harus lebih besar dari 0.');
        }
        if ($type === 'percent' && $value > 100) {
            return redirect()->to('/admin/vouchers')->with('error', 'Diskon persentase maksimal 100%.');
        }

        $code       = strtoupper(trim((string) $this->request->getPost('code')));
        $maxDiscRaw = trim((string) ($this->request->getPost('max_discount') ?? ''));
        $maxDiscVal = ($type === 'percent' && $maxDiscRaw !== '') ? max(0, $this->parseAmountInput($maxDiscRaw)) : 0.0;
        $limitRaw   = trim((string) ($this->request->getPost('usage_limit') ?? ''));
        $validFrom  = $this->sanitizeDate($this->request->getPost('valid_from'));
        $validUntil = $this->sanitizeDate($this->request->getPost('valid_until'));

        if ($validFrom && $validUntil && $validFrom > $validUntil) {
            return redirect()->to('/admin/vouchers')->with('error', 'Tanggal mulai berlaku tidak boleh melebihi tanggal berakhir.');
        }

        $model->update($id, [
            'code'           => $code,
            'name'           => trim((string) $this->request->getPost('name')),
            'discount_type'  => $type,
            'discount_value' => $value,
            'min_purchase'   => max(0, $this->parseAmountInput($this->request->getPost('min_purchase') ?? 0)),
            'max_discount'   => $maxDiscVal > 0 ? $maxDiscVal : null,
            'usage_limit'    => $limitRaw !== '' ? max(1, (int) $limitRaw) : null,
            'valid_from'     => $validFrom,
            'valid_until'    => $validUntil,
        ]);

        $this->recordLog('Memperbarui voucher promo: ' . $code);

        return redirect()->to('/admin/vouchers')->with('success', 'Voucher ' . $code . ' berhasil diperbarui!');
    }

    public function delete($id)
    {
        $id       = (int) $id;
        $model    = new VoucherModel();
        $existing = $model->find($id);

        if (! $existing) {
            return redirect()->to('/admin/vouchers')->with('error', 'Voucher tidak ditemukan.');
        }

        $newStatus = ((int) $existing['is_active'] === 1) ? 0 : 1;
        $model->update($id, ['is_active' => $newStatus]);

        $label = $newStatus === 1 ? 'Mengaktifkan kembali' : 'Menonaktifkan';
        $this->recordLog($label . ' voucher: ' . $existing['code']);

        return redirect()->to('/admin/vouchers')->with('success', $label . ' voucher "' . $existing['code'] . '" berhasil!');
    }

    /**
     * AJAX endpoint used by POS cashier to validate and preview a voucher discount.
     */
    public function validateCode()
    {
        $code     = strtoupper(trim((string) ($this->request->getPost('code') ?? '')));
        $subtotal = max(0, $this->parseAmountInput($this->request->getPost('subtotal') ?? 0));

        if ($code === '') {
            return $this->response->setJSON([
                'valid'     => false,
                'message'   => 'Masukkan kode voucher terlebih dahulu.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $model   = new VoucherModel();
        $voucher = $model->where('code', $code)->where('is_active', 1)->first();
        $today   = date('Y-m-d');

        if (! $voucher) {
            return $this->response->setJSON([
                'valid'     => false,
                'message'   => 'Kode voucher tidak ditemukan atau sudah nonaktif.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if (! empty($voucher['valid_from']) && $today < $voucher['valid_from']) {
            return $this->response->setJSON([
                'valid'     => false,
                'message'   => 'Voucher belum berlaku (mulai ' . $voucher['valid_from'] . ').',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if (! empty($voucher['valid_until']) && $today > $voucher['valid_until']) {
            return $this->response->setJSON([
                'valid'     => false,
                'message'   => 'Masa berlaku voucher sudah habis (' . $voucher['valid_until'] . ').',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ($voucher['usage_limit'] !== null && (int) $voucher['used_count'] >= (int) $voucher['usage_limit']) {
            return $this->response->setJSON([
                'valid'     => false,
                'message'   => 'Kuota pemakaian voucher sudah habis.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ($subtotal < (float) $voucher['min_purchase']) {
            return $this->response->setJSON([
                'valid'     => false,
                'message'   => 'Minimal transaksi Rp ' . number_format((float) $voucher['min_purchase'], 0, ',', '.') . ' untuk voucher ini.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ($voucher['discount_type'] === 'percent') {
            $discount = round($subtotal * ((float) $voucher['discount_value'] / 100), 2);
            if ($voucher['max_discount'] !== null && (float) $voucher['max_discount'] > 0) {
                $discount = min($discount, (float) $voucher['max_discount']);
            }
        } else {
            $discount = min($subtotal, (float) $voucher['discount_value']);
        }

        return $this->response->setJSON([
            'valid'     => true,
            'code'      => $voucher['code'],
            'name'      => $voucher['name'],
            'discount'  => $discount,
            'message'   => 'Voucher "' . $voucher['name'] . '" diterapkan (-Rp ' . number_format($discount, 0, ',', '.') . ')',
            'csrf_hash' => csrf_hash(),
        ]);
    }
}
