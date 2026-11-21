<?php

namespace App\Controllers\Admin\Auth;

use App\Controllers\BaseController;
use App\Models\UserModel;

class ProfileController extends BaseController
{
    public function updateProfile()
    {
        if (session()->get('superadmin_impersonating')) {
            return redirect()->back()->with('error', 'Kembali ke Workspace Pusat (Landlord) terlebih dahulu untuk mengubah profil akun Superadmin Anda.');
        }

        $userId = (int) session()->get('id');
        if ($userId <= 0) {
            return redirect()->to('/login');
        }

        $rules = [
            'name'     => 'required|min_length[2]|max_length[100]',
            'username' => "required|alpha_dash|min_length[3]|max_length[50]|is_unique[users.username,id,{$userId}]",
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $name     = trim((string) $this->request->getPost('name'));
        $username = trim((string) $this->request->getPost('username'));

        $userModel = new UserModel();
        $userModel->update($userId, [
            'name'     => $name,
            'username' => $username,
        ]);

        session()->set([
            'name'     => $name,
            'username' => $username,
        ]);

        $this->recordLog('Memperbarui profil akun sendiri (' . $username . ')');

        return redirect()->back()->with('success_profile', 'Profil berhasil diperbarui!');
    }

    public function updatePassword()
    {
        if (session()->get('superadmin_impersonating')) {
            return redirect()->back()->with('error', 'Kembali ke Workspace Pusat (Landlord) terlebih dahulu untuk mengubah kata sandi akun Superadmin Anda.');
        }

        $userId = (int) session()->get('id');
        if ($userId <= 0) {
            return redirect()->to('/login');
        }

        $oldPassword     = (string) $this->request->getPost('old_password');
        $newPassword     = (string) $this->request->getPost('new_password');
        $confirmPassword = (string) $this->request->getPost('confirm_password');

        if (strlen($newPassword) < 6) {
            return redirect()->back()->with('error', 'Kata sandi baru minimal 6 karakter.');
        }

        if ($newPassword !== $confirmPassword) {
            return redirect()->back()->with('error', 'Konfirmasi kata sandi baru tidak cocok.');
        }

        $userModel = new UserModel();
        $user      = $userModel->find($userId);

        if (! $user) {
            return redirect()->back()->with('error', 'Data pengguna tidak ditemukan.');
        }

        $storedHash = (string) $user['password'];
        $isHashed   = password_get_info($storedHash)['algo'] !== null;
        $isCorrect  = $isHashed
            ? password_verify($oldPassword, $storedHash)
            : hash_equals($storedHash, $oldPassword);

        if (! $isCorrect) {
            return redirect()->back()->with('error', 'Kata sandi lama yang Anda masukkan salah.');
        }

        $userModel->update($userId, [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
        ]);

        session()->regenerate(true);
        $this->recordLog('Memperbarui kata sandi akun sendiri');

        return redirect()->back()->with('success_password', 'Kata sandi berhasil diperbarui!');
    }
}
