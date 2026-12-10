# お問い合わせフォーム（FashionablyLate）設計書

- 作成日: 2026-12-05
- 仕様の原本: 仕様スプレッドシート。本設計書だけで実装できるよう、必要な内容はすべてこのフォルダに書いている。
- 本書と原本が食い違うときは原本に従う。ただし「決定事項」に書いた項目は本書を優先する。

## 目次

| ファイル | 内容 | 読む場面 |
|---|---|---|
| [README.md](README.md) | 概要、対象範囲、技術スタック、モジュール構成、決定事項 | 最初に全体をつかむとき |
| [development.md](development.md) | 開発環境と初期構築、コーディング規約、Git 運用、提出物 | 環境構築・コミット・提出のとき |
| [screens.md](screens.md) | ルーティング、画面遷移図、操作確認表、画面ごとの処理、認証 | コントローラーとルートを書くとき、ブラウザで確かめるとき |
| [api.md](api.md) | 公開 API のルーティング、応答の形、エラーの返し方、確認項目 | API を書くとき、HTTP で確かめるとき |
| [validation.md](validation.md) | 入力チェックとエラーメッセージ、日本語化、エラー時の動作 | FormRequest を書くとき |
| [database.md](database.md) | ER 図、テーブル定義、CRUD 表、モデル、シーディング | マイグレーション・モデル・シーダーを書くとき |
| [testing.md](testing.md) | テストの方針、テスト一覧、境界値 | テストを書くとき |

---

## 概要

### システム

一般ユーザーが使う公開のお問い合わせフォームと、管理者がログインして内容を確認・管理する管理画面からなる Web アプリケーション。応用要件として、お問い合わせを読み書きできる公開 API も持つ。

- coachtech 基礎学習ターム確認テストの課題。教材で学んだバックエンド技術（Laravel、DB 設計、テスト）を実践的にアウトプットすることが目的。
- やること: DB 設計、Web ルートの実装、テストの作成。

### アーキテクチャ

- Traditional Web（SSR）構成。Blade テンプレートとセッション認証（Cookie）で動かす。
- 画面のルートは `routes/web.php`、通常のコントローラーで実装する。
- 公開 API のルートは `routes/api.php` に置き、`Api\V1\ContactController` が JSON を返す。認証はなく、Sanctum は使わない（D27）。詳しくは [api.md](api.md)。
- Blade テンプレート（`resources/`）は完成品として提供されている（提供リポジトリの main ブランチと同一）。フロントエンドの実装は行わない。

### 対象範囲

| 区分 | 内容 | 今回 |
|---|---|---|
| 基本要件 | お問い合わせフォーム（入力・確認・送信・完了）、管理者登録・ログイン・ログアウト、管理画面（一覧・検索・詳細・削除）、タグ管理（追加・編集・削除）、シーディング、テスト | 対象 |
| 応用要件 | CSV エクスポート（`GET /contacts/export`） | 対象 |
| 応用要件 | 公開 API（`/api/v1/contacts`、認証なし・Sanctum は使わない） | 対象 |

---

## 技術スタック

| 項目 | 内容 | 備考 |
|---|---|---|
| PHP | 8.2 | Sail の 8.2 ランタイム |
| フレームワーク | Laravel 10.x | |
| DB | MySQL 8.0 | `mysql/mysql-server:8.0` |
| Web サーバー | Nginx 1.30（`nginx:1.30-alpine`） | `laravel.test` の `artisan serve` の前に置くリバースプロキシ（D2） |
| フロントエンド | Vite 5、Tailwind CSS ^3.4.0、Alpine.js 3 | 提供 Blade が使用 |
| 認証 | Laravel Fortify 1.x | |
| 開発ツール | Docker、Laravel Sail、phpMyAdmin | |
| コード整形 | Laravel Pint | |

---

## モジュール構成

### 作成・変更・削除するファイル

| 層 | ファイル | 役割 | 区分 |
|---|---|---|---|
| ルート | `routes/web.php` | [screens.md](screens.md) の「ルーティング」 | 変更 |
| | `routes/api.php` | [api.md](api.md) の「ルーティング」。Laravel 初期の `/api/user` は消す（D27） | 変更 |
| コントローラー | `app/Http/Controllers/ContactController.php`、`AdminController.php`、`TagController.php` | アクションは [screens.md](screens.md) の「ルーティング」 | 新規 |
| | `app/Http/Controllers/Api/V1/ContactController.php` | アクションは [api.md](api.md) の「ルーティング」 | 新規 |
| FormRequest | `app/Http/Requests/StoreContactRequest.php`、`IndexContactRequest.php`、`ExportContactRequest.php`、`StoreTagRequest.php`、`UpdateTagRequest.php`、`RegisterRequest.php`、`LoginRequest.php` | [validation.md](validation.md) | 新規 |
| | `app/Http/Requests/Api/V1/IndexContactRequest.php`、`StoreContactRequest.php`、`UpdateContactRequest.php` | [validation.md](validation.md) | 新規 |
| リソース | `app/Http/Resources/ContactResource.php`、`CategoryResource.php`、`TagResource.php` | API が返す JSON の形（[api.md](api.md) の「応答の形」） | 新規 |
| ミドルウェア | `app/Http/Middleware/UnescapeUnicodeInJson.php` | API の JSON の日本語をエスケープしない（D29） | 新規 |
| | `app/Http/Kernel.php` | `api` グループの先頭に `UnescapeUnicodeInJson` を足す。コメントアウトした2行を消す（D33） | 変更 |
| 例外 | `app/Exceptions/Handler.php` | `api/*` のエラーを JSON で返す（D28）。お問い合わせが見つからないときの 404 | 変更 |
| モデル | `app/Models/Contact.php`、`Category.php`、`Tag.php` | [database.md](database.md) の「モデル」 | 新規 |
| | `app/Models/User.php` | Laravel 標準のまま（Sanctum の `HasApiTokens` も残す。D27） | — |
| Fortify | `app/Actions/Fortify/CreateNewUser.php` | `RegisterRequest` を使って検証し、ユーザーを作る | 生成後に変更 |
| プロバイダー | `app/Providers/FortifyServiceProvider.php` | ビューの指定、`LoginRequest` の差し替え | 生成後に変更 |
| | `app/Providers/AppServiceProvider.php` | `preventLazyLoading()` | 変更 |
| | `app/Providers/RouteServiceProvider.php` | `HOME = '/admin'` | 変更 |
| コンソール | `app/Console/Kernel.php` | コメントアウトした行を消す（D33） | 変更 |
| 設定 | `config/fortify.php` | [screens.md](screens.md) の「認証（Fortify）」 | 生成後に変更 |
| | `config/app.php` | [development.md](development.md) の「設定値」。コメントアウトした `BroadcastServiceProvider` の行を消す（D33） | 変更 |
| DB | マイグレーション4つ、シーダー4つと `DatabaseSeeder`、ファクトリー3つ | [database.md](database.md) | 新規・変更 |
| 言語 | `lang/ja/auth.php`、`lang/ja/validation.php` | [validation.md](validation.md) の「日本語化」 | 新規 |
| | `lang/en/*` | `lang:publish` で出たものを英語のフォールバックとして残す | 新規 |
| ビルド・環境 | `vite.config.js`、`compose.yaml`、`.env.example` | [development.md](development.md) | 変更 |
| | `docker/nginx/default.conf` | [development.md](development.md) の「Nginx」 | 新規 |
| | `docker/php/pcov.ini` | [development.md](development.md) の「カバレッジ（Xdebug）」 | 新規 |
| テスト | [testing.md](testing.md) の「テスト一覧」の各ファイル | | 新規 |
| | `phpunit.xml` | [testing.md](testing.md) の「方針」（D35） | 変更 |
| 削除 | Fortify が生成する使わない Action（`ResetUserPassword`、`UpdateUserPassword`、`UpdateUserProfileInformation`、`PasswordValidationRules`）と `FortifyServiceProvider` 内のその登録（2段階認証用の `two-factor` 回数制限と `redirectUserForTwoFactorAuthenticationUsing`、ログイン用の `RateLimiter::for('login', ...)` も含む）、2段階認証用マイグレーション（`add_two_factor_columns_to_users_table`）、`tests/Unit/ExampleTest.php`、`tests/Feature/ExampleTest.php`、提供リポジトリのクローン（`Preparedblade-ConfirmationTest-ContactForm/`）、Laravel の初期状態にある使わないファイル（`app/Providers/BroadcastServiceProvider.php`、`app/Http/Middleware/TrustHosts.php`、`routes/channels.php`。D33） | | 削除 |

### 依存の向き

- コントローラーは FormRequest とモデルを使う。API のコントローラーは、さらにリソースを使う。モデルはコントローラー・FormRequest・リソースを知らない。
- ビューに渡すのは、モデル・コレクション・配列だけにする。

---

## 決定事項

仕様に書かれていないこと、仕様どうしが矛盾していたこと、仕様から変えたことについての決定。D1〜D22 は 2026-12-05、D23〜D32 は 2026-12-07、D33・D34 は 2026-12-08、D35 は 2026-12-10 に決定。D8 は 2026-12-08 と 2026-12-10、D2・D22 は 2026-12-10 に見直した。

| No | 決定 | 理由 |
|---|---|---|
| D1 | 開発環境は PHP 8.2 / MySQL 8.0（`mysql/mysql-server:8.0`）に合わせ、phpMyAdmin を足す | 技術スタックの指定どおりにするため。手順どおりに作ると Sail の版の都合で 8.5 / 8.4 になっていた |
| D2 | Web サーバーは Nginx にする。Sail の構成と手順（`sail up -d` など）は変えずに、`compose.yaml` に `nginx` サービスを足してポート 80 で受け、`public/` にないものは `laravel.test` の `artisan serve` に転送する（リバースプロキシ） | 技術スタックの指定が Nginx で、環境構築手順（Sail 標準）の遵守も求められているため |
| D3 | 管理者登録の検証は `RegisterRequest` に書き、`CreateNewUser` から使う | 「Fortify の CreateNewUser を使う」と「バリデーションは必ず FormRequest」の両方を満たすため |
| D4 | 「修正」ボタンは提供 Blade の `history.back()` のまま | Blade は完成品として提供されていて、提供元の最新コミット（採点フィードバック対応）もこの形のため |
| D5 | ログインの検証は Fortify の `LoginRequest` を継承したクラスに差し替える | Fortify 標準にはメール形式のチェックがなく、バリデーションルールを満たせないため |
| D6 | 応用要件（CSV エクスポート・公開 API）は、基本要件のあとに足す。エクスポートは #20、公開 API は #23 で足した | 機能要件に「基本要件実装後に着手」とあるため。最初は両方を対象外にしていた |
| D7 | `first_name` = 姓、`last_name` = 名 | 提供 Blade（入力欄の例が「山田」「太郎」の順）に合わせるため |
| D8 | キーワード検索は姓・名・メールの部分一致。空白（半角・全角）で区切ると、どの語もどれかの項目に部分一致するものを探す（「山田 太郎」で探せる）。空白なしで続けた姓名（「山田太郎」）は探さない。`%`・`_`・`\` はエスケープしない（`%`・`_` は LIKE のワイルドカードとして働く） | 一覧・詳細は「姓 名」と空白入りで表示するので、表示どおりの名前で探せるようにするため。空白なしの姓名は、生 SQL（`CONCAT`）を使わないと探せないため。メールは「完全一致・部分一致どちらでも可」なので部分一致にした。記号をエスケープしないのは、テスト用の SQLite（D35）が `ESCAPE` 句なしでは `\` をエスケープとして扱わず、`ESCAPE` 句を書くには生 SQL が要るため |
| D9 | 中間テーブル名は `contact_tag`（単数形） | テーブル仕様書の指定と Laravel の慣習に合わせるため（命名規則の例外） |
| D10 | Fortify の2段階認証用マイグレーションと、使わない Action を削除する | テーブル仕様書と一致させ、使わないファイルを残さないため |
| D11 | タイムゾーン・言語・Faker の言語は `config/app.php` に直接書く | 環境によって変わらない値のため |
| D12 | `vite.config.js` の `input` に `resources/js/contact/init.js` を足す | 入力ページが読み込んでいて、ないとビルド後にエラーになるため |
| D13 | ログアウト後は `/login` へ移る | 仕様に行き先の指定がないため |
| D14 | 検索条件が不正なときは条件なしの一覧に戻す | Blade に検索エラーの表示箇所がないため |
| D15 | 仕様にないエラーメッセージは、API 仕様の文言を流用するか本書で足す（[validation.md](validation.md) の※印） | メッセージを英語の汎用文にしないため |
| D16 | `lang/ja/pagination.php` と `lang/ja.json` は作らない | デザインどおり英語表記を残すため |
| D17 | 検索結果は新しい順に並べる | 一覧の並び順の指定がないため。エクスポートの「新着順」に合わせた |
| D18 | エラーページ（404・419・500）は作らず、Laravel 標準のままにする | エラー用の Blade は提供されておらず、フロントエンドは課題の範囲外のため |
| D19 | 電話番号は連結後の `tel` を仕様どおり検証し、3つの枠ごとの桁数はチェックしない | 3つの枠は見た目だけで、仕様のルール（ハイフンなし10〜11桁）で十分なため |
| D20 | `ContactFactory` は作成日時を過去30日のランダムな日時にする | 全件が同じ日時だと、日付検索と新しい順の並びを確かめられないため |
| D21 | `main` へのマージは GitHub の PR で行い、本文の一番下に `Closes #<Issue番号>` を書く | マージで Issue が自動で閉じ、Issue と変更の対応が GitHub に残るため |
| D22 | `.env` は、初期構築の DB 設定に `XDEBUG_MODE=coverage` を足すだけにする。カバレッジは Xdebug で測る。`.env` の `XDEBUG_MODE` がそのまま効くように、`compose.yaml` で `XDEBUG_MODE` を `.env` の `XDEBUG_MODE` から読み、Sail のイメージに入っている PCOV は止める | `.env` に `XDEBUG_MODE=coverage` を足して `sail down` → `sail up -d` するだけで、Xdebug で測れるようにするため。Sail の `compose.yaml` は `SAIL_XDEBUG_MODE` しか読まない。また PCOV が有効だと、PHPUnit は Xdebug より PCOV を先に使う。そのため、変えないと Xdebug で測れない。`.env` は秘密情報を含むので、Claude Code からは読み書きしないため |
| D23 | 日付の検索条件（一覧・エクスポート・API の一覧）は `YYYY-MM-DD` だけを受け付ける（`date_format:Y-m-d`）。仕様の `date` から変える | `date` だと `2026-11-19 12:00` などの形式も通り、該当するお問い合わせがあるのに0件になるため。画面の日付欄は `YYYY-MM-DD` を送る。API も、仕様の説明が「YYYY-MM-DD」なので合わせた |
| D24 | `ExportContactRequest` は `IndexContactRequest` を継承し、ルール・メッセージ・不正なときの戻り先（`/admin`）を共有する | 「エクスポート」ボタンは一覧の検索条件をそのまま送るので、片方だけ直してずれるのを防ぐため。不正なときの動きは D14 に合わせた |
| D25 | CSV の表記: 氏名は「姓 名」（半角スペース）、作成日時は `Y-m-d H:i:s`、建物がなければ空欄、ファイル名は `contacts_YYYYMMDD_His.csv`、改行は CRLF | 仕様に指定がないため。氏名は一覧・詳細の表示に、改行は CSV の標準（RFC 4180）に合わせた |
| D26 | CSV では、`=` `+` `-` `@` で始まる値の先頭に `'` を付ける | 公開フォームの入力を Excel で開くので、数式として実行されないようにするため |
| D27 | `routes/api.php` の Laravel 初期の `GET /api/user` は消す。Sanctum（パッケージ、User の `HasApiTokens`、`personal_access_tokens`、`config/sanctum.php`、`GET /sanctum/csrf-cookie`）は Laravel 標準のまま残し、使わない | 仕様で公開 API は認証なし・Sanctum は使わないとされ、`/api/user`（`auth:sanctum`）は仕様にないため。Sanctum を外すと composer・User モデル・マイグレーションまで変わるので、パッケージは残す |
| D28 | `api/*` へのリクエストは、`Accept` ヘッダーがなくてもエラーを JSON で返す（`Handler::shouldReturnJson()` を上書き） | Laravel 標準では `Accept: application/json` がないと、入力エラーが 422 ではなくリダイレクト（302）になるため |
| D29 | API の JSON は日本語をエスケープせずに出す（`JSON_UNESCAPED_UNICODE`。`api` グループのミドルウェアで付ける） | 仕様の応答例が日本語のままで、curl やブラウザで確かめるときに読めるようにするため |
| D30 | API の応答は Laravel 標準の形にする（一覧は `data`・`links`・`meta`。`meta` には仕様の4項目のほか `from`・`to`・`path`・`links` も入る）。日時は ISO 8601 の日本時間（例: `2026-12-07T15:30:00+09:00`） | 仕様に「レスポンスボディの形式は参考例」とあるため。日時は、Laravel 標準の UTC だと、`date` の絞り込みや管理画面と日付がずれて見えるため |
| D31 | 更新（PUT）で `tag_ids` を省略するか空にすると、紐付いたタグをすべて外す | PUT は全体を置き換える操作で、仕様が「タグを同期する」としているため |
| D32 | API の `StoreContactRequest` は Web の `StoreContactRequest` を継承し、`UpdateContactRequest` はそれを継承する（どちらも中身は書かない）。API の `IndexContactRequest` は継承せずに作る | 作成・更新は仕様のルールとメッセージが Web と同じで、片方だけ直してずれるのを防ぐため（D24 と同じ考え）。一覧は、性別の範囲と `page`・`per_page` が Web と違うため |
| D33 | Laravel の初期状態にある、コメントアウトしたコード（`app/Http/Kernel.php` の2行、`app/Console/Kernel.php` と `config/app.php` の1行ずつ）と、使わないファイル（`BroadcastServiceProvider`、`TrustHosts`、`routes/channels.php`）を消す | 「不要なコメントアウトを残さない」「使わないファイルを残さない」に合わせるため。D10 と同じ考え |
| D34 | ログインの `password` に、仕様の「必須」に加えて `string` を付ける | Fortify 標準の検証と同じにするため。付けないと、配列を送ったときに `password_verify()` が型エラーになり 500 を返す |
| D35 | テストは SQLite のメモリ上の DB で流す（`phpunit.xml` に `DB_CONNECTION=sqlite` と `DB_DATABASE=:memory:`）。MySQL の `testing` データベースは使わない（`compose.yaml` にある、それを作るスクリプトのマウントは Sail の標準なので残す） | DB サーバーに接続せず、テストのたびにメモリ上に作り直すので、開発用の DB にも MySQL の状態にも左右されないため。MySQL と SQLite で動きが違う書き方はテストで確かめられないので、使わない（D8） |
