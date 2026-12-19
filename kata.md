# 商店街のお知らせ（`MyVendor.StreetNotices`） — 遷移と Kata

[alps.json](alps.json) の遷移を、どの Kata（[BEAR.Kata の索引](https://github.com/bearsunday/BEAR.Kata/blob/1.x/index.md)）で実装するかの対応。

| 遷移 | リソース | Kata |
|---|---|---|
| `goNoticeList` | `GET app://self/notices` | `db-read-list-pager` `db-entity-factory` `hal-link` |
| `goNoticeFeed` | `GET app://self/notice-feed` | `api-get-hal-resource` `db-entity-factory` `hal-link` |
| `goNotice` | `GET app://self/notice` | `api-get-hal-resource` `db-read-one-entity` `db-entity-factory` `not-found-response` `hal-link` |
| `goShopList` | `GET app://self/shops` | `api-get-hal-resource` `hal-link` |
| `goShop` | `GET app://self/shop` | `db-read-one-entity` `db-read-list-pager` `not-found-response` `hal-link` |
| `goOfficeNoticeList` | `GET app://self/office-notices` | `db-read-list-pager` `db-entity-factory` `hal-link` |
| `goOfficeNotice` | `GET app://self/office-notice` | `api-get-hal-resource` `db-read-one-entity` `db-entity-factory` `not-found-response` `hal-link` |
| `doCreateNotice` | `POST app://self/office-notices` | `api-post-input-dto` `json-schema-validation` `db-command-write` `db-link-table-sync` `db-transactional` |
| `doUpdateNotice` | `PUT app://self/notice-edit` | `api-post-input-dto` `json-schema-validation` `db-command-write` `db-link-table-sync` `db-transactional` `not-found-response` |
| `doDeleteNotice` | `DELETE app://self/notice-delete` | `api-delete-no-content` `db-command-write` |

どの遷移にも共通して使う Kata: `semantic-fake-data`、`json-schema-generated`、`fake-sql-query`。HTML のページは `page-resource-list`、`page-resource-qiq-detail`、`admin-prg-form`。ページの POST は `csrf-same-origin-protection`。

## 実装の前に決めたこと

選んだ Kata の「着手前チェック」が問うことへの答えと、Kata が決めない所で決めたこと。

| 問い | 決めたこと |
|---|---|
| お知らせの自然キー | 無い。`noticeId` はアプリが INSERT の前に発行する文字列（UUID）にする。作成の応答は `201` と `Location` で、読み戻しは `Location` の GET に任せる。`lastInsertId` は使わない。 |
| お店 | 最初から入れておく（seed）。`shopId` は整数で、入れておく順に振る。お店を書き換える遷移は無い。 |
| `doCreateNotice`・`doUpdateNotice` の入力 | `title`・`body`・`shopIds` の 3 項目。`shopIds` はフォームから文字列の配列で届くので、入力クラス `NoticeInput` で、重複のない整数の list に直す（`api-post-input-dto` の「正規化を constructor に閉じる」）。`shopIds` が無いときは空の list。 |
| `doUpdateNotice` の 3 状態 | 使わない（`api-put-tristate-input` は採らない）。直す画面のフォームはいつも全項目を送るので、PUT は題名・本文・お店をまとめて置き換える。`shopIds` が無い・空なら、お店を全部外す（商店街全体のお知らせ）。PATCH は使わない。 |
| 入力の決まり | JSON Schema に書く。`title` は 1〜50 文字、`body` は 1〜1,000 文字で、どちらも `"pattern": "\\S"` で空白だけを断る。無いお店の `shopId` は、リソースがお店の一覧と突き合わせて 400。 |
| 載せた日時 | `postedAt` は、注入した時計の今の時刻。保存と API は UTC の RFC 3339（秒まで）。直しても変えない。 |
| お知らせとお店 | 多対多。`notice_shops` を `db-link-table-sync` の `clear` と `link` で置き換える。作成・直す・消すは、`NoticeWriter` のメソッドに付けた `#[Transactional]` で、お知らせの行とお店のつながりを 1 つにする。リソースのメソッドには付けない。付けると `#[Purge]` が COMMIT の前に走る（`CommandInterceptor` はメソッドの属性で照合しないので、`#[Transactional]` より内側に付く）。 |
| 一覧の並び | お知らせは `postedAt` の新しい順、次に `noticeId`（同じ日時の並びは決めない、の実装）。お店は `shopId` の順。お知らせに出るお店も `shopId` の順。 |
| ホームページ向けの一覧 | `/notice-feed`。`notice_list` と同じ並びの `notice_latest` が `LIMIT` で 10 件を取る（件数は数えない）。ページ送りの値（`page`・`lastPage`）は持たない。お知らせを開くリンクは、お知らせの一覧と同じテンプレートの `goNotice`（`/notice{?noticeId}`）で、ホームページの側が一覧の URL を基に解決する。 |
| ホームページ向けの一覧の表現 | HTML のサイトでも HAL+JSON で返す。ページ `Page\NoticeFeed` は `setRenderer()` で `hal` の名前の付いた `RenderInterface`（`HalRenderer`、どのコンテキストでも使うので `AppModule` が束縛）を受ける。ほかのサイトのページから読めるよう、`Access-Control-Allow-Origin: *` を付ける。App の `#[Link]` は HAL の表現で body の値に展開されて穴が消えるので、ページが body の `_links` に templated の `goNotice` を置く。DevTools の HTML の story は templated の href を埋めないので、そのリンクをたどる行は `apiOnly` に置き、HTML では `tests/Http/NoticeFeedTest.php` が埋めて開く。読むだけで、ログインも書き込みもないので、どの origin にも開く。 |
| ページング | お知らせの一覧・事務局のお知らせの一覧・お店のページのお知らせは、1 ページ 20 件で固定（`#[Pager]`）。範囲外の `page` は最初か最後のページに丸める。body は `page` と `lastPage` を持つ（0 件でも `lastPage` は 1）。お店の一覧はページングしない。 |
| 一覧のお店 | お知らせの一覧の 1 ページ分のお知らせについて、お店を 1 回の SQL でまとめて読み（`notice_shop_list`）、リソースでお知らせごとに分ける。お知らせごとに読まない。 |
| 商店街全体のお知らせ | お店のつながりが 0 件のお知らせ。お知らせの一覧には出て、お店のページの SQL は `notice_shops` を結ぶので出ない。 |
| 見つからないとき | お知らせ・お店が無い GET と、無いお知らせを直す PUT は、例外を投げず 404 と `message` の body を返す。直す PUT のお知らせの有無は、`NoticeWriter::update()` のトランザクションの中で 1 回だけ確かめる（`UPDATE` で書き込みの鍵を取ったあとに `notice_item` を読み、無ければ何も書かずに `false` を返す）。お店はシードだけで変わらないので、無いお店の検査はリソースがトランザクションの前にする。無いお知らせに無いお店を選んだ PUT は、先にお店を見るので 400。 |
| 削除 | `notice_delete.sql` が、お店のつながり、お知らせの順に 2 文で消す。外部キーの CASCADE に頼らない。消したあと、もう無いお知らせへの削除も、`/office-notices` へ 303（ALPS の `doDeleteNotice` が idempotent で、決まり「もう一度消しても、結果は同じ」。Kata の 204・404 は採らない）。 |
| 書き込みの応答 | 作成は `201` と `Location`（`/office-notice?noticeId=…`）で、body は `noticeId`。直すは `/office-notice?noticeId=…`、削除は `/office-notices` へ `303` と `Location`、body は空。400・404 は `message` を持つ body。 |
| 専用のパス | ページが POST する遷移は専用のパスを持ち、App とページで同じにする。作成は `/office-notices`、直すは `/notice-edit`（App は PUT）、削除は `/notice-delete`（App は DELETE）。 |
| 直す画面のお店 | `office-notice` の body は、選んだお店の `shopIds` と、チェックボックスに並べる全部のお店（`shops`）を持つ。事務局のお知らせの一覧も、作成のフォームのために全部のお店を持つ。 |
| 本文の見せ方 | 文字のまま出し、改行だけを残す。Markdown や HTML として扱わない。 |
| リンクの宣言と出し分け | 各状態から行ける遷移を `#[Link]` ですべて宣言する。ページ送りの「次へ」「前へ」は `page` と `lastPage` でテンプレートが出し分ける。 |
| `#[Embed]` | 使わない。body はリテラルの配列を代入する。 |
| link rel | ALPS の遷移の id をそのまま使う。 |

## BDR の対応表

- エンティティ: `Notice(noticeId, title, body, postedAt)`、`Shop(shopId, shopName, shopIntro)`、`NoticeShop(noticeId, shopId, shopName)`
- テーブル: `shops(id, name, intro)`、`notices(id, title, body, posted_at)`、`notice_shops(notice_id FK, shop_id FK, PRIMARY KEY (notice_id, shop_id))`

### 読み取り側（状態 → 読む SQL）

| 状態 | 読む SQL（Query のメソッド → SQL id） | 持つ値 |
|---|---|---|
| `NoticeFeed` | `NoticeQueryInterface::latest()` → `notice_latest`（`LIMIT`）、`notice_shop_list` | お知らせ 10 件（新しい順）と、それぞれのお店 |
| `NoticeList` | `NoticeQueryInterface::list()` → `notice_list`（`#[Pager]`）、`NoticeShopQueryInterface::list()` → `notice_shop_list` | お知らせ（新しい順）と、それぞれのお店、`page`、`lastPage` |
| `Notice` | `NoticeQueryInterface::item()` → `notice_item`、`notice_shop_list` | 1 件の全項目と、お店 |
| `ShopList` | `ShopQueryInterface::list()` → `shop_list` | すべてのお店（`shopId` の順） |
| `Shop` | `ShopQueryInterface::item()` → `shop_item`、`NoticeQueryInterface::listByShop()` → `notice_list_by_shop`（`#[Pager]`） | お店と、そのお店が出るお知らせ（新しい順）、`page`、`lastPage` |
| `ShopNoticeIds`（内部用。ALPS の遷移も Page も無い） | `NoticeShopQueryInterface::noticeIdsOf()` → `notice_id_list_by_shop` | そのお店が出るお知らせの `noticeId` を、全ページ分 |
| `OfficeNoticeList` | `notice_list`、`notice_shop_list`、`shop_list` | `NoticeList` と同じお知らせと、作成のフォームに並べるお店 |
| `OfficeNotice` | `notice_item`、`notice_shop_list`、`shop_list` | 1 件の全項目、選んだお店の `shopIds`、フォームに並べるお店 |

### 書き込み側（遷移 → Command と、DB が守る不変条件）

| 遷移 | Command → SQL id | DB が守ること | 繰り返したとき |
|---|---|---|---|
| `doCreateNotice` | `NoticeCommandInterface::add()` → `notice_add`、`NoticeShopCommandInterface::link()` → `notice_shop_link`（`NoticeWriter::add()` の 1 つのトランザクション） | `notice_shops` の主キー（同じお店を 2 回つながない）、`shop_id` が実在する（外部キー） | お知らせがもう 1 件できる |
| `doUpdateNotice` | `NoticeCommandInterface::update()` → `notice_update`、`NoticeShopCommandInterface::clear()` → `notice_shop_clear`、`link()` → `notice_shop_link`（`NoticeWriter::update()` の 1 つのトランザクション） | `notice_update` は `posted_at` を書かない。主キーと外部キーは作成と同じ | 同じ結果 |
| `doDeleteNotice` | `NoticeCommandInterface::delete()` → `notice_delete`（2 文。`NoticeWriter::delete()` の 1 つのトランザクション） | `notice_shops` の外部キー。つながりを先に消す。`shops` は消さない | 同じ結果（0 行でも 303） |

## 横断する Kata

どの遷移にもかかわる関心ごとに、Kata を使うかどうかを決めた。使わないものは、使う日が来たときの Kata を書いておく。

| 関心 | 決めたこと |
|---|---|
| ログインと権限 | 作らない。誰でも載せる・直す・消すができる（[stories.md](stories.md) のアクター）。事務局の人だけに分けるなら `admin-session-login` と `admin-auth-boundary`。 |
| CSRF | ページの POST（`/office-notices`・`/notice-edit`・`/notice-delete`）を `csrf-same-origin-protection` で守る。ログインは無いが、別のサイトからフォームを送らせてお知らせを消させることを防ぐ。App のリソースには付けない。付け忘れを見つけるテストを入れる。same-origin の門は `STREET_NOTICES_ALLOWED_ORIGIN` があるときだけ開き、`ProdModule` はそれが無いと起動しない。トークンの無い POST は 403 で、「この操作はできませんでした。画面を開き直して、もう一度お試しください」と出す。 |
| キャッシュ | 買い物に来る人とホームページが読む App のリソース（`notices`・`notice`・`shop`・`shops`・`notice-feed`）に `cacheable-leaf`（期限なし）。事務局の画面には入れない。消すのは `cache-purge` で、書き込みが、触れたお知らせとお店の URI を `#[Purge]` に宣言する。お知らせとお店は多対多なので、お店のページは、そのお店のお知らせ（全ページ分）を返す内部用の `app://self/shop-notice-ids?shopId={shopId}` に `#[DependsOn]` で依存し、それが `app://self/notice?noticeId={noticeId}` に依存する。直す・消すが `notice?noticeId` を消すと、書く前にそのお知らせが出ていたお店のページが、推移の依存で消える（どのページも）。書く前のお店は読まない。書いたあとのお店は、要求の `shopIds` を body に返し、`app://self/shop?shopId={shopIds*}` で 1 軒ずつ消す（お店を選ばないフォームは `shopIds` を送らず、`#[Purge]` は要求に無いキーを展開できないので、空でも body に入れる）。COMMIT のあとで消すのが失敗しても、同じ要求をもう一度送れば、書く前のお店も消える。関わらないお店のページは残る。お知らせの一覧とホームページ向けの一覧は、載せる・直す・消すのどれでも消す（並びがずれるので、どのページも）。お店の一覧はお知らせを持たないので消さない。書き込みが 400 以上のときは何も消さない。消すのは COMMIT のあと（`NoticeWriter` の行）。ホームページ向けの一覧はページ（`page://self/notice-feed`）にも `#[Cacheable]` を付け、`#[DependsOn(uri: 'app://self/notice-feed')]` で App の一覧への依存を宣言する。App の `notice-feed` を消すとページも消え（ページが受け取らないクエリ `?v=1` で読んだものも）、古い `ETag` での再検証は 200 になる。200 は `ETag`・`Cache-Control: max-age=0`・`Access-Control-Allow-Origin: *` を持つ。ほかのサイトの再検証はブラウザが `If-None-Match` を付けるものだけを考え、スクリプトが付ける `If-None-Match` は許さない（`onOptions()` は無く、本番では OPTIONS が 405。304 は `Access-Control-Allow-Origin` を持たない）。タグはクエリの書き方のまま付くので、App を直に読める CLI と `hal-api-app` では、書き方の違うクエリ（`shop_id=1`、`shopId=01`）で読んだキャッシュが `#[Purge]` で消えない。公開の入口（`public/index.php`、wasm）のルーターは `page://` にしか道を付けないので、ここからは届かない。golden を記録するストーリーのテスト（`ResourceStoryTest`・`HttpStoryTest`・`HtmlStoryTest`）は、キャッシュなしで流れる（キャッシュに当たると `onGet()` とその下の読み込みが走らず、木が前の状態で変わる）。そのプールは BEAR.QueryRepository の既定の `NullAdapter` で何も残らないが、お店の GET は保存の前に `#[DependsOn]` の先（`shop-notice-ids`）を読むので、その読み込みは golden に出る。BEAR.QueryRepository の課題として扱い、直ったら golden を取り直す。すぐに反映されることと、関わらないお店のキャッシュが残ることは `CacheFreshnessTest` が、先に読んでから、付け替え・載せる・消すで確かめる。 |
| キャッシュで確かめていないこと | BEAR.QueryRepository 1.22.0 には、消す前に DB を読んだ GET が、消したあとでキャッシュに保存される競合がある（ライブラリの限界。止める仕組みはライブラリに無い）。テストは要求を 1 つずつ流すので見えない。このアプリでは直していない。 |
| qr-graph の課題 | qr-graph 0.2.0 の `impact` は、`#[DependsOn]` が名前を挙げた URI のタグしか運ばないとみなすので、直す・消すからお店のページ（`notice` → `shop-notice-ids` → `shop`）までたどらず、`shop` の `#[DependsOn]` に `depends-on-never-invalidated` を出す。BEAR.QueryRepository 1.22.0 は推移のタグを付けるので、実行では届く（`CacheFreshnessTest`）。qr-graph の側の課題で、アプリでは直さない。 |
| キャッシュのログ | `dev-` のコンテキスト（`src/Module/DevModule.php`）が `DevQueryRepositoryLogModule` を入れ、プールをファイル（`var/tmp/cli-dev-hal-api-app/observe-pool`）にする。`php bin/dev.php put '/notice-edit?...'` のように 1 要求を流すと `var/log/cli-dev-hal-api-app/observe/latest.json` に木が書かれ、`vendor/bin/stree` で読める。書き込みの木には、要求の `shopIds` のお店ごとに `purge uri=app://self/shop?shopId=N` と `invalidate` が並び、書く前のお店は `notice?noticeId` の `invalidate` で消える。関わらないお店は、書き込みのあとに読んでも `cache_hit` で閉じる。DB を作り直したら `var/tmp/cli-dev-hal-api-app/observe-pool` も消す（古い中身が hit する）。 |
| 失敗の見せ方 | お知らせ・お店が見つからない 404 は、アプリの body の `message` をそのまま出さず、ページが `partial/Message` で決まりの文（「そのお知らせは見つかりません」「そのお店は見つかりません」）と一覧へのリンクを出す。無いお店を選んだ 400 も「そのお店は見つかりません」。入力の誤り（空の題名・本文、空白だけ、長すぎる、必須の引数が無い POST）は 400 で、決まりの文「題名と本文を入れてください。…」を出す。GET の番号に文字（400）と無いパス（404）は「そのページは見つかりません」。これらは `QiqErrorModule` の描く `templates/Error.php` が出し、例外を状態に変えるのは `ErrorPageHandler`（`QiqErrorHandler` の代わり。入力の検査の例外 `JsonSchemaRequestException` を 400 にし、戻り先のために要求のパスとメソッドを渡す）。戻るリンクは、事務局の画面（`/office-*`・`/notice-edit`・`/notice-delete`）なら事務局のお知らせの一覧、ほかはお知らせの一覧。エラーの JSON とサーバのパスは出さない。 |
| 入口 | `/` は `/notices` へ 303。アプリの外から入るのは `goNoticeFeed`（`/notice-feed`、商店街のホームページが読み込む）。どの画面にもリンクは無い。 |
| 時刻 | 保存と API は UTC（RFC 3339）。ページは載せた日を日本の日付で出し、`<time datetime>` には UTC の値を残す。 |
| アプリの外への知らせ | 作らない（[stories.md](stories.md) の「作らないもの」）。 |
