<?php
/**
 * @var int $page
 * @var int $lastPage
 * @var list<array{noticeId: string, title: string, postedAt: string, shops: list<array{shopId: int, shopName: string}>}> $notices
 * @var list<array{shopId: int, shopName: string}> $shops
 * @var string|null $message
 */
?>
{{ setLayout('layout/Office') }}
{{ setBlock('title') ~}}事務局のお知らせ - 商店街のお知らせ{{ endBlock() }}
{{ setBlock('nav') ~}}<a href="/notices" class="goNoticeList" title="お知らせの一覧を見る">買い物に来る人の画面へ</a>{{ endBlock() }}
<?php if (isset($message)): ?>
{{= render('partial/Message', ['message' => 'そのお店は見つかりません', 'office' => true]) }}
<?php elseif (isset($notices)): ?>
<section class="OfficeNoticeList">
  <h1>事務局のお知らせ</h1>
  <form method="post" action="/office-notices" class="doCreateNotice">
    {{= csrfField() }}
    <h2>お知らせを載せる</h2>
{{= render('partial/NoticeForm', ['title' => '', 'body' => '', 'shopIds' => [], 'shops' => $shops, 'legend' => '出るお店（選ばないと商店街全体のお知らせ）']) }}
    <button type="submit" title="お知らせを載せる">載せる</button>
  </form>
  <h2>載せたお知らせ</h2>
<?php if ($notices === []): ?>
  <p class="empty">お知らせはまだありません</p>
<?php else: ?>
  <ul>
  <?php foreach ($notices as $notice): ?>
    <li>
      <span class="noticeId" hidden>{{h $notice['noticeId'] }}</span>
      <a href="/office-notice?noticeId={{h $notice['noticeId'] }}" class="goOfficeNotice" title="事務局のお知らせを開く"><span class="title">{{h $notice['title'] }}</span></a>
      <time class="postedAt" datetime="{{h $notice['postedAt'] }}">{{h japanDate($notice['postedAt']) }}</time>
    <?php if ($notice['shops'] === []): ?>
      <span class="wholeStreet">商店街全体</span>
    <?php else: ?>
      <?php foreach ($notice['shops'] as $shop): ?>
      <span class="shopName">{{h $shop['shopName'] }}</span>
      <?php endforeach ?>
    <?php endif ?>
    </li>
  <?php endforeach ?>
  </ul>
  <?php if ($lastPage > 1): ?>
  <nav>
    <?php if ($page > 1): ?>
    <a href="/office-notices?page={{h $page - 1 }}" class="goOfficeNoticeList" title="事務局のお知らせの一覧を見る">前へ</a>
    <?php endif ?>
    <span class="page">{{h $page }}</span> / <span class="lastPage">{{h $lastPage }}</span>
    <?php if ($page < $lastPage): ?>
    <a href="/office-notices?page={{h $page + 1 }}" class="goOfficeNoticeList" title="事務局のお知らせの一覧を見る">次へ</a>
    <?php endif ?>
  </nav>
  <?php endif ?>
<?php endif ?>
</section>
<?php endif ?>
