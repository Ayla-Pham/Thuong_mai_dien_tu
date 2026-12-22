<?php
/** Quản lý gói đổi điểm (mẫu gói loyalty_rewards). */
class AdminRewardController extends AdminController
{
    public function index(): void
    {
        $this->view('admin/rewards/index', ['title' => 'Gói đổi điểm', 'rewards' => (new LoyaltyReward())->all()]);
    }

    public function create(): void { $this->form(null); }

    public function edit(string $id): void
    {
        $r = (new LoyaltyReward())->find((int)$id);
        if (!$r) { flash('danger', 'Không tìm thấy gói đổi điểm.'); redirect('/admin/goi-doi-diem'); }
        $this->form($r);
    }

    private function form(?array $r): void
    {
        $this->view('admin/rewards/form', ['title' => $r ? 'Sửa gói đổi điểm' : 'Thêm gói đổi điểm', 'r' => $r]);
    }

    public function store(): void { $this->save(null); }
    public function update(string $id): void { $this->save((int)$id); }

    private function save(?int $id): void
    {
        csrf_verify();
        $model = new LoyaltyReward();
        $old = $id ? $model->find($id) : null;
        if ($id && !$old) { flash('danger', 'Không tìm thấy gói đổi điểm.'); redirect('/admin/goi-doi-diem'); }

        $n = fn($k) => ($_POST[$k] ?? '') === '' ? null : (int)$_POST[$k];
        $date = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST[$k] ?? '') ? $_POST[$k] : null;
        $d = [
            'title'          => trim($_POST['title'] ?? ''),
            'discount_type'  => $_POST['discount_type'] ?? '',
            'discount_value' => (int)($_POST['discount_value'] ?? 0),
            'max_discount'   => $n('max_discount'),
            'min_order'      => (int)($_POST['min_order'] ?? 0),
            'points_cost'    => $n('points_cost'),
            'valid_days'     => (int)($_POST['valid_days'] ?? 30),
            'total_limit'    => $n('total_limit'),
            'per_user_limit' => $n('per_user_limit'),
            'start_date'     => $date('start_date'),
            'end_date'       => $date('end_date'),
            'is_active'      => isset($_POST['is_active']) ? 1 : 0,
        ];
        if ($d['discount_type'] === 'fixed') $d['max_discount'] = null;   // trần giảm chỉ áp dụng cho loại %
        // Bỏ trống số điểm => dùng số điểm gợi ý theo công thức
        if ($d['points_cost'] === null && in_array($d['discount_type'], ['percent', 'fixed'], true) && $d['discount_value'] > 0) {
            $d['points_cost'] = LoyaltyReward::suggestPoints($d['discount_type'], $d['discount_value'], $d['max_discount'], $d['min_order']);
        }
        $_SESSION['old'] = array_map(fn($v) => (string)$v, $_POST);
        $back = $id ? "/admin/goi-doi-diem/$id/sua" : '/admin/goi-doi-diem/them';

        $errors = [];
        if (mb_strlen($d['title']) < 3 || mb_strlen($d['title']) > 100)       $errors[] = 'Tên gói từ 3 đến 100 ký tự.';
        if (!in_array($d['discount_type'], ['percent', 'fixed'], true))      $errors[] = 'Loại giảm giá không hợp lệ.';
        if ($d['discount_value'] < 1)                                        $errors[] = 'Giá trị giảm phải lớn hơn 0.';
        if ($d['discount_type'] === 'percent' && $d['discount_value'] > 100) $errors[] = 'Giảm theo % tối đa 100.';
        if ($d['min_order'] < 0)                                             $errors[] = 'Đơn tối thiểu không hợp lệ.';
        if ($d['points_cost'] === null || $d['points_cost'] < 1)             $errors[] = 'Số điểm đổi phải lớn hơn 0.';
        if ($d['valid_days'] < 1 || $d['valid_days'] > 365)                  $errors[] = 'Số ngày hiệu lực từ 1 đến 365.';
        if ($d['total_limit'] !== null && $d['total_limit'] < 1)             $errors[] = 'Tổng số suất phải lớn hơn 0 (bỏ trống = không giới hạn).';
        if ($d['per_user_limit'] !== null && $d['per_user_limit'] < 1)       $errors[] = 'Giới hạn mỗi khách phải lớn hơn 0 (bỏ trống = không giới hạn).';
        if ($old && $d['total_limit'] !== null && $d['total_limit'] < (int)$old['redeemed_count'])
            $errors[] = 'Tổng số suất không được nhỏ hơn số suất đã phát (' . (int)$old['redeemed_count'] . ').';
        if ($d['start_date'] && $d['end_date'] && $d['start_date'] > $d['end_date']) $errors[] = 'Ngày bắt đầu phải trước ngày kết thúc.';
        if ($errors) { foreach ($errors as $er) flash('danger', $er); redirect($back); }

        $model->save($id, $d);
        $diff = $old ? ActivityLog::diff($old, $d, ['title', 'discount_type', 'discount_value', 'max_discount', 'min_order', 'points_cost', 'valid_days', 'total_limit', 'per_user_limit', 'is_active']) : [];
        ActivityLog::record('reward', $id ? 'update' : 'create', $id, $d['title'], ($id ? 'Cập nhật gói đổi điểm ' : 'Thêm gói đổi điểm ') . "«{$d['title']}»", $diff);
        unset($_SESSION['old']);
        flash('success', ($id ? 'Đã cập nhật gói đổi điểm.' : 'Đã thêm gói đổi điểm.') . ' Các mã khách đã đổi trước đó giữ nguyên điều kiện cũ.');
        redirect('/admin/goi-doi-diem');
    }

    public function delete(string $id): void
    {
        csrf_verify();
        $m = new LoyaltyReward();
        $before = $m->find((int)$id);
        $removed = $m->delete((int)$id);
        if ($before) ActivityLog::record('reward', 'delete', (int)$id, $before['title'], ($removed ? 'Xóa gói đổi điểm ' : 'Tắt gói đổi điểm ') . "«{$before['title']}»");
        flash('success', $removed
            ? 'Đã xóa gói đổi điểm.' : 'Gói đã có khách đổi nên chỉ bị tắt (mã đã phát vẫn dùng được).');
        redirect('/admin/goi-doi-diem');
    }
}
