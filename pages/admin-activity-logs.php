<?php
$pageTitle='Admin activity logs'; $adminActive='logs';
require __DIR__ . '/../includes/admin_top.php';
$pdo=db();
$logs=$pdo->query('SELECT l.*, u.username FROM admin_activity_logs l LEFT JOIN users u ON u.id=l.admin_id ORDER BY l.created_at DESC, l.id DESC LIMIT 200')->fetchAll();
?>
<div class="admin-title-row"><div><h1 class="admin-title">Admin activity logs</h1><p class="muted-sm">A record of administrative actions performed in Vela Artspace.</p></div></div>
<section class="admin-card"><div class="table-wrap"><table class="admin-table">
<thead><tr><th>Admin</th><th>Action</th><th>Target</th><th>Details</th><th>Date</th><th>IP</th></tr></thead><tbody>
<?php foreach($logs as $log): ?><tr>
<td><?= e($log['username'] ?: 'Deleted account') ?></td><td><?= e($log['action']) ?></td>
<td><?= e($log['target_type']) ?> <?= $log['target_id'] ? '#'.(int)$log['target_id'] : '' ?></td>
<td><?= e($log['description']) ?></td><td><?= e($log['created_at']) ?></td><td><?= e($log['ip_address'] ?: '—') ?></td>
</tr><?php endforeach; ?>
<?php if(!$logs): ?><tr><td colspan="6">No admin activity has been recorded yet.</td></tr><?php endif; ?>
</tbody></table></div><p class="table-foot">Showing the latest <?= count($logs) ?> records.</p></section>
<?php require __DIR__ . '/../includes/admin_bottom.php'; ?>
