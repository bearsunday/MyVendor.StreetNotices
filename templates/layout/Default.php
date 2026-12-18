<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ setBlock('title') ~}}商店街のお知らせ{{= getBlock() ~}}</title>
  <link rel="stylesheet" href="/css/level3.css">
</head>
<body>
  <header>
    <a href="/notices">商店街のお知らせ</a>
    <nav>
      <a href="/notices" class="goNoticeList" title="お知らせの一覧を見る">お知らせ</a>
      <a href="/shops" class="goShopList" title="お店の一覧を見る">お店</a>
    </nav>
  </header>
  <main>
    {{= getContent() }}
  </main>
{{ setBlock('footer') ~}}{{= getBlock() ~}}
</body>
</html>
