<?php

namespace App\Controllers\Admin\User;

use App\Controllers\BaseController;
use App\Models\SettingModel;
use App\Models\UserModel;

class SettingsController extends BaseController
{
    protected SettingModel $settingModel;
    protected UserModel $userModel;

    public function __construct()
    {
        $this->settingModel = new SettingModel();
        $this->userModel    = new UserModel();
    }

    public function shop()
    {
        return view('admin/users/settings', [
            'title'   => 'Pengaturan Toko & Struk',
            'setting' => $this->getShopSetting(),
        ]);
    }

    public function index()
    {
        return $this->shop();
    }

    public function updateShop()
    {
        $rules = [
            'shop_name'      => 'required|min_length[2]|max_length[150]',
            'phone'          => 'permit_empty|max_length[50]',
            'social_media'   => 'permit_empty|max_length[100]',
            'ppn_percentage' => 'required|decimal|greater_than_equal_to[0]|less_than_equal_to[100]',
            'address'        => 'permit_empty|max_length[500]',
            'receipt_footer' => 'permit_empty|max_length[500]',
        ];

        $fileLogo = $this->request->getFile('logo');
        if ($fileLogo && $fileLogo->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['logo'] = 'uploaded[logo]|max_size[logo,2048]|is_image[logo]|mime_in[logo,image/jpg,image/jpeg,image/png,image/webp,image/x-icon,image/vnd.microsoft.icon]|ext_in[logo,jpg,jpeg,png,webp,ico]';
        }

        if (! $this->validate($rules)) {
            return redirect()->to(base_url('admin/settings/shop'))->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $setting = $this->settingModel->find(1);

        $data = [
            'shop_name'      => trim((string) $this->request->getPost('shop_name')),
            'address'        => trim((string) $this->request->getPost('address')),
            'phone'          => trim((string) $this->request->getPost('phone')),
            'social_media'   => trim((string) $this->request->getPost('social_media')),
            'receipt_footer' => trim((string) $this->request->getPost('receipt_footer')),
            'ppn_percentage' => round((float) $this->request->getPost('ppn_percentage'), 2),
        ];

        if ($fileLogo && $fileLogo->isValid() && ! $fileLogo->hasMoved()) {
            // Use MIME-guessed extension instead of trusting client filename extension
            $guessed = strtolower((string) ($fileLogo->guessExtension() ?: $fileLogo->getClientExtension()));
            $ext     = in_array($guessed, ['jpg', 'jpeg', 'png', 'webp', 'ico'], true) ? $guessed : 'png';
            $newName = bin2hex(random_bytes(12)) . '.' . $ext;

            $uploadPath = FCPATH . 'uploads/logo';
            if (! is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            $fileLogo->move($uploadPath, $newName);

            if (! empty($setting['logo'])) {
                $oldFile = $uploadPath . '/' . basename((string) $setting['logo']);
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }

            $data['logo'] = $newName;
        }

        if ($setting) {
            $this->settingModel->update(1, $data);
        } else {
            $data['id'] = 1;
            $this->settingModel->insert($data);
        }

        $this->recordLog('Memperbarui pengaturan toko (' . $data['shop_name'] . ', PPN: ' . $data['ppn_percentage'] . '%)');

        return redirect()->to(base_url('admin/settings/shop'))->with('success', 'Pengaturan toko dan struk berhasil diperbarui!');
    }
}
