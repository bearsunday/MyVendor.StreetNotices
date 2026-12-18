<?php
/**
 * @var int $shopId
 * @var string $shopName
 * @var string $shopIntro
 * @var int $page
 * @var int $lastPage
 * @var list<array{noticeId: string, title: string, postedAt: string}> $notices
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
<?php if (isset($message)): ?>
{{ setBlock('title') ~}}お店 - 商店街のお知らせ{{ endBlock() }}
{{= render('partial/Message', ['message' => 'そのお店は見つかりません', 'office' => false]) }}
<?php else: ?>
{{ setBlock('title') ~}}{{h $shopName }} - 商店街のお知らせ{{ endBlock() }}
<section class="Shop">
  <span class="shopId" hidden>{{h $shopId }}</span>
  <h1 class="shopName">{{h $shopName }}</h1>
  <p class="shopIntro">{{h $shopIntro }}</p>
  <h2>このお店のお知らせ</h2>
  <?php if ($notices === []): ?>
  <p class="empty">このお店のお知らせはありません</p>
  <?php else: ?>
  <ul>
    <?php foreach ($notices as $notice): ?>
    <li>
      <span class="noticeId" hidden>{{h $notice['noticeId'] }}</span>
      <a href="/notice?noticeId={{h $notice['noticeId'] }}" class="goNotice" title="お知らせを開く"><span class="title">{{h $notice['title'] }}</span></a>
      <time class="postedAt" datetime="{{h $notice['postedAt'] }}">{{h japanDate($notice['postedAt']) }}</time>
    </li>
    <?php endforeach ?>
  </ul>
    <?php if ($lastPage > 1): ?>
  <nav>
      <?php if ($page > 1): ?>
    <a href="/shop?shopId={{h $shopId }}&amp;page={{h $page - 1 }}" class="goShop" title="お店を開く">前へ</a>
      <?php endif ?>
    <span class="page">{{h $page }}</span> / <span class="lastPage">{{h $lastPage }}</span>
      <?php if ($page < $lastPage): ?>
    <a href="/shop?shopId={{h $shopId }}&amp;page={{h $page + 1 }}" class="goShop" title="お店を開く">次へ</a>
      <?php endif ?>
  </nav>
    <?php endif ?>
  <?php endif ?>
</section>
<?php endif ?>
