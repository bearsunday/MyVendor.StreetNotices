<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ setBlock('title') ~}}事務局 - 商店街のお知らせ{{= getBlock() ~}}</title>
  <link rel="stylesheet" href="/css/level3.css">
</head>
<body>
  <header>
    <a href="/office-notices">商店街のお知らせ 事務局</a>
    <nav>
      <a href="/office-notices" class="goOfficeNoticeList" title="事務局のお知らせの一覧を見る">事務局のお知らせ</a>
      {{ setBlock('nav') ~}}{{= getBlock() ~}}
    </nav>
  </header>
  <main>
    {{= getContent() }}
  </main>
</body>
</html>
