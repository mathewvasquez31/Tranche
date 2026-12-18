<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/catalog_service.php';

$user = require_role('Director');
$pdo  = get_pdo();

$statusFilter = trim((string) ($_GET['status'] ?? ''));
if (!in_array($statusFilter, ['', 'New', 'Answered', 'Closed'], true)) {
    $statusFilter = '';
}

$errors             = [];
$failedReplyId      = 0;
$failedReplyContent = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action    = (string) ($_POST['action'] ?? '');
    $inquiryId = filter_input(INPUT_POST, 'inquiry_id', FILTER_VALIDATE_INT) ?: 0;

    if ($action === 'reply') {
        $replyText = (string) ($_POST['reply_content'] ?? '');
        $res = director_reply_inquiry($pdo, $inquiryId, $replyText);
        if ($res['ok']) {
            set_flash('success', $res['message']);
            redirect('director/inquiries.php' . ($statusFilter !== '' ? '?status=' . urlencode($statusFilter) : ''));
        }
        $errors             = $res['errors'];
        $failedReplyId      = $inquiryId;
        $failedReplyContent = $replyText;
    } elseif ($action === 'close') {
        $res = director_close_inquiry($pdo, $inquiryId);
        set_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : implode(' ', $res['errors']));
        redirect('director/inquiries.php' . ($statusFilter !== '' ? '?status=' . urlencode($statusFilter) : ''));
    } else {
        set_flash('error', 'Unsupported action.');
        redirect('director/inquiries.php' . ($statusFilter !== '' ? '?status=' . urlencode($statusFilter) : ''));
    }
}

$inquiries = get_admin_inquiries($pdo, $statusFilter);

$pageTitle = 'Customer Inquiries';
require __DIR__ . '/../includes/header.php';
?>

<div class="portal-header-bar">
  <div>
    <p class="eyebrow">Director Portal</p>
    <h1 class="portal-title">Inquiries Inbox</h1>
    <p class="portal-subtitle">Review incoming traveler questions, send replies (saved and emailed), and close resolved threads.</p>
  </div>
  <a href="<?= e(url('director/dashboard.php')) ?>" class="btn btn-light">&larr; Back to Dashboard</a>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error" role="alert">
    <ul>
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="portal-card">
  <div class="action-row" style="margin-bottom: 18px;">
    <?php foreach (['' => 'All', 'New' => 'New', 'Answered' => 'Answered', 'Closed' => 'Closed'] as $val => $label): ?>
      <a href="<?= e(url('director/inquiries.php' . ($val !== '' ? '?status=' . urlencode($val) : ''))) ?>"
         class="btn btn-xs <?= $statusFilter === $val ? 'btn-dark' : 'btn-light' ?>">
        <?= e($label) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if (empty($inquiries)): ?>
    <div class="empty-state">
      <p>No inquiries in this view.</p>
      <?php if ($statusFilter !== ''): ?>
        <a href="<?= e(url('director/inquiries.php')) ?>" class="btn btn-dark btn-xs">View All Inquiries</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <?php foreach ($inquiries as $inq): ?>
      <?php
        $iStatus = (string) $inq['InquiryStatus'];
        $badgeCls = $iStatus === 'New' ? 'badge-pending' : ($iStatus === 'Answered' ? 'badge-confirmed' : 'badge-expired');
        $curInqId = (int) $inq['InquiryID'];
      ?>
      <div class="portal-card-white">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px; align-items: center; margin-bottom: 10px;">
          <div>
            <strong><?= e($inq['InquiryReference']) ?></strong>
            &middot; <span class="badge badge-review"><?= e($inq['InquiryType']) ?></span>
            &middot; <span class="badge <?= e($badgeCls) ?>"><?= e($iStatus) ?></span>
          </div>
          <small style="color: var(--color-text-muted);"><?= e(format_datetime_display((string) $inq['InquiryDate'])) ?></small>
        </div>

        <p style="margin: 0 0 6px;">
          <strong>From:</strong> <?= e($inq['FullName']) ?>
          &middot; <?= e($inq['EmailAddress']) ?>
          &middot; <?= e($inq['MobileNumber']) ?>
        </p>
        <p style="margin: 0 0 12px; padding: 10px 14px; background: var(--color-bg); border-radius: 8px; line-height: 1.5;">
          <?= nl2br(e($inq['Message'])) ?>
        </p>

        <?php if (!empty($inq['replies'])): ?>
          <div style="margin: 10px 0 14px; padding-left: 14px; border-left: 3px solid var(--color-gold);">
            <?php foreach ($inq['replies'] as $rep): ?>
              <p style="margin: 0 0 6px; font-size: 13px;">
                <strong>Reply (<?= e(format_datetime_display((string) $rep['SentAt'])) ?>):</strong><br>
                <?= nl2br(e($rep['ReplyContent'])) ?>
              </p>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if ($iStatus !== 'Closed'): ?>
          <?php $replyFormId = 'reply-form-' . $curInqId; ?>
          <form id="<?= e($replyFormId) ?>" method="post" action="<?= e(url('director/inquiries.php' . ($statusFilter !== '' ? '?status=' . urlencode($statusFilter) : ''))) ?>" style="margin-bottom: 10px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reply">
            <input type="hidden" name="inquiry_id" value="<?= e((string) $curInqId) ?>">
            <div class="form-field" style="margin-bottom: 10px;">
              <label for="reply-<?= e((string) $curInqId) ?>">Write Reply (saved &amp; emailed)</label>
              <textarea id="reply-<?= e((string) $curInqId) ?>" name="reply_content" rows="2" maxlength="2000" class="form-input" required placeholder="Type your reply to the traveler..."><?= e($failedReplyId === $curInqId ? $failedReplyContent : '') ?></textarea>
            </div>
          </form>
          <div class="action-row">
            <button type="submit" form="<?= e($replyFormId) ?>" class="btn btn-dark btn-xs">Send Reply</button>
            <form method="post" action="<?= e(url('director/inquiries.php' . ($statusFilter !== '' ? '?status=' . urlencode($statusFilter) : ''))) ?>" style="display: inline;" onsubmit="return confirm('Mark this inquiry Closed?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="close">
              <input type="hidden" name="inquiry_id" value="<?= e((string) $curInqId) ?>">
              <button type="submit" class="btn btn-light btn-xs">Mark Closed</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
