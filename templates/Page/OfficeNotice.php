<?php
/**
 * @var string $noticeId
 * @var string $title
 * @var string $body
 * @var string $postedAt
 * @var list<int> $shopIds
 * @var list<array{shopId: int, shopName: string}> $shops
 * @var string|null $message
 */
?>
{{ setLayout('layout/Office') }}
{{ setBlock('title') ~}}お知らせを直す - 商店街のお知らせ{{ endBlock() }}
<?php if (isset($message)): ?>
{{= render('partial/Message', ['message' => 'そのお知らせは見つかりません', 'office' => true]) }}
<?php else: ?>
<section class="OfficeNotice">
  <span class="noticeId" hidden>{{h $noticeId }}</span>
  <h1>お知らせを直す</h1>
  <p>載せた日 <time class="postedAt" datetime="{{h $postedAt }}">{{h japanDate($postedAt) }}</time></p>
  <form method="post" action="/notice-edit" class="doUpdateNotice">
    {{= csrfField() }}
    <input type="hidden" name="noticeId" value="{{h $noticeId }}" class="noticeId">
{{= render('partial/NoticeForm', ['title' => $title, 'body' => $body, 'shopIds' => $shopIds, 'shops' => $shops, 'legend' => '出るお店（全部外すと商店街全体のお知らせ）']) }}
    <button type="submit" title="お知らせを直す">直す</button>
  </form>
  <form method="post" action="/notice-delete" class="doDeleteNotice">
    {{= csrfField() }}
    <input type="hidden" name="noticeId" value="{{h $noticeId }}" class="noticeId">
    <p>消したお知らせは元に戻せません。</p>
    <button type="submit" title="お知らせを消す">このお知らせを消す</button>
  </form>
  <nav>
    <a href="/notice?noticeId={{h $noticeId }}" class="goNotice" title="お知らせを開く">買い物に来る人の画面で見る</a>
    <a href="/office-notices" class="goOfficeNoticeList" title="事務局のお知らせの一覧を見る">一覧へ</a>
  </nav>
</section>
<?php endif ?>
