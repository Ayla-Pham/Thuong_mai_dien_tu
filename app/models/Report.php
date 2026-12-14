<?php
/** Model Report: số liệu thống kê cho dashboard quản trị. */
class Report extends Model
{
    private function one(string $sql)  { return $this->db->query($sql)->fetchColumn(); }
    private function rows(string $sql) { return $this->db->query($sql)->fetchAll(); }

    public function dashboard(): array
    {
        return [
            // Doanh thu thực tế = tổng đơn hoàn thành trừ các phiếu đã hoàn tiền
            'revenue'      => max(0, (int)$this->one(
                                "SELECT COALESCE((SELECT SUM(total) FROM orders WHERE status = 'completed'), 0)
                                      - COALESCE((SELECT SUM(refund_amount) FROM order_returns WHERE status = 'refunded'), 0)")),
            'orders'       => (int)$this->one("SELECT COUNT(*) FROM orders"),
            'pending'      => (int)$this->one("SELECT COUNT(*) FROM orders WHERE status = 'pending'"),
            'customers'    => (int)$this->one("SELECT COUNT(*) FROM users WHERE role = 'customer'"),
            'products'     => (int)$this->one("SELECT COUNT(*) FROM products WHERE is_active = 1"),
            'byStatus'     => $this->rows("SELECT status, COUNT(*) AS n FROM orders GROUP BY status"),
            'monthly'      => $this->rows("SELECT DATE_FORMAT(o.created_at, '%m/%Y') AS month, COUNT(o.id) AS n,
                                                  GREATEST(SUM(o.total) - COALESCE(SUM(rf.refunded), 0), 0) AS revenue
                                           FROM orders o
                                           LEFT JOIN (SELECT order_id, SUM(refund_amount) AS refunded FROM order_returns
                                                      WHERE status = 'refunded' GROUP BY order_id) rf ON rf.order_id = o.id
                                           WHERE o.status = 'completed' AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                                           GROUP BY DATE_FORMAT(o.created_at, '%Y-%m'), month ORDER BY DATE_FORMAT(o.created_at, '%Y-%m')"),
            'lowStock'     => $this->rows("SELECT id, name, stock FROM products WHERE is_active = 1 AND stock <= 10 ORDER BY stock LIMIT 8"),
            'topProducts'  => $this->rows("SELECT id, name, sold_count FROM products ORDER BY sold_count DESC LIMIT 5"),
            'recentOrders' => $this->rows("SELECT o.id, o.order_code, o.total, o.status, u.full_name
                                           FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT 5"),
        ];
    }
}
