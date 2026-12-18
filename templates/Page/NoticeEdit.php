<?php
/**
 * Drawn for the answer to the form of OfficeNotice: nothing after a 303, the reason after a refusal.
 *
 * @var string|null $message
 * @var list<int>|null $shopIds Sent back with a shop that does not exist
 */
?>
{{ setLayout('layout/Office') }}
<?php if (isset($message)): ?>
{{= render('partial/Message', ['message' => isset($shopIds) ? 'そのお店は見つかりません' : 'そのお知らせは見つかりません', 'office' => true]) }}
<?php endif ?>
