<?php
/** @var list<array{shopId: int, shopName: string, shopIntro: string}> $shops */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}お店 - 商店街のお知らせ{{ endBlock() }}
<section class="ShopList">
  <h1>お店</h1>
  <ul>
  <?php foreach ($shops as $shop): ?>
    <li>
      <span class="shopId" hidden>{{h $shop['shopId'] }}</span>
      <a href="/shop?shopId={{h $shop['shopId'] }}" class="goShop" title="お店を開く"><span class="shopName">{{h $shop['shopName'] }}</span></a>
      <span class="shopIntro">{{h $shop['shopIntro'] }}</span>
    </li>
  <?php endforeach ?>
  </ul>
</section>
