<?php
/**
 * @var string $message The sentence of stories.md
 * @var bool $office    The link goes back to the office's notice list instead of the notice list
 */
?>
<p role="alert">{{h $message }}</p>
<?php if ($office): ?>
<p><a href="/office-notices" class="goOfficeNoticeList" title="事務局のお知らせの一覧を見る">事務局のお知らせの一覧へ</a></p>
<?php else: ?>
<p><a href="/notices" class="goNoticeList" title="お知らせの一覧を見る">お知らせの一覧へ</a></p>
<?php endif ?>
