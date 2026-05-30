<?php
// ============================================================
// Habesha Jobs – Messaging (job seeker)
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
require_seeker('messages.php');

$seeker = current_seeker();
$sid    = (int)$seeker['id'];
$app_id = (int)($_GET['app'] ?? 0);

// Send message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action']??'') === 'send') {
    verify_csrf();
    $body   = trim($_POST['body'] ?? '');
    $app_id = (int)($_POST['app_id'] ?? 0);
    if ($body && $app_id) {
        // Verify this application belongs to seeker
        try {
            $chk = db()->prepare("SELECT id FROM applications WHERE id=:a AND job_seeker_id=:s LIMIT 1");
            $chk->execute(['a' => $app_id, 's' => $sid]);
            if ($chk->fetch()) {
                db()->prepare("INSERT INTO application_messages (application_id,sender_type,sender_id,body)
                    VALUES (:a,'job_seeker',:s,:b)")
                   ->execute(['a' => $app_id, 's' => $sid, 'b' => $body]);
            }
        } catch (Throwable $ex) {
            error_log('messages send error: ' . $ex->getMessage());
        }
    }
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        exit;
    }
    redirect_to('messages.php?app=' . $app_id);
}

// Poll new messages (AJAX)
if (($_GET['poll'] ?? '') === '1' && $app_id) {
    try {
        $since = trim($_GET['since'] ?? '1970-01-01 00:00:00');
        $stmt  = db()->prepare("SELECT m.*, CASE sender_type WHEN 'job_seeker' THEN 'You' ELSE e.company_name END AS sender_name
            FROM application_messages m
            LEFT JOIN applications a ON a.id = m.application_id
            LEFT JOIN jobs j         ON j.id = a.job_id
            LEFT JOIN employers e    ON e.id = j.employer_id
            WHERE m.application_id = :a AND m.created_at > :s
            ORDER BY m.created_at ASC");
        $stmt->execute(['a' => $app_id, 's' => $since]);
        db()->prepare("UPDATE application_messages SET read_at=NOW()
            WHERE application_id=:a AND sender_type!='job_seeker' AND read_at IS NULL")
           ->execute(['a' => $app_id]);
        header('Content-Type: application/json');
        echo json_encode($stmt->fetchAll());
    } catch (Throwable $ex) {
        error_log('messages poll error: ' . $ex->getMessage());
        header('Content-Type: application/json');
        echo json_encode([]);
    }
    exit;
}

$page_title = 'Messages';
$threads    = [];
$messages   = [];

try {
    // Load application threads
    $threads_stmt = db()->prepare("SELECT a.id, j.title AS job_title, j.company,
        (SELECT COUNT(*) FROM application_messages WHERE application_id=a.id AND sender_type!='job_seeker' AND read_at IS NULL) AS unread,
        (SELECT MAX(created_at) FROM application_messages WHERE application_id=a.id) AS last_msg
        FROM applications a
        LEFT JOIN jobs j ON j.id = a.job_id
        WHERE a.job_seeker_id = :id AND a.status != 'withdrawn'
        ORDER BY last_msg DESC");
    $threads_stmt->execute(['id' => $sid]);
    $threads = $threads_stmt->fetchAll();

    // Load messages for selected thread
    if ($app_id) {
        $chk = db()->prepare("SELECT id FROM applications WHERE id=:a AND job_seeker_id=:s LIMIT 1");
        $chk->execute(['a' => $app_id, 's' => $sid]);
        if ($chk->fetch()) {
            $m_stmt = db()->prepare("SELECT m.*, CASE m.sender_type WHEN 'job_seeker' THEN 'You' ELSE e.company_name END AS sender_name
                FROM application_messages m
                JOIN applications a ON a.id = m.application_id
                JOIN jobs j         ON j.id = a.job_id
                LEFT JOIN employers e ON e.id = j.employer_id
                WHERE m.application_id = :a ORDER BY m.created_at ASC");
            $m_stmt->execute(['a' => $app_id]);
            $messages = $m_stmt->fetchAll();
            db()->prepare("UPDATE application_messages SET read_at=NOW()
                WHERE application_id=:a AND sender_type!='job_seeker' AND read_at IS NULL")
               ->execute(['a' => $app_id]);
        }
    }
} catch (Throwable $ex) {
    flash('error', 'Could not load messages. Please try again.');
    error_log('messages.php load error: ' . $ex->getMessage());
}
require_once __DIR__ . '/includes/header.php';
?>
<main class="portal-layout">
  <?php require_once __DIR__ . '/includes/seeker-nav.php'; ?>

  <div class="portal-content portal-content--messages">
    <div class="msg-threads">
      <h2 class="msg-threads-title">Conversations</h2>
      <?php if ($threads): ?>
        <?php foreach ($threads as $t): ?>
          <a href="messages.php?app=<?= (int)$t['id'] ?>"
             class="msg-thread <?= $app_id === (int)$t['id'] ? 'active' : '' ?> <?= $t['unread'] ? 'unread' : '' ?>">
            <div class="msg-thread-job"><?= e($t['job_title'] ?? '—') ?></div>
            <div class="msg-thread-co"><?= e($t['company'] ?? '—') ?></div>
            <?php if ($t['unread']): ?><span class="nav-badge"><?= $t['unread'] ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="msg-empty">No conversations yet. Apply to a job to start messaging.</p>
      <?php endif; ?>
    </div>

    <div class="msg-chat" id="msg-chat">
      <?php if ($app_id && $messages !== null): ?>
        <div class="msg-chat-messages" id="chat-messages">
          <?php foreach ($messages as $m): ?>
            <div class="msg-bubble <?= $m['sender_type'] === 'job_seeker' ? 'msg-bubble--me' : 'msg-bubble--them' ?>">
              <div class="msg-bubble-meta"><?= e($m['sender_name']) ?> · <?= date('M j, g:ia', strtotime($m['created_at'])) ?></div>
              <div class="msg-bubble-body"><?= nl2br(e($m['body'])) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
        <form class="msg-compose" id="msg-form" method="post" action="messages.php?app=<?= $app_id ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="_action" value="send">
          <input type="hidden" name="app_id"  value="<?= $app_id ?>">
          <textarea name="body" id="msg-body" rows="2" placeholder="Type a message…" required></textarea>
          <button type="submit" class="btn btn-primary">Send</button>
        </form>
      <?php elseif ($threads): ?>
        <div class="msg-chat-empty"><p>Select a conversation to view messages.</p></div>
      <?php else: ?>
        <div class="msg-chat-empty"><p>No messages yet. Apply to a job to start a conversation.</p></div>
      <?php endif; ?>
    </div>
  </div>
</main>
<script>
// 10-second polling for new messages
<?php if ($app_id): ?>
let lastTs = '<?= count($messages) ? date('Y-m-d H:i:s', strtotime(end($messages)['created_at'])+1) : '1970-01-01 00:00:00' ?>';
function pollMessages() {
  fetch(`messages.php?app=<?= $app_id ?>&poll=1&since=` + encodeURIComponent(lastTs))
    .then(r => r.json()).then(msgs => {
      if (!msgs.length) return;
      const container = document.getElementById('chat-messages');
      msgs.forEach(m => {
        const div = document.createElement('div');
        div.className = 'msg-bubble ' + (m.sender_type === 'job_seeker' ? 'msg-bubble--me' : 'msg-bubble--them');
        div.innerHTML = `<div class="msg-bubble-meta">${m.sender_name} · ${m.created_at}</div><div class="msg-bubble-body">${m.body.replace(/\n/g,'<br>')}</div>`;
        container.appendChild(div);
        lastTs = m.created_at;
      });
      container.scrollTop = container.scrollHeight;
    });
}
setInterval(pollMessages, 10000);
document.getElementById('chat-messages')?.scrollTo(0, 99999);
<?php endif; ?>
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
