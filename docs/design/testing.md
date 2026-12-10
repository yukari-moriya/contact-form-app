# テスト

[目次に戻る](README.md)

## 方針

- 全テストが通ること。`sail artisan test --coverage` のカバレッジ 70% 超を目指す。
- テスト用 DB は SQLite のメモリ上の DB（`phpunit.xml` に `DB_CONNECTION=sqlite` と `DB_DATABASE=:memory:` を書く。D35）。DB を使うテストは `RefreshDatabase` を使う。
- 単体テストのうち、バリデーションとモデルのテストは `exists` / `unique` やリレーションで DB を使うので、`Tests\TestCase` を継承する。
- `sail artisan make:test --unit` で作ると基底クラスが `PHPUnit\Framework\TestCase` になる。DB を使うテストは、作ったあとに `Tests\TestCase` に書き換える。
- テストのメソッドには PHPDoc で `@test` を付け、名前は何を確かめるかを日本語で書く（例: `/** @test */` を付けた `public function カテゴリから複数のお問い合わせを取得できる(): void`）。
- データプロバイダーも PHPDoc に `@dataProvider` で書く（`#[DataProvider]` 属性は使わない）。属性が1つでもあると PHPUnit は PHPDoc を読まないので、`@test` が効かず、そのテストは流れない（エラーにもならない）。
- モデルのリレーションは、`load()` / `with()` で読んでから `$model->relation` を使って確かめる。`preventLazyLoading` が有効なので、先読みしないと例外になる。
- 機能テストでは `withoutVite()` を使い、ビルド済みのファイルがなくても動くようにする。
- カバレッジは Xdebug で測る（D22）。`.env` に `XDEBUG_MODE=coverage` を足して `sail down` → `sail up -d` してから、`sail artisan test --coverage` を実行する。PCOV は止めてあるので、`.env` にこの行がないと「Code coverage driver not available」で止まる（[development.md](development.md) の「カバレッジ（Xdebug）」）。
- `UpdateTagRequest` の単体テストでは、ルートパラメーター `tag` をテスト側で設定する。
- API の機能テストは `getJson()`・`postJson()`・`putJson()`・`deleteJson()` を使う。D28（`Accept` ヘッダーがなくても JSON で返す）を確かめるテストだけは `post()` などを使う。

## テスト一覧（基本要件）

| 種別 | ファイル（予定） | 内容 |
|---|---|---|
| 単体 | `tests/Unit/Requests/IndexContactRequestTest.php` | キーワード・性別・カテゴリ・日付の条件を受け付け、不正な性別の値を拒否する |
| 単体 | `tests/Unit/Requests/StoreContactRequestTest.php` | 必須項目とタグを受け付け、不正な電話番号の形式を拒否する。文字列でない値を、日本語の項目名のメッセージで拒否する |
| 単体 | `tests/Unit/Requests/StoreTagRequestTest.php` | タグ名の必須・文字数制限・重複禁止 |
| 単体 | `tests/Unit/Requests/UpdateTagRequestTest.php` | 自分の今の名前は維持でき、他のタグが使っている名前は拒否する |
| 単体 | `tests/Unit/Models/CategoryTest.php` | 1つのカテゴリから複数のお問い合わせを取得できる（hasMany） |
| 単体 | `tests/Unit/Models/ContactTest.php` | お問い合わせがカテゴリに属し、複数のタグと sync できる |
| 単体 | `tests/Unit/Models/TagTest.php` | 中間テーブルを介して、1つのタグが複数のお問い合わせに紐付く |
| 機能 | `tests/Feature/ContactPageTest.php` | `/` が表示され、`categories`・`tags` がビュー変数として渡り、カテゴリ名・タグ名が表示される。`/thanks` が表示される |
| 機能 | `tests/Feature/AdminAccessTest.php` | 認証済みなら `/admin` を表示でき、未認証なら `/login` へリダイレクトされる |
| 機能 | `tests/Feature/ContactConfirmTest.php` | 検証に通れば `contact.confirm` が表示され、入力内容（氏名・メール・カテゴリ名など）が出る。エラー時はリダイレクトされエラーが返る |
| 機能 | `tests/Feature/ContactStoreTest.php` | 検証に通れば contacts に保存され、タグが contact_tag に記録され、`/thanks` へリダイレクトされる。エラー時はリダイレクトされエラーが返る |
| 機能 | `tests/Feature/AdminSearchTest.php` | キーワード（空白で区切った姓名を含む）・性別・カテゴリ・日付の絞り込みが効き、7件ごとにページ分けされる |
| 機能 | `tests/Feature/AdminContactShowTest.php` | 指定したお問い合わせがカテゴリ情報付きで `admin.show` に表示される |
| 機能 | `tests/Feature/AdminContactDestroyTest.php` | 削除され、`/admin` へリダイレクトされる |
| 機能 | `tests/Feature/TagManagementTest.php` | 認証済みなら編集画面の表示・作成・更新・削除ができ、各操作後に `/admin` へリダイレクトされる。未認証なら拒否され `/login` へリダイレクトされる |
| 機能（任意） | `tests/Feature/AuthTest.php` | 登録・ログイン後に `/admin` へ移る、ログイン失敗時のメッセージ、ログインの `password` に配列を送っても 500 にならない（カバレッジを上げるため） |

## テスト一覧（応用要件）

| 種別 | ファイル（予定） | 内容 |
|---|---|---|
| 単体 | `tests/Unit/Requests/ExportContactRequestTest.php` | 正しい検索条件を受け付け、不正な性別・存在しないカテゴリ・`YYYY-MM-DD` 以外の日付を拒否する |
| 単体 | `tests/Unit/Models/ContactTest.php`（基本要件のファイルに足す） | CSV の1行分の値（列の順、性別・カテゴリの文字、建物の空欄、数式対策）と、書き出した中身（BOM、見出し、新しい順、絞り込み） |
| 機能 | `tests/Feature/ContactExportTest.php` | ログイン済みなら検索条件で絞った CSV をダウンロードでき、条件なしなら全件が新しい順で出る。`page` に関係なく全件が出る。未ログインは `/login`、不正な条件は `/admin` へリダイレクトされる |
| 単体 | `tests/Unit/Requests/Api/V1/IndexContactRequestTest.php` | キーワード・性別・カテゴリ・日付・`page`・`per_page` の条件を受け付け、不正な値（性別 0・4、存在しないカテゴリ、`YYYY-MM-DD` 以外の日付、`page` 0、`per_page` 0・101）を拒否する |
| 単体 | `tests/Unit/Requests/Api/V1/StoreContactRequestTest.php` | 必須項目とタグを受け付け、不正な値（未入力、電話番号の形式、性別、存在しないカテゴリ・タグ）を拒否する。`UpdateContactRequest` も同じルールで検証する |
| 単体 | `tests/Unit/Models/ContactTest.php`（足す） | `updateWithTags()` で項目が更新され、タグが置き換わる。空の配列ならタグがすべて外れる |
| 機能 | `tests/Feature/Api/V1/ContactIndexTest.php` | `data` と `meta` の JSON が返る。検索条件で絞れ、新しい順に並ぶ。`per_page` を省略すると20件、指定するとその件数ずつに分かれる。不正な条件は 422 |
| 機能 | `tests/Feature/Api/V1/ContactShowTest.php` | `category`・`tags` が入った詳細と、`+09:00` 付きの日時が返る。存在しない ID は 404 と `error` の JSON で、日本語がエスケープされない（D29） |
| 機能 | `tests/Feature/Api/V1/ContactStoreTest.php` | contacts と contact_tag に保存され、201 と作成した1件が返る。不正な入力は 422 と日本語のメッセージ。`Accept` ヘッダーがなくても 422 の JSON が返る（D28） |
| 機能 | `tests/Feature/Api/V1/ContactUpdateTest.php` | 更新され、タグが同期され、200 と更新後の1件が返る。`tag_ids` を省略するとタグが外れる。存在しない ID は 404、不正な入力は 422 |
| 機能 | `tests/Feature/Api/V1/ContactDestroyTest.php` | 削除され（contact_tag も消える）、204 が返る。存在しない ID は 404 |

## 境界値と主なケース

| 対象 | 通るもの | 拒否するもの |
|---|---|---|
| `tel` | 数字10桁、11桁 | 9桁、12桁、ハイフンあり（`090-1234-5678`）、数字以外 |
| `detail` | 120文字 | 121文字、空 |
| 姓・名・メール・住所・建物名 | 255文字 | 256文字 |
| `gender`（保存） | 1、2、3 | 0、4、数字以外 |
| `gender`（検索・エクスポート） | 0〜3、未指定 | 4 |
| `gender`（API の一覧） | 1〜3、未指定 | 0、4 |
| `category_id` | 存在する ID | 存在しない ID |
| `tag_ids` | 未選択、存在する ID を複数 | 存在しない ID を含む |
| タグ名（追加） | 50文字 | 51文字、空、既存の名前 |
| タグ名（更新） | 自分の今の名前、50文字 | 他のタグの名前、51文字 |
| パスワード（登録） | 8文字、確認用と一致 | 7文字、確認用と不一致 |
| ページ分け | 7件なら1ページ | 8件なら2ページ目に1件 |
| ページ分け（API の一覧） | `per_page` を省略して20件なら1ページ | 21件なら2ページ目に1件 |
| `per_page`（API の一覧） | 1、100、未指定 | 0、101、数字以外 |
| `page`（API の一覧） | 1、未指定 | 0、数字以外 |
| 日付検索 | 指定日の 00:00 と 23:59 に作られたもの | 前日の 23:59、翌日の 00:00 に作られたもの（作成日時はテストで固定する） |
| 日付の形式（検索・エクスポート・API の一覧） | `2026-11-19`、未指定 | `2026/11/19`、`20261119`、`19 November 2026`、`2026-11-19 12:00`、存在しない日付（`2026-11-31`） |
| キーワード検索 | 姓の一部、名の一部、メールの一部、`_` を含むメールの一部、空白（半角・全角）で区切った「姓 名」 | どれにも当たらない語では0件。区切った語のどれかが当たらなければ0件。空白なしの「姓名」は0件 |
| `string` ルールの項目 | 文字列 | 数値・配列（※の日本語メッセージ。項目名が英語にならない） |
| `password`（ログイン） | 文字列 | 配列（検証エラーで `/login` に戻る。500 にならない） |

- メールの 255 / 256 文字は、ローカル部を 64 文字、ドメインを 50 文字以内のラベルをドットでつないだものにして組み立てる。63 文字のラベルを 2 つ以上続けると、Laravel の `email` ルールが形式として弾き、`max:255` の境界を確かめられない（`StoreContactRequestTest` で実測）。この組み立てなら、256 文字でも `email` ルールは通り、`max:255` だけが落とす。
