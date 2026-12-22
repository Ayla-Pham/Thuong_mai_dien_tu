<?php
/**
 * NHẬT KÝ EMAIL / HỘP THƯ MÔ PHỎNG - chỉ ADMIN được xem.
 * Giúp theo dõi trạng thái gửi Gmail/SMTP và xem lại nguyên vẹn nội dung email (kể cả khi chạy offline).
 */
class AdminEmailController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        require_admin();
    }

    /** GET /admin/email */
    public function index(): void
    {
        $type   = trim((string)($_GET['type'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));
        $q      = trim((string)($_GET['q'] ?? ''));

        $where = ['1=1'];
        $args  = [];
        if (isset(Mailer::TYPES[$type]))      { $where[] = 'type = :t'; $args[':t'] = $type; }
        if (isset(Mailer::STATUSES[$status])) { $where[] = 'status = :s'; $args[':s'] = $status; }
        if ($q !== '') {
            $where[] = '(to_email LIKE :q1 OR subject LIKE :q2)';
            $args[':q1'] = $args[':q2'] = '%' . $q . '%';
        }

        $db = Database::getConnection();
        $st = $db->prepare("SELECT id, to_email, subject, type, status, error_message, created_at
                            FROM email_logs WHERE " . implode(' AND ', $where) . " ORDER BY id DESC LIMIT 100");
        $st->execute($args);

        $this->view('admin/emails/index', [
            'title'          => 'Nhật ký Email',
            'emails'         => $st->fetchAll(),
            'type'           => $type,
            'status'         => $status,
            'q'              => $q,
            'smtpConfigured' => Mailer::smtpConfigured(),
        ]);
    }

    /** GET /admin/email/{id} - xem nội dung HTML của email. */
    public function show(string $id): void
    {
        $st = Database::getConnection()->prepare("SELECT * FROM email_logs WHERE id = ?");
        $st->execute([(int)$id]);
        $mail = $st->fetch();
        if (!$mail) { flash('danger', 'Không tìm thấy email.'); redirect('/admin/email'); }

        $this->view('admin/emails/show', ['title' => $mail['subject'], 'mail' => $mail]);
    }
}
