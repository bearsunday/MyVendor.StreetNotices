<?php
/**
 * @var int $page
 * @var int $lastPage
 * @var list<array{noticeId: string, title: string, postedAt: string, shops: list<array{shopId: int, shopName: string}>}> $notices
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}お知らせ - 商店街のお知らせ{{ endBlock() }}
{{ setBlock('footer') ~}}
  <footer>
    <a href="/office-notices" class="goOfficeNoticeList" title="事務局のお知らせの一覧を見る">事務局の方へ</a>
  </footer>
{{ endBlock() }}
<section class="NoticeList">
  <h1>お知らせ</h1>
<?php if ($notices === []): ?>
  <p class="empty">お知らせはまだありません</p>
<?php else: ?>
  <ul>
  <?php foreach ($notices as $notice): ?>
    <li>
      <span class="noticeId" hidden>{{h $notice['noticeId'] }}</span>
      <a href="/notice?noticeId={{h $notice['noticeId'] }}" class="goNotice" title="お知らせを開く"><span class="title">{{h $notice['title'] }}</span></a>
      <time class="postedAt" datetime="{{h $notice['postedAt'] }}">{{h japanDate($notice['postedAt']) }}</time>
    <?php if ($notice['shops'] === []): ?>
      <span class="wholeStreet">商店街全体</span>
    <?php else: ?>
      <ul>
      <?php foreach ($notice['shops'] as $shop): ?>
        <li><span class="shopId" hidden>{{h $shop['shopId'] }}</span><a href="/shop?shopId={{h $shop['shopId'] }}" class="goShop" title="お店を開く"><span class="shopName">{{h $shop['shopName'] }}</span></a></li>
      <?php endforeach ?>
      </ul>
    <?php endif ?>
    </li>
  <?php endforeach ?>
  </ul>
  <?php if ($lastPage > 1): ?>
  <nav>
    <?php if ($page > 1): ?>
    <a href="/notices?page={{h $page - 1 }}" class="goNoticeList" title="お知らせの一覧を見る">前へ</a>
    <?php endif ?>
    <span class="page">{{h $page }}</span> / <span class="lastPage">{{h $lastPage }}</span>
    <?php if ($page < $lastPage): ?>
    <a href="/notices?page={{h $page + 1 }}" class="goNoticeList" title="お知らせの一覧を見る">次へ</a>
    <?php endif ?>
  </nav>
  <?php endif ?>
<?php endif ?>
</section>
