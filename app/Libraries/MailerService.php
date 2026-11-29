<?php

namespace App\Libraries;

class MailerService
{
    protected string $lastError = '';

    public function getLastError(): string
    {
        return $this->lastError;
    }

    public function sendVerificationEmail(string $toEmail, string $recipientName, string $verifyUrl): bool
    {
        $storeName = glow_setting('store_name', 'GLOW BEAUTY STORE');
        $subject   = 'Verifikasi & Aktivasi Akun Anda — ' . $storeName;

        $safeName = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');
        $safeUrl  = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');
        $safeStore = htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8');

        $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{$subject}</title>
</head>
<body style="margin:0;padding:0;background-color:#FFF9F6;font-family:'Segoe UI',Helvetica,Arial,sans-serif;color:#2E1F27;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#FFF9F6;padding:36px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#FFFFFF;border-radius:22px;overflow:hidden;border:1px solid #F1D5DF;box-shadow:0 12px 32px rgba(169,79,115,0.10);">
                    <tr>
                        <td style="background:linear-gradient(135deg,#D982A3 0%,#A94F73 100%);padding:30px 32px;text-align:center;color:#FFFFFF;">
                            <div style="font-size:11px;letter-spacing:3px;text-transform:uppercase;opacity:0.9;margin-bottom:6px;">Luxury Cosmetics &amp; Skincare</div>
                            <div style="font-family:Georgia,serif;font-size:26px;font-weight:bold;letter-spacing:1px;">{$safeStore}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:36px 34px 28px;">
                            <h2 style="margin:0 0 14px;font-family:Georgia,serif;font-size:22px;color:#3B1F2B;">Halo, {$safeName} ✨</h2>
                            <p style="margin:0 0 18px;font-size:15px;line-height:1.7;color:#5A4650;">
                                Terima kasih telah mendaftar di <strong>{$safeStore}</strong>. Untuk menjaga keamanan akun Anda, silakan verifikasi alamat email ini terlebih dahulu agar akun Anda menjadi <strong>Aktif</strong> dan siap digunakan berbelanja.
                            </p>
                            <div style="text-align:center;margin:30px 0;">
                                <a href="{$safeUrl}" style="display:inline-block;background:linear-gradient(135deg,#D982A3 0%,#A94F73 100%);color:#FFFFFF;text-decoration:none;font-weight:bold;font-size:15px;padding:14px 34px;border-radius:999px;box-shadow:0 6px 18px rgba(169,79,115,0.28);">
                                    Verifikasi &amp; Aktifkan Akun Saya
                                </a>
                            </div>
                            <p style="margin:0 0 10px;font-size:13px;line-height:1.6;color:#78646E;">
                                Jika tombol di atas tidak berfungsi, salin dan buka tautan berikut di browser Anda:
                            </p>
                            <p style="margin:0 0 22px;padding:12px 14px;background-color:#FFF5F8;border-radius:10px;word-break:break-all;font-size:12px;color:#A94F73;">
                                <a href="{$safeUrl}" style="color:#A94F73;text-decoration:underline;">{$safeUrl}</a>
                            </p>
                            <hr style="border:none;border-top:1px solid #F3E2E8;margin:24px 0;">
                            <p style="margin:0;font-size:12px;color:#8E7B84;line-height:1.6;">
                                Jika Anda tidak merasa mendaftarkan akun di {$safeStore}, abaikan email ini. Akun tidak akan diaktifkan tanpa klik verifikasi dari Anda.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#FAF2F5;padding:18px 32px;text-align:center;font-size:12px;color:#78646E;">
                            &copy; 2026 {$safeStore} &bull; Reveal Your Natural Beauty
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;

        return $this->sendHtml($toEmail, $subject, $html);
    }

    public function sendPasswordResetEmail(string $toEmail, string $recipientName, string $resetUrl): bool
    {
        $storeName = glow_setting('store_name', 'GLOW BEAUTY STORE');
        $subject   = 'Permintaan Reset Password — ' . $storeName;

        $safeName  = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');
        $safeUrl   = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');
        $safeStore = htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8');

        $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>{$subject}</title></head>
<body style="margin:0;padding:0;background-color:#FFF9F6;font-family:'Segoe UI',Helvetica,Arial,sans-serif;color:#2E1F27;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#FFF9F6;padding:36px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#FFFFFF;border-radius:22px;overflow:hidden;border:1px solid #F1D5DF;">
                    <tr>
                        <td style="background:linear-gradient(135deg,#3B1F2B 0%,#A94F73 100%);padding:26px 32px;text-align:center;color:#FFFFFF;">
                            <div style="font-family:Georgia,serif;font-size:24px;font-weight:bold;">{$safeStore}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <h2 style="margin:0 0 12px;font-family:Georgia,serif;font-size:20px;color:#3B1F2B;">Halo, {$safeName}</h2>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.7;color:#5A4650;">
                                Kami menerima permintaan untuk mengatur ulang password akun Anda. Tautan di bawah ini berlaku selama <strong>1 jam</strong>:
                            </p>
                            <div style="text-align:center;margin:28px 0;">
                                <a href="{$safeUrl}" style="display:inline-block;background:#A94F73;color:#FFFFFF;text-decoration:none;font-weight:bold;font-size:14px;padding:13px 30px;border-radius:999px;">
                                    Atur Ulang Password
                                </a>
                            </div>
                            <p style="margin:0;padding:10px 12px;background:#FFF5F8;border-radius:8px;word-break:break-all;font-size:12px;color:#A94F73;">{$safeUrl}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;

        return $this->sendHtml($toEmail, $subject, $html);
    }

    public function sendHtml(string $toEmail, string $subject, string $htmlBody): bool
    {
        $smtpHost = trim((string) env('email.SMTPHost', ''));
        $smtpUser = trim((string) env('email.SMTPUser', ''));
        // Strip spaces automatically from Google 16-char App Passwords
        $smtpPass = str_replace(' ', '', trim((string) env('email.SMTPPass', '')));
        $smtpPort = (int) env('email.SMTPPort', 587);
        $crypto   = trim((string) env('email.SMTPCrypto', 'tls'));
        $fromMail = trim((string) env('email.fromEmail', $smtpUser));
        $fromName = trim((string) env('email.fromName', glow_setting('store_name', 'Glow Beauty Store')));

        if ($smtpHost === '' || $smtpUser === '' || $smtpPass === '') {
            $this->lastError = 'Konfigurasi SMTP belum lengkap di file .env.';
            return false;
        }

        try {
            $email = service('email');
            $email->clear(true);
            $email->initialize([
                'protocol'    => 'smtp',
                'SMTPHost'    => $smtpHost,
                'SMTPUser'    => $smtpUser,
                'SMTPPass'    => $smtpPass,
                'SMTPPort'    => $smtpPort,
                'SMTPCrypto'  => $crypto,
                'SMTPTimeout' => 20,
                'mailType'    => 'html',
                'charset'     => 'UTF-8',
                'wordWrap'    => true,
                'CRLF'        => "\r\n",
                'newline'     => "\r\n",
            ]);

            $email->setFrom($fromMail, $fromName);
            $email->setTo($toEmail);
            $email->setSubject($subject);
            $email->setMessage($htmlBody);

            if ($email->send(false)) {
                return true;
            }

            $debug = $email->printDebugger(['headers', 'subject']);
            $this->lastError = strip_tags($debug);
            log_message('error', 'SMTP Send Failed: ' . $this->lastError);
            return false;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            log_message('error', 'SMTP Exception: ' . $e->getMessage());
            return false;
        }
    }
}
