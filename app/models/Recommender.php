<?php
/**
 * Recommender: GỢI Ý CÁ NHÂN HÓA "Dành riêng cho bạn" (hybrid: lịch sử mua + xem + tìm kiếm).
 *
 * Tín hiệu hành vi:
 *  - Mua hàng (đơn không hủy)       : trọng số 3  (đồng thời loại sản phẩm đã mua khỏi gợi ý)
 *  - Xem chi tiết sản phẩm           : trọng số 1
 *  - Từ khóa tìm kiếm                : cộng điểm trực tiếp cho sản phẩm khớp từ khóa
 * Khách đã đăng nhập: lưu DB (bảng user_activities). Mọi khách (kể cả chưa đăng nhập): lưu thêm trong SESSION.
 *
 * Điểm sản phẩm = Σ trọng số × (3 nếu trùng tác giả | 2 nếu trùng tag | 1.5 nếu cùng danh mục) + 5 nếu khớp từ khóa tìm
 *                 + sold_count/1000 (chỉ để phân thắng bại). Mỗi sản phẩm kèm 'reason' giải thích lý do gợi ý.
 */
class Recommender extends Model
{
    private const W_BUY = 3, W_VIEW = 1;
    private const S_AUTHOR = 3.0, S_TAG = 2.0, S_CATEGORY = 1.5, S_KEYWORD = 5.0;
    private const KEEP_SESSION = 20;      // số mục tối đa lưu trong session
    private const DAYS = 60;              // chỉ xét hành vi trong 60 ngày gần đây

    /* ======================= GHI NHẬN HÀNH VI ======================= */

    public function trackView(int $productId): void
    {
        $_SESSION['activity']['views'] = $this->pushUnique($_SESSION['activity']['views'] ?? [], $productId);
        if ($u = auth_user()) {
            $this->db->prepare("INSERT INTO user_activities (user_id, action, product_id) VALUES (?, 'view', ?)")
                     ->execute([$u['id'], $productId]);
        }
    }

    public function trackSearch(string $keyword): void
    {
        $keyword = mb_substr(trim($keyword), 0, 100);
        if (mb_strlen($keyword) < 2) return;
        $_SESSION['activity']['searches'] = $this->pushUnique($_SESSION['activity']['searches'] ?? [], $keyword);
        if ($u = auth_user()) {
            $this->db->prepare("INSERT INTO user_activities (user_id, action, keyword) VALUES (?, 'search', ?)")
                     ->execute([$u['id'], $keyword]);
        }
    }

    /** Đưa phần tử lên đầu danh sách (mới nhất trước), bỏ trùng, giới hạn độ dài. */
    private function pushUnique(array $list, $item): array
    {
        $list = array_values(array_filter($list, fn($x) => $x !== $item));
        array_unshift($list, $item);
        return array_slice($list, 0, self::KEEP_SESSION);
    }

    /* ======================= ĐỌC HÀNH VI ======================= */

    /** @return array [ids sản phẩm đã xem (mới nhất trước), từ khóa tìm (mới nhất trước), ids đã mua] */
    private function signals(): array
    {
        $views    = $_SESSION['activity']['views'] ?? [];
        $searches = $_SESSION['activity']['searches'] ?? [];
        $bought   = [];

        if ($u = auth_user()) {
            $since = date('Y-m-d H:i:s', strtotime('-' . self::DAYS . ' days'));
            $st = $this->db->prepare("SELECT product_id FROM user_activities
                                      WHERE user_id = ? AND action = 'view' AND created_at >= ? AND product_id IS NOT NULL
                                      GROUP BY product_id ORDER BY MAX(id) DESC LIMIT 30");
            $st->execute([$u['id'], $since]);
            $views = array_merge($views, $st->fetchAll(PDO::FETCH_COLUMN));

            $st = $this->db->prepare("SELECT keyword FROM user_activities
                                      WHERE user_id = ? AND action = 'search' AND created_at >= ? AND keyword IS NOT NULL
                                      GROUP BY keyword ORDER BY MAX(id) DESC LIMIT 10");
            $st->execute([$u['id'], $since]);
            $searches = array_merge($searches, $st->fetchAll(PDO::FETCH_COLUMN));

            $st = $this->db->prepare("SELECT DISTINCT oi.product_id FROM order_items oi
                                      JOIN orders o ON o.id = oi.order_id AND o.status <> 'cancelled'
                                      WHERE o.user_id = ?");
            $st->execute([$u['id']]);
            $bought = $st->fetchAll(PDO::FETCH_COLUMN);
        }
        return [
            array_values(array_unique(array_map('intval', $views))),
            array_values(array_unique($searches)),
            array_map('intval', $bought),
        ];
    }

    /** Sản phẩm "Đã xem gần đây" (loại sản phẩm đang xem nếu truyền $excludeId). */
    public function recentlyViewed(int $limit = 4, int $excludeId = 0): array
    {
        [$views] = $this->signals();
        $views = array_slice(array_values(array_diff($views, [$excludeId])), 0, $limit);
        if (!$views) return [];
        $in = implode(',', array_fill(0, count($views), '?'));
        $st = $this->db->prepare($this->selectSql() . " WHERE p.is_active = 1 AND p.id IN ($in)");
        $st->execute($views);
        $rows = array_column($st->fetchAll(), null, 'id');
        $out = [];
        foreach ($views as $id) if (isset($rows[$id])) $out[] = $rows[$id];   // giữ đúng thứ tự mới → cũ
        return $out;
    }

    /* ======================= TÍNH GỢI Ý ======================= */

    /**
     * Danh sách gợi ý. Chưa có hành vi nào => trả về bán chạy nhất (không có 'reason').
     * @return array [danh sách sản phẩm (mỗi sản phẩm có thêm khóa 'reason'), bool $personalized]
     */
    public function forUser(int $limit = 8): array
    {
        [$views, $searches, $bought] = $this->signals();
        if (!$views && !$searches && !$bought) return [$this->fallback($limit), false];

        // 1) Hồ sơ sở thích: tác giả / tag / danh mục của các sản phẩm đã mua và đã xem
        $seed = [];                                   // product_id => trọng số
        foreach ($views  as $id) $seed[$id] = ($seed[$id] ?? 0) + self::W_VIEW;
        foreach ($bought as $id) $seed[$id] = ($seed[$id] ?? 0) + self::W_BUY;
        $profile = ['author' => [], 'tag' => [], 'cat' => []];   // id => [trọng số, tên hiển thị]
        $boughtSet = array_flip($bought);
        if ($seed) {
            $attrs = $this->attributes(array_keys($seed));
            foreach ($seed as $pid => $w) {
                if (!isset($attrs[$pid])) continue;
                $a = $attrs[$pid];
                $boughtNote = isset($boughtSet[$pid]);
                $this->bump($profile['cat'],  $a['category_id'], $w, $a['category_name'], $boughtNote);
                foreach ($a['authors'] as $id => $name) $this->bump($profile['author'], $id, $w, $name, $boughtNote);
                foreach ($a['tags']    as $id => $name) $this->bump($profile['tag'],    $id, $w, $name, $boughtNote);
            }
        }

        // 2) Chấm điểm toàn bộ sản phẩm còn bán (cửa hàng nhỏ nên tính trong PHP cho dễ đọc)
        $cands = $this->db->query($this->selectSql() . " WHERE p.is_active = 1 AND p.stock > 0 LIMIT 1000")->fetchAll();
        $attrs = $this->attributes(array_column($cands, 'id'));
        $scored = [];
        foreach ($cands as $p) {
            $pid = (int)$p['id'];
            if (isset($boughtSet[$pid])) continue;                 // không gợi ý lại thứ đã mua
            $a = $attrs[$pid] ?? ['category_id' => $p['category_id'], 'category_name' => '', 'authors' => [], 'tags' => []];

            $best = [0, null];                                     // [điểm, lý do] của tín hiệu mạnh nhất
            $score = 0.0;
            foreach ($a['authors'] as $id => $name) {
                if (isset($profile['author'][$id])) {
                    [$w, , $fromBuy] = $profile['author'][$id];
                    $s = $w * self::S_AUTHOR; $score += $s;
                    if ($s > $best[0]) $best = [$s, ($fromBuy ? 'Cùng tác giả ' : 'Tác giả bạn quan tâm: ') . $name];
                }
            }
            foreach ($a['tags'] as $id => $name) {
                if (isset($profile['tag'][$id])) {
                    $s = $profile['tag'][$id][0] * self::S_TAG; $score += $s;
                    if ($s > $best[0]) $best = [$s, 'Cùng chủ đề #' . $name];
                }
            }
            if (isset($profile['cat'][$a['category_id']])) {
                [$w, $name, $fromBuy] = $profile['cat'][$a['category_id']];
                $s = $w * self::S_CATEGORY; $score += $s;
                if ($s > $best[0]) $best = [$s, ($fromBuy ? 'Cùng thể loại bạn đã mua: ' : 'Thể loại bạn hay xem: ') . $name];
            }
            foreach ($searches as $i => $kw) {                     // từ khóa mới hơn => điểm cao hơn một chút
                if ($this->matchesKeyword($p, $a, $kw)) {
                    $s = self::S_KEYWORD - min($i, 4) * 0.3; $score += $s;
                    if ($s >= $best[0]) $best = [$s, "Vì bạn vừa tìm \"$kw\""];
                }
            }
            if ($score <= 0) continue;
            $p['reason'] = $best[1];
            $scored[] = [$score + (int)$p['sold_count'] / 1000, $p];
        }
        usort($scored, fn($x, $y) => $y[0] <=> $x[0]);
        $out = array_map(fn($r) => $r[1], array_slice($scored, 0, $limit));

        // Chưa đủ $limit (hành vi quá ít) => bù bằng bán chạy, không trùng và không phải sản phẩm đã mua
        if (count($out) < $limit) {
            $have = array_flip(array_column($out, 'id')) + $boughtSet;
            foreach ($this->fallback($limit + count($boughtSet) + count($out)) as $p) {
                if (count($out) >= $limit) break;
                if (isset($have[$p['id']])) continue;
                $p['reason'] = 'Đang bán chạy';
                $out[] = $p;
            }
        }
        return [$out, true];
    }

    /* ======================= HÀM PHỤ ======================= */

    private function selectSql(): string
    {
        return "SELECT p.*, COALESCE(p.sale_price, p.price) AS final_price,
                (SELECT GROUP_CONCAT(a.name SEPARATOR ', ') FROM product_authors pa
                  JOIN authors a ON a.id = pa.author_id WHERE pa.product_id = p.id) AS author_names
                FROM products p";
    }

    private function fallback(int $limit): array
    {
        return (new Product())->bestSellers($limit);
    }

    /** Cộng trọng số vào hồ sơ; $fromBuy = true nếu có ít nhất một nguồn là đơn đã mua. */
    private function bump(array &$bucket, int $id, int $w, string $name, bool $fromBuy): void
    {
        $bucket[$id] = [($bucket[$id][0] ?? 0) + $w, $name, ($bucket[$id][2] ?? false) || $fromBuy];
    }

    private function matchesKeyword(array $p, array $a, string $kw): bool
    {
        if (mb_stripos($p['name'], $kw) !== false) return true;
        foreach ($a['authors'] as $n) if (mb_stripos($n, $kw) !== false) return true;
        foreach ($a['tags']    as $n) if (mb_stripos($n, $kw) !== false) return true;
        return false;
    }

    /** Tác giả, tag, danh mục của một nhóm sản phẩm: [product_id => ['category_id','category_name','authors'=>[id=>tên],'tags'=>[id=>tên]]] */
    private function attributes(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) return [];
        $in = implode(',', array_fill(0, count($ids), '?'));
        $out = [];

        $st = $this->db->prepare("SELECT p.id, p.category_id, c.name AS category_name
                                  FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id IN ($in)");
        $st->execute($ids);
        foreach ($st->fetchAll() as $r) {
            $out[(int)$r['id']] = ['category_id' => (int)$r['category_id'], 'category_name' => $r['category_name'], 'authors' => [], 'tags' => []];
        }
        $st = $this->db->prepare("SELECT pa.product_id, a.id, a.name FROM product_authors pa JOIN authors a ON a.id = pa.author_id WHERE pa.product_id IN ($in)");
        $st->execute($ids);
        foreach ($st->fetchAll() as $r) $out[(int)$r['product_id']]['authors'][(int)$r['id']] = $r['name'];

        $st = $this->db->prepare("SELECT pt.product_id, t.id, t.name FROM product_tags pt JOIN tags t ON t.id = pt.tag_id WHERE pt.product_id IN ($in)");
        $st->execute($ids);
        foreach ($st->fetchAll() as $r) $out[(int)$r['product_id']]['tags'][(int)$r['id']] = $r['name'];
        return $out;
    }
}
