<?php
// The one "Report" pop-up shared by every page (added by footer.php for logged-in visitors).
// js/main.js opens it from any button with data-report-type / data-report-id / data-report-label.
$reportBack = basename($_SERVER['SCRIPT_NAME']) . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
?>
<dialog id="report-dialog" class="modal" aria-labelledby="report-title">
    <form method="post" action="report-action.php">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="">
        <input type="hidden" name="id" value="">
        <input type="hidden" name="back" value="<?= e($reportBack) ?>">
        <h2 id="report-title">Report</h2>
        <p class="modal-note">Reporting: <strong data-report-name></strong><br>Tell us what is wrong. Admins read every report. Please only report things that break the rules; sending false reports can pause your reporting.</p>

        <label for="report-reason">Reason</label>
        <select id="report-reason" name="reason" required>
            <option value="" disabled selected>Choose a reason</option>
            <?php foreach (report_reasons() as $key => $text): ?>
                <option value="<?= e($key) ?>"><?= e($text) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="report-details">Details <small>(optional, max 500 characters)</small></label>
        <textarea id="report-details" name="details" rows="4" maxlength="500" placeholder="What happened?"></textarea>

        <div class="modal-actions">
            <button type="button" class="btn-ghost" data-close-dialog>Cancel</button>
            <button type="submit" class="btn-danger">Send report</button>
        </div>
    </form>
</dialog>
