<?php
/** Thanh toán: nhập thông tin giao hàng, chọn phương thức, đặt hàng. */
class CheckoutController extends Controller
{
    public function index(): void
    {
        $sess = require_login();
        $cart  = new Cart();
        $items = $cart->items();
        if (!$items) { flash('warning', 'Giỏ hàng đang trống.'); redirect('/gio-hang'); }

        $token = bin2hex(random_bytes(16));
        $_SESSION['checkout_tokens'] = array_slice([$token => true] + ($_SESSION['checkout_tokens'] ?? []), 0, 10, true);

        // Phường/xã đã chọn lần trước (khi form bị trả về do lỗi) -> chọn sẵn lại và tính ship ngay
        $shipModel = new Shipping();
        $ward      = $shipModel->findActive((int)($_SESSION['old']['ward_id'] ?? 0));

        $this->render('checkout/index', [
            'title' => 'Thanh toán', 'description' => 'Xác nhận đơn hàng và chọn phương thức thanh toán.',
            'items' => $items, 'totals' => $cart->totals($items, $ward),
            'user'  => (new User())->findById($sess['id']),
            'checkoutToken' => $token,
            'wards'      => $shipModel->all(true),     // danh sách phường/xã + phí để khách chọn
            'shipCfg'    => Shipping::settings(),      // địa chỉ cửa hàng + ngưỡng miễn phí ship
            'selectedWard' => $ward,
        ]);
    }

    /** POST /thanh-toan - validate rồi gọi Order::place() (transaction). */
    public function place(): void
    {
        $sess = require_login();
        csrf_verify();
        $token = (string)($_POST['checkout_token'] ?? '');
        if ($token === '' || empty($_SESSION['checkout_tokens'][$token])) {
            flash('warning', 'Yêu cầu đặt hàng này đã được xử lý. Vui lòng kiểm tra lịch sử đơn hàng.');
            redirect('/don-hang');
        }
        unset($_SESSION['checkout_tokens'][$token]);
        $detail = trim($_POST['shipping_address'] ?? '');       // số nhà, tên đường... khách tự nhập
        $wardId = (int)($_POST['ward_id'] ?? 0);                // phường/xã khách chọn trong danh sách
        $ward   = (new Shipping())->findActive($wardId);        // kiểm tra với DB, không tin dữ liệu client (Order::place ghép địa chỉ đầy đủ)
        $ship = [
            'name'    => trim($_POST['receiver_name'] ?? ''),
            'phone'   => trim($_POST['receiver_phone'] ?? ''),
            'detail'  => $detail,
            'ward_id' => $wardId,
            'note'    => trim($_POST['note'] ?? ''),
        ];
        $payment = $_POST['payment_method'] ?? '';
        $_SESSION['old'] = ['receiver_name' => $ship['name'], 'receiver_phone' => $ship['phone'], 'shipping_address' => $detail,
                            'ward_id' => (string)$wardId, 'note' => $ship['note']];

        $errors = [];
        if (mb_strlen($ship['name']) < 2 || mb_strlen($ship['name']) > 100) $errors[] = 'Vui lòng nhập tên người nhận (2–100 ký tự).';
        if (!preg_match('/^(0|\+84)\d{9,10}$/', $ship['phone']))             $errors[] = 'Số điện thoại không hợp lệ.';
        if (!$ward)                                                          $errors[] = 'Vui lòng chọn phường/xã giao hàng (nơi bạn chọn có thể đã tạm ngưng giao).';
        if (mb_strlen($detail) < 5 || mb_strlen($detail) > 150)              $errors[] = 'Vui lòng nhập địa chỉ chi tiết: số nhà, tên đường (5–150 ký tự).';
        if (mb_strlen($ship['note']) > 255)                                  $errors[] = 'Ghi chú tối đa 255 ký tự.';
        $allowed = VnPay::enabled() ? ['cod', 'bank_transfer', 'vnpay'] : ['cod', 'bank_transfer'];
        if (!in_array($payment, $allowed, true))                             $errors[] = 'Phương thức thanh toán không hợp lệ.';

        $cart = new Cart();
        if (!$cart->items()) { flash('warning', 'Giỏ hàng đang trống.'); redirect('/gio-hang'); }
        if ($errors) { foreach ($errors as $er) flash('danger', $er); redirect('/thanh-toan'); }

        try {
            $code = (new Order())->place($sess['id'], $_SESSION['cart'], $ship, $payment, $_SESSION['coupon'] ?? null);
        } catch (RuntimeException $e) {         // hết hàng / mã không hợp lệ: báo cho khách
            flash('danger', $e->getMessage());
            redirect('/gio-hang');
        }
        $cart->clear();
        unset($_SESSION['old']);
        if ($payment === 'vnpay') {   // đơn đã tạo (chờ thanh toán) -> chuyển sang cổng VNPay
            flash('info', 'Đơn hàng đã được tạo. Vui lòng hoàn tất thanh toán.');
            VnpayController::redirectToGateway((new Order())->findForUser($code, $sess['id']));
        }
        flash('success', 'Đặt hàng thành công! Cảm ơn bạn đã mua sắm.');
        redirect('/don-hang/' . $code);
    }
}
