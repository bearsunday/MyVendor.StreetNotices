<?php
/**
 * @var string $noticeId
 * @var string $title
 * @var string $body
 * @var string $postedAt
 * @var list<array{shopId: int, shopName: string}> $shops
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
<?php if (isset($message)): ?>
{{ setBlock('title') ~}}お知らせ - 商店街のお知らせ{{ endBlock() }}
{{= render('partial/Message', ['message' => 'そのお知らせは見つかりません', 'office' => false]) }}
<?php else: ?>
{{ setBlock('title') ~}}{{h $title }} - 商店街のお知らせ{{ endBlock() }}
<article class="Notice">
  <span class="noticeId" hidden>{{h $noticeId }}</span>
  <h1 class="title">{{h $title }}</h1>
  <time class="postedAt" datetime="{{h $postedAt }}">{{h japanDate($postedAt) }}</time>
  <p class="body">{{= lines($body) }}</p>
  <h2>このお知らせのお店</h2>
  <?php if ($shops === []): ?>
  <span class="wholeStreet">商店街全体</span>
  <?php else: ?>
  <ul>
    <?php foreach ($shops as $shop): ?>
    <li><span class="shopId" hidden>{{h $shop['shopId'] }}</span><a href="/shop?shopId={{h $shop['shopId'] }}" class="goShop" title="お店を開く"><span class="shopName">{{h $shop['shopName'] }}</span></a></li>
    <?php endforeach ?>
  </ul>
  <?php endif ?>
  <nav>
    <a href="/notices" class="goNoticeList" title="お知らせの一覧を見る">お知らせの一覧へ</a>
  </nav>
</article>
<?php endif ?>
