実施日: 2026-12-07

# 受け入れ報告（FashionablyLate お問い合わせフォーム）

## 概要

| 項目 | 結果 |
|---|---|
| 対象 | ブランチ `chore/17-acceptance`（`198989c`。`main` と同じ位置。`origin/main` は1つ前の `64d1a20`） |
| 前提 | `sail artisan migrate:fresh --seed` 直後の DB（users 1 / categories 5 / tags 5 / contacts 20 / contact_tag 36） |
| ① 操作確認表 × 動いているアプリ（UAT） | SC-01〜SC-22 の 22 件すべて「満たす」 |
| ② 機能一覧 × 実物のルート | ズレ 4 件（前回から保留中の API まわり 3 件、前回見落としていた Fortify のルート名 1 件）。今回足したエクスポートのルートは表どおり。「作らないもの」はすべて作られていない |
| ③ CRUD 表 × コード | ズレ 1 件（前回から保留中の API まわり）。今回足したエクスポートの行を含め、表の操作・空欄・注記はすべてコードと一致 |
| ズレへの対応 | 5 件のうち、Fortify のルート名の 1 件は設計書を実物に合わせて直した（`198989c`）。API まわりの 4 件は保留のまま |
| テスト | 161 passed（381 assertions）、カバレッジ 96.5% |
| 整形（Pint） | passed |

---

## ① 操作確認表（`docs/design/screens.md`）× 動いているアプリ

- 方法: Playwright でブラウザを操作し、判定は画面の文字と DOM の値で行った。リダイレクトとステータスは `fetch` と `curl` でも確かめた。エクスポート（SC-21・SC-22）は、ダウンロードした CSV を DB の値と1行ずつ比べた（BOM、改行、見出し、件数、並び、各列の値）。
- URL は `http://localhost`、管理者は `test@example.com` / `password`。
- 画面の CSS・JS は `public/build` のビルド済み資産を読んでいる（`public/hot` がないため）。ビルドは 12/5 21:57 で、`resources/` の最後の変更（12/5 17:34）より新しい。
- 証拠は `uat-shots/acceptance-17/` に、スクリーンショット 43 枚とダウンロードした CSV 2 つがある（git では追跡しない）。

| ID | 期待する結果 | 実際に確かめた値 | 判定 | 証拠 |
|---|---|---|---|---|
| SC-01 | 種類とタグの選択肢が5件ずつ | 種類: 1 商品のお届けについて / 2 商品の交換について / 3 商品トラブル / 4 ショップへのお問い合わせ / 5 その他。タグ: 1 質問 / 2 要望 / 3 不具合報告 / 4 ご意見 / 5 その他 | 満たす | SC-01-form-options.png |
| SC-02 | 建物名・タグ以外の項目の下に赤字のエラー | 8件: 姓を入力してください / 名を入力してください / 性別を選択してください / メールアドレスを入力してください / 電話番号を入力してください / 住所を入力してください / お問い合わせの種類を選択してください / お問い合わせ内容を入力してください。文字色 rgb(220, 38, 38)。建物名・タグにはエラーなし | 満たす | SC-02-empty-errors.png |
| SC-03 | それぞれのエラー。入力した値は残る | メールアドレスはメール形式で入力してください / 電話番号はハイフンなしの10〜11桁で入力してください / お問い合わせ内容は120文字以内で入力してください。入力欄に `test`、`09`・`1234`・`567`、121文字の内容と、姓名・性別・住所・建物名・種類・タグ（1・3）が残る | 満たす | SC-03-format-errors-values-kept.png |
| SC-04 | 性別・種類・タグは文字、電話はつないだ数字 | 受入 花子 / 女性 / 商品トラブル / 質問, 不具合報告 / 09012345678。hidden の `tag_ids[]` は 1 と 3 | 満たす | SC-04-confirm-page.png |
| SC-05 | 入力ページに戻る | `/`（見出し「Contact」）に戻り、入力値（電話 `090`・`1234`・`5678` など）とタグ 1・3 が残る。直前の履歴が SC-03 のエラー画面だったため、そのときの赤字3件も見える（`history.back()`。D4） | 満たす | SC-05-back-to-form.png |
| SC-06 | サンクスページ → 空の入力ページ。contacts が1件、contact_tag が2件増える | `/thanks` に「お問い合わせありがとうございました」。HOME で `/` に戻り、入力欄と選択はすべて空、エラー0件。contacts 20 → 21、contact_tag 36 → 38（id 21 に質問・不具合報告） | 満たす | SC-06a-thanks.png, SC-06b-home-empty-form.png |
| SC-07 | 空・7文字・確認用と不一致のそれぞれのエラー | 空: お名前を入力してください / メールアドレスを入力してください / パスワードを入力してください。7文字: パスワードは8文字以上で入力してください（お名前とメールは残る）。不一致: パスワードと一致しません（password 欄の下） | 満たす | SC-07a〜c |
| SC-08 | `/admin` → `/login` | 登録後 `/admin`（見出し「Admin」、users 1 → 2）。logout 後 `/login`（見出し「Login」）、続けて `/admin` を開くとリダイレクト | 満たす | SC-08a, SC-08b |
| SC-09 | 「ログイン情報が登録されていません」。6回目は回数制限のメッセージ | 1〜5回目: ログイン情報が登録されていません（メール欄の下）。6回目: ログインの試行回数が多すぎます。36 秒後にもう一度お試しください。（`/login` のまま） | 満たす | SC-09a, SC-09b |
| SC-10 | `/admin` に移る | 30秒待ち、SC-13 で使う値を DB から読んだあとでログイン。`/admin`、見出し「Admin」、logout ボタンあり、エラーなし | 満たす | SC-10-login-admin.png |
| SC-11 | それぞれ `/login`、`/admin` に移る | ログイン中の `/login` → `/admin`（fetch で最終 URL `/admin`、200）。未ログインの `/admin` → `curl` で `302 → http://localhost/login`。ゲスト用のタブでも `/login` に移る | 満たす | SC-11a, SC-11b |
| SC-12 | 7件ずつ出て、Next で次のページへ | 「Showing 1 to 7 of 21 results」で7行（id 21, 9, 1, 12, 2, 3, 8）。Next で `?page=2`、「Showing 8 to 14 of 21 results」で7行（id 19, 10, 6, 18, 15, 14, 5）。並びは DB の新しい順と一致 | 満たす | SC-12a, SC-12b |
| SC-13 | 絞り込まれる。ページを移っても条件が残り、リセットで最初の一覧に戻る | キーワード「石田」→ 2件（石田 真綾・石田 花子）。男性 → 6件すべて男性（DB の男性 6 件と同じ）。種類「その他」→ 7件（id 1, 10, 15, 14, 13, 11, 7。DB と一致）。2026-12-03 → 2件（高橋 和也・吉本 治。DB と一致）。「example.com」＋その他 →「Showing 1 to 7 of 8 results」、Next で `?keyword=example.com&gender=3&page=2`「Showing 8 to 8 of 8 results」、入力欄に条件が残る。リセット → `/admin`「Showing 1 to 7 of 21 results」、入力欄は空 | 満たす | SC-13a〜f |
| SC-14 | 条件なしの一覧が出る | `/admin?gender=9` → `/admin` にリダイレクト、「Showing 1 to 7 of 21 results」、エラー表示なし（D14） | 満たす | SC-14-invalid-gender-unfiltered.png |
| SC-15 | 性別・種類・タグが文字で出る → 一覧から消える | 自分が送った id 21 で確認。詳細: 女性 / 商品トラブル / 質問, 不具合報告。削除後 `/admin`「Showing 1 to 7 of 20 results」で id 21 なし。contacts 21 → 20、contact_tag 38 → 36 | 満たす | SC-15a, SC-15b |
| SC-16 | 404 | HTTP 404、タイトル「Not Found」、本文「404 Not Found」（Laravel 標準。D18） | 満たす | SC-16-not-found.png |
| SC-17 | 追加フォームの下にエラー | 空: タグ名を入力してください。51文字: タグ名は50文字以内で入力してください。「質問」: そのタグ名は既に使用されています。3つとも追加フォームの中に出て、タグは5件のまま | 満たす | SC-17a〜c |
| SC-18 | 一覧と、入力ページのチェックボックスに出る | 「受入確認」（id 6）がタグ一覧と、入力ページのチェックボックス（value 6）の両方に出る | 満たす | SC-18a, SC-18b |
| SC-19 | 通る・重複のエラー・一覧に反映、の順 | 同じ名前 → エラーなしで `/admin`。「質問」→ `/admin/tags/6/edit` のまま「そのタグ名は既に使用されています」。「受入確認済み」→ タグ一覧と、お問い合わせ id 22 の行のタグ表示（要望 受入確認済み）に反映 | 満たす | SC-19a〜c |
| SC-20 | 一覧からも、お問い合わせのタグ表示からも消える | タグ一覧が id 1〜5 に戻る。id 22 の一覧の行と詳細のタグが「要望, 受入確認済み」→「要望」。contact_tag 38 → 37 | 満たす | SC-20a〜d |
| SC-21 | `contacts_YYYYMMDD_His.csv`。BOM 付き、1行目は見出し、2行目から全件が一覧と同じ新しい順、性別・カテゴリは文字 | 「エクスポート」のリンクは `/contacts/export?`。`contacts_20261207_171833.csv` がダウンロードされた。先頭に BOM（`EF BB BF`）、1行目は ID / 氏名 / 性別 / メール / 電話 / 住所 / 建物 / カテゴリ / 内容 / 作成日時、行末はすべて CRLF（21行）。データ 20 行で、id の並び（9, 1, 12, …, 7, 20）は一覧の3ページ分の並びとも DB の新しい順とも一致。各列の値は DB と一致し、性別は 男性・女性・その他、カテゴリは文字。建物のない3件（id 6, 5, 17）は空欄 | 満たす | SC-21a-admin-list-no-conditions.png, SC-21-contacts_20261207_171833.csv |
| SC-22 | 条件に当たる全件（「of N results」の N 件） | 「example.com」＋その他で検索 →「Showing 1 to 7 of 8 results」→ Next で `?keyword=example.com&gender=3&page=2`「Showing 8 to 8 of 8 results」（1行）。「エクスポート」のリンクは `/contacts/export?keyword=example.com&gender=3&page=2`。`contacts_20261207_171855.csv` のデータは 8 行（id 12, 2, 6, 15, 5, 17, 11, 7）で、DB で同じ条件を引いた 8 件と、並びも値も一致。性別はすべて「その他」、メールはすべて example.com を含む | 満たす | SC-22a-search-page2.png, SC-22-contacts_20261207_171855.csv |

### UAT で作って消したデータ

| データ | 作った確認 | 消した方法 |
|---|---|---|
| お問い合わせ id 21 | SC-06 | SC-15 の「削除」 |
| お問い合わせ id 22（SC-20 用に「要望」「受入確認」タグを付けて送信） | SC-18 のあと | SC-20 のあとに詳細ページの「削除」（contacts 21 → 20、contact_tag 37 → 36） |
| タグ id 6 | SC-18 | SC-20 の「削除」 |
| ユーザー `uat-admin17@example.com` | SC-08 | 確認後に Eloquent で削除 |

確認後の件数は users 1 / categories 5 / tags 5 / contacts 20（id 1〜20）/ contact_tag 36 で、確認前と同じ。シーダーが入れたデータは消しても書き換えてもいない。ダウンロードした CSV は `.playwright-mcp/` から `uat-shots/acceptance-17/` に写し、`.playwright-mcp/` は消した。

### UAT で想定と違ったこと

- Playwright のブラウザに前回のログイン状態が残っていたので、始める前にログアウトした。
- SC-12 で `a[rel=next]` を押すと、画面に出ていない方のリンクに当たって時間切れになった。そのとき撮った SC-12b は1ページ目の画面だったので消し、画面に出ている「Next »」のリンクを押して撮り直した。
- SC-09 で回数制限がかかったため、SC-10 の前に30秒待った。

---

## ② 機能一覧（`docs/design/screens.md` の「ルーティング」と決定事項）× 実物のルート

- 方法: `sail artisan route:list --except-vendor -v`（アプリのもの 13 本。`api/user` を含む）と `sail artisan route:list`（パッケージ込みで 25 本）を出し、ルーティング表・コード・`curl` の応答で突き合わせた。

### 一致したもの

| 設計書の記述 | 実際に確かめた値 |
|---|---|
| ルーティング表の自前のルート 12 本 | パス・メソッド・ルート名・コントローラー@アクション・FormRequest・`auth` ミドルウェアがすべて表どおり |
| 今回足した `GET /contacts/export`（D24） | ルート名 `contact.export`、`ContactController@export`、`ExportContactRequest`、`auth`（`Authenticate`）。未ログインで開くと `302 → http://localhost/login` |
| Fortify が登録するルート 5 本、パスワード確認用の 3 本（使わない） | すべて登録されている。ルート名は POST の2本を除いて記載どおり（ズレ #4） |
| 開発用の依存が登録する `_ignition/*` の 3 本（使わない） | 記載どおり登録されている |
| Blade が指すパスにルートがある | `href`・`action` のパス（外部のフォントを除く）はすべてルートがある。前回 404 だった「エクスポート」のリンク `/contacts/export?…` も、今はルートがある |
| 公開 API は作らない（D6） | `GET /api/v1/contacts` → 404 |
| Fortify は登録だけ使う | `features` は `Features::registration()` だけ。`/forgot-password`・`/reset-password/x`・`/email/verify`・`/user/profile-information`・`/user/password`・`/two-factor-challenge`・`/user/two-factor-authentication` はすべて 404 |
| 「修正」のサーバー側の処理は作らない（D4） | 該当するルートなし |
| `lang/ja/pagination.php` と `lang/ja.json` は作らない。`fallback_locale` は `en`（D16） | `lang/ja` には `auth.php`・`validation.php` だけ。`fallback_locale` は `'en'` |
| エラーページは作らない（D18） | `resources/views/errors/` なし。404 は Laravel 標準（SC-16） |
| 使わない Fortify の Action などを削除（D10） | `app/Actions/Fortify` は `CreateNewUser.php` だけ。2段階認証のマイグレーションと `tests/` の `ExampleTest.php` はない |
| サービスクラス・`laravel-lang/*` は使わない | `app/Services` なし。`composer.json`・`composer.lock` に `laravel-lang` は 0 件 |

### ズレ

| # | 設計書 | 実際に確かめた値 |
|---|---|---|
| 1 | ルーティングに API の記載なし。公開 API は対象外（D6） | `routes/api.php` に Laravel 初期状態の `GET /api/user`（`auth:sanctum`）がある。未ログインで 302 → `/login`、JSON を求めると 401 `{"message":"Unauthenticated."}`（前回と同じ） |
| 2 | Sanctum のルートは記載なし | `GET /sanctum/csrf-cookie` → 204（前回と同じ） |
| 3 | 公開 API は対象外（D6） | Sanctum のパッケージ（`composer.json` の `laravel/sanctum`）、User の `HasApiTokens`、`personal_access_tokens` テーブル（0 件）がある（前回と同じ） |
| 4 | 認証のルート表で、`POST /login`・`POST /register` のルート名が「—」 | Fortify（v1.36.2）が `login.store`・`register.store` という名前を付けている。Fortify を入れたとき（`d7673ea`）からこの名前で、前回の受け入れでは見落としていた。アプリのコードとテストはこの名前を使っていない |

---

## ③ CRUD 表（`docs/design/database.md`）× コード

- 方法: 各機能のコントローラー・FormRequest・モデル・マイグレーション・シーダーを読み、UAT の件数の変化と tinker の値で裏を取った。

### 一致したもの

| 設計書の記述 | 実際に確かめた値 |
|---|---|
| 表に書いた C・R・U・D（15 行） | すべてコードの操作と一致（入力・確認・送信、登録・ログイン・ログアウト、一覧・詳細・削除、エクスポート、タグの追加・編集画面・更新・削除、シーディング） |
| 今回足した「エクスポート」の行（categories R、contacts R） | `Contact::writeCsv()` が `with('category')->search()->lazy()` で contacts と categories を読む。`ExportContactRequest` の `exists:categories,id` も categories の R。tags・contact_tag の欄は空で、CSV にタグの列はなく、tags・contact_tag を読むコードもない |
| お問い合わせ削除・タグ削除で contact_tag は CASCADE | `contact_tag` の `contact_id`・`tag_id` はどちらも `cascadeOnDelete()`。UAT で、お問い合わせ id 21 の削除で contact_tag 38 → 36、タグ id 6 の削除で 38 → 37、お問い合わせ id 22 の削除で 37 → 36 |
| 重複チェック・存在チェックの R | `StoreTagRequest` の `unique:tags,name`、`UpdateTagRequest` の `Rule::unique('tags')`、`RegisterRequest` の `unique:users,email`。送信は `StoreContactRequest` の `exists:categories,id`・`exists:tags,id` |
| categories は画面から追加・変更・削除できない | categories を変えるルートはない |
| users と contacts には更新（U）の画面がない | contacts を更新するルートはない。Fortify のプロフィール更新・パスワード更新は 404 |
| 表に書かない読み取り（`auth` の users、ルートモデルバインディング、`sync()`） | 注記のとおり。エクスポートも `auth` のグループの中にあり、注記に挙げた機能に入っている |

### ズレ

| # | 設計書 | 実際に確かめた値 |
|---|---|---|
| 5 | CRUD 表に `/api/user` の行も `personal_access_tokens` の列もない | `/api/user` はトークン付きなら users・personal_access_tokens を読む（コードから読んだ動き。トークンは 0 件で、発行する画面もコードもないため実測はしていない。前回と同じ） |

---

## ズレへの対応（どちらに合わせたか）

| # | ズレ | 合わせた先 | 対応 |
|---|---|---|---|
| 1 | `GET /api/user` が設計書にない | 保留（実物も設計書も変えない） | 公開 API を作るときにまとめて決める（D6） |
| 2 | `/sanctum/csrf-cookie` が設計書にない | 保留 | 同上 |
| 3 | 対象外の API 用に Sanctum のパッケージが入っている | 保留 | 同上 |
| 4 | `POST /login`・`POST /register` のルート名が設計書にない | 設計書を実物に合わせた | `screens.md` の認証のルート表に `login.store`・`register.store` を書いた |
| 5 | CRUD 表に `/api/user` と `personal_access_tokens` がない | 保留 | 1 と同じ |

- 設計書の修正は `198989c docs: Fortify の POST ルートのルート名を書く` で main にコミットした。main はまだ push していない。
- アプリのコードは変えていない。UAT で見つかったズレはなかった。

---

## テストと整形

### テスト（`sail artisan test --coverage`）

- 結果: **161 passed（381 assertions）**、18.23 秒。失敗・スキップなし。
- カバレッジ: **Total 96.5%**（testing.md の目標は「70% 超」）。
- テストは DB `testing` を使う（`phpunit.xml`）。テストのあとも開発用 DB の件数は変わっていない。
- 100% でないファイル（前回と同じ5つ・同じ行）:

| ファイル | カバレッジ | 通らない所 | 理由 |
|---|---|---|---|
| `Http/Requests/RegisterRequest` | 94.1% | 11行目 `authorize()` | `CreateNewUser` は `rules()` と `messages()` だけを使うため（D3） |
| `Providers/RouteServiceProvider` | 90.0% | 28行目 API 用の回数制限 | API 経由のリクエストがないため |
| `Console/Kernel` | 66.7% | 16行目 `schedule()` | 定期実行を使っていない（Laravel 標準のまま） |
| `Http/Middleware/TrustHosts` | 0% | 全体 | `Http/Kernel.php` で登録がコメントアウトされている（Laravel 標準のまま） |
| `Providers/BroadcastServiceProvider` | 0% | 全体 | `config/app.php` で登録がコメントアウトされている（Laravel 標準のまま） |

- コントローラー3つ、`RegisterRequest` 以外の FormRequest 6つ（今回足した `ExportContactRequest` を含む）、モデル4つ（CSV を書く `Contact` を含む）、`CreateNewUser`、`FortifyServiceProvider` は 100%。

### 整形（Pint）

- `sail bin pint --test`（着手前と、テストのあと）: どちらも passed、終了コード 0。

---

## 引き渡しの状態

| 項目 | 状態 |
|---|---|
| ブランチ | `chore/17-acceptance`（`198989c`）。`main` と同じ位置。`chore/17-acceptance` はリモートに push していない |
| main | 設計書の修正 `198989c` の分だけ `origin/main`（`64d1a20`）より先にある。push していない |
| 作業ツリー | この報告書を書く前の時点で変更なし |
| コンテナ | laravel.test・mysql（healthy）・phpmyadmin が起動中。`http://localhost` は 200 |
| Vite | 開発サーバー（ポート 5173）は今回の作業の前から動いていて、200 を返す。止めていない。`public/hot` がないので、画面は `public/build` のビルド済み資産を読む |
| DB | シーダー直後と同じ件数: users 1（`test@example.com`）/ categories 5 / tags 5 / contacts 20 / contact_tag 36 |
| スクリーンショット | `uat-shots/acceptance-17/` に 43 枚と CSV 2 つ。`.gitignore` 済みで、リポジトリには入らない |

### 確かめていないこと

- `/api/user` にトークンを付けたときの動き（トークンが 0 件で、発行する手段がないため）。
- ダウンロードした CSV を Excel などの表計算ソフトで開いたときの見え方（文字化けしないか）。中身はバイト列と Python の `csv` で確かめた。
- `=` `+` `-` `@` で始まる値に `'` を付ける処理（D26）は、画面からは確かめていない。シーダーのデータにそう始まる値がなく、CSV の値はすべて DB の値そのままだった。この処理はテスト（`ContactTest`）でだけ確かめた。
- `.env`・`.env.example` は読んでいない（D22）。
- ブラウザは Playwright の Chromium だけで確かめた。
