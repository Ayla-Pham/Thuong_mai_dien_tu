<?php
/** Cấu hình thanh toán: tài khoản ngân hàng VietQR & chế độ VNPay Demo nội bộ. */
class AdminPaymentController extends AdminController
{
    public function settings(): void
    {
        $this->view('admin/payment/settings', [
            'title'      => 'Cấu hình thanh toán',
            'cfg'        => PaymentTransaction::settings(),
            'hasSandbox' => VnPay::hasSandboxKeys(),
        ]);
    }

    public function save(): void
    {
        csrf_verify();
        $bankCode = strtoupper(trim((string)($_POST['bank_code'] ?? 'VCB')));
        $accNo    = preg_replace('/\s+/', '', trim((string)($_POST['bank_account_no'] ?? '')));
        $accName  = strtoupper(trim((string)($_POST['bank_account_name'] ?? '')));
        $demoOn   = isset($_POST['vnpay_demo_enabled']) ? '1' : '0';

        $errors = [];
        if (!isset(PaymentTransaction::BANKS[$bankCode])) $errors[] = 'Ngân hàng không hợp lệ.';
        if (!preg_match('/^[0-9A-Za-z]{4,30}$/', $accNo))  $errors[] = 'Số tài khoản ngân hàng không hợp lệ (4–30 ký tự).';
        if (mb_strlen($accName) < 2 || mb_strlen($accName) > 100) $errors[] = 'Tên chủ tài khoản từ 2 đến 100 ký tự.';

        if ($errors) {
            foreach ($errors as $er) flash('danger', $er);
            redirect('/admin/thanh-toan');
        }

        $before = PaymentTransaction::settings();
        $newData = [
            'bank_code'          => $bankCode,
            'bank_name'          => PaymentTransaction::BANKS[$bankCode],
            'bank_account_no'    => $accNo,
            'bank_account_name'  => $accName,
            'vnpay_demo_enabled' => $demoOn,
        ];
        (new PaymentTransaction())->saveSettings($newData);
        $diff = ActivityLog::diff($before, $newData, ['bank_code', 'bank_account_no', 'bank_account_name', 'vnpay_demo_enabled']);
        ActivityLog::record('setting', 'update', null, 'Cấu hình thanh toán', 'Cập nhật cấu hình thanh toán (VietQR / VNPay)', $diff);
        flash('success', 'Đã lưu cấu hình thanh toán.');
        redirect('/admin/thanh-toan');
    }
}
