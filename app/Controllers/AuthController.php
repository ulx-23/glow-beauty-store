<?php

namespace App\Controllers;

use App\Libraries\CartService;
use App\Libraries\MailerService;
use App\Models\ActivityLogModel;
use App\Models\RoleModel;
use App\Models\UserModel;

class AuthController extends BaseController
{
    public function loginForm(): string
    {
        return $this->renderFront('frontend/auth/login', [
            'pageTitle' => 'Masuk Akun — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
        ]);
    }

    public function attemptLogin()
    {
        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[6]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        $userModel = new UserModel();
        $user      = $userModel->findWithRoleByEmail($email);

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            ActivityLogModel::record('login_failed', "Percobaan login gagal untuk email {$email}", 'user', null, null, 'guest');
            return redirect()->back()->withInput()->with('error', 'Email atau password yang Anda masukkan salah.');
        }

        // Check email verification FIRST (new accounts start with is_active = 0 & email_verified_at = null)
        $verifyRequired = filter_var(env('email.verifyRequired', true), FILTER_VALIDATE_BOOLEAN);
        if ($verifyRequired && empty($user['email_verified_at']) && $user['role_slug'] === 'customer') {
            session()->setFlashdata('unverified_email', $user['email']);
            return redirect()->back()->withInput()->with(
                'warning',
                'Akun Anda belum aktif karena email belum diverifikasi. Silakan cek kotak masuk atau folder Spam Gmail Anda, atau klik tombol Kirim Ulang Email Verifikasi di bawah.'
            );
        }

        if ((int) $user['is_active'] !== 1) {
            return redirect()->back()->withInput()->with('error', 'Akun Anda sedang dinonaktifkan oleh Administrator. Silakan hubungi layanan pelanggan.');
        }

        $oldSessionId = session_id();
        session()->regenerate(true);

        session()->set('auth_user', [
            'id'        => (int) $user['id'],
            'name'      => $user['name'],
            'email'     => $user['email'],
            'phone'     => $user['phone'],
            'avatar'    => $user['avatar'],
            'role_id'   => (int) $user['role_id'],
            'role_name' => $user['role_name'],
            'role_slug' => $user['role_slug'],
        ]);

        $userModel->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);

        // Merge any guest cart items into logged-in user's cart
        (new CartService())->mergeGuestCartToUser((int) $user['id'], $oldSessionId);

        ActivityLogModel::record('login_success', "Login berhasil: {$user['email']}", 'user', (int) $user['id']);

        if (\App\Libraries\RbacService::isStaffRole($user['role_slug'])) {
            return redirect()->to(site_url('admin/dashboard'))->with('success', 'Selamat datang kembali, ' . $user['name'] . '!');
        }

        $intended = session()->get('intended_url');
        session()->remove('intended_url');

        return redirect()->to($intended ?: site_url('/'))->with('success', 'Selamat datang kembali, ' . $user['name'] . '!');
    }

    public function registerForm(): string
    {
        return $this->renderFront('frontend/auth/register', [
            'pageTitle' => 'Daftar Akun Pelanggan — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
        ]);
    }

    public function attemptRegister()
    {
        $rules = [
            'name'             => 'required|min_length[3]|max_length[120]',
            'email'            => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'phone'            => 'required|min_length[9]|max_length[25]',
            'password'         => 'required|min_length[8]|max_length[100]',
            'password_confirm' => 'required|matches[password]',
        ];

        $messages = [
            'email'            => ['is_unique' => 'Alamat email ini sudah terdaftar. Silakan login atau gunakan email lain.'],
            'password_confirm' => ['matches' => 'Konfirmasi password tidak cocok.'],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $customerRole = (new RoleModel())->findBySlug('customer');
        $verifyToken  = bin2hex(random_bytes(32));
        $verifyReq    = filter_var(env('email.verifyRequired', true), FILTER_VALIDATE_BOOLEAN);

        $name  = trim((string) $this->request->getPost('name'));
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $phone = trim((string) $this->request->getPost('phone'));

        $userModel = new UserModel();
        $userId    = (int) $userModel->insert([
            'role_id'            => $customerRole ? (int) $customerRole['id'] : 3,
            'name'               => $name,
            'email'              => $email,
            'phone'              => $phone,
            'password_hash'      => password_hash((string) $this->request->getPost('password'), PASSWORD_BCRYPT),
            'email_verified_at'  => $verifyReq ? null : date('Y-m-d H:i:s'),
            'email_verify_token' => $verifyReq ? $verifyToken : null,
            // Account remains INACTIVE (0) until email verification link is clicked!
            'is_active'          => $verifyReq ? 0 : 1,
        ]);

        ActivityLogModel::record('customer_registered', "Pelanggan baru mendaftar (menunggu verifikasi email): {$email}", 'user', $userId, $userId, 'customer');

        if ($verifyReq) {
            $verifyUrl = site_url('verify-email/' . $verifyToken);
            $mailer    = new MailerService();
            $sent      = $mailer->sendVerificationEmail($email, $name, $verifyUrl);

            session()->set('pending_verify_email', $email);

            if (! $sent) {
                return redirect()->to(site_url('verify-pending'))
                    ->with('warning', 'Akun berhasil dibuat, namun pengiriman email sempat terkendala. Silakan klik tombol "Kirim Ulang Email Verifikasi" di bawah.');
            }

            return redirect()->to(site_url('verify-pending'))
                ->with('success', 'Registrasi berhasil! Kami telah mengirimkan tautan aktivasi akun ke email ' . $email . '.');
        }

        // Fallback only when email.verifyRequired = false
        $user         = $userModel->findWithRoleById($userId);
        $oldSessionId = session_id();
        session()->regenerate(true);
        session()->set('auth_user', [
            'id'        => (int) $user['id'],
            'name'      => $user['name'],
            'email'     => $user['email'],
            'phone'     => $user['phone'],
            'avatar'    => $user['avatar'],
            'role_id'   => (int) $user['role_id'],
            'role_name' => $user['role_name'],
            'role_slug' => $user['role_slug'],
        ]);
        (new CartService())->mergeGuestCartToUser($userId, $oldSessionId);

        return redirect()->to(site_url('/'))->with('success', 'Selamat bergabung di Glow Beauty Store, ' . $user['name'] . '!');
    }

    public function verifyPending(): string
    {
        $email = (string) (session()->get('pending_verify_email') ?: $this->request->getGet('email') ?: '');

        return $this->renderFront('frontend/auth/verify_pending', [
            'pageTitle' => 'Verifikasi Email Anda — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
            'email'     => $email,
        ]);
    }

    public function resendVerification()
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', 'Masukkan alamat email yang valid.');
        }

        $userModel = new UserModel();
        $user      = $userModel->where('email', $email)->first();

        if (! $user) {
            return redirect()->back()->with('success', 'Jika email terdaftar dan belum aktif, tautan verifikasi baru telah dikirimkan.');
        }

        if (! empty($user['email_verified_at'])) {
            return redirect()->to(site_url('login'))->with('success', 'Email Anda sudah terverifikasi dan akun sudah aktif. Silakan login.');
        }

        $newToken = bin2hex(random_bytes(32));
        $userModel->update($user['id'], [
            'email_verify_token' => $newToken,
            'is_active'          => 0,
        ]);

        $verifyUrl = site_url('verify-email/' . $newToken);
        $mailer    = new MailerService();
        $sent      = $mailer->sendVerificationEmail($email, $user['name'], $verifyUrl);

        session()->set('pending_verify_email', $email);

        if (! $sent) {
            return redirect()->to(site_url('verify-pending'))
                ->with('error', 'Gagal mengirim email verifikasi. Mohon periksa koneksi internet dan coba beberapa saat lagi.');
        }

        ActivityLogModel::record('verification_email_resent', "Kirim ulang email verifikasi ke {$email}", 'user', (int) $user['id'], (int) $user['id'], 'customer');

        return redirect()->to(site_url('verify-pending'))
            ->with('success', 'Email verifikasi baru telah berhasil dikirim ke ' . $email . '. Silakan periksa Inbox atau folder Spam.');
    }

    public function verifyEmail(string $token)
    {
        $token = trim($token);
        if ($token === '') {
            return redirect()->to(site_url('login'))->with('error', 'Token verifikasi tidak valid.');
        }

        $userModel = new UserModel();
        $user      = $userModel->where('email_verify_token', $token)->first();
        if (! $user) {
            return redirect()->to(site_url('login'))->with('error', 'Tautan verifikasi email tidak valid, sudah kedaluwarsa, atau akun sudah diaktifkan sebelumnya.');
        }

        // Activate account upon successful email verification!
        $userModel->update($user['id'], [
            'is_active'          => 1,
            'email_verified_at'  => date('Y-m-d H:i:s'),
            'email_verify_token' => null,
        ]);

        session()->remove('pending_verify_email');

        ActivityLogModel::record('email_verified', "Email berhasil diverifikasi & akun diaktifkan: {$user['email']}", 'user', (int) $user['id'], (int) $user['id'], 'customer');

        return redirect()->to(site_url('login'))
            ->with('success', 'Selamat! Email Anda berhasil diverifikasi dan akun Anda kini telah AKTIF. Silakan login untuk mulai berbelanja.');
    }

    public function forgotPasswordForm(): string
    {
        return $this->renderFront('frontend/auth/forgot_password', [
            'pageTitle' => 'Lupa Password — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
        ]);
    }

    public function sendResetLink()
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()->with('error', 'Masukkan alamat email yang valid.');
        }

        $userModel = new UserModel();
        $user      = $userModel->where('email', $email)->first();

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $userModel->update($user['id'], [
                'reset_token'      => $token,
                'reset_expires_at' => date('Y-m-d H:i:s', strtotime('+1 hour')),
            ]);

            $resetUrl = site_url('reset-password/' . $token);
            $mailer   = new MailerService();
            $mailer->sendPasswordResetEmail($email, $user['name'], $resetUrl);

            ActivityLogModel::record('password_reset_requested', "Permintaan reset password untuk {$email}", 'user', (int) $user['id'], (int) $user['id'], 'customer');
        }

        return redirect()->back()->with('success', 'Jika email terdaftar, tautan reset password telah dikirim ke inbox Gmail Anda.');
    }

    public function resetPasswordForm(string $token)
    {
        $user = (new UserModel())
            ->where('reset_token', $token)
            ->where('reset_expires_at >=', date('Y-m-d H:i:s'))
            ->first();

        if (! $user) {
            return redirect()->to(site_url('forgot-password'))->with('error', 'Token reset password tidak valid atau sudah kedaluwarsa.');
        }

        return $this->renderFront('frontend/auth/reset_password', [
            'pageTitle' => 'Reset Password — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
            'token'     => $token,
            'email'     => $user['email'],
        ]);
    }

    public function processResetPassword()
    {
        $rules = [
            'token'            => 'required',
            'password'         => 'required|min_length[8]|max_length[100]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $token     = (string) $this->request->getPost('token');
        $userModel = new UserModel();
        $user      = $userModel
            ->where('reset_token', $token)
            ->where('reset_expires_at >=', date('Y-m-d H:i:s'))
            ->first();

        if (! $user) {
            return redirect()->to(site_url('forgot-password'))->with('error', 'Token reset password tidak valid atau sudah kedaluwarsa.');
        }

        $userModel->update($user['id'], [
            'password_hash'    => password_hash((string) $this->request->getPost('password'), PASSWORD_BCRYPT),
            'reset_token'      => null,
            'reset_expires_at' => null,
        ]);

        ActivityLogModel::record('password_reset_completed', "Reset password selesai untuk {$user['email']}", 'user', (int) $user['id'], (int) $user['id']);

        return redirect()->to(site_url('login'))->with('success', 'Password berhasil diperbarui! Silakan login dengan password baru Anda.');
    }

    public function adminLoginForm(): string
    {
        return view('admin/auth/login', [
            'pageTitle' => 'Admin Login — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
        ]);
    }

    public function attemptAdminLogin()
    {
        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[6]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        $userModel = new UserModel();
        $user      = $userModel->findWithRoleByEmail($email);

        if (! $user || ! password_verify($password, $user['password_hash']) || ! \App\Libraries\RbacService::isStaffRole($user['role_slug'])) {
            ActivityLogModel::record('admin_login_failed', "Percobaan login admin gagal untuk {$email}", 'user', null, null, 'guest');
            return redirect()->back()->withInput()->with('error', 'Kredensial administrator tidak valid.');
        }

        if ((int) $user['is_active'] !== 1) {
            return redirect()->back()->withInput()->with('error', 'Akun admin ini sedang dinonaktifkan.');
        }

        session()->regenerate(true);
        session()->set('auth_user', [
            'id'        => (int) $user['id'],
            'name'      => $user['name'],
            'email'     => $user['email'],
            'phone'     => $user['phone'],
            'avatar'    => $user['avatar'],
            'role_id'   => (int) $user['role_id'],
            'role_name' => $user['role_name'],
            'role_slug' => $user['role_slug'],
        ]);
        $userModel->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);

        ActivityLogModel::record('admin_login_success', "Admin login berhasil: {$user['email']}", 'user', (int) $user['id']);

        return redirect()->to(site_url('admin/dashboard'))->with('success', 'Selamat datang di Dashboard Admin, ' . $user['name'] . '.');
    }

    public function logout()
    {
        $user    = current_user();
        $isAdmin = $user && \App\Libraries\RbacService::isStaffRole($user['role_slug'] ?? null);

        if ($user) {
            ActivityLogModel::record('logout', "Logout: {$user['email']}", 'user', (int) $user['id']);
        }

        session()->remove('auth_user');
        session()->regenerate(true);

        return redirect()->to($isAdmin ? site_url('admin/login') : site_url('/'))
            ->with('success', 'Anda telah keluar dari akun.');
    }
}
