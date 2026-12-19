<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Story;

use function http_build_query;

/**
 * @psalm-type Story = array{
 *     uri: string,
 *     code: int,
 *     path: string,
 *     body: array<string, mixed>,
 *     description?: string,
 *     flow?: string|list<string>,
 *     notes?: array<string, string>
 * }
 */
final class Stories
{
    /** 年末年始のお休み: 八百屋・鮮魚・精肉の 3 軒に出る、一覧の 2 番目のお知らせ */
    private const string YEAR_END = 'd6661879-41d2-44d6-914a-55cab857ed74';

    /** The first notice the office posts in a story (FakeIdGenerator) */
    private const string POSTED = '00000000-0000-4000-8000-000000000001';

    private const string POSTED_AT = '2026-12-15T01:00:00Z';

    private const string TITLE = '冬の福引き';
    private const string BODY = "12月20日（日）に、駅前広場で福引きをします。\n補助券 5 枚で 1 回引けます。";

    /** @return array<string, Story> */
    public static function followable(): array
    {
        return [
            // flow-shopper-see-new-notices
            '買い物に来る人が新しいお知らせを新しい順に見る' => [
                'uri' => 'app://self/notices',
                'code' => 200,
                'path' => '/notices',
                'body' => [
                    'page' => 1,
                    'lastPage' => 2,
                    'notices.0.title' => '歳末大売り出し',
                    'notices.0.postedAt' => '2026-12-14T09:30:00Z',
                    'notices.0.shops' => [],
                    'notices.1.title' => '年末年始のお休み',
                    'notices.1.shops.0.shopName' => '八百屋 みどり屋',
                    'notices.1.shops.2.shopName' => '精肉 ミートたなか',
                    'notices.19.title' => '定休日が変わります',
                ],
                'description' => 'アプリを開くと、お知らせの一覧が載せた日時の新しい順に出る。題名・載せた日時・出るお店の名前が分かり、商店街全体のお知らせにはお店がない。1 ページは 20 件。',
                'flow' => 'flow-shopper-see-new-notices',
            ],
            '買い物に来る人が 2 ページ目で残りのお知らせを見る' => [
                'uri' => 'app://self/notices#link=self:goNoticeList?page=2',
                'code' => 200,
                'path' => '/notices',
                'body' => [
                    'page' => 2,
                    'lastPage' => 2,
                    'notices.0.title' => '金曜の特売',
                    'notices.0.postedAt' => '2026-09-24T23:00:00Z',
                    'notices.11.title' => '商店街のお知らせを始めました',
                    'notices.11.postedAt' => '2026-07-01T00:00:00Z',
                ],
                'description' => '21 件目からは 2 ページ目に出る。半年前に載せたお知らせも、消すまで残っている。',
                'flow' => 'flow-shopper-see-new-notices',
            ],
            '買い物に来る人がお知らせを開いて本文を読む' => [
                'uri' => 'app://self/notices#link=self:goNotice?noticeId=' . self::YEAR_END,
                'code' => 200,
                'path' => '/notice',
                'body' => [
                    'title' => '年末年始のお休み',
                    'body' => "12月31日（木）から1月3日（日）まで、お休みします。\n1月4日（月）から、いつもどおり開けます。",
                    'postedAt' => '2026-12-14T00:00:00Z',
                    'shops.0.shopName' => '八百屋 みどり屋',
                    'shops.1.shopName' => '鮮魚 魚吉',
                    'shops.2.shopName' => '精肉 ミートたなか',
                ],
                'description' => '一覧から「年末年始のお休み」を開くと、本文と、出る 3 軒のお店が見える。',
                'flow' => 'flow-shopper-see-new-notices',
            ],

            // flow-shopper-check-shop-notices
            '買い物に来る人がお店の一覧ですべてのお店を見る' => [
                'uri' => 'app://self/notices#link=self:goShopList',
                'code' => 200,
                'path' => '/shops',
                'body' => [
                    'shops.0.shopName' => '八百屋 みどり屋',
                    'shops.0.shopIntro' => '朝どれの野菜と果物を並べています。',
                    'shops.7.shopName' => 'クリーニング 白鳥',
                ],
                'description' => 'お店の一覧に、8 軒すべてのお店が、通りに並ぶ順に 1 ページで出る。',
                'flow' => 'flow-shopper-check-shop-notices',
            ],
            '買い物に来る人がお店の一覧からお店のページを開く' => [
                'uri' => 'app://self/notices#link=self:goShopList,self:goShop?shopId=1',
                'code' => 200,
                'path' => '/shop',
                'body' => [
                    'shopName' => '八百屋 みどり屋',
                    'shopIntro' => '朝どれの野菜と果物を並べています。',
                    'page' => 1,
                    'lastPage' => 2,
                    'notices.0.title' => '年末年始のお休み',
                    'notices.1.title' => '金曜の特売',
                    'notices.1.postedAt' => '2026-12-10T23:00:00Z',
                ],
                'description' => '八百屋のページに、名前と紹介と、八百屋が出るお知らせが新しい順に出る。いちばん新しい「歳末大売り出し」は商店街全体のお知らせなので出ない。',
                'flow' => 'flow-shopper-check-shop-notices',
            ],
            '買い物に来る人がお知らせに出るお店の名前からお店のページを開く' => [
                'uri' => 'app://self/notices#link=self:goShop?shopId=2',
                'code' => 200,
                'path' => '/shop',
                'body' => [
                    'shopName' => '鮮魚 魚吉',
                    'lastPage' => 1,
                    'notices.0.title' => '年末年始のお休み',
                    'notices.1.title' => '臨時休業のお知らせ',
                ],
                'description' => 'お知らせの一覧で「鮮魚 魚吉」を押すと、魚吉のページが開く。3 軒に出る「年末年始のお休み」は、魚吉のページにも出る。',
                'flow' => 'flow-shopper-check-shop-notices',
            ],
            '何軒ものお店が出るお知らせは、出るお店のどのページにも出る' => [
                'uri' => 'app://self/notice?noticeId=' . self::YEAR_END . '#link=self:goShop?shopId=3',
                'code' => 200,
                'path' => '/shop',
                'body' => ['shopName' => '精肉 ミートたなか', 'notices.0.title' => '年末年始のお休み'],
                'description' => '「年末年始のお休み」を開いて、出るお店の「精肉 ミートたなか」を押すと、精肉店のページにもそのお知らせが出ている。',
                'flow' => 'flow-shopper-check-shop-notices',
            ],
            '買い物に来る人がお店のお知らせの 2 ページ目を見る' => [
                'uri' => 'app://self/shop?shopId=1#link=self:goShop?' . http_build_query(['shopId' => 1, 'page' => 2]),
                'code' => 200,
                'path' => '/shop',
                'body' => [
                    'page' => 2,
                    'lastPage' => 2,
                    'notices.0.postedAt' => '2026-08-06T23:00:00Z',
                    'notices.2.title' => '金曜の特売',
                    'notices.2.postedAt' => '2026-07-23T23:00:00Z',
                ],
                'description' => '八百屋のお知らせは 23 件あり、21 件目からは 2 ページ目に出る。',
                'flow' => 'flow-shopper-check-shop-notices',
            ],
            'お知らせのないお店のページには、お知らせがない' => [
                'uri' => 'app://self/shops#link=self:goShop?shopId=6',
                'code' => 200,
                'path' => '/shop',
                'body' => ['shopName' => 'ひだまり書店', 'page' => 1, 'lastPage' => 1, 'notices' => []],
                'description' => 'お知らせの出ていない「ひだまり書店」のページには、お知らせが 1 件もない（画面には、そのことが出る）。',
                'flow' => 'flow-shopper-check-shop-notices',
            ],
            '無いお店のページは見つからない' => [
                'uri' => 'app://self/shops#link=self:goShop?shopId=99',
                'code' => 404,
                'path' => '/shop',
                'body' => ['message' => 'Shop not found', 'shopId' => 99],
                'description' => '無いお店の番号でお店のページを開くと、見つからない。',
                'flow' => 'flow-shopper-check-shop-notices',
            ],

            // flow-office-post-notice
            '事務局がお知らせの一覧から事務局の一覧に行き、お知らせを載せる' => [
                'uri' => 'app://self/notices#link=self:goOfficeNoticeList,self:doCreateNotice?' . self::notice([7, 2]),
                'code' => 200,
                'path' => '/office-notice',
                'body' => [
                    'noticeId' => self::POSTED,
                    'title' => self::TITLE,
                    'body' => self::BODY,
                    'postedAt' => self::POSTED_AT,
                    'shopIds' => [2, 7],
                ],
                'description' => '事務局が、お知らせの一覧から事務局のお知らせの一覧に移り、喫茶 ほたると鮮魚 魚吉を選んでお知らせを載せる。載せた日時が残り、お店はお店の一覧と同じ順になる。',
                'flow' => 'flow-office-post-notice',
            ],
            '載せたお知らせは、すぐにお知らせの一覧のいちばん上に出る' => [
                'uri' => 'app://self/office-notices#link=self:doCreateNotice?' . self::notice([7, 2]) . ',self:goOfficeNoticeList,self:goNoticeList',
                'code' => 200,
                'path' => '/notices',
                'body' => [
                    'lastPage' => 2,
                    'notices.0.noticeId' => self::POSTED,
                    'notices.0.title' => self::TITLE,
                    'notices.0.postedAt' => self::POSTED_AT,
                    'notices.0.shops.0.shopName' => '鮮魚 魚吉',
                    'notices.0.shops.1.shopName' => '喫茶 ほたる',
                    'notices.1.title' => '歳末大売り出し',
                ],
                'description' => '載せたお知らせは、買い物に来る人のお知らせの一覧のいちばん上に、出るお店の名前とともに出る。',
                'flow' => 'flow-office-post-notice',
            ],
            '載せたお知らせは、選んだお店のページにも出る' => [
                'uri' => 'app://self/office-notices#link=self:doCreateNotice?' . self::notice([7, 2]) . ',self:goNotice,self:goShop?shopId=7',
                'code' => 200,
                'path' => '/shop',
                'body' => ['shopName' => '喫茶 ほたる', 'notices.0.title' => self::TITLE, 'notices.1.title' => 'クリスマスケーキのご予約'],
                'description' => '載せたお知らせを買い物に来る人の画面で開き、出るお店の「喫茶 ほたる」を押すと、ほたるのページのいちばん上に出ている。',
                'flow' => 'flow-office-post-notice',
            ],
            'お店を選ばないお知らせは、商店街全体のお知らせになる' => [
                'uri' => 'app://self/office-notices#link=self:doCreateNotice?' . self::notice([]) . ',self:goNotice',
                'code' => 200,
                'path' => '/notice',
                'body' => ['title' => self::TITLE, 'shops' => []],
                'description' => 'お店を 1 軒も選ばずに載せたお知らせには、出るお店がない（画面には「商店街全体」と出る）。',
                'flow' => 'flow-office-post-notice',
            ],
            '商店街全体のお知らせは、お店のページには出ない' => [
                'uri' => 'app://self/office-notices#link=self:doCreateNotice?' . self::notice([])
                    . ',self:goOfficeNoticeList,self:goNoticeList,self:goShop?shopId=1',
                'code' => 200,
                'path' => '/shop',
                'body' => ['shopName' => '八百屋 みどり屋', 'notices.0.title' => '年末年始のお休み'],
                'description' => 'お店を選ばずに載せたお知らせは、お知らせの一覧には出るが、八百屋のページには出ない。',
                'flow' => 'flow-office-post-notice',
            ],
            '同じ内容で 2 回載せると、お知らせは 2 つになる' => [
                'uri' => 'app://self/office-notices#link=self:doCreateNotice?' . self::notice([])
                    . ',self:goOfficeNoticeList,self:doCreateNotice?' . self::notice([]) . ',self:goOfficeNoticeList',
                'code' => 200,
                'path' => '/office-notices',
                'body' => [
                    'notices.0.title' => self::TITLE,
                    'notices.1.title' => self::TITLE,
                    'notices.2.title' => '歳末大売り出し',
                ],
                'description' => '同じ題名と本文で 2 回載せると、事務局のお知らせの一覧に同じ題名のお知らせが 2 つ並ぶ。',
                'flow' => 'flow-office-post-notice',
            ],
            '無いお店を選んだお知らせは載せられない' => [
                'uri' => 'app://self/office-notices#link=self:doCreateNotice?' . self::notice([2, 99]),
                'code' => 400,
                'path' => '/office-notices',
                'body' => ['message' => 'Shop not found', 'shopIds' => [2, 99]],
                'description' => '無いお店の番号を混ぜて載せようとすると、断られる。',
                'flow' => 'flow-office-post-notice',
            ],

            // flow-office-fix-notice
            '直す画面には、今の題名・本文・出るお店が入っている' => [
                'uri' => 'app://self/office-notices#link=self:goOfficeNotice?noticeId=' . self::YEAR_END,
                'code' => 200,
                'path' => '/office-notice',
                'body' => [
                    'title' => '年末年始のお休み',
                    'body' => "12月31日（木）から1月3日（日）まで、お休みします。\n1月4日（月）から、いつもどおり開けます。",
                    'shopIds' => [1, 2, 3],
                    'shops.7.shopName' => 'クリーニング 白鳥',
                ],
                'description' => '事務局のお知らせの一覧から「年末年始のお休み」を開くと、今の題名・本文と、出る 3 軒のお店に印の付いたお店の一覧が出る。',
                'flow' => 'flow-office-fix-notice',
            ],
            '事務局が題名・本文・出るお店を直す' => [
                'uri' => 'app://self/office-notices#link=self:goOfficeNotice?noticeId=' . self::YEAR_END
                    . ',self:doUpdateNotice?' . self::yearEndFixed([4, 1]),
                'code' => 200,
                'path' => '/office-notice',
                'body' => [
                    'title' => '年末年始のお休み（変更）',
                    'body' => '12月30日（水）から1月3日（日）まで、お休みします。',
                    'postedAt' => '2026-12-14T00:00:00Z',
                    'shopIds' => [1, 4],
                ],
                'description' => '題名と本文を直し、出るお店を八百屋と和菓子にする。載せた日時は変わらない。',
                'flow' => 'flow-office-fix-notice',
            ],
            '直したお知らせは、一覧の同じ位置に直した内容で出る' => [
                'uri' => 'app://self/office-notice?noticeId=' . self::YEAR_END . '#link=self:doUpdateNotice?' . self::yearEndFixed([4, 1])
                    . ',self:goOfficeNoticeList,self:goNoticeList',
                'code' => 200,
                'path' => '/notices',
                'body' => [
                    'notices.1.noticeId' => self::YEAR_END,
                    'notices.1.title' => '年末年始のお休み（変更）',
                    'notices.1.postedAt' => '2026-12-14T00:00:00Z',
                    'notices.1.shops.0.shopName' => '八百屋 みどり屋',
                    'notices.1.shops.1.shopName' => '和菓子 こばやし',
                ],
                'description' => '直したお知らせは、買い物に来る人のお知らせの一覧の 2 番目のまま、直した題名とお店で出る。',
                'flow' => 'flow-office-fix-notice',
            ],
            '直して足したお店のページに、お知らせが出る' => [
                'uri' => 'app://self/office-notice?noticeId=' . self::YEAR_END . '#link=self:doUpdateNotice?' . self::yearEndFixed([4, 1])
                    . ',self:goNotice,self:goShop?shopId=4',
                'code' => 200,
                'path' => '/shop',
                'body' => ['shopName' => '和菓子 こばやし', 'notices.0.title' => '年末年始のお休み（変更）', 'notices.1.title' => 'お正月の和菓子のご予約'],
                'description' => '出るお店に和菓子 こばやしを足すと、こばやしのページにお知らせが出る。',
                'flow' => 'flow-office-fix-notice',
            ],
            '直して外したお店のページから、お知らせが消える' => [
                'uri' => 'app://self/office-notice?noticeId=' . self::YEAR_END . '#link=self:doUpdateNotice?' . self::yearEndFixed([4, 1])
                    . ',self:goNotice,self:goShop?shopId=2',
                'code' => 200,
                'path' => '/shop',
                'body' => ['shopName' => '鮮魚 魚吉', 'notices.0.title' => '臨時休業のお知らせ'],
                'description' => '出るお店から鮮魚 魚吉を外すと、魚吉のページからお知らせが消える。',
                'flow' => 'flow-office-fix-notice',
            ],
            'お店を全部外すと、商店街全体のお知らせになる' => [
                'uri' => 'app://self/office-notice?noticeId=' . self::YEAR_END . '#link=self:doUpdateNotice?' . self::yearEndFixed([])
                    . ',self:goNotice',
                'code' => 200,
                'path' => '/notice',
                'body' => ['title' => '年末年始のお休み（変更）', 'shops' => []],
                'description' => '出るお店の印を全部外して直すと、お知らせにお店がなくなる（画面には「商店街全体」と出る）。',
                'flow' => 'flow-office-fix-notice',
            ],
            '同じ内容で 2 回直しても、結果は同じ' => [
                'uri' => 'app://self/office-notice?noticeId=' . self::YEAR_END . '#link=self:doUpdateNotice?' . self::yearEndFixed([4, 1])
                    . ',self:doUpdateNotice?' . self::yearEndFixed([4, 1]),
                'code' => 200,
                'path' => '/office-notice',
                'body' => [
                    'title' => '年末年始のお休み（変更）',
                    'postedAt' => '2026-12-14T00:00:00Z',
                    'shopIds' => [1, 4],
                ],
                'description' => '同じ内容でもう一度直しても、題名・お店・載せた日時は 1 回目と同じ。',
                'flow' => 'flow-office-fix-notice',
            ],

            // flow-office-remove-notice
            '事務局が要らなくなったお知らせを消す' => [
                'uri' => 'app://self/office-notices#link=self:goOfficeNotice?noticeId=' . self::YEAR_END . ',self:doDeleteNotice',
                'code' => 200,
                'path' => '/office-notices',
                'body' => ['notices.0.title' => '歳末大売り出し', 'notices.1.title' => 'クリスマスケーキのご予約'],
                'description' => '事務局が「年末年始のお休み」を開いて消すと、事務局のお知らせの一覧に戻り、そのお知らせはもう無い。',
                'flow' => 'flow-office-remove-notice',
            ],
            '消したお知らせは、お知らせの一覧からもお店のページからも消える' => [
                'uri' => 'app://self/office-notice?noticeId=' . self::YEAR_END . '#link=self:doDeleteNotice,self:goNoticeList,self:goShop?shopId=1',
                'code' => 200,
                'path' => '/shop',
                'body' => ['shopName' => '八百屋 みどり屋', 'notices.0.title' => '金曜の特売', 'notices.0.postedAt' => '2026-12-10T23:00:00Z'],
                'description' => '消したお知らせは、八百屋のページからも消えている。',
                'flow' => 'flow-office-remove-notice',
            ],
            'お知らせを消しても、出ていたお店は残る' => [
                'uri' => 'app://self/office-notice?noticeId=' . self::YEAR_END . '#link=self:doDeleteNotice,self:goNoticeList,self:goShopList',
                'code' => 200,
                'path' => '/shops',
                'body' => [
                    'shops.0.shopName' => '八百屋 みどり屋',
                    'shops.1.shopName' => '鮮魚 魚吉',
                    'shops.2.shopName' => '精肉 ミートたなか',
                    'shops.7.shopName' => 'クリーニング 白鳥',
                ],
                'description' => '3 軒に出ていたお知らせを消しても、お店の一覧には 8 軒すべてが残る。',
                'flow' => 'flow-office-remove-notice',
            ],
            '消したお知らせを開くと、見つからない' => [
                'uri' => 'app://self/office-notice?noticeId=' . self::YEAR_END . '#link=self:doDeleteNotice,self:goNoticeList,self:goNotice?noticeId=' . self::YEAR_END,
                'code' => 404,
                'path' => '/notice',
                'body' => ['message' => 'Notice not found', 'noticeId' => self::YEAR_END],
                'description' => '消したお知らせを買い物に来る人が開くと、見つからない。',
                'flow' => 'flow-office-remove-notice',
            ],
            '消したお知らせは、事務局の画面でも見つからない' => [
                'uri' => 'app://self/office-notice?noticeId=' . self::YEAR_END . '#link=self:doDeleteNotice,self:goOfficeNotice?noticeId=' . self::YEAR_END,
                'code' => 404,
                'path' => '/office-notice',
                'body' => ['message' => 'Notice not found', 'noticeId' => self::YEAR_END],
                'description' => '消したお知らせは元に戻せず、事務局が開いても見つからない。',
                'flow' => 'flow-office-remove-notice',
            ],

            // flow-homepage-load-notices
            'ホームページ係が新しいお知らせを 10 件読み込む' => [
                'uri' => 'app://self/notice-feed',
                'code' => 200,
                'path' => '/notice-feed',
                'body' => [
                    'notices.0.title' => '歳末大売り出し',
                    'notices.0.postedAt' => '2026-12-14T09:30:00Z',
                    'notices.0.shops' => [],
                    'notices.1.noticeId' => self::YEAR_END,
                    'notices.1.title' => '年末年始のお休み',
                    'notices.1.shops.0.shopName' => '八百屋 みどり屋',
                    'notices.9.title' => '金曜の特売',
                    'notices.9.postedAt' => '2026-11-26T23:00:00Z',
                ],
                'description' => '商店街のホームページが、新しいお知らせを載せた日時の新しい順に 10 件読み込む。題名・載せた日時（世界標準時）・出るお店の名前があり、商店街全体のお知らせにはお店がない。',
                'flow' => 'flow-homepage-load-notices',
            ],
        ];
    }

    /**
     * Stories the HTML story test cannot follow: a link the pages do not offer, or a templated href in a JSON page.
     *
     * @return array<string, Story>
     */
    public static function apiOnly(): array
    {
        return [
            // flow-homepage-load-notices; tests/Http/NoticeFeedTest.php follows the templated goNotice of the page
            'ホームページの一覧から、買い物に来る人の画面でお知らせを開く' => [
                'uri' => 'app://self/notice-feed#link=self:goNotice?noticeId=' . self::YEAR_END,
                'code' => 200,
                'path' => '/notice',
                'body' => ['title' => '年末年始のお休み', 'postedAt' => '2026-12-14T00:00:00Z'],
                'description' => 'ホームページを見た人が、一覧のリンクから、買い物に来る人の画面でお知らせを開き、本文を読む。',
                'flow' => 'flow-homepage-load-notices',
            ],
        ];
    }

    /** @param list<int> $shopIds */
    private static function notice(array $shopIds): string
    {
        return http_build_query(['title' => self::TITLE, 'body' => self::BODY, 'shopIds' => $shopIds]);
    }

    /** @param list<int> $shopIds */
    private static function yearEndFixed(array $shopIds): string
    {
        return http_build_query([
            'title' => '年末年始のお休み（変更）',
            'body' => '12月30日（水）から1月3日（日）まで、お休みします。',
            'shopIds' => $shopIds,
        ]);
    }
}
