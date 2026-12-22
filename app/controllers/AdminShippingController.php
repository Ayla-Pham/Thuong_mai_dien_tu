<?php
/**
 * Quản lý phí giao hàng (Admin):
 *  1. Địa chỉ cửa hàng (điểm xuất phát) + ngưỡng miễn phí ship.
 *  2. Bảng phí ship theo từng phường/xã của TP.HCM: sửa phí, bật/tắt giao hàng, thêm, xóa.
 *  3. Chỉnh phí hàng loạt theo "vùng" (nhóm phường/xã cùng khoảng cách tới cửa hàng).
 * Mọi dữ liệu nhập đều được kiểm tra ở server và đi qua prepared statement (model Shipping).
 */
class AdminShippingController extends AdminController
{
    private const MAX_FEE       = 1000000;     // chặn nhập nhầm phí ship quá lớn
    private const MAX_FREE_FROM = 100000000;   // ngưỡng miễn phí ship tối đa

    /** GET /admin/phi-van-chuyen */
    public function index(): void
    {
        $wards = (new Shipping())->all();
        $this->view('admin/shipping/index', [
            'title' => 'Phí giao hàng',
            'cfg'   => Shipping::settings(),
            'wards' => $wards,
            'zoneCounts' => array_count_values(array_column($wards, 'zone')),
        ]);
    }

    /** POST /admin/phi-van-chuyen/cua-hang - lưu địa chỉ cửa hàng & ngưỡng miễn phí ship. */
    public function saveStore(): void
    {
        csrf_verify();
        $address = trim((string)($_POST['shop_address'] ?? ''));
        $free    = $this->parseMoney($_POST['free_ship_from'] ?? '0', self::MAX_FREE_FROM);

        if (!mb_check_encoding($address, 'UTF-8') || mb_strlen($address) < 10 || mb_strlen($address) > 255) {
            flash('danger', 'Địa chỉ cửa hàng từ 10 đến 255 ký tự (Unicode UTF-8).');
        } elseif ($free === null) {
            flash('danger', 'Ngưỡng miễn phí ship không hợp lệ (nhập số từ 0 đến ' . money(self::MAX_FREE_FROM) . ').');
        } else {
            (new Shipping())->saveSettings($address, $free);
            ActivityLog::record('setting', 'update', null, 'Phí giao hàng', 'Cập nhật địa chỉ cửa hàng & ngưỡng miễn phí ship (' . money($free) . ')');
            flash('success', 'Đã lưu thông tin cửa hàng.');
        }
        redirect('/admin/phi-van-chuyen');
    }

    /** POST /admin/phi-van-chuyen/bang-phi - lưu phí + trạng thái của toàn bộ bảng cùng lúc. */
    public function saveFees(): void
    {
        csrf_verify();
        $fees = is_array($_POST['fee'] ?? null) ? $_POST['fee'] : [];
        $clean = [];
        foreach ($fees as $id => $v) {
            $fee = $this->parseMoney($v, self::MAX_FEE);
            if ($fee === null) {
                flash('danger', 'Có mức phí không hợp lệ (phải là số từ 0 đến ' . money(self::MAX_FEE) . '). Chưa lưu thay đổi nào.');
                redirect('/admin/phi-van-chuyen');
            }
            $clean[(int)$id] = $fee;
        }
        $active = is_array($_POST['active'] ?? null) ? $_POST['active'] : [];   // checkbox active[id]: chỉ cần khóa id
        (new Shipping())->saveFees($clean, $active);
        ActivityLog::record('setting', 'update', null, 'Bảng phí ship', 'Cập nhật bảng phí giao hàng (' . count($clean) . ' phường/xã)');
        flash('success', 'Đã lưu bảng phí giao hàng.');
        redirect('/admin/phi-van-chuyen');
    }

    /** POST /admin/phi-van-chuyen/them - thêm 1 phường/xã. */
    public function add(): void
    {
        csrf_verify();
        $name     = trim((string)($_POST['name'] ?? ''));
        $district = trim((string)($_POST['district'] ?? ''));
        $zone     = (int)($_POST['zone'] ?? 0);
        $fee      = $this->parseMoney($_POST['fee'] ?? '', self::MAX_FEE);

        $err = null;
        if (!mb_check_encoding($name . $district, 'UTF-8'))     $err = 'Tên chứa ký tự không hợp lệ (cần nhập tiếng Việt dạng Unicode UTF-8).';
        elseif (mb_strlen($name) < 3 || mb_strlen($name) > 100) $err = 'Tên phường/xã từ 3 đến 100 ký tự (vd: Phường Hòa Hưng).';
        elseif (mb_strlen($district) > 60)                       $err = 'Quận/huyện tối đa 60 ký tự.';
        elseif (!isset(Shipping::ZONES[$zone]))                  $err = 'Vùng giá không hợp lệ.';
        elseif ($fee === null)                                   $err = 'Phí ship không hợp lệ.';
        else $err = (new Shipping())->add($name, $district, $zone >= 5 ? 'outer' : 'inner', $zone, $fee);   // vùng 5-6 = ngoại thành

        $err ? flash('danger', $err) : flash('success', "Đã thêm «{$name}».");
        redirect('/admin/phi-van-chuyen');
    }

    /** POST /admin/phi-van-chuyen/dong-loat - đặt cùng 1 mức phí cho cả vùng. */
    public function bulk(): void
    {
        csrf_verify();
        $zone = (int)($_POST['zone'] ?? 0);
        $fee  = $this->parseMoney($_POST['fee'] ?? '', self::MAX_FEE);
        if (!isset(Shipping::ZONES[$zone]) || $fee === null) {
            flash('danger', 'Vùng hoặc mức phí không hợp lệ.');
        } else {
            $n = (new Shipping())->setZoneFee($zone, $fee);
            ActivityLog::record('setting', 'update', null, Shipping::ZONES[$zone], 'Đặt phí đồng loạt ' . money($fee) . " cho {$n} phường/xã (" . Shipping::ZONES[$zone] . ')');
            flash('success', 'Đã đặt phí ' . money($fee) . " cho {$n} phường/xã thuộc " . Shipping::ZONES[$zone] . '.');
        }
        redirect('/admin/phi-van-chuyen');
    }

    /** POST /admin/phi-van-chuyen/{id}/xoa */
    public function delete(string $id): void
    {
        csrf_verify();
        (new Shipping())->delete((int)$id);   // đơn cũ không bị ảnh hưởng: địa chỉ & phí đã được lưu trong đơn
        flash('success', 'Đã xóa phường/xã khỏi bảng phí.');
        redirect('/admin/phi-van-chuyen');
    }

    /**
     * Chuyển chuỗi tiền người dùng nhập ("25000", "25.000") thành số nguyên; sai định dạng/ngoài khoảng => null.
     */
    private function parseMoney($raw, int $max): ?int
    {
        $s = preg_replace('/[.,\s]/', '', (string)$raw);
        if ($s === '' || !ctype_digit($s) || strlen($s) > 10) return null;
        $n = (int)$s;
        return $n <= $max ? $n : null;
    }
}
