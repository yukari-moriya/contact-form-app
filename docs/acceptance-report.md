実施日: 2026-12-07

# 受け入れ報告（FashionablyLate お問い合わせフォーム）

## 概要

| 項目 | 結果 |
|---|---|
| 対象 | ブランチ `chore/18-acceptance`（`8d82276`。`main`・`origin/main` と同じ位置。公開 API の PR #24 を含む） |
| 前提 | `sail artisan migrate:fresh --seed` 直後の DB（users 1 / categories 5 / tags 5 / contacts 20 / contact_tag 38） |
| ① 操作確認表 × 動いているアプリ（UAT） | SC-01〜SC-22 の 22 件すべて「満たす」 |
| ② 機能一覧 × 実物のルート | ズレなし。今回足した API の 5 本は `api.md` の表どおり。`/api/user` は 404、作らない PATCH は 405 |
| ③ CRUD 表 × コード | ズレなし。今回足した API の 5 行を含め、表の操作・空欄・注記はすべてコードと一致 |
| ④ API の確認項目 × 動いているアプリ | API-01〜API-15 の 15 件すべて「満たす」 |
| ズレへの対応 | 前回保留にした API まわりの 4 件（#1・#2・#3・#5）は、#23 で設計書と実物を直して片が付いた。今回の新しいズレはない |
| テスト | 222 passed（521 assertions）、カバレッジ 97.8% |
| 整形（Pint） | passed |

---

## ① 操作確認表（`docs/design/screens.md`）× 動いているアプリ

- 方法: Playwright でブラウザを操作し、判定は画面の文字と DOM の値で行った。リダイレクトとステータスは `fetch` と `curl` でも確かめた。エクスポート（SC-21・SC-22）は、ダウンロードした CSV を DB の値と1行ずつ比べた（BOM、改行、見出し、件数、並び、各列の値）。
- URL は `http://localhost`、管理者は `test@example.com` / `password`。
- 画面の CSS・JS は、確認のあいだだけ起動した Vite の開発サーバーから読んだ。
- 絞り込みの結果が7件以下のときはページ送りが出ないので、「Showing …」の文字はなく、件数は行数で数えた。
- 証拠は `uat-shots/acceptance-18/` に、スクリーンショット 43 枚とダウンロードした CSV 2 つがある（git では追跡しない）。

| ID | 期待する結果 | 実際に確かめた値 | 判定 | 証拠 |
|---|---|---|---|---|
| SC-01 | 種類とタグの選択肢が5件ずつ | 種類: 1 商品のお届けについて / 2 商品の交換について / 3 商品トラブル / 4 ショップへのお問い合わせ / 5 その他。タグ: 1 質問 / 2 要望 / 3 不具合報告 / 4 ご意見 / 5 その他 | 満たす | SC-01-form-options.png |
| SC-02 | 建物名・タグ以外の項目の下に赤字のエラー | 8件: 姓を入力してください / 名を入力してください / 性別を選択してください / メールアドレスを入力してください / 電話番号を入力してください / 住所を入力してください / お問い合わせの種類を選択してください / お問い合わせ内容を入力してください。文字色 rgb(220, 38, 38)。建物名・タグにはエラーなし | 満たす | SC-02-empty-errors.png |
| SC-03 | それぞれのエラー。入力した値は残る | メールアドレスはメール形式で入力してください / 電話番号はハイフンなしの10〜11桁で入力してください / お問い合わせ内容は120文字以内で入力してください。入力欄に `test`、`09`・`1234`・`567`、121文字の内容と、姓名・性別（女性）・住所・建物名・種類（商品トラブル）・タグ（1・3）が残る | 満たす | SC-03-format-errors-values-kept.png |
| SC-04 | 性別・種類・タグは文字、電話はつないだ数字 | 受入 花子 / 女性 / 商品トラブル / 質問, 不具合報告 / 09012345678。hidden の `tag_ids[]` は 1 と 3 | 満たす | SC-04-confirm-page.png |
| SC-05 | 入力ページに戻る | `/`（見出し「Contact」）に戻り、入力値（メール `uat18@example.com`、電話 `090`・`1234`・`5678` など）とタグ 1・3 が残る。直前の履歴が SC-03 のエラー画面だったため、そのときの赤字3件も見える（`history.back()`。D4） | 満たす | SC-05-back-to-form.png |
| SC-06 | サンクスページ → 空の入力ページ。contacts が1件、contact_tag が2件増える | `/thanks` に「お問い合わせありがとうございました」。HOME で `/` に戻り、入力欄と選択はすべて空、エラー0件。contacts 20 → 21、contact_tag 38 → 40（id 21 に質問・不具合報告） | 満たす | SC-06a-thanks.png, SC-06b-home-empty-form.png |
| SC-07 | 空・7文字・確認用と不一致のそれぞれのエラー | 空: お名前を入力してください / メールアドレスを入力してください / パスワードを入力してください。7文字: パスワードは8文字以上で入力してください（お名前とメールは残る）。不一致: パスワードと一致しません（password 欄の下） | 満たす | SC-07a〜c |
| SC-08 | `/admin` → `/login` | 登録後 `/admin`（見出し「Admin」、users 1 → 2）。logout 後 `/login`（見出し「Login」）、続けて `/admin` を開くと `/login` に移る | 満たす | SC-08a, SC-08b |
| SC-09 | 「ログイン情報が登録されていません」。6回目は回数制限のメッセージ | 1〜5回目: ログイン情報が登録されていません（メール欄の下）。6回目: ログインの試行回数が多すぎます。56 秒後にもう一度お試しください。（`/login` のまま） | 満たす | SC-09a, SC-09b |
| SC-10 | `/admin` に移る | 回数制限が解けるのを待ってログイン。`/admin`、見出し「Admin」、logout ボタンあり、エラーなし | 満たす | SC-10-login-admin.png |
| SC-11 | それぞれ `/login`、`/admin` に移る | ログイン中の `/login` → `/admin`（fetch で最終 URL `/admin`、200）。未ログインの `/admin` → `curl` で `302 → http://localhost/login`。ゲスト用のタブでも `/login` に移る | 満たす | SC-11a, SC-11b |
| SC-12 | 7件ずつ出て、Next で次のページへ | 「Showing 1 to 7 of 21 results」で7行（id 21, 11, 20, 5, 4, 9, 1）。Next で `?page=2`、「Showing 8 to 14 of 21 results」で7行（id 6, 15, 13, 7, 10, 17, 14）。並びは DB の新しい順と一致 | 満たす | SC-12a, SC-12b |
| SC-13 | 絞り込まれる。ページを移っても条件が残り、リセットで最初の一覧に戻る | キーワード「喜嶋」→ 2件（喜嶋 浩・喜嶋 直樹）。男性 → 7件すべて男性（DB の男性 7 件と同じ）。種類「その他」→ 6件（id 20, 4, 15, 17, 12, 19。DB と一致）。2026-11-12 → 4件（id 3, 18, 2, 12。DB と一致）。「example」＋女性 →「Showing 1 to 7 of 10 results」、Next で `?keyword=example&gender=2&page=2`「Showing 8 to 10 of 10 results」、入力欄に条件が残る。リセット → `/admin`「Showing 1 to 7 of 21 results」、入力欄は空 | 満たす | SC-13a〜f |
| SC-14 | 条件なしの一覧が出る | `/admin?gender=9` → `/admin` にリダイレクト、「Showing 1 to 7 of 21 results」、エラー表示なし（D14） | 満たす | SC-14-invalid-gender-unfiltered.png |
| SC-15 | 性別・種類・タグが文字で出る → 一覧から消える | 自分が送った id 21 で確認。一覧の「詳細」から開き、女性 / 商品トラブル / 質問, 不具合報告。削除後 `/admin`「Showing 1 to 7 of 20 results」で id 21 なし。contacts 21 → 20、contact_tag 40 → 38 | 満たす | SC-15a, SC-15b |
| SC-16 | 404 | HTTP 404、タイトル「Not Found」、本文「404 Not Found」（Laravel 標準。D18） | 満たす | SC-16-not-found.png |
| SC-17 | 追加フォームの下にエラー | 空: タグ名を入力してください。51文字: タグ名は50文字以内で入力してください。「質問」: そのタグ名は既に使用されています。3つとも追加フォームの中に出て、タグは5件のまま | 満たす | SC-17a〜c |
| SC-18 | 一覧と、入力ページのチェックボックスに出る | 「受入確認」（id 6）がタグ一覧と、入力ページのチェックボックス（value 6）の両方に出る | 満たす | SC-18a, SC-18b |
| SC-19 | 通る・重複のエラー・一覧に反映、の順 | 同じ名前 → エラーなしで `/admin`。「質問」→ `/admin/tags/6/edit` のまま「そのタグ名は既に使用されています」。「受入確認済み」→ タグ一覧と、お問い合わせ id 22 の行のタグ表示（要望 受入確認済み）に反映 | 満たす | SC-19a〜c |
| SC-20 | 一覧からも、お問い合わせのタグ表示からも消える | タグ一覧が id 1〜5 に戻る。id 22 の一覧の行と詳細のタグが「要望, 受入確認済み」→「要望」。contact_tag 40 → 39 | 満たす | SC-20a〜d |
| SC-21 | `contacts_YYYYMMDD_His.csv`。BOM 付き、1行目は見出し、2行目から全件が一覧と同じ新しい順、性別・カテゴリは文字 | 「エクスポート」のリンクは `/contacts/export?`。`contacts_20261207_230153.csv` がダウンロードされた。先頭に BOM（`EF BB BF`）、1行目は ID / 氏名 / 性別 / メール / 電話 / 住所 / 建物 / カテゴリ / 内容 / 作成日時、行末はすべて CRLF（21行）。データ 20 行で、id の並び（11, 20, 5, …, 19, 16）は DB の新しい順と一致。各列の値は DB と一致し、性別は 男性・女性・その他、カテゴリは文字。建物のない5件（id 4, 9, 15, 2, 12）は空欄 | 満たす | SC-21a-admin-list-no-conditions.png, SC-21-contacts_20261207_230153.csv |
| SC-22 | 条件に当たる全件（「of N results」の N 件） | 「example」＋女性で検索 →「Showing 1 to 7 of 9 results」→ Next で `?keyword=example&gender=2&page=2`「Showing 8 to 9 of 9 results」（2行）。「エクスポート」のリンクは `/contacts/export?keyword=example&gender=2&page=2`。`contacts_20261207_230200.csv` のデータは 9 行（id 11, 1, 15, 13, 7, 14, 3, 2, 8）で、DB で同じ条件を引いた 9 件と、並びも値も一致。性別はすべて「女性」 | 満たす | SC-22a-search-page2.png, SC-22-contacts_20261207_230200.csv |

### UAT で作って消したデータ

| データ | 作った確認 | 消した方法 |
|---|---|---|
| お問い合わせ id 21 | SC-06 | SC-15 の「削除」 |
| お問い合わせ id 22（SC-20 用に「要望」「受入確認」タグを付けて送信） | SC-18 のあと | SC-20 のあとに詳細ページの「削除」（contacts 21 → 20、contact_tag 39 → 38） |
| タグ id 6 | SC-18 | SC-20 の「削除」 |
| ユーザー `uat-admin18@example.com` | SC-08 | 確認後に Eloquent で削除 |

確認後の件数は users 1 / categories 5 / tags 5 / contacts 20（id 1〜20）/ contact_tag 38 で、確認前と同じ。シーダーが入れたデータは消しても書き換えてもいない。ダウンロードした CSV は `uat-shots/acceptance-18/` に写し、`.playwright-mcp/` は消した。

### UAT で想定と違ったこと

- Vite の開発サーバーが止まっていたので、確認の前に起動し、確認のあとで止めた（`public/hot` も消えた）。
- SC-09 で回数制限がかかったため、制限が解けるのを待ってから SC-10 を行った。

---

## ② 機能一覧（`docs/design/screens.md`・`api.md` の「ルーティング」と決定事項）× 実物のルート

- 方法: `sail artisan route:list --except-vendor -v`（アプリのもの 17 本）と `sail artisan route:list`（パッケージ込みで 29 本）を出し、ルーティング表・コード・`curl` の応答で突き合わせた。

### 一致したもの

| 設計書の記述 | 実際に確かめた値 |
|---|---|
| `screens.md` の画面のルート 12 本 | パス・メソッド・ルート名・コントローラー@アクション・FormRequest・`auth` ミドルウェア（`Authenticate`）がすべて表どおり |
| `api.md` の API のルート 5 本（AP01〜AP05） | `GET`・`POST /api/v1/contacts`、`GET`・`PUT`・`DELETE /api/v1/contacts/{contact}`。ルート名 `api.v1.contacts.index`〜`destroy`、`Api\V1\ContactController` の各アクション、FormRequest（`Api\V1\IndexContactRequest`・`StoreContactRequest`・`UpdateContactRequest`）が表どおり。ミドルウェアは `api` グループ（`UnescapeUnicodeInJson` → `throttle:api` → `SubstituteBindings`）で、認証はない |
| `apiResource()` を使わない（`api.md`） | `routes/api.php` は5本を1本ずつ書いている。`PATCH /api/v1/contacts/1` → 405（「Supported methods: GET, HEAD, PUT, DELETE」） |
| `GET /api/user` は消す（D27） | ルートなし。`GET /api/user` → 404。JSON を求めても 404（`The route api/user could not be found.`） |
| Fortify が登録するルート 5 本、パスワード確認用の 3 本（使わない） | すべて登録されていて、ルート名も記載どおり |
| 開発用の依存が登録する `_ignition/*` の 3 本（使わない） | 記載どおり登録されている |
| Sanctum の `GET /sanctum/csrf-cookie` は残し、使わない（D27） | 登録されていて、204 を返す |
| Blade が指すパスにルートがある | `href`・`action` のパス（外部のフォントを除く）はすべてルートがある。未ログインで `/contacts/export` を開くと `302 → http://localhost/login` |
| Fortify は登録だけ使う | `features` は `Features::registration()` だけ。`/forgot-password`・`/reset-password/x`・`/email/verify`・`/user/profile-information`・`/user/password`・`/two-factor-challenge`・`/user/two-factor-authentication` はすべて 404 |
| 「修正」のサーバー側の処理は作らない（D4） | 該当するルートなし |
| `lang/ja/pagination.php` と `lang/ja.json` は作らない。`fallback_locale` は `en`（D16） | `lang/ja` には `auth.php`・`validation.php` だけ。`fallback_locale` は `'en'` |
| エラーページは作らない（D18） | `resources/views/errors/` なし。404 は Laravel 標準（SC-16） |
| 使わない Fortify の Action などを削除（D10） | `app/Actions/Fortify` は `CreateNewUser.php` だけ。2段階認証のマイグレーションと `tests/` の `ExampleTest.php` はない |
| サービスクラス・`laravel-lang/*` は使わない | `app/Services` なし。`composer.json`・`composer.lock` に `laravel-lang` は 0 件 |

### ズレ

なし。

---

## ③ CRUD 表（`docs/design/database.md`）× コード

- 方法: 各機能のコントローラー・FormRequest・モデル・マイグレーション・シーダーを読み、UAT と API の確認の件数の変化と tinker の値で裏を取った。
- API の作成・更新・削除は、API-09〜API-13 では削除の時点でタグが外れていて CASCADE が見えないため、別に1件（id 24）を作って消し、contact_tag の件数を控えた（応答は `uat-shots/acceptance-18/api/21〜23-CRUD-*.txt`）。

### 一致したもの

| 設計書の記述 | 実際に確かめた値 |
|---|---|
| 表に書いた C・R・U・D（20 行） | すべてコードの操作と一致（入力・確認・送信、登録・ログイン・ログアウト、一覧・詳細・削除、エクスポート、タグの追加・編集画面・更新・削除、API の一覧・詳細・作成・更新・削除、シーディング） |
| API 一覧・詳細（categories・contacts・tags・contact_tag の R） | 一覧は `with(['category', 'tags'])->search()`、詳細は `load(['category', 'tags'])`。一覧の `Api\V1\IndexContactRequest` の `exists:categories,id` も categories の R |
| API 作成（contacts C、contact_tag C、categories・tags は存在チェックの R） | `Contact::createWithTags()` がトランザクションの中で `create()` と `tags()->sync()`。`Api\V1\StoreContactRequest`（Web の `StoreContactRequest` を継承。D32）の `exists:categories,id`・`exists:tags,id`。タグ2つで作ると contacts 20 → 21、contact_tag 38 → 40 |
| API 更新（contacts U、contact_tag C・D） | `updateWithTags()` がトランザクションの中で `update()` と `tags()->sync()`。タグを 1・2 から 2・3 に変えると、id 24 の紐付けが 2・3 になり、contact_tag は 40 のまま（1件足して1件外した） |
| API 削除・お問い合わせ削除・タグ削除で contact_tag は CASCADE | `contact_tag` の `contact_id`・`tag_id` はどちらも `cascadeOnDelete()`。API 削除で contacts 21 → 20、contact_tag 40 → 38（id 24 の紐付けは 0 件）。UAT で、お問い合わせ id 21 の削除で 40 → 38、タグ id 6 の削除で 40 → 39、お問い合わせ id 22 の削除で 39 → 38 |
| 重複チェック・存在チェックの R | `StoreTagRequest` の `unique:tags,name`、`UpdateTagRequest` の `Rule::unique('tags')`、`RegisterRequest` の `unique:users,email`。送信は `StoreContactRequest` の `exists:categories,id`・`exists:tags,id` |
| categories は画面から追加・変更・削除できない | categories を変えるルートはない |
| users には更新（U）の画面がない。contacts の更新は API（AP04）だけ | 画面のルートに contacts を更新するものはなく、`PUT /api/v1/contacts/{contact}` だけ。Fortify のプロフィール更新・パスワード更新は 404 |
| `personal_access_tokens` はそのまま残し、使わない（D27） | テーブルはあり、0 件。アプリ・ルート・シーダーにトークンを作る・読むコードはない（User の `HasApiTokens` は D27 のとおり残っている）。API のルートに認証はない |
| 表に書かない読み取り（`auth` の users、ルートモデルバインディング、`sync()`） | 注記のとおり。API のルートは `auth` の外なので、users を読まない |

### ズレ

なし。

---

## ④ API の確認項目（`docs/design/api.md`）× 動いているアプリ

- 方法: `curl -s -i` で `http://localhost` に送った。`Accept` ヘッダーは付けていない（D28 も一緒に確かめるため）。JSON の本文は `Content-Type: application/json` で送った。判定は応答のステータスと JSON の値で行った。
- 応答（ステータス・ヘッダー・本文）は `uat-shots/acceptance-18/api/` に、リクエストごとに1ファイル（01〜20）で置いた。
- 応答はすべて `Content-Type: application/json`（204 は本文なし）。入力エラーは `Accept` なしでも 302 ではなく 422 の JSON で返り、日本語は `\u` でエスケープされずにそのまま出た。

| ID | 期待する結果 | 実際に確かめた値 | 判定 | 証拠 |
|---|---|---|---|---|
| API-01 | 200。`data` は20件以内で新しい順、各件に `category` と `tags`。`meta` に `current_page`・`last_page`・`per_page`（20）・`total`。日本語がそのまま読める | 200。`data` 20件で、`created_at`・`id` の新しい順。各件に `category` と `tags`。`meta` は current_page 1 / last_page 1 / per_page 20 / total 20。本文に `\u` のエスケープなし | 満たす | api/01-API-01-GET.txt |
| API-02 | 200。`data` が5件以内、`meta.current_page` が2、`meta.per_page` が5。`links` の URL に `per_page=5` が残る | 200。`data` 5件、current_page 2、per_page 5。`links.next` は `http://localhost/api/v1/contacts?per_page=5&page=3` で、first・last・prev にも `per_page=5` | 満たす | api/02-API-02-GET.txt |
| API-03 | その1件が入り、どの件も4つの条件に合う | 一覧の先頭（id 11）の値で `keyword=木村&gender=2&category_id=1&date=2026-12-06` → 200、結果は id 11 の1件で、4つの条件に合う | 満たす | api/03-API-03-GET.txt |
| API-04 | 422。性別・カテゴリ・日付・`per_page` の日本語のメッセージ | 422。gender「性別の値が不正です」、category_id「選択されたカテゴリーが存在しません」、date「日付の形式が正しくありません」、per_page「1ページあたりの件数は1〜100の整数で指定してください」 | 満たす | api/04-API-04-GET.txt |
| API-05 | 200。全項目と `category`、`tags`。`created_at` が `+09:00` 付き | id 11 → 200。キーは id, category, first_name, last_name, gender, email, tel, address, building, detail, tags, created_at, updated_at の順。category `{"id":1,"content":"商品のお届けについて"}`、tags は 要望(2)・ご意見(4)・その他(5)。created_at `2026-12-06T20:33:38+09:00` | 満たす | api/05-API-05-GET.txt |
| API-06 | 404。`{"error":"お問い合わせが見つかりませんでした。"}` | 404、本文 `{"error":"お問い合わせが見つかりませんでした。"}` | 満たす | api/06-API-06-GET.txt |
| API-07 | 422。建物名・タグ以外の項目にメッセージ | 422。message「姓を入力してください (and 7 more errors)」。errors は姓・名・性別・メール・電話・住所・種類・内容の8項目（「姓を入力してください」など）。建物名・タグはなし | 満たす | api/07-API-07-POST.txt |
| API-08 | 422。電話番号・性別・カテゴリ・タグのメッセージ | 422。tel「電話番号はハイフンなしの10〜11桁で入力してください」、gender「性別の値が不正です」、category_id「選択されたカテゴリーが存在しません」、tag_ids.0「選択されたタグが存在しません」 | 満たす | api/08-API-08-POST.txt |
| API-09 | 201。`tags` が2件。一覧の `meta.total` が1増える | 201。id 23、tags は 質問(1)・要望(2)。meta.total 20 → 21 | 満たす | api/09〜11 |
| API-10 | 200。姓が変わり、`tags` が1件 | 200。first_name「更新」、tags は 質問(1) の1件 | 満たす | api/12-API-10-PUT.txt |
| API-11 | 200。`tags` が空 | 200。tags `[]` | 満たす | api/13-API-11-PUT.txt |
| API-12 | 422 / 404 | メール `test` → 422、errors は email「メールアドレスはメール形式で入力してください」だけ。`PUT /api/v1/contacts/999999` → 404、`{"error":"お問い合わせが見つかりませんでした。"}` | 満たす | api/14〜15 |
| API-13 | 204、本文なし。同じ ID の GET が 404、`meta.total` が元に戻る | 204、本文なし。その後の `GET /api/v1/contacts/23` は 404。meta.total 21 → 20 | 満たす | api/16〜18 |
| API-14 | 404 | 404、`{"error":"お問い合わせが見つかりませんでした。"}` | 満たす | api/19-API-14-DELETE.txt |
| API-15 | 404（D27） | 404、message「The route api/user could not be found.」（Laravel 標準の英語。開発環境なので `exception` なども入る。`api.md` の「エラーの返し方」のとおり） | 満たす | api/20-API-15-GET.txt |

### API の確認で作って消したデータ

| データ | 作った確認 | 消した方法 |
|---|---|---|
| お問い合わせ id 23（タグ 1・2） | API-09 | API-13 の `DELETE` |
| お問い合わせ id 24（タグ 1・2 → 2・3） | ③ の CASCADE の確認 | `DELETE /api/v1/contacts/24` |

確認の前後で contacts 20 / contact_tag 38 は同じ。

---

## ズレへの対応（どちらに合わせたか）

前回保留にした4件の今の状態（番号は前回の報告のもの）:

| # | ズレ | 合わせた先 | 対応 |
|---|---|---|---|
| 1 | `GET /api/user` が設計書にない | 実物を設計書に合わせた（#23） | D27・`api.md` に「消す」と書き（`6231a72`）、`routes/api.php` から消した（`e7dbc31`）。今回 404 を確かめた |
| 2 | `/sanctum/csrf-cookie` が設計書にない | 設計書を実物に合わせた（#23） | `screens.md` の認証のルートの注記に、残して使わないと書いた（`6231a72`。D27）。今回 204 を確かめた |
| 3 | 対象外の API 用に Sanctum のパッケージが入っている | 設計書を実物に合わせた（#23） | D27 に「パッケージ、User の `HasApiTokens`、`personal_access_tokens`、`config/sanctum.php` は Laravel 標準のまま残し、使わない」と書いた（`6231a72`） |
| 5 | CRUD 表に `/api/user` と `personal_access_tokens` がない | 1 と 3 に合わせた（#23） | `/api/user` は消した。`personal_access_tokens` は `database.md` の注記に「使わない」と書いた（`6231a72`）。CRUD 表には API の5行を足した |

- 今回の ②・③ で新しいズレはなく、設計書もアプリのコードも直していない。
- ①・④ で「満たさない」ものはなかった。
- 受け入れの手順（`.claude/skills/acceptance/SKILL.md`）に API の確認項目を足した（`8d82276`。main に push 済み）。

---

## テストと整形

### テスト（`sail artisan test --coverage`）

- 結果: **222 passed（521 assertions）**、26.70 秒。失敗・スキップなし。
- カバレッジ: **Total 97.8%**（testing.md の目標は「70% 超」）。
- テストは DB `testing` を使う（`phpunit.xml`）。テストのあとも開発用 DB の件数は変わっていない。
- 100% でないファイル（4つ。前回の5つから `RouteServiceProvider` が外れた）:

| ファイル | カバレッジ | 通らない所 | 理由 |
|---|---|---|---|
| `Http/Requests/RegisterRequest` | 94.1% | 11行目 `authorize()` | `CreateNewUser` は `rules()` と `messages()` だけを使うため（D3） |
| `Console/Kernel` | 66.7% | 16行目 `schedule()` | 定期実行を使っていない（Laravel 標準のまま） |
| `Http/Middleware/TrustHosts` | 0% | 全体 | `Http/Kernel.php` で登録がコメントアウトされている（Laravel 標準のまま） |
| `Providers/BroadcastServiceProvider` | 0% | 全体 | `config/app.php` で登録がコメントアウトされている（Laravel 標準のまま） |

- 前回 90.0% だった `RouteServiceProvider` は、API のテストで API 用の回数制限を通るようになり 100%。
- コントローラー4つ（`Api\V1\ContactController` を含む）、`RegisterRequest` 以外の FormRequest 9つ（API 用の3つを含む）、リソース3つ、モデル4つ、`UnescapeUnicodeInJson`、`Exceptions/Handler`、`CreateNewUser`、`FortifyServiceProvider` は 100%。

### 整形（Pint）

- `sail bin pint --test`（着手前と、テストのあと）: どちらも passed、終了コード 0。

---

## 引き渡しの状態

| 項目 | 状態 |
|---|---|
| ブランチ | `chore/18-acceptance`（`8d82276`）。`main` と同じ位置。`chore/18-acceptance` はリモートに push していない |
| main | 受け入れの手順の修正 `8d82276` を含めて push 済み。`origin/main` と同じ位置 |
| 作業ツリー | この報告書を書く前の時点で変更なし |
| コンテナ | laravel.test・mysql（healthy）・phpmyadmin が起動中。`http://localhost` は 200 |
| Vite | 開発サーバー（ポート 5173）は作業の前から止まっていた。UAT のあいだだけ起動し、止めた。`public/hot` はないので、画面は `public/build` のビルド済み資産を読む（ビルドは 12/5 21:57 で、`resources/` の最後の変更 12/5 17:34 より新しい） |
| DB | シーダー直後と同じ件数: users 1（`test@example.com`）/ categories 5 / tags 5 / contacts 20 / contact_tag 38。personal_access_tokens 0 |
| 証拠 | `uat-shots/acceptance-18/` にスクリーンショット 43 枚と CSV 2 つ、`api/` に API の応答 23 ファイル。`.gitignore` 済みで、リポジトリには入らない |

### 確かめていないこと

- API の回数制限（1分60回）を超えたときの 429。応答ヘッダーの `X-RateLimit-Limit: 60` だけを見た。
- API のサーバー内部エラー（500）の形。
- ダウンロードした CSV を Excel などの表計算ソフトで開いたときの見え方（文字化けしないか）。中身はバイト列と Python の `csv` で確かめた。
- `=` `+` `-` `@` で始まる値に `'` を付ける処理（D26）は、画面からは確かめていない。シーダーのデータにそう始まる値がなく、CSV の値はすべて DB の値そのままだった。この処理はテスト（`ContactTest`）でだけ確かめた。
- `.env`・`.env.example` は読んでいない（D22）。
- ブラウザは Playwright の Chromium だけで確かめた。
