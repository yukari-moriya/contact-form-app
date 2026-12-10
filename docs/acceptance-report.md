実施日: 2026-12-10

# 受け入れ報告（FashionablyLate お問い合わせフォーム）

## 概要

| 項目 | 結果 |
|---|---|
| 対象 | ブランチ `chore/28-acceptance`（`93422b0`。`main` と同じ位置で、#27 の Nginx（PR #29）を含む） |
| 前提 | `sail artisan migrate:fresh --seed` 直後の DB（users 1 / categories 5 / tags 5 / contacts 20 / contact_tag 42）。シーダーは各お問い合わせにタグを無作為に1〜3個付けるので、contact_tag は作り直すたびに変わる（前回は 43） |
| Web サーバー（D2） | `development.md` の「Nginx」の確かめ方をすべて満たす。ポート 80 は `nginx`、`laravel.test` は 5173 だけ。`/` は 200 で `Server: nginx/1.30.9`、`/favicon.ico` と `/build/assets/*.css` は Nginx が返す、`/index.php` でソースは出ない、`/.htaccess` は 403、API の URL は `http://localhost/...`。①・④ はすべて Nginx を通した結果 |
| ① 操作確認表 × 動いているアプリ（UAT） | SC-01〜SC-23 の 23 件すべて「満たす」 |
| ② 機能一覧 × 実物のルート | ズレなし。ルートは前回と同じ 17 本（パッケージ込みで 29 本） |
| ③ CRUD 表 × コード | ズレなし。#27 は `compose.yaml` と Nginx の設定だけで、表の操作は変わらない |
| ④ API の確認項目 × 動いているアプリ | API-01〜API-15 の 15 件すべて「満たす」。あわせて、Nginx を通した回数制限（61 回目に 429）も確かめた |
| 追加の確認 | IPv6 での接続、Nginx を通した API の 500、D26 を画面から、CSV を Excel で開いたときの見え方、ユーザーの Chrome（Windows）からの表示は、すべて「満たす」 |
| ズレへの対応 | 新しいズレはない。前回から持ち越した保留もない |
| 提出前の確認 | `development.md` の「提出前の確認」（Pint・テスト・`Server: nginx`・テーブル定義・ER 図）はすべて満たす。README の手順を clone から試し、最後まで動いた。そのあとで Nginx が一度起動しなかったので、直し方を設計書と README に書いた（#31） |
| #33 のあとの確認 | README の手順を clone から試し、最後まで動いた（`.env.example` の `XDEBUG_MODE=coverage` がコンテナに届き、テストは Xdebug で 99.7%）。① SC-01〜23 の 23 件、④ API-01〜15 の 15 件を流し直し、すべて「満たす」（「#33 のあとの確認」） |
| #35 のあとの確認 | テスト用 DB を SQLite のメモリ上の DB にした（D35）。キーワード検索を変えたので、SC-13 と API-03 を流し直し、どちらも「満たす」（「#35 のあとの確認」） |
| テスト | 238 passed（557 assertions）、カバレッジ 99.7%（Xdebug）。#35 でテスト用 DB を SQLite にし、記号のキーワード検索のテスト 5 件を消した |
| 整形（Pint） | passed |

---

## ① 操作確認表（`docs/design/screens.md`）× 動いているアプリ

- 方法: Playwright でブラウザを操作し、判定は画面の文字と DOM の値で行った。リダイレクトとステータスは `fetch` と `curl` でも確かめた。検索（SC-13）は DB の値と、エクスポート（SC-21・SC-22）はダウンロードした CSV を DB の値と1行ずつ比べた（BOM、改行、見出し、件数、並び、各列の値）。
- URL は `http://localhost`（Nginx）、管理者は `test@example.com` / `password`。
- 画面の CSS・JS は、確認のあいだだけ起動した Vite の開発サーバーから読んだ。
- 絞り込みの結果が7件以下のときはページ送りが出ないので、「Showing …」の文字はなく、件数は行数で数えた。
- 証拠は `uat-shots/acceptance-28/` に、スクリーンショット 50 枚とダウンロードした CSV 2 つがある（git では追跡しない）。

| ID | 期待する結果 | 実際に確かめた値 | 判定 | 証拠 |
|---|---|---|---|---|
| SC-01 | 種類とタグの選択肢が5件ずつ | 種類: 1 商品のお届けについて / 2 商品の交換について / 3 商品トラブル / 4 ショップへのお問い合わせ / 5 その他。タグ: 1 質問 / 2 要望 / 3 不具合報告 / 4 ご意見 / 5 その他 | 満たす | SC-01-form-options.png |
| SC-02 | 建物名・タグ以外の項目の下に赤字のエラー | 8件: 姓を入力してください / 名を入力してください / 性別を選択してください / メールアドレスを入力してください / 電話番号を入力してください / 住所を入力してください / お問い合わせの種類を選択してください / お問い合わせ内容を入力してください。文字色 rgb(220, 38, 38)。建物名・タグにはエラーなし | 満たす | SC-02-empty-errors.png |
| SC-03 | それぞれのエラー。入力した値は残る | メールアドレスはメール形式で入力してください / 電話番号はハイフンなしの10〜11桁で入力してください / お問い合わせ内容は120文字以内で入力してください。入力欄に `test`、`09`・`1234`・`567`、121文字の内容と、姓名（受入 花子）・性別（女性）・住所・建物名・種類（商品トラブル）・タグ（1・3）が残る | 満たす | SC-03-format-errors-values-kept.png |
| SC-04 | 性別・種類・タグは文字、電話はつないだ数字 | 受入 花子 / 女性 / uat28@example.com / 09012345678 / 東京都渋谷区千駄ヶ谷1-2-3 / 千駄ヶ谷マンション305 / 商品トラブル / 質問, 不具合報告。hidden の `tel` は `09012345678`、`tag_ids[]` は 1 と 3 | 満たす | SC-04-confirm-page.png |
| SC-05 | 入力した値が残った状態で入力ページに戻る（残るかはブラウザ次第。D4） | 「修正」で `/`（見出し「Contact」）に戻り、姓名・性別（女性）・メール・電話（`090`・`1234`・`5678`）・住所・建物名・種類（商品トラブル）・タグ（1・3）・内容がすべて残る。エラー表示は0件（SC-04 の前に入力ページを開き直したので、直前の履歴はエラーのない入力ページ） | 満たす | SC-05-back-to-form-values-kept.png |
| SC-06 | サンクスページ → 空の入力ページ。contacts が1件、contact_tag が2件増える | `/thanks` に「お問い合わせありがとうございました」。HOME で `/` に戻り、入力欄と選択はすべて空、エラー0件。contacts 20 → 21、contact_tag 42 → 44（id 21 に質問・不具合報告） | 満たす | SC-06a-thanks.png, SC-06b-home-empty-form.png |
| SC-07 | 空・7文字・確認用と不一致のそれぞれのエラー | 空: お名前を入力してください / メールアドレスを入力してください / パスワードを入力してください。7文字: パスワードは8文字以上で入力してください（お名前とメールは残る）。不一致: パスワードと一致しません（password 欄の下） | 満たす | SC-07a〜c |
| SC-08 | `/admin` → `/login` | 登録後 `/admin`（見出し「Admin」、users 1 → 2）。logout 後 `/login`（見出し「Login」） | 満たす | SC-08a, SC-08b |
| SC-09 | 「ログイン情報が登録されていません」。6回目は回数制限のメッセージ | SC-08 のユーザーで、1〜5回目: ログイン情報が登録されていません。6回目: ログインの試行回数が多すぎます。57 秒後にもう一度お試しください。（メール欄の下、`/login` のまま）。`test@example.com` に違うパスワード: ログイン情報が登録されていません（メール欄の下） | 満たす | SC-09a〜c |
| SC-10 | `/admin` に移る | `test@example.com` / `password` で `http://localhost/admin`（見出し「Admin」） | 満たす | SC-10-login-admin.png |
| SC-11 | それぞれ `/login`、`/admin` に移る | ログイン中に `/login` → `/admin`（fetch でも `opaqueredirect`）。未ログインの `/admin` は curl で `302 http://localhost/login`、ゲスト用のタブでも `/login` | 満たす | SC-11a, SC-11b |
| SC-12 | 7件ずつ出て、Next で次のページへ移れる | 「Showing 1 to 7 of 21 results」で7行。Next の href は `http://localhost/admin?page=2`（`laravel.test` にならない）。押すと「Showing 8 to 14 of 21 results」の7行 | 満たす | SC-12a, SC-12b |
| SC-13 | 絞り込まれる。ページを移っても条件が残り、リセットで最初の一覧に戻る | キーワード「山本」→ 3件（id 19, 5, 4）。男性 → 6件（id 14, 3, 12, 9, 1, 19）。種類「その他」→ id 4 の1件。2026-11-14 → 3件（id 2, 11, 4）。4つ同時（山本・その他・その他・2026-11-14）→ id 4 の1件。どれも DB と一致。「example」＋女性 →「Showing 1 to 7 of 9 results」、Next で `?keyword=example&gender=2&page=2`「Showing 8 to 9 of 9 results」（2行とも女性）、入力欄に条件が残る。リセット → `/admin`「Showing 1 to 7 of 21 results」、入力欄は空 | 満たす | SC-13a〜h |
| SC-14 | 条件なしの一覧が出る | `/admin?gender=9` → `/admin` にリダイレクト（fetch で `redirected: true`、最終 URL `/admin`、200）、「Showing 1 to 7 of 21 results」、性別は「性別」（0）のまま、エラー表示なし（D14） | 満たす | SC-14-invalid-gender-unfiltered.png |
| SC-15 | 性別・種類・タグが文字で出る → 一覧から消える | 自分が送った id 21 で確認。一覧の「詳細」から開き、女性 / 商品トラブル / 質問, 不具合報告。削除後 `/admin`「Showing 1 to 7 of 20 results」で id 21 なし。contacts 21 → 20、contact_tag 44 → 42 | 満たす | SC-15a, SC-15b |
| SC-16 | 404 | HTTP 404、タイトル「Not Found」、本文の表示「404 NOT FOUND」（Laravel 標準。D18）。`Server: nginx/1.30.9` | 満たす | SC-16-missing-contact-404.png |
| SC-17 | 追加フォームの下にエラー | 空: タグ名を入力してください。51文字: タグ名は50文字以内で入力してください。「要望」: そのタグ名は既に使用されています。3つとも追加フォームの下に出て、タグは5件のまま | 満たす | SC-17a〜c |
| SC-18 | 一覧と、入力ページのチェックボックスに出る | 「受入確認」（id 6）がタグ一覧と、入力ページのチェックボックス（value 6）の両方に出る | 満たす | SC-18a, SC-18b |
| SC-19 | 通る・重複のエラー・一覧に反映、の順 | 編集ページに今の名前「受入確認」が入っている。同じ名前 → エラーなしで `/admin`。「要望」→ `/admin/tags/6/edit` のまま「そのタグ名は既に使用されています」（入力欄に「要望」が残る）。「受入確認（更新）」→ `/admin` のタグ一覧と、お問い合わせ id 22 の詳細のタグ（質問, 受入確認（更新））に反映 | 満たす | SC-19a〜e |
| SC-20 | 一覧からも、お問い合わせのタグ表示からも消える | タグ一覧と入力ページのチェックボックスが 質問・要望・不具合報告・ご意見・その他 の5件に戻る。id 22 の詳細のタグが「質問, 受入確認（更新）」→「質問」。tags 6 → 5、contact_tag 44 → 43 | 満たす | SC-20a, SC-20b |
| SC-21 | `contacts_YYYYMMDD_His.csv`。BOM 付き、1行目は見出し、2行目から全件が一覧と同じ新しい順、性別・カテゴリは文字 | 「エクスポート」のリンクは `/contacts/export?`。`contacts_20261210_103220.csv` がダウンロードされた。先頭に BOM（`EF BB BF`）、1行目は ID / 氏名 / 性別 / メール / 電話 / 住所 / 建物 / カテゴリ / 内容 / 作成日時、行末はすべて CRLF（21行）。データ 20 行で、id の並び（15, 14, 20, …, 7, 18）は一覧と DB の新しい順に一致。各列の値は DB と一致（違い 0 件）し、性別は 男性・女性・その他、カテゴリは文字。建物のない3件（id 15, 3, 8）は空欄 | 満たす | SC-21-export-all.png, SC-21-contacts_20261210_103220.csv |
| SC-22 | 条件に当たる全件（「of N results」の N 件） | 「example」＋女性で検索 →「Showing 1 to 7 of 8 results」→ Next で `?keyword=example&gender=2&page=2`「Showing 8 to 8 of 8 results」（1行）。「エクスポート」のリンクは `/contacts/export?keyword=example&gender=2&page=2`。`contacts_20261210_103241.csv` のデータは 8 行（id 15, 20, 17, 13, 5, 8, 2, 7）で、DB で同じ条件を引いた 8 件と、並びも値も一致。性別はすべて「女性」 | 満たす | SC-22a-search-page2.png, SC-22b-export-filtered.png, SC-22-contacts_20261210_103241.csv |
| SC-23 | その人のお問い合わせが出る | 一覧に出ている「山本 充」（姓と名の間は半角の空白 U+0020）をそのままキーワードに入れて検索 → id 5 の1件だけ（同じ姓の 山本 裕太・山本 七夏 は出ない）。あわせて、全角の空白の「山本　充」→ id 5 の1件、空白なしの「山本充」→ 0件（D8 のとおり） | 満たす | SC-23a〜c |

### UAT で作って消したデータ

| データ | 作った確認 | 消した方法 |
|---|---|---|
| お問い合わせ id 21 | SC-06 | SC-15 の「削除」 |
| お問い合わせ id 22（SC-20 用に「質問」「受入確認」タグを付けて送信） | SC-18 のあと | SC-20 のあとに Eloquent で削除（contacts 21 → 20、contact_tag 43 → 42） |
| タグ id 6 | SC-18 | SC-20 の「削除」 |
| ユーザー `uat28-admin@example.com` | SC-08 | 確認後に Eloquent で削除（users 2 → 1） |

確認後の件数は users 1 / categories 5 / tags 5 / contacts 20（id 1〜20）/ contact_tag 42 で、確認前と同じ。シーダーが入れたデータは消しても書き換えてもいない。ダウンロードした CSV は `uat-shots/acceptance-28/` に写し、`.playwright-mcp/` は消した。

### UAT で想定と違ったこと

- Vite の開発サーバーが止まっていたので、確認の前に起動し、確認のあとで止めた（`public/hot` も消えた）。
- SC-09 で回数制限がかかったのは SC-08 のユーザーのメールだけなので、SC-10 は待たずに `test@example.com` でログインできた。Nginx を通すと、Laravel から見た送り元の IP は `nginx` コンテナになる（`development.md` の「Nginx」）が、制限の単位はメールと IP の組なので、1人で確かめる分には前回と同じ動きになった。
- タグの追加でエラーになったあと、追加欄の入力は残らない（提供 Blade の追加欄に `old()` がないため）。SC-17 の期待する結果には入っていない。編集ページ（SC-19）は `old()` があり、入力が残る。
- ブラウザのコンソールに、登録画面のパスワード欄について `autocomplete` 属性を勧める Chrome のメッセージ（VERBOSE）が出た。エラーではなく、提供 Blade（`resources/`）の話なので変えていない。

---

## ② 機能一覧（`docs/design/screens.md`・`api.md` の「ルーティング」と決定事項）× 実物のルート

- 方法: `sail artisan route:list --except-vendor -v`（アプリのもの 17 本）と `sail artisan route:list`（パッケージ込みで 29 本）を出し、ルーティング表・コード・`curl` の応答（Nginx を通す）で突き合わせた。

### 一致したもの

| 設計書の記述 | 実際に確かめた値 |
|---|---|
| `screens.md` の画面のルート 12 本 | パス・メソッド・ルート名・コントローラー@アクション・FormRequest・`auth` ミドルウェア（`Authenticate`）がすべて表どおり |
| `api.md` の API のルート 5 本（AP01〜AP05） | `GET`・`POST /api/v1/contacts`、`GET`・`PUT`・`DELETE /api/v1/contacts/{contact}`。ルート名 `api.v1.contacts.index`〜`destroy`、`Api\V1\ContactController` の各アクション、FormRequest（`Api\V1\IndexContactRequest`・`StoreContactRequest`・`UpdateContactRequest`）が表どおり。ミドルウェアは `api` グループ（`UnescapeUnicodeInJson` → `throttle:api` → `SubstituteBindings`）で、認証はない |
| `apiResource()` を使わない（`api.md`） | `routes/api.php` は5本を1本ずつ書いている。`PATCH /api/v1/contacts/1` → 405（「Supported methods: GET, HEAD, PUT, DELETE」） |
| `GET /api/user` は消す（D27） | ルートなし。`GET /api/user` → 404 |
| Fortify が登録するルート 5 本、パスワード確認用の 3 本（使わない） | すべて登録されていて、ルート名も記載どおり。未ログインで `/login`・`/register` は 200 |
| 開発用の依存が登録する `_ignition/*` の 3 本（使わない） | 記載どおり登録されている |
| Sanctum の `GET /sanctum/csrf-cookie` は残し、使わない（D27） | 登録されていて、204 を返す |
| Blade が指すパスにルートがある | `href`・`action` のパス（外部のフォントを除く）はすべてルートがある。未ログインで `/contacts/export` を開くと `302 → http://localhost/login` |
| Fortify は登録だけ使う | `features` は `Features::registration()` だけ。`/forgot-password`・`/reset-password/x`・`/email/verify`・`/user/profile-information`・`/user/password`・`/two-factor-challenge`・`/user/two-factor-authentication` はすべて 404 |
| 「修正」のサーバー側の処理は作らない（D4） | 該当するルートなし |
| `lang/ja/pagination.php` と `lang/ja.json` は作らない。`fallback_locale` は `en`（D16） | `lang/ja` には `auth.php`・`validation.php` だけ。`fallback_locale` は `'en'` |
| エラーページは作らない（D18） | `resources/views/errors/` なし。404 は Laravel 標準（SC-16） |
| 使わない Fortify の Action などを削除（D10） | `app/Actions/Fortify` は `CreateNewUser.php` だけ。2段階認証のマイグレーションと `tests/` の `ExampleTest.php` はない |
| サービスクラス・`laravel-lang/*` は使わない | `app/Services` なし。`composer.json`・`composer.lock` に `laravel-lang` は 0 件 |
| 初期状態のコメントアウトと使わないファイルを消す（D33） | `app/Providers/BroadcastServiceProvider.php`・`app/Http/Middleware/TrustHosts.php`・`routes/channels.php` はない（`routes/` は `api.php`・`console.php`・`web.php`）。`app`・`bootstrap`・`config`・`routes`・`tests`・`database` に3つへの参照は 0 件 |
| ログインの `password` は `required` / `string`（D34。`validation.md`） | `LoginRequest` の `'password' => ['required', 'string']` と、`password.string` のメッセージ「パスワードは文字列で入力してください」 |
| キーワードは空白（半角・全角）で区切り、どの語もどれかの項目に部分一致（D8） | `Contact::scopeSearch()` が `preg_split('/\s+/u')` で語に分ける。SC-23 で、表示どおりの「姓 名」で当たり、空白なしでは当たらない |
| DB 操作は Eloquent だけ | `app/` に `DB::table`・`DB::raw`・`whereRaw` などは 0 件 |

### ズレ

なし。

---

## ③ CRUD 表（`docs/design/database.md`）× コード

- 方法: 各機能のコントローラー・FormRequest・モデル・マイグレーション・シーダーを読み、UAT と API の確認の件数の変化と tinker の値で裏を取った。
- API の作成・更新・削除は、API-09〜API-13 では削除の時点でタグが外れていて CASCADE が見えないため、別に1件（id 24）を作って消し、contact_tag の件数を控えた（応答は `uat-shots/acceptance-28/api/20〜22-CRUD-*.txt`）。

### 一致したもの

| 設計書の記述 | 実際に確かめた値 |
|---|---|
| 表に書いた C・R・U・D（20 行） | すべてコードの操作と一致（入力・確認・送信、登録・ログイン・ログアウト、一覧・詳細・削除、エクスポート、タグの追加・編集画面・更新・削除、API の一覧・詳細・作成・更新・削除、シーディング） |
| API 一覧・詳細（categories・contacts・tags・contact_tag の R） | 一覧は `with(['category', 'tags'])->search()`、詳細は `load(['category', 'tags'])`。一覧の `Api\V1\IndexContactRequest` の `exists:categories,id` も categories の R |
| API 作成（contacts C、contact_tag C、categories・tags は存在チェックの R） | `Contact::createWithTags()` がトランザクションの中で `create()` と `tags()->sync()`。`Api\V1\StoreContactRequest`（Web の `StoreContactRequest` を継承。D32）の `exists:categories,id`・`exists:tags,id`。タグ2つで作ると contacts 20 → 21、contact_tag 42 → 44 |
| API 更新（contacts U、contact_tag C・D） | `updateWithTags()` がトランザクションの中で `update()` と `tags()->sync()`。タグを 1・2 から 2・3 に変えると、id 24 の紐付けが 2・3 になり、contact_tag は 44 のまま（1件足して1件外した） |
| API 削除・お問い合わせ削除・タグ削除で contact_tag は CASCADE | `contact_tag` の `contact_id`・`tag_id` はどちらも `cascadeOnDelete()`。API 削除で contacts 21 → 20、contact_tag 44 → 42（id 24 の紐付けは 0 件）。UAT で、お問い合わせ id 21 の削除で 44 → 42、タグ id 6 の削除で 44 → 43、お問い合わせ id 22 の削除で 43 → 42 |
| 重複チェック・存在チェックの R | `StoreTagRequest` の `unique:tags,name`、`UpdateTagRequest` の `Rule::unique('tags', 'name')->ignore(...)`、`RegisterRequest` の `unique:users,email`。送信は `StoreContactRequest` の `exists:categories,id`・`exists:tags,id`。一覧とエクスポート（`ExportContactRequest` は `IndexContactRequest` を継承）は `exists:categories,id` |
| エクスポート（categories・contacts の R、tags は空欄） | `Contact::writeCsv()` は `with('category')->search()->latest()->latest('id')->lazy()` で、tags は読まない |
| categories は画面から追加・変更・削除できない | categories を変えるルートはない |
| users には更新（U）の画面がない。contacts の更新は API（AP04）だけ | 画面のルートに contacts を更新するものはなく、`PUT /api/v1/contacts/{contact}` だけ。Fortify のプロフィール更新・パスワード更新は 404 |
| `personal_access_tokens` はそのまま残し、使わない（D27） | テーブルはあり、0 件。API のルートに認証はない |
| 表に書かない読み取り（`auth` の users、ルートモデルバインディング、`sync()`） | 注記のとおり。API のルートは `auth` の外なので、users を読まない |

### ズレ

なし。

---

## ④ API の確認項目（`docs/design/api.md`）× 動いているアプリ

- 方法: `curl -s -i` で `http://localhost`（Nginx）に送った。`Accept` ヘッダーは付けていない（D28 も一緒に確かめるため）。JSON の本文は `Content-Type: application/json` で送った。判定は応答のステータスと JSON の値で行った。
- 応答（送ったコマンド、ステータス、ヘッダー、本文）は `uat-shots/acceptance-28/api/` に、リクエストごとに1ファイル（01〜19）で置いた。判定の一覧は `00-summary.txt`。
- 応答はすべて `Server: nginx/1.30.9`、`Content-Type: application/json`（204 は本文なし）。入力エラーは `Accept` なしでも 302 ではなく 422 の JSON で返り、日本語は `\u` でエスケープされずにそのまま出た。`X-RateLimit-Limit` は 60。

| ID | 期待する結果 | 実際に確かめた値 | 判定 | 証拠 |
|---|---|---|---|---|
| API-01 | 200。`data` は20件以内で新しい順、各件に `category` と `tags`。`meta` に `current_page`・`last_page`・`per_page`（20）・`total`。日本語がそのまま読める | 200。`data` 20件で、`created_at`・`id` の新しい順（id 15, 14, 20, …, 7, 18）。各件に `category` と `tags`。`meta` は current_page 1 / last_page 1 / per_page 20 / total 20。本文に `\u` のエスケープなし | 満たす | api/01 |
| API-02 | 200。`data` が5件以内、`meta.current_page` が2、`meta.per_page` が5。`links` の URL に `per_page=5` が残る | 200。`data` 5件（id 12, 6, 16, 9, 13）、current_page 2、per_page 5（last_page 4、total 20）。`links.next` は `http://localhost/api/v1/contacts?per_page=5&page=3` で、first・last・prev にも `per_page=5` | 満たす | api/02 |
| API-03 | その1件が入り、どの件も4つの条件に合う | 一覧の先頭（id 15）の値で `keyword=佐々木&gender=2&category_id=4&date=2026-12-09` → 200、結果は id 15 の1件で、4つの条件に合う | 満たす | api/03 |
| API-04 | 422。性別・カテゴリ・日付・`per_page` の日本語のメッセージ | 422。gender「性別の値が不正です」、category_id「選択されたカテゴリーが存在しません」、date「日付の形式が正しくありません」、per_page「1ページあたりの件数は1〜100の整数で指定してください」 | 満たす | api/04 |
| API-05 | 200。全項目と `category`、`tags`。`created_at` が `+09:00` 付き | id 15 → 200。キーは id, category, first_name, last_name, gender, email, tel, address, building, detail, tags, created_at, updated_at の順。category `{"id":4,"content":"ショップへのお問い合わせ"}`、tags は ご意見(4)・その他(5)。created_at `2026-12-09T22:39:00+09:00` | 満たす | api/05 |
| API-06 | 404。`{"error":"お問い合わせが見つかりませんでした。"}` | 404、本文 `{"error":"お問い合わせが見つかりませんでした。"}` | 満たす | api/06 |
| API-07 | 422。建物名・タグ以外の項目にメッセージ | 422。message「姓を入力してください (and 7 more errors)」。errors は姓・名・性別・メール・電話・住所・種類・内容の8項目（「姓を入力してください」など）。建物名・タグはなし | 満たす | api/07 |
| API-08 | 422。電話番号・性別・カテゴリ・タグのメッセージ | 422。tel「電話番号はハイフンなしの10〜11桁で入力してください」、gender「性別の値が不正です」、category_id「選択されたカテゴリーが存在しません」、tag_ids.0「選択されたタグが存在しません」 | 満たす | api/08 |
| API-09 | 201。`tags` が2件。一覧の `meta.total` が1増える | 201。id 23、tags は 質問(1)・要望(2)。meta.total 20 → 21 | 満たす | api/09〜10 |
| API-10 | 200。姓が変わり、`tags` が1件 | 200。first_name「変更」、tags は 不具合報告(3) の1件 | 満たす | api/11 |
| API-11 | 200。`tags` が空 | 200。tags `[]` | 満たす | api/12 |
| API-12 | 422 / 404 | メール `test` → 422、errors は email「メールアドレスはメール形式で入力してください」だけ。`PUT /api/v1/contacts/999999` → 404、`{"error":"お問い合わせが見つかりませんでした。"}` | 満たす | api/13〜14 |
| API-13 | 204、本文なし。同じ ID の GET が 404、`meta.total` が元に戻る | 204、本文なし。その後の `GET /api/v1/contacts/23` は 404。meta.total 21 → 20 | 満たす | api/15〜17 |
| API-14 | 404 | 404、`{"error":"お問い合わせが見つかりませんでした。"}` | 満たす | api/18 |
| API-15 | 404（D27） | 404、message「The route api/user could not be found.」（Laravel 標準の英語。`api.md` の「エラーの返し方」のとおり） | 満たす | api/19 |

確認項目の行ではないが、Nginx を通すと送り元の IP が変わる（D2）ので、回数制限も確かめた。

| 確かめたこと | 期待する結果 | 実際に確かめた値 | 判定 | 証拠 |
|---|---|---|---|---|
| API の回数制限（Nginx を通す） | 429。Laravel 標準の JSON（`api.md` の「エラーの返し方」） | `GET /api/v1/contacts` を続けて送ると、1回目の `X-RateLimit-Remaining` は 59 で、1〜60回目は 200、61回目は 429。本文は `{"message": "Too Many Attempts.", ...}`（開発環境なので `exception` なども入る）、`Content-Type: application/json`、`Server: nginx/1.30.9`。ヘッダーは `Retry-After: 54`、`X-RateLimit-Limit: 60`、`X-RateLimit-Remaining: 0`。Laravel から見た IP は `nginx` コンテナなので、この制限は Nginx を通す全員で共有になる（`development.md` の「Nginx」のとおり。開発環境の利用者は1人） | 満たす | api/rate-limit-429.txt |

### API の確認で作って消したデータ

| データ | 作った確認 | 消した方法 |
|---|---|---|
| お問い合わせ id 23（タグ 1・2 → 3 → なし） | API-09 | API-13 の `DELETE` |
| お問い合わせ id 24（タグ 1・2 → 2・3） | ③ の CASCADE の確認 | `DELETE /api/v1/contacts/24` |

確認の前後で contacts 20 / contact_tag 42 は同じ。回数制限の確認は読み取りだけで、データは変わっていない。

---

## ズレへの対応（どちらに合わせたか）

- 前回の報告で保留にしたズレはなく、今回の ②・③ でも新しいズレはない。受け入れの中では、アプリのコードは直していない。設計書は、D2 の理由の最後の一文（Nginx を入れる前の経緯）を、ユーザーの判断で消した（`aa19df8`。main に直接コミットし、push はまだ）。②・③ の突き合わせには関係しない。
- ①・④ で「満たさない」ものはなかった。
- この受け入れの前に、Web サーバーを Nginx にする変更を入れた。設計書は D2 の見直し（`9081e62`。main に push 済み）、実装は #27（PR #29、`93422b0`）。今回の ①〜④ は、これを含めた状態で確かめた。

---

## テストと整形

### テスト（`sail artisan test --coverage`）

- 測り方: Xdebug（D22）。#33（PR #34）で PCOV から変えた。`.env` に `XDEBUG_MODE=coverage` を足して `sail down` → `sail up -d` したあとで、#35 のマージのあとの main（`d001324`）で実行した。
- 結果: **238 passed（557 assertions）**、17.94 秒。失敗・スキップなし。終了コード 0。#35 で記号のキーワード検索のテスト 5 件（10 assertions）を消したので、#33 のあと（243 passed、567 assertions）より 5 件少ない。
- カバレッジ: **Total 99.7%**（testing.md の目標は「70% 超」）。#33 のあと（Xdebug、243 件）や、PCOV で測った #28 の受け入れのとき（99.7%）と同じ。
- テストは SQLite のメモリ上の DB を使う（`phpunit.xml`。D35）。`DB_HOST` を存在しないホストにして `artisan test` を流しても 238 件通るので、MySQL には接続していない。テストのあとも開発用 DB の件数は変わっていない（users 1 / categories 5 / tags 5 / contacts 20 / contact_tag 42）。
- 出力は `uat-shots/issue-35/test-coverage-main.txt`。#33 のあとの出力は `uat-shots/issue-33/test-coverage.txt`、PCOV で測ったときの出力は `uat-shots/acceptance-28/test-coverage.txt`。
- 100% でないファイル（1つ。前回と同じ）:

| ファイル | カバレッジ | 通らない所 | 理由 |
|---|---|---|---|
| `Http/Requests/RegisterRequest` | 94.7% | 11行目 `authorize()` | `CreateNewUser` は `rules()` と `messages()` だけを使うため（D3） |

Xdebug で測っていることの確かめ（`development.md` の「カバレッジ（Xdebug）」。出力は `uat-shots/issue-33/xdebug-checks.txt`）:

| 確認 | 期待 | 実際の値 | 判定 |
|---|---|---|---|
| `sail php -r 'echo getenv("XDEBUG_MODE"), " ", ini_get("pcov.enabled"), PHP_EOL;'` | `coverage 0` | `coverage 0` | 満たす |
| `sail php vendor/bin/phpunit --coverage-text --filter CategoryTest` | 先頭に `Runtime: PHP 8.2.x with Xdebug 3.x` | `Runtime: PHP 8.2.36 with Xdebug 3.5.3`、OK（1 test） | 満たす |
| `sail artisan test --coverage` | すべて通り、Total が出る | 上のとおり | 満たす |
| `XDEBUG_MODE=off` で `php artisan test --coverage`（`.env` にこの行がないときの再現。`sail exec -e XDEBUG_MODE=off` で渡した） | 「Code coverage driver not available」で止まる（testing.md） | `ERROR  Code coverage driver not available. Did you set Xdebug's coverage mode?`、終了コード 1 | 満たす |

### 整形（Pint）

- `sail bin pint --test`（#35 のあと、main の `d001324` で）: passed、終了コード 0。

---

## 追加で確かめたこと

①〜④ のあとで、最初の下書きの「確かめていないこと」に書いていたものを確かめた。証拠は `uat-shots/acceptance-28/extra/` にある。

| 確かめたこと | 期待する結果 | 実際に確かめた値 | 判定 | 証拠 |
|---|---|---|---|---|
| IPv6 での接続 | `localhost` が ::1 になる環境でも開ける | WSL から `http://[::1]/` → 200（`Server: nginx/1.30.9`）、`http://127.0.0.1/` → 200。`localhost` は ::1 につながって 200。コンテナの中の Nginx は IPv4 だけで待ち受けるが、Docker がホストの `[::]:80` で受けて渡している | 満たす | extra/01-ipv6.txt |
| API のサーバー内部エラー（Nginx を通す） | 500。Laravel 標準の JSON。`APP_DEBUG=true` では `exception`・`file`・`line`・`trace` も入る（`api.md` の「エラーの返し方」） | `mysql` コンテナを止めて `GET /api/v1/contacts` → 500、`Content-Type: application/json`、`Server: nginx/1.30.9`。キーは message・exception・file・line・trace で、exception は `Illuminate\Database\QueryException`。Nginx は応答をそのまま渡している。確認後に `mysql` を起動し直し、API は 200、件数は変わっていない | 満たす | extra/02-api-500-mysql-stopped.txt |
| `=` `+` `-` `@` で始まる値に `'` を付ける（D26）を画面から | CSV で先頭に `'` が付く | 入力フォームから、姓「=受入」、名「+式」、メール「+uat28-formula@example.com」、住所「-東京都渋谷区1-1-1」、建物名「@ビル101」、内容「=SUM(1,2)」で送った（id 25）。DB には入力どおりの値が入る。エクスポートした CSV では、氏名 `'=受入 +式`、メール `'+uat28-formula@example.com`、住所 `'-東京都渋谷区1-1-1`、建物 `'@ビル101`、内容 `'=SUM(1,2)`。電話・性別・カテゴリと、ほかの20行に `'` で始まる値はない | 満たす | extra/03-D26-confirm.png, extra/03-D26-admin-list.png, extra/03-D26-contacts_20261210_105544.csv |
| CSV を Excel で開いたときの見え方 | 文字化けしない。D26 の値が数式として計算されない | ユーザーが Windows の Chrome でエクスポートし、ダブルクリックで Excel で開いて確かめた。日本語は化けず、id 25 の5つの値は計算されずに文字のまま出た | 満たす | ユーザーの確認 |
| ユーザーの Chrome（Windows）からの表示 | Nginx を通して、WSL の外のブラウザからも開ける | ユーザーが Windows の Chrome で `http://localhost/` を開き、問題なく動いた（上の Excel の確認でも、ログインとエクスポートを行った） | 満たす | ユーザーの確認 |

### 追加の確認で作って消したデータ

| データ | 作った確認 | 消した方法 |
|---|---|---|
| お問い合わせ id 25（タグ「要望」） | D26 を画面から | Excel の確認のあとで、Eloquent で削除 |

確認後の件数は users 1 / categories 5 / tags 5 / contacts 20（id 1〜20）/ contact_tag 42 で、確認前と同じ。

---

## 提出前の確認

PR #30 のマージのあとで、`development.md` の「提出前の確認」を行った。テストの行は、#33 で項目が変わったので、そのあとに確かめ直した。

| 確認項目 | 実際に確かめた値 | 判定 |
|---|---|---|
| `sail bin pint --test` が通る | PASS（111 files）、終了コード 0 | 満たす |
| `sail artisan test --coverage` がすべて通り、カバレッジが出る（Xdebug。D22） | 238 passed（557 assertions）、Total 99.7%（「テストと整形」） | 満たす |
| `curl -sI http://localhost/` の `Server` が `nginx`（D2） | `Server: nginx/1.30.9` | 満たす |
| テーブル定義が `database.md` と一致 | `Schema::getColumns`・`getIndexes`・`getForeignKeys` で5つのテーブルを見た。型・NOT NULL・UNIQUE（`users.email`、`tags.name`、`contact_tag` の `contact_id` と `tag_id` の組）・外部キー（3つとも ON DELETE CASCADE）が一致。マイグレーションは categories → contacts → tags → contact_tag の順 | 満たす |
| ER 図を README とスプレッドシートに貼った | README の Mermaid は `database.md` と同じ。スプレッドシートには、ユーザーが貼付済み | 満たす |
| LMS から提出 | この報告のあとで、ユーザーが行う | ― |

- Pint は、設計書にある「No fixable issues were found」ではなく「PASS」と出す（Pint v1.30.4）。意味は同じなので、設計書はそのままにした（ユーザーの判断）。なお Claude Code から実行すると、Sail が `AI_AGENT` などの環境変数をコンテナに渡すので、JSON（`{"result":"passed"}`）で出る。
- README には、`development.md` の「README に書くこと」の項目がすべてある（作成者も記入済み）。リポジトリは公開（PUBLIC）で、既定のブランチは main。

### README の手順を clone から試した

README の環境構築手順を、clone から順に実行した。今の環境を止め、別の名前のフォルダー（`fl-clone-check`）で行った（プロジェクト名が今の環境と重ならないようにするため）。イメージのビルドは試していない（手元の `sail-8.2/app` を使った。ユーザーの判断）。

| 手順 | 結果 |
|---|---|
| 1. clone | `d42a6ce` |
| 2. Docker で `composer install` | 終了コード 0（16 秒） |
| 3. `cp .env.example .env` | 実行した（中身は読んでいない。D22） |
| 4. `sail up -d` | nginx・laravel.test・mysql・phpmyadmin が起動。MySQL は約 30 秒で healthy |
| 5. `key:generate` | 成功 |
| 6. `migrate --seed` | マイグレーション 8 つとシーダー 4 つが成功。users 1 / categories 5 / tags 5 / contacts 20 |
| 7. `npm install` → `npm run dev` | 終了コード 0。Vite 5.4.21 が起動し、CSS（Tailwind）と JS が読み込まれた。npm が esbuild の postinstall スクリプトを止めたという警告が出たが、影響はなかった |
| 画面 | `http://localhost/`（`Server: nginx/1.30.9`）で、入力 → 確認（電話は `09011112222`）→ 送信 → サンクスページ。`test@example.com` でログインすると `/admin` の先頭に送った1件が出て、logout で `/login` に戻る |
| API | `GET /api/v1/contacts` は 200、total 20、`links` は `http://localhost/...` |
| テスト（README の「テスト」） | 243 passed。新しいボリュームでも、テスト用の DB は自動で作られた |

確認のあとで、clone 側のコンテナ・ネットワーク・ボリュームとフォルダーを消した。証拠は `uat-shots/clone-check/` のスクリーンショット 3 枚。

### 見つかったことと対応

- clone を片付けたあとで、今の環境を `sail up -d` で起動すると、Nginx だけが `error mounting "/run/desktop/mnt/host/wsl/docker-desktop-bind-mounts/Ubuntu/…" to rootfs at "/etc/nginx/conf.d/default.conf": … no such file or directory` で起動しなかった。Docker Desktop が `default.conf`（1ファイルだけのバインドマウント）のために用意したマウント元が、消えていた。
- `sail up -d --force-recreate nginx` でコンテナを作り直すと直った。
- 再現を4通り試したが、どれでも起きなかった（Nginx だけを止めて起動する、全部を止めて起動する、Nginx を止めているあいだに別のコンテナを消す、同じ中身の `default.conf` をマウントしたコンテナを消す）。原因は分かっていない。
- 違う環境で起きても困らないように、直し方を設計書（`development.md` の「Nginx」。`f5ce068`）と、README の環境構築手順の 4（#31、PR #32）に書いた。

### 受け入れのあとの設計書の変更

- D2 の理由から、PHP-FPM 案を採らなかった説明を消した（`d42a6ce`）。「`sail-8.2/app` が残っていると動かない」は、イメージ名を変えれば避けられる話で、正確でなかったため。
- `development.md` の「Nginx」に、Nginx が起動しないときの直し方を足した（`f5ce068`）。
- D22 を見直し、カバレッジを PCOV ではなく Xdebug で測ることにした（`3bbaf58`、`eface9e`）。実装は #33（PR #34、`7ff5cc5`）。`compose.yaml` で `.env` の `XDEBUG_MODE` を読むようにし、`docker/php/pcov.ini` で PCOV を止め、`.env.example` に `XDEBUG_MODE=coverage` を足した。
- テスト用 DB を SQLite のメモリ上の DB にし（D35）、キーワード検索で `%`・`_`・`\` をエスケープしないことにした（D8 の見直し。`540dab1`、`ea205be`）。実装は #35（PR #36、`d001324`）。

---

## #33 のあとの確認

カバレッジを Xdebug で測るようにした #33（PR #34）の設定（`XDEBUG_MODE=coverage`、`PHP_INI_SCAN_DIR`）は、画面と API を動かす PHP にも効く。そのため、README の手順を clone から試し直し、①（操作確認表）と ④（API の確認項目）を全行流し直した。#33 で変えたのは `compose.yaml`・`docker/php/pcov.ini`・`.env.example`・README だけで、ルートとコードは変わっていないので、②・③ は流し直していない。

### README の手順を clone から試した

GitHub の main（`7ff5cc5`）を、別の名前のフォルダー（`fl-clone-check`）に clone して試した。今の環境は止めて行った。イメージのビルドは、前回と同じく試していない（手元の `sail-8.2/app` を使った）。

| 手順 | 結果 |
|---|---|
| 1. clone | `7ff5cc5`。`docker/php/pcov.ini` も入っている |
| 2. Docker で `composer install` | 終了コード 0（12 秒） |
| 3. `cp .env.example .env` | 実行した（中身は読んでいない。D22） |
| 4. `sail up -d` | nginx・laravel.test・mysql・phpmyadmin が起動。コンテナの中は `XDEBUG_MODE=coverage`、`pcov.enabled=0`。`.env.example` の行がコンテナまで届いた |
| 5. `key:generate` | APP_KEY が入った |
| 6. `migrate --seed` | マイグレーション 8 つとシーダー 4 つが成功。users 1 / categories 5 / tags 5 / contacts 20 |
| 7. `npm install` → `npm run dev` | 終了コード 0。Vite 5.4.21 が起動した。前回と同じく、esbuild の postinstall スクリプトを止めたという npm の警告が出た |
| 画面 | `http://localhost/`（`Server: nginx/1.30.9`）で、入力 → 確認（電話は `09011112222`）→ 送信 → サンクスページ。`test@example.com` でログインすると `/admin` の先頭に送った1件が出て、logout で `/login` に戻る |
| API | `GET /api/v1/contacts` は 200、total 21（送った1件を含む）、`links` は `http://localhost/...` |
| テスト（README の「テスト」） | `sail artisan test --coverage` は 243 passed（567 assertions）、17.18 秒、Total 99.7%。`phpunit` の先頭は `Runtime: PHP 8.2.36 with Xdebug 3.5.3` |

- 手順 6 の前（テーブルがまだない時点）に `/` を開くと 500 だった（ログは見ていない）。README の順に最後まで進めると 200 になった。
- 確認のあとで、clone 側のコンテナ・ネットワーク・ボリューム・Vite とフォルダーを消し、今の環境を `sail up -d` で戻した（Nginx も問題なく起動した）。
- 証拠は `uat-shots/issue-33/clone-check/`（スクリーンショット 4 枚、`xdebug-checks.txt`、`test-coverage.txt`）。

### ① 操作確認表 × 動いているアプリ（#33 のあと）

- 方法は上の ① と同じ。URL は `http://localhost`（Nginx）。Vite の開発サーバーは、確認のあいだだけ起動した。
- `migrate:fresh` はせず、今の DB（シーダー直後と同じ件数: users 1 / categories 5 / tags 5 / contacts 20 / contact_tag 42）で行った。
- 証拠は `uat-shots/issue-33/screens/`（スクリーンショット 49 枚、CSV 2 つ、`SC-11b-guest-admin-curl.txt`）。

| ID | 期待する結果 | 実際に確かめた値 | 判定 | 証拠 |
|---|---|---|---|---|
| SC-01 | 種類とタグの選択肢が5件ずつ | 種類: 1 商品のお届けについて / 2 商品の交換について / 3 商品トラブル / 4 ショップへのお問い合わせ / 5 その他。タグ: 1 質問 / 2 要望 / 3 不具合報告 / 4 ご意見 / 5 その他 | 満たす | SC-01-form-options.png |
| SC-02 | 建物名・タグ以外の項目の下に赤字のエラー | 8件: 姓を入力してください / 名を入力してください / 性別を選択してください / メールアドレスを入力してください / 電話番号を入力してください / 住所を入力してください / お問い合わせの種類を選択してください / お問い合わせ内容を入力してください。文字色 rgb(220, 38, 38)。建物名・タグにはエラーなし | 満たす | SC-02-empty-errors.png |
| SC-03 | それぞれのエラー。入力した値は残る | メールアドレスはメール形式で入力してください / 電話番号はハイフンなしの10〜11桁で入力してください / お問い合わせ内容は120文字以内で入力してください。入力欄に `test`、`09`・`1234`・`567`、121文字の内容と、姓名（受入 花子）・性別（女性）・住所・建物名・種類（商品トラブル）・タグ（1・3）が残る | 満たす | SC-03-format-errors-values-kept.png |
| SC-04 | 性別・種類・タグは文字、電話はつないだ数字 | 受入 花子 / 女性 / uat33@example.com / 09012345678 / 東京都渋谷区千駄ヶ谷1-2-3 / 千駄ヶ谷マンション305 / 商品トラブル / 質問, 不具合報告。hidden の `tel` は `09012345678`、`tag_ids[]` は 1 と 3 | 満たす | SC-04-confirm-page.png |
| SC-05 | 入力した値が残った状態で入力ページに戻る（残るかはブラウザ次第。D4） | 「修正」で `/`（見出し「Contact」）に戻り、姓名・性別（女性）・メール・電話（`090`・`1234`・`5678`）・住所・建物名・種類（商品トラブル）・タグ（1・3）・内容がすべて残る。エラー表示は0件（SC-04 の前に入力ページを開き直した） | 満たす | SC-05-back-to-form-values-kept.png |
| SC-06 | サンクスページ → 空の入力ページ。contacts が1件、contact_tag が2件増える | `/thanks` に「お問い合わせありがとうございました」。HOME で `/` に戻り、入力欄と選択はすべて空、エラー0件。contacts 20 → 21、contact_tag 42 → 44（id 27 に質問・不具合報告） | 満たす | SC-06a-thanks.png, SC-06b-home-empty-form.png |
| SC-07 | 空・7文字・確認用と不一致のそれぞれのエラー | 空: お名前を入力してください / メールアドレスを入力してください / パスワードを入力してください。7文字: パスワードは8文字以上で入力してください（お名前とメールは残る）。不一致: パスワードと一致しません（password 欄の下） | 満たす | SC-07a〜c |
| SC-08 | `/admin` → `/login` | 登録後 `/admin`（見出し「Admin」、users 1 → 2）。logout 後 `/login`（見出し「Login」） | 満たす | SC-08a, SC-08b |
| SC-09 | 「ログイン情報が登録されていません」。6回目は回数制限のメッセージ | SC-08 のユーザーで、1回目と5回目: ログイン情報が登録されていません（2〜4回目も同じ操作で、`/login` のまま）。6回目: ログインの試行回数が多すぎます。37 秒後にもう一度お試しください。（メール欄の下）。`test@example.com` に違うパスワード: ログイン情報が登録されていません | 満たす | SC-09a〜c |
| SC-10 | `/admin` に移る | `test@example.com` / `password` で `http://localhost/admin`（見出し「Admin」） | 満たす | SC-10-login-admin.png |
| SC-11 | それぞれ `/login`、`/admin` に移る | ログイン中に `/login` → `/admin`（fetch でも `opaqueredirect`）。未ログインの `/admin` は curl で `302 http://localhost/login`。確認の最初に、未ログインのブラウザで `/admin` を開いたときも `/login` に移った | 満たす | SC-11a-logged-in-login-to-admin.png, SC-11b-guest-admin-curl.txt |
| SC-12 | 7件ずつ出て、Next で次のページへ移れる | 「Showing 1 to 7 of 21 results」で7行。Next の href は `http://localhost/admin?page=2`。押すと「Showing 8 to 14 of 21 results」の7行 | 満たす | SC-12a, SC-12b |
| SC-13 | 絞り込まれる。ページを移っても条件が残り、リセットで最初の一覧に戻る | キーワード「山本」→ 3件（id 19, 5, 4）。男性 → 6件（id 14, 3, 12, 9, 1, 19）。種類「その他」→ id 4 の1件。2026-11-14 → 3件（id 2, 11, 4）。4つ同時（山本・その他・その他・2026-11-14）→ id 4 の1件。どれも DB と一致。「example」＋女性 →「Showing 1 to 7 of 9 results」、Next で `?keyword=example&gender=2&page=2`「Showing 8 to 9 of 9 results」（2行とも女性）、入力欄に条件が残る。リセット → `/admin`「Showing 1 to 7 of 21 results」、入力欄は空 | 満たす | SC-13a〜h |
| SC-14 | 条件なしの一覧が出る | `/admin?gender=9` → `/admin` にリダイレクト（fetch で `redirected: true`、最終 URL `/admin`、200）、「Showing 1 to 7 of 21 results」、性別は「性別」（0）のまま、エラー表示なし（D14） | 満たす | SC-14-invalid-gender-unfiltered.png |
| SC-15 | 性別・種類・タグが文字で出る → 一覧から消える | 自分が送った id 27 で確認。一覧の「詳細」から開き、女性 / 商品トラブル / 質問, 不具合報告。削除後 `/admin`「Showing 1 to 7 of 20 results」で id 27 なし。contacts 21 → 20、contact_tag 44 → 42 | 満たす | SC-15a, SC-15b |
| SC-16 | 404 | HTTP 404、タイトル「Not Found」、本文の表示「404 NOT FOUND」（Laravel 標準。D18）。`Server: nginx/1.30.9` | 満たす | SC-16-missing-contact-404.png |
| SC-17 | 追加フォームの下にエラー | 空: タグ名を入力してください。51文字: タグ名は50文字以内で入力してください。「要望」: そのタグ名は既に使用されています。3つとも追加フォームの下に出て、タグは5件のまま | 満たす | SC-17a〜c |
| SC-18 | 一覧と、入力ページのチェックボックスに出る | 「受入確認」（id 7）がタグ一覧と、入力ページのチェックボックス（value 7）の両方に出る | 満たす | SC-18a, SC-18b |
| SC-19 | 通る・重複のエラー・一覧に反映、の順 | 編集ページに今の名前「受入確認」が入っている。同じ名前 → エラーなしで `/admin`。「要望」→ `/admin/tags/7/edit` のまま「そのタグ名は既に使用されています」（入力欄に「要望」が残る）。「受入確認（更新）」→ `/admin` のタグ一覧と、お問い合わせ id 28 の詳細のタグ（質問, 受入確認（更新））に反映 | 満たす | SC-19a〜e |
| SC-20 | 一覧からも、お問い合わせのタグ表示からも消える | タグ一覧と入力ページのチェックボックスが 質問・要望・不具合報告・ご意見・その他 の5件に戻る。id 28 の詳細のタグが「質問, 受入確認（更新）」→「質問」。tags 6 → 5、contact_tag 44 → 43 | 満たす | SC-20a, SC-20b |
| SC-21 | `contacts_YYYYMMDD_His.csv`。BOM 付き、1行目は見出し、2行目から全件が一覧と同じ新しい順、性別・カテゴリは文字 | 「エクスポート」のリンクは `/contacts/export?`。`contacts_20261210_131024.csv` がダウンロードされた。先頭に BOM（`EF BB BF`）、1行目は ID / 氏名 / 性別 / メール / 電話 / 住所 / 建物 / カテゴリ / 内容 / 作成日時、行末はすべて CRLF（21行）。データ 20 行で、id の並び（15, 14, 20, …, 7, 18）は DB の新しい順に一致。各列の値は DB と一致（違い 0 件）し、性別は 男性・女性・その他、カテゴリは文字。建物のない3件（id 15, 3, 8）は空欄 | 満たす | SC-21-export-all.png, SC-21-contacts_20261210_131024.csv |
| SC-22 | 条件に当たる全件（「of N results」の N 件） | 「example」＋女性で検索 → Next で `?keyword=example&gender=2&page=2`「Showing 8 to 8 of 8 results」（1行）。「エクスポート」のリンクは `/contacts/export?keyword=example&gender=2&page=2`。`contacts_20261210_131047.csv` のデータは 8 行（id 15, 20, 17, 13, 5, 8, 2, 7）で、DB で同じ条件を引いた 8 件と、並びも値も一致。性別はすべて「女性」 | 満たす | SC-22a-search-page2.png, SC-22b-export-filtered.png, SC-22-contacts_20261210_131047.csv |
| SC-23 | その人のお問い合わせが出る | 一覧の1ページ目に出ている「小林 裕太」（姓と名の間は半角の空白 U+0020）をそのままキーワードに入れて検索 → id 6 の1件だけ（同じ名の 山本 裕太（id 19）は出ない）。全角の空白の「小林　裕太」→ id 6 の1件、空白なしの「小林裕太」→ 0件（D8 のとおり） | 満たす | SC-23a〜c |

作って消したデータ:

| データ | 作った確認 | 消した方法 |
|---|---|---|
| お問い合わせ id 27 | SC-06 | SC-15 の「削除」 |
| お問い合わせ id 28（SC-20 用に「質問」「受入確認」タグを付けて送信） | SC-18 のあと | SC-20 のあとに Eloquent で削除（contacts 21 → 20、contact_tag 43 → 42） |
| タグ id 7 | SC-18 | SC-20 の「削除」 |
| ユーザー `uat33-admin@example.com` | SC-08 | 確認後に Eloquent で削除（users 2 → 1） |

確認後の件数は users 1 / categories 5 / tags 5 / contacts 20（id 1〜20）/ contact_tag 42 で、確認前と同じ。シーダーが入れたデータは消しても書き換えてもいない。

想定と違ったこと:

- SC-23 は、前回の「山本 充」が一覧の1ページ目になかったので、1ページ目に出ている「小林 裕太」で確かめた。
- ブラウザの幅（945px）では、ページ送りは「« Previous」「Next »」だけの形で出て、「Showing … results」の行は画面に出ない（DOM にはある）。件数は DOM の文字で読み、Next は見えている「Next »」を押した。最初は見えていない方のリンク（`rel="next"`）を押そうとして押せず、そのとき撮った1ページ目のままのスクリーンショットは消して撮り直した。
- ブラウザのコンソールに出たのは、登録・ログイン画面のパスワード欄に `autocomplete` 属性を勧める Chrome のメッセージ（VERBOSE）と、SC-16 の 404 の読み込みエラーだけ。

### ④ API の確認項目 × 動いているアプリ（#33 のあと）

- 方法は上の ④ と同じ。応答は `uat-shots/issue-33/api/` に 01〜19、判定の一覧は `00-summary.txt`。
- 応答はすべて `Server: nginx/1.30.9`、`Content-Type: application/json`（204 は本文なし）。日本語は `\u` でエスケープされずに出た。`X-RateLimit-Limit` は 60。

| ID | 期待する結果 | 実際に確かめた値 | 判定 | 証拠 |
|---|---|---|---|---|
| API-01 | 200。`data` は20件以内で新しい順、各件に `category` と `tags`。`meta` に `current_page`・`last_page`・`per_page`（20）・`total`。日本語がそのまま読める | 200。`data` 20件で、`created_at`・`id` の新しい順（id 15, 14, 20, …, 7, 18）。各件に `category` と `tags`。`meta` は current_page 1 / last_page 1 / per_page 20 / total 20 | 満たす | api/01 |
| API-02 | 200。`data` が5件以内、`meta.current_page` が2、`meta.per_page` が5。`links` の URL に `per_page=5` が残る | 200。`data` 5件（id 12, 6, 16, 9, 13）、current_page 2、per_page 5（last_page 4、total 20）。`links.next` は `http://localhost/api/v1/contacts?per_page=5&page=3` で、first・last・prev にも `per_page=5` | 満たす | api/02 |
| API-03 | その1件が入り、どの件も4つの条件に合う | 一覧の先頭（id 15）の値で `keyword=佐々木&gender=2&category_id=4&date=2026-12-09` → 200、結果は id 15 の1件で、4つの条件に合う | 満たす | api/03 |
| API-04 | 422。性別・カテゴリ・日付・`per_page` の日本語のメッセージ | 422。gender「性別の値が不正です」、category_id「選択されたカテゴリーが存在しません」、date「日付の形式が正しくありません」、per_page「1ページあたりの件数は1〜100の整数で指定してください」 | 満たす | api/04 |
| API-05 | 200。全項目と `category`、`tags`。`created_at` が `+09:00` 付き | id 15 → 200。キーは id, category, first_name, last_name, gender, email, tel, address, building, detail, tags, created_at, updated_at の順。category `{"id":4,"content":"ショップへのお問い合わせ"}`、tags は ご意見(4)・その他(5)。created_at `2026-12-09T22:39:00+09:00` | 満たす | api/05 |
| API-06 | 404。`{"error":"お問い合わせが見つかりませんでした。"}` | 404、本文 `{"error":"お問い合わせが見つかりませんでした。"}` | 満たす | api/06 |
| API-07 | 422。建物名・タグ以外の項目にメッセージ | 422。message「姓を入力してください (and 7 more errors)」。errors は姓・名・性別・メール・電話・住所・種類・内容の8項目。建物名・タグはなし | 満たす | api/07 |
| API-08 | 422。電話番号・性別・カテゴリ・タグのメッセージ | 422。tel「電話番号はハイフンなしの10〜11桁で入力してください」、gender「性別の値が不正です」、category_id「選択されたカテゴリーが存在しません」、tag_ids.0「選択されたタグが存在しません」 | 満たす | api/08 |
| API-09 | 201。`tags` が2件。一覧の `meta.total` が1増える | 201。id 26、tags は 質問(1)・要望(2)。meta.total 20 → 21 | 満たす | api/09〜10 |
| API-10 | 200。姓が変わり、`tags` が1件 | 200。first_name「変更」、tags は 不具合報告(3) の1件 | 満たす | api/11 |
| API-11 | 200。`tags` が空 | 200。tags `[]` | 満たす | api/12 |
| API-12 | 422 / 404 | メール `test` → 422、errors は email「メールアドレスはメール形式で入力してください」だけ。`PUT /api/v1/contacts/999999` → 404、`{"error":"お問い合わせが見つかりませんでした。"}` | 満たす | api/13〜14 |
| API-13 | 204、本文なし。同じ ID の GET が 404、`meta.total` が元に戻る | 204、本文なし。その後の `GET /api/v1/contacts/26` は 404。meta.total 21 → 20 | 満たす | api/15〜17 |
| API-14 | 404 | 404、`{"error":"お問い合わせが見つかりませんでした。"}` | 満たす | api/18 |
| API-15 | 404（D27） | 404、message「The route api/user could not be found.」 | 満たす | api/19 |

作って消したデータは、お問い合わせ id 26（タグ 1・2 → 3 → なし。API-09 で作り、API-13 の `DELETE` で消した）。確認の前後で contacts 20 / contact_tag 42 は同じ。

---

## #35 のあとの確認

#35（PR #36）では、テスト用 DB を SQLite のメモリ上の DB にし（D35）、キーワード検索で `%`・`_`・`\` をエスケープしないようにした（D8）。アプリで変わったのはキーワード検索（`Contact::scopeSearch()`）だけなので、それを使う SC-13 と API-03 だけを流し直した。証拠は `uat-shots/issue-35/`。

| ID | 期待する結果 | 実際に確かめた値 | 判定 | 証拠 |
|---|---|---|---|---|
| SC-13 | 絞り込まれる。ページを移っても条件が残り、リセットで最初の一覧に戻る | キーワード「山本」→ 3件（id 19, 5, 4）。男性 → 6件（id 14, 3, 12, 9, 1, 19）。種類「その他」→ id 4 の1件。2026-11-14 → 3件（id 2, 11, 4）。4つ同時（山本・その他・その他・2026-11-14）→ id 4 の1件。どれも DB で引いた結果と一致。「example」＋女性 →「Showing 1 to 7 of 8 results」、Next で `?keyword=example&gender=2&page=2`「Showing 8 to 8 of 8 results」（id 7、女性）、入力欄に条件が残る。リセット → `/admin`「Showing 1 to 7 of 20 results」、入力欄は空 | 満たす | SC-13a〜h |
| API-03 | その1件が入り、どの件も4つの条件に合う | `keyword=佐々木&gender=2&category_id=4&date=2026-12-09` → 200、id 15 の1件だけ（`Server: nginx/1.30.9`）。空白で区切った `佐々木 example` も id 15 の1件 | 満たす | api/API-03-body.json, api/API-03b-two-words.json |

- 記号を含むキーワードは、開発用の MySQL で `Contact::search()` を呼んで確かめた（読み取りだけ）。`%` → 20 件（全件）、`_` → 20 件、`\` → 0 件、`h%o` → 4 件、`ha_ako` → 1 件。`%`・`_` は D8 のとおりワイルドカードとして働く。
- データは作っていない。確認の前後で件数は同じ（users 1 / categories 5 / tags 5 / contacts 20 / contact_tag 42）。

---

## 引き渡しの状態

| 項目 | 状態 |
|---|---|
| ブランチ | 作業用のブランチ（`chore/28-acceptance`、`feature/31-readme-nginx-note`、`feature/33-xdebug-coverage`、`feature/35-sqlite-test-names` など）は、マージのあとでローカルからも GitHub からも消した。残っているのは `main` だけ |
| main | `d001324`（PR #36 のマージ）のあとに、この報告書のテストの節と「#35 のあとの確認」を main に直接コミットした。この報告書は PR #30（`a497917`）でマージし、そのあとの追記はすべて main に直接コミットした |
| 作業ツリー | この更新を書く前の時点で変更なし |
| コンテナ | nginx（ポート 80）・laravel.test（5173）・mysql・phpmyadmin が起動中。#33 で `sail down` → `sail up -d` し、全部作り直した。clone からの確認のあいだは止め、そのあと `sail up -d` で戻した。laravel.test は `XDEBUG_MODE=coverage` で、PCOV は止めてある。`http://localhost` は 200、`Server: nginx/1.30.9` |
| Vite | 開発サーバー（ポート 5173）は作業の前から止まっていた。UAT のあいだだけ起動し、止めた。clone から試したときに clone 側で起動した Vite も止めた。`public/hot` はないので、画面は `public/build` のビルド済み資産を読む（ビルドは 12/5 21:57 で、`resources/` の最後の変更 12/5 17:34 より新しい）。#33 のあとの確認でも、UAT のあいだだけ起動して止め、clone 側の Vite も止めた。#35 のあとの確認（SC-13）でも、UAT のあいだだけ起動して止めた。 |
| DB | シーダー直後と同じ件数: users 1（`test@example.com`）/ categories 5 / tags 5 / contacts 20 / contact_tag 42。personal_access_tokens 0 |
| 証拠 | `uat-shots/acceptance-28/` にスクリーンショット 50 枚、CSV 2 つ、Nginx の確認（`nginx-checks.txt`）、テストの出力（`test-coverage.txt`）。`api/` に API の応答 24 ファイル（判定の一覧、01〜19、回数制限、20〜22 の CASCADE）。`extra/` に追加の確認の 5 ファイル。`uat-shots/clone-check/` に、README の手順を clone から試したときのスクリーンショット 3 枚。`uat-shots/issue-33/` に、#33 のあとのテストの出力（`test-coverage.txt`）、Xdebug の確かめ（`xdebug-checks.txt`）、Pint の出力（`pint.txt`）。あわせて `uat-shots/issue-33/` の `clone-check/` に clone からの確認（スクリーンショット 4 枚とテストの出力）、`screens/` に ① のスクリーンショット 49 枚と CSV 2 つ、`api/` に ④ の応答 19 ファイルと判定の一覧。`uat-shots/issue-35/` に、SC-13 のスクリーンショット 8 枚、API-03 の応答（`api/`）、テストの出力（`test-coverage.txt`、`test-coverage-main.txt`）。`.gitignore` 済みで、リポジトリには入らない |

### 確かめていないこと

- API の 500 は、`APP_DEBUG=true`（今の開発環境）の形だけを Nginx を通して確かめた。`false` のときの形（`{"message": "Server Error"}` だけ）は、`.env` を変える必要があるので確かめていない（D22）。前回（#7）に、アプリの中で `app.debug` を切り替えて確かめた結果はある。
- 前回の報告にある、SC-05 で手元のブラウザで一度入力が残らなかった原因は、特定できていないまま（設計書のとおり、残るかはブラウザ次第。D4）。
- `.env`・`.env.example` は読んでいない（D22）。#33 で足した行（`.env.example` は空行と `XDEBUG_MODE=coverage`）は、ユーザーの答えと `git diff --numstat`（2行増え、0行減り）で確かめた。
- #35 のあとは、SC-13 と API-03 だけを流し直した。ほかの SC・API は、アプリで変わったのがキーワード検索だけなので流し直していない。確かめるには、`acceptance` スキルで ①・④ をやり直す。
- README の手順のうち、イメージのビルド（`sail-8.2/app` がない PC での最初の `sail up -d`）は試していない（ユーザーの判断）。
- 提出前の確認で Nginx が一度起動しなかった原因（「見つかったことと対応」）。直し方は README に書いた。
- ブラウザは Google Chrome だけで確かめた（Playwright で動かす Chrome と、ユーザーの Windows の Chrome）。Firefox・Safari などは、手元にないので確かめていない。
