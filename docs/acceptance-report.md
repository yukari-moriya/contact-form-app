実施日: 2026-12-08

# 受け入れ報告（FashionablyLate お問い合わせフォーム）

## 概要

| 項目 | 結果 |
|---|---|
| 対象 | ブランチ `feature/7-readme-final-check`（`659f03a`。`main`（`478d7cb`）から5コミット先。最終確認で見つかったことの修正を含む） |
| 前提 | `sail artisan migrate:fresh --seed` 直後の DB（users 1 / categories 5 / tags 5 / contacts 20 / contact_tag 43）。シーダーは各お問い合わせにタグを無作為に1〜3個付けるので、contact_tag は作り直すたびに変わる（前回は 38） |
| ① 操作確認表 × 動いているアプリ（UAT） | SC-01〜SC-23 の 23 件すべて「満たす」（SC-05 は書き換えた行、SC-23 は足した行） |
| ② 機能一覧 × 実物のルート | ズレなし。ルートは前回と同じ 17 本（パッケージ込みで 29 本）。D33 で消した3ファイルはなく、参照も残っていない。D34 のとおりログインの `password` に `string` がある |
| ③ CRUD 表 × コード | ズレなし。今回の修正（`string` のルール、空白区切りの検索）は読み取りの条件だけで、表の操作は変わらない |
| ④ API の確認項目 × 動いているアプリ | API-01〜API-15 の 15 件すべて「満たす」 |
| ズレへの対応 | 新しいズレはない。前回から持ち越した保留もない |
| テスト | 243 passed（567 assertions）、カバレッジ 99.7% |
| 整形（Pint） | passed |
| PR のあとの追加の確認 | 前回まで確かめていなかった API の 429・500、D26 の `'`（画面から）、CSV を Excel で開いたときの見え方は、すべて「満たす」。SC-05 で入力が消える条件を1つ再現したが、手元のブラウザで一度残らなかった原因は特定できていない |

---

## ① 操作確認表（`docs/design/screens.md`）× 動いているアプリ

- 方法: Playwright でブラウザを操作し、判定は画面の文字と DOM の値で行った。リダイレクトとステータスは `fetch` と `curl` でも確かめた。エクスポート（SC-21・SC-22）は、ダウンロードした CSV を DB の値と1行ずつ比べた（BOM、改行、見出し、件数、並び、各列の値）。
- URL は `http://localhost`、管理者は `test@example.com` / `password`。
- 画面の CSS・JS は、確認のあいだだけ起動した Vite の開発サーバーから読んだ。
- 絞り込みの結果が7件以下のときはページ送りが出ないので、「Showing …」の文字はなく、件数は行数で数えた。
- 証拠は `uat-shots/acceptance-7/` に、スクリーンショット 48 枚とダウンロードした CSV 2 つがある（git では追跡しない）。

| ID | 期待する結果 | 実際に確かめた値 | 判定 | 証拠 |
|---|---|---|---|---|
| SC-01 | 種類とタグの選択肢が5件ずつ | 種類: 1 商品のお届けについて / 2 商品の交換について / 3 商品トラブル / 4 ショップへのお問い合わせ / 5 その他。タグ: 1 質問 / 2 要望 / 3 不具合報告 / 4 ご意見 / 5 その他 | 満たす | SC-01-form-options.png |
| SC-02 | 建物名・タグ以外の項目の下に赤字のエラー | 8件: 姓を入力してください / 名を入力してください / 性別を選択してください / メールアドレスを入力してください / 電話番号を入力してください / 住所を入力してください / お問い合わせの種類を選択してください / お問い合わせ内容を入力してください。文字色 rgb(220, 38, 38)。建物名・タグにはエラーなし | 満たす | SC-02-empty-errors.png |
| SC-03 | それぞれのエラー。入力した値は残る | メールアドレスはメール形式で入力してください / 電話番号はハイフンなしの10〜11桁で入力してください / お問い合わせ内容は120文字以内で入力してください。入力欄に `test`、`09`・`1234`・`567`、121文字の内容と、姓名（受入 花子）・性別（女性）・住所・建物名・種類（商品トラブル）・タグ（1・3）が残る | 満たす | SC-03-format-errors-values-kept.png |
| SC-04 | 性別・種類・タグは文字、電話はつないだ数字 | 受入 花子 / 女性 / uat7@example.com / 09012345678 / 東京都渋谷区千駄ヶ谷1-2-3 / 千駄ヶ谷マンション305 / 商品トラブル / 質問, 不具合報告。hidden の `tel` は `09012345678`、`tag_ids[]` は 1 と 3 | 満たす | SC-04-confirm-page.png |
| SC-05 | 入力した値が残った状態で入力ページに戻る（残るかはブラウザ次第。D4） | 「修正」で `/`（見出し「Contact」）に戻り、姓名・性別（女性）・メール・電話（`090`・`1234`・`5678`）・住所・建物名・種類（商品トラブル）・タグ（1・3）・内容がすべて残る。エラー表示は0件（SC-04 の前に入力ページを開き直したので、直前の履歴はエラーのない入力ページ） | 満たす | SC-05-back-to-form-values-kept.png |
| SC-06 | サンクスページ → 空の入力ページ。contacts が1件、contact_tag が2件増える | `/thanks` に「お問い合わせありがとうございました」。HOME で `/` に戻り、入力欄と選択はすべて空、エラー0件。contacts 20 → 21、contact_tag 43 → 45（id 21 に質問・不具合報告） | 満たす | SC-06a-thanks.png, SC-06b-home-empty-form.png |
| SC-07 | 空・7文字・確認用と不一致のそれぞれのエラー | 空: お名前を入力してください / メールアドレスを入力してください / パスワードを入力してください。7文字: パスワードは8文字以上で入力してください（お名前とメールは残る）。不一致: パスワードと一致しません（password 欄の下） | 満たす | SC-07a〜c |
| SC-08 | `/admin` → `/login` | 登録後 `/admin`（見出し「Admin」、users 1 → 2）。logout 後 `/login`（見出し「Login」）、続けて `/admin` を開くと `/login` に移る | 満たす | SC-08a, SC-08b |
| SC-09 | 「ログイン情報が登録されていません」。6回目は回数制限のメッセージ | SC-08 のユーザーで、1〜5回目: ログイン情報が登録されていません。6回目: ログインの試行回数が多すぎます。49 秒後にもう一度お試しください。（メール欄の下、`/login` のまま）。`test@example.com` に違うパスワード: ログイン情報が登録されていません（メール欄の下） | 満たす | SC-09a, SC-09b |
| SC-10 | `/admin` に移る | `test@example.com` / `password` で `/admin`、見出し「Admin」、logout ボタンあり、エラーなし | 満たす | SC-10-login-admin.png |
| SC-11 | それぞれ `/login`、`/admin` に移る | ログイン中の `/login` → `/admin`（fetch でも最終 URL `/admin`、200）。未ログインの `/admin` → `curl` で `302 → http://localhost/login`。ゲスト用のタブでも `/login`（見出し「Login」）に移る | 満たす | SC-11a, SC-11b |
| SC-12 | 7件ずつ出て、Next で次のページへ | 「Showing 1 to 7 of 21 results」で7行（id 21, 1, 4, 2, 13, 14, 15）。Next で `?page=2`、「Showing 8 to 14 of 21 results」で7行（id 3, 9, 16, 6, 19, 18, 12）。並びは DB の新しい順と一致 | 満たす | SC-12a, SC-12b |
| SC-13 | 絞り込まれる。ページを移っても条件が残り、リセットで最初の一覧に戻る | キーワード「鈴木」→ 2件（鈴木 直樹・鈴木 修平）。男性 → 2件（id 16, 7。DB の男性 2 件と同じ）。種類「その他」→ 2件（id 13, 16。DB と一致）。2026-11-30 → 4件（id 13, 14, 15, 3。DB と一致）。4つ同時（中津川・女性・商品の交換について・2026-11-30）→ id 15 の1件。「example」＋女性 →「Showing 1 to 7 of 12 results」、Next で `?keyword=example&gender=2&page=2`「Showing 8 to 12 of 12 results」（5行すべて女性）、入力欄に条件が残る。リセット → `/admin`「Showing 1 to 7 of 21 results」、入力欄は空 | 満たす | SC-13a〜g |
| SC-14 | 条件なしの一覧が出る | `/admin?gender=9` → `/admin` にリダイレクト（fetch で `redirected: true`、最終 URL `/admin`、200）、「Showing 1 to 7 of 21 results」、性別は「性別」（0）のまま、エラー表示なし（D14） | 満たす | SC-14-invalid-gender-unfiltered.png |
| SC-15 | 性別・種類・タグが文字で出る → 一覧から消える | 自分が送った id 21 で確認。一覧の「詳細」から開き、女性 / 商品トラブル / 質問, 不具合報告。削除後 `/admin`「Showing 1 to 7 of 20 results」で id 21 なし。contacts 21 → 20、contact_tag 45 → 43 | 満たす | SC-15a, SC-15b |
| SC-16 | 404 | HTTP 404、タイトル「Not Found」、本文の表示「404 NOT FOUND」（Laravel 標準。D18） | 満たす | SC-16-missing-contact-404.png |
| SC-17 | 追加フォームの下にエラー | 空: タグ名を入力してください。51文字: タグ名は50文字以内で入力してください。「要望」: そのタグ名は既に使用されています。3つとも追加フォームの下に出て、タグは5件のまま | 満たす | SC-17a〜c |
| SC-18 | 一覧と、入力ページのチェックボックスに出る | 「受入確認」（id 6）がタグ一覧と、入力ページのチェックボックス（value 6）の両方に出る | 満たす | SC-18a, SC-18b |
| SC-19 | 通る・重複のエラー・一覧に反映、の順 | 編集ページに今の名前「受入確認」が入っている。同じ名前 → エラーなしで `/admin`。「要望」→ `/admin/tags/6/edit` のまま「そのタグ名は既に使用されています」（入力欄に「要望」が残る）。「受入確認（更新）」→ `/admin` のタグ一覧と、お問い合わせ id 22 の詳細のタグ（質問, 受入確認（更新））に反映 | 満たす | SC-19a〜d, SC-20a |
| SC-20 | 一覧からも、お問い合わせのタグ表示からも消える | タグ一覧が 質問・要望・不具合報告・ご意見・その他 の5件に戻る。id 22 の詳細のタグが「質問, 受入確認（更新）」→「質問」。tags 6 → 5、contact_tag 45 → 44 | 満たす | SC-20a〜c |
| SC-21 | `contacts_YYYYMMDD_His.csv`。BOM 付き、1行目は見出し、2行目から全件が一覧と同じ新しい順、性別・カテゴリは文字 | 「エクスポート」のリンクは `/contacts/export?`。`contacts_20261208_223331.csv` がダウンロードされた（`Content-Type: text/csv; charset=UTF-8`）。先頭に BOM（`EF BB BF`）、1行目は ID / 氏名 / 性別 / メール / 電話 / 住所 / 建物 / カテゴリ / 内容 / 作成日時、行末はすべて CRLF（21行）。データ 20 行で、id の並び（1, 4, 2, …, 20, 11）は一覧の1〜3ページ目と DB の新しい順に一致。各列の値は DB と一致し、性別は 男性・女性・その他、カテゴリは文字。建物のない5件（id 14, 16, 6, 7, 11）は空欄 | 満たす | SC-21-export-all.png, SC-21-contacts_20261208_223331.csv |
| SC-22 | 条件に当たる全件（「of N results」の N 件） | 「example」＋女性で検索 →「Showing 1 to 7 of 11 results」→ Next で `?keyword=example&gender=2&page=2`「Showing 8 to 11 of 11 results」（4行）。「エクスポート」のリンクは `/contacts/export?keyword=example&gender=2&page=2`。`contacts_20261208_223351.csv` のデータは 11 行（id 1, 13, 15, 3, 9, 18, 8, 10, 17, 20, 11）で、DB で同じ条件を引いた 11 件と、並びも値も一致。性別はすべて「女性」 | 満たす | SC-22a-search-page2.png, SC-22b-export-filtered.png, SC-22-contacts_20261208_223351.csv |
| SC-23 | その人のお問い合わせが出る | 一覧に出ている「鈴木 直樹」（姓と名の間は半角の空白 U+0020）をそのままキーワードに入れて検索 → id 4 の1件だけ（同じ姓の 鈴木 修平 は出ない）。あわせて、全角の空白の「鈴木　直樹」→ id 4 の1件、空白なしの「鈴木直樹」→ 0件（D8 のとおり） | 満たす | SC-23a〜c |

### UAT で作って消したデータ

| データ | 作った確認 | 消した方法 |
|---|---|---|
| お問い合わせ id 21 | SC-06 | SC-15 の「削除」 |
| お問い合わせ id 22（SC-20 用に「質問」「受入確認」タグを付けて送信） | SC-18 のあと | SC-20 のあとに詳細ページの「削除」（contacts 21 → 20、contact_tag 44 → 43） |
| タグ id 6 | SC-18 | SC-20 の「削除」 |
| ユーザー `uat-admin7@example.com` | SC-08 | 確認後に Eloquent で削除 |

確認後の件数は users 1 / categories 5 / tags 5 / contacts 20（id 1〜20）/ contact_tag 43 で、確認前と同じ。シーダーが入れたデータは消しても書き換えてもいない。ダウンロードした CSV は `uat-shots/acceptance-7/` に写し、`.playwright-mcp/` は消した。

### UAT で想定と違ったこと

- Vite の開発サーバーが止まっていたので、確認の前に起動し、確認のあとで止めた（`public/hot` も消えた）。
- SC-09 で回数制限がかかったのは SC-08 のユーザーのメールだけなので、SC-10 は待たずに `test@example.com` でログインできた。
- SC-12 で、広い画面用に隠れている `rel="next"` のリンクを押そうとして待ち時間切れになったので、見えている「Next »」を押した。押す前に撮ってしまった画像は消して撮り直した。
- タグ管理の場所を確かめるときに、まちがえて `GET /admin/tags` を開き 405 になった。設計書でもこのパスは `POST` だけで、タグ管理は `/admin` の下にあるので、ズレではない。
- タグの追加でエラーになったあと、追加欄の入力は残らない（提供 Blade の追加欄に `old()` がないため）。SC-17 の期待する結果には入っていない。編集ページ（SC-19）は `old()` があり、入力が残る。
- ブラウザのコンソールに、ログイン・登録画面のパスワード欄について `autocomplete` 属性を勧める Chrome のメッセージ（VERBOSE）が出た。エラーではなく、提供 Blade（`resources/`）の話なので変えていない。
- 操作確認表の行ではないが、今回直したログインの 500（D34）も画面から確かめた。ゲスト用のタブから `password[]` を送ると、200 で `/login` に戻り「パスワードは文字列で入力してください」が出る。

---

## ② 機能一覧（`docs/design/screens.md`・`api.md` の「ルーティング」と決定事項）× 実物のルート

- 方法: `sail artisan route:list --except-vendor -v`（アプリのもの 17 本）と `sail artisan route:list`（パッケージ込みで 29 本）を出し、ルーティング表・コード・`curl` の応答で突き合わせた。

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
| 初期状態のコメントアウトと使わないファイルを消す（D33） | `app/Providers/BroadcastServiceProvider.php`・`app/Http/Middleware/TrustHosts.php`・`routes/channels.php` はない（`routes/` は `api.php`・`console.php`・`web.php`）。`app`・`bootstrap`・`config`・`routes`・`tests`・`database` に3つへの参照は 0 件。`app/Http/Kernel.php`・`app/Console/Kernel.php`（`commands()` だけ）・`config/app.php` にコメントアウトしたコードはない |
| ログインの `password` は `required` / `string`（D34。`validation.md`） | `LoginRequest` の `'password' => ['required', 'string']` と、`password.string` のメッセージ「パスワードは文字列で入力してください」。動いているアプリでも、配列を送ると 500 ではなくこのメッセージが出る（①の「想定と違ったこと」） |
| キーワードは空白（半角・全角）で区切り、どの語もどれかの項目に部分一致（D8） | `Contact::scopeSearch()` が `preg_split('/\s+/u')` で語に分け、語ごとに姓・名・メールの部分一致を `where` で重ねる（Eloquent だけ）。SC-23 と、④の補足の確認で、表示どおりの「姓 名」で当たり、空白なしでは当たらない |

### ズレ

なし。

---

## ③ CRUD 表（`docs/design/database.md`）× コード

- 方法: 各機能のコントローラー・FormRequest・モデル・マイグレーション・シーダーを読み、UAT と API の確認の件数の変化と tinker の値で裏を取った。
- API の作成・更新・削除は、API-09〜API-13 では削除の時点でタグが外れていて CASCADE が見えないため、別に1件（id 24）を作って消し、contact_tag の件数を控えた（応答は `uat-shots/acceptance-7/api/20〜22-CRUD-*.txt`）。

### 一致したもの

| 設計書の記述 | 実際に確かめた値 |
|---|---|
| 表に書いた C・R・U・D（20 行） | すべてコードの操作と一致（入力・確認・送信、登録・ログイン・ログアウト、一覧・詳細・削除、エクスポート、タグの追加・編集画面・更新・削除、API の一覧・詳細・作成・更新・削除、シーディング） |
| API 一覧・詳細（categories・contacts・tags・contact_tag の R） | 一覧は `with(['category', 'tags'])->search()`、詳細は `load(['category', 'tags'])`。一覧の `Api\V1\IndexContactRequest` の `exists:categories,id` も categories の R |
| API 作成（contacts C、contact_tag C、categories・tags は存在チェックの R） | `Contact::createWithTags()` がトランザクションの中で `create()` と `tags()->sync()`。`Api\V1\StoreContactRequest`（Web の `StoreContactRequest` を継承。D32）の `exists:categories,id`・`exists:tags,id`。タグ2つで作ると contacts 20 → 21、contact_tag 43 → 45 |
| API 更新（contacts U、contact_tag C・D） | `updateWithTags()` がトランザクションの中で `update()` と `tags()->sync()`。タグを 1・2 から 2・3 に変えると、id 24 の紐付けが 2・3 になり、contact_tag は 45 のまま（1件足して1件外した） |
| API 削除・お問い合わせ削除・タグ削除で contact_tag は CASCADE | `contact_tag` の `contact_id`・`tag_id` はどちらも `cascadeOnDelete()`。API 削除で contacts 21 → 20、contact_tag 45 → 43（id 24 の紐付けは 0 件）。UAT で、お問い合わせ id 21 の削除で 45 → 43、タグ id 6 の削除で 45 → 44、お問い合わせ id 22 の削除で 44 → 43 |
| 重複チェック・存在チェックの R | `StoreTagRequest` の `unique:tags,name`、`UpdateTagRequest` の `Rule::unique('tags', 'name')->ignore(...)`、`RegisterRequest` の `unique:users,email`。送信は `StoreContactRequest` の `exists:categories,id`・`exists:tags,id`。一覧とエクスポート（`ExportContactRequest` は `IndexContactRequest` を継承）は `exists:categories,id` |
| categories は画面から追加・変更・削除できない | categories を変えるルートはない |
| users には更新（U）の画面がない。contacts の更新は API（AP04）だけ | 画面のルートに contacts を更新するものはなく、`PUT /api/v1/contacts/{contact}` だけ。Fortify のプロフィール更新・パスワード更新は 404 |
| `personal_access_tokens` はそのまま残し、使わない（D27） | テーブルはあり、0 件。アプリ・ルート・シーダーにトークンを作る・読むコードはない（User の `HasApiTokens` は D27 のとおり残っている）。API のルートに認証はない |
| 表に書かない読み取り（`auth` の users、ルートモデルバインディング、`sync()`） | 注記のとおり。API のルートは `auth` の外なので、users を読まない |

### ズレ

なし。

---

## ④ API の確認項目（`docs/design/api.md`）× 動いているアプリ

- 方法: `curl -s -i` で `http://localhost` に送った。`Accept` ヘッダーは付けていない（D28 も一緒に確かめるため）。JSON の本文は `Content-Type: application/json` で送った。判定は応答のステータスと JSON の値で行った。
- 応答（送ったコマンド、ステータス、ヘッダー、本文）は `uat-shots/acceptance-7/api/` に、リクエストごとに1ファイル（01〜19）で置いた。
- 応答はすべて `Content-Type: application/json`（204 は本文なし）。入力エラーは `Accept` なしでも 302 ではなく 422 の JSON で返り、日本語は `\u` でエスケープされずにそのまま出た。`X-RateLimit-Limit` は 60。

| ID | 期待する結果 | 実際に確かめた値 | 判定 | 証拠 |
|---|---|---|---|---|
| API-01 | 200。`data` は20件以内で新しい順、各件に `category` と `tags`。`meta` に `current_page`・`last_page`・`per_page`（20）・`total`。日本語がそのまま読める | 200。`data` 20件で、`created_at`・`id` の新しい順（id 1, 4, 2, …, 20, 11）。各件に `category` と `tags`。`meta` は current_page 1 / last_page 1 / per_page 20 / total 20。本文に `\u` のエスケープなし | 満たす | api/01-API-01-GET.txt |
| API-02 | 200。`data` が5件以内、`meta.current_page` が2、`meta.per_page` が5。`links` の URL に `per_page=5` が残る | 200。`data` 5件、current_page 2、per_page 5（last_page 4、total 20）。`links.next` は `http://localhost/api/v1/contacts?per_page=5&page=3` で、first・last・prev にも `per_page=5` | 満たす | api/02-API-02-GET.txt |
| API-03 | その1件が入り、どの件も4つの条件に合う | 一覧の先頭（id 1）の値で `keyword=藤本&gender=2&category_id=2&date=2026-12-07` → 200、結果は id 1 の1件で、4つの条件に合う | 満たす | api/03-API-03-GET.txt |
| API-04 | 422。性別・カテゴリ・日付・`per_page` の日本語のメッセージ | 422。gender「性別の値が不正です」、category_id「選択されたカテゴリーが存在しません」、date「日付の形式が正しくありません」、per_page「1ページあたりの件数は1〜100の整数で指定してください」 | 満たす | api/04-API-04-GET.txt |
| API-05 | 200。全項目と `category`、`tags`。`created_at` が `+09:00` 付き | id 1 → 200。キーは id, category, first_name, last_name, gender, email, tel, address, building, detail, tags, created_at, updated_at の順。category `{"id":2,"content":"商品の交換について"}`、tags は 質問(1)・不具合報告(3)。created_at `2026-12-07T10:32:29+09:00` | 満たす | api/05-API-05-GET.txt |
| API-06 | 404。`{"error":"お問い合わせが見つかりませんでした。"}` | 404、本文 `{"error":"お問い合わせが見つかりませんでした。"}` | 満たす | api/06-API-06-GET.txt |
| API-07 | 422。建物名・タグ以外の項目にメッセージ | 422。message「姓を入力してください (and 7 more errors)」。errors は姓・名・性別・メール・電話・住所・種類・内容の8項目（「姓を入力してください」など）。建物名・タグはなし | 満たす | api/07-API-07-POST.txt |
| API-08 | 422。電話番号・性別・カテゴリ・タグのメッセージ | 422。tel「電話番号はハイフンなしの10〜11桁で入力してください」、gender「性別の値が不正です」、category_id「選択されたカテゴリーが存在しません」、tag_ids.0「選択されたタグが存在しません」 | 満たす | api/08-API-08-POST.txt |
| API-09 | 201。`tags` が2件。一覧の `meta.total` が1増える | 201。id 23、tags は 質問(1)・要望(2)。meta.total 20 → 21 | 満たす | api/09〜10 |
| API-10 | 200。姓が変わり、`tags` が1件 | 200。first_name「更新」、tags は 質問(1) の1件 | 満たす | api/11-API-10-PUT.txt |
| API-11 | 200。`tags` が空 | 200。tags `[]` | 満たす | api/12-API-11-PUT.txt |
| API-12 | 422 / 404 | メール `test` → 422、errors は email「メールアドレスはメール形式で入力してください」だけ。`PUT /api/v1/contacts/999999` → 404、`{"error":"お問い合わせが見つかりませんでした。"}` | 満たす | api/13〜14 |
| API-13 | 204、本文なし。同じ ID の GET が 404、`meta.total` が元に戻る | 204、本文なし。その後の `GET /api/v1/contacts/23` は 404。meta.total 21 → 20 | 満たす | api/15〜17 |
| API-14 | 404 | 404、`{"error":"お問い合わせが見つかりませんでした。"}` | 満たす | api/18-API-14-DELETE.txt |
| API-15 | 404（D27） | 404、message「The route api/user could not be found.」（Laravel 標準の英語。`api.md` の「エラーの返し方」のとおり） | 満たす | api/19-API-15-GET.txt |

確認項目の行ではないが、今回直したところを API でも確かめた。

| 確かめたこと | 実際に確かめた値 | 証拠 |
|---|---|---|
| 文字列でない値を送る（`validation.md` の「※ …は文字列で入力してください」） | `first_name` に `123`、`tel` に数値の `9011112222` で POST → 422、first_name「姓は文字列で入力してください」、tel「電話番号は文字列で入力してください」 | api/23-extra-string-POST.txt |
| 空白で区切った姓名で探す（D8） | `keyword=藤本 太郎` → 200、id 1 の1件（total 1）。`keyword=藤本太郎` → 200、0件 | api/24〜25 |

### API の確認で作って消したデータ

| データ | 作った確認 | 消した方法 |
|---|---|---|
| お問い合わせ id 23（タグ 1・2） | API-09 | API-13 の `DELETE` |
| お問い合わせ id 24（タグ 1・2 → 2・3） | ③ の CASCADE の確認 | `DELETE /api/v1/contacts/24` |

確認の前後で contacts 20 / contact_tag 43 は同じ。補足の確認（23〜25）は 422 と読み取りだけで、データは変わっていない。

---

## ズレへの対応（どちらに合わせたか）

- 前回の報告で保留にしたズレはなく、今回の ②・③ でも新しいズレはない。受け入れの中では、設計書もアプリのコードも直していない。
- ①・④ で「満たさない」ものはなかった。
- この受け入れの前に、最終確認で見つかったことを設計書に反映した（`478d7cb`。main に push 済み）: D8 の見直し（空白で区切った姓名で探す）、D33・D34 の追加、`validation.md` の「文字列で入力してください」のメッセージとログインの `string`、`screens.md` の SC-05 の書き換えと SC-23 の追加、`testing.md` のテスト一覧。
- コードは、このブランチの `de2f42f`（`string` のメッセージ）、`29371fc`（ログインの `string`。D34）、`e103104`（空白区切りの検索。D8）、`b08e141`（初期状態のコメントアウトと使わないファイルの削除。D33）で直した。今回の ①〜④ はこれらを含めた状態で確かめた。

---

## テストと整形

### テスト（`sail artisan test --coverage`）

- 結果: **243 passed（567 assertions）**、26.13 秒。失敗・スキップなし。終了コード 0。
- カバレッジ: **Total 99.7%**（testing.md の目標は「70% 超」）。
- テストは DB `testing` を使う（`phpunit.xml`）。テストのあとも開発用 DB の件数は変わっていない（users 1 / categories 5 / tags 5 / contacts 20 / contact_tag 43）。
- 100% でないファイル（1つ。前回の4つから3つ減った）:

| ファイル | カバレッジ | 通らない所 | 理由 |
|---|---|---|---|
| `Http/Requests/RegisterRequest` | 94.7% | 11行目 `authorize()` | `CreateNewUser` は `rules()` と `messages()` だけを使うため（D3） |

- 前回 66.7% だった `Console/Kernel` は、D33 で使わない `schedule()` を消して 100%。0% だった `TrustHosts` と `BroadcastServiceProvider` は、D33 でファイルごと消したので一覧から外れた。
- コントローラー4つ（`Api\V1\ContactController` を含む）、`RegisterRequest` 以外の FormRequest 9つ（`LoginRequest`、API 用の3つを含む）、リソース3つ、モデル4つ、`UnescapeUnicodeInJson`、`Exceptions/Handler`、`CreateNewUser`、`FortifyServiceProvider` は 100%。

### 整形（Pint）

- `sail bin pint --test`（テストのあと）: passed、終了コード 0。

---

## PR のあとで追加で確かめたこと

PR #26 を出したあとで、「確かめていないこと」に書いていたものを確かめた。証拠は `uat-shots/acceptance-7/extra/` にある。

| 確かめたこと | 期待する結果 | 実際に確かめた値 | 判定 | 証拠 |
|---|---|---|---|---|
| API の回数制限 | 429。Laravel 標準の JSON（`api.md` の「エラーの返し方」） | `GET /api/v1/contacts` を続けて送ると、1〜60回目は 200、61回目は 429。本文は `{"message": "Too Many Attempts.", ...}`（開発環境なので `exception` なども入る）、`Content-Type: application/json`。ヘッダーは `Retry-After: 56`、`X-RateLimit-Limit: 60`、`X-RateLimit-Remaining: 0` | 満たす | extra/01-API-429-GET.txt |
| API のサーバー内部エラー | 500。Laravel 標準の JSON。`APP_DEBUG=true` では `exception`・`file`・`line`・`trace` も入る | tinker の中だけで、例外を投げるルートを `api` ミドルウェア付きで足し、HTTP カーネルに `GET` を渡した（ファイルと DB は変えていない。あとで `curl` すると 404）。`app.debug` が true: 500、`application/json`、キーは message・exception・file・line・trace。false: 500、本文は `{"message": "Server Error"}` だけ。例外は `storage/logs/laravel.log` に2件記録された（git の対象外） | 満たす | extra/02-API-500-tinker.txt |
| `=` `+` `-` `@` で始まる値に `'` を付ける（D26）を画面から | CSV で先頭に `'` が付く | 入力フォームから、姓「=受入」、名「+式」、メール「+uat7-formula@example.com」、住所「-東京都渋谷区1-1-1」、建物名「@ビル101」、内容「=SUM(1,2)」で送った（id 25）。DB には入力どおりの値が入る。エクスポートした CSV では、氏名 `'=受入 +式`、メール `'+uat7-formula@example.com`、住所 `'-東京都渋谷区1-1-1`、建物 `'@ビル101`、内容 `'=SUM(1,2)`。ほかの行に `'` で始まる値はない | 満たす | extra/03-D26-admin-list.png, extra/03-D26-contacts_20261208_231504.csv |
| CSV を Excel で開いたときの見え方 | 文字化けしない。D26 の値が数式として計算されない | ユーザーが Windows のブラウザでエクスポートし、ダブルクリックで Excel で開いて確かめた。日本語は化けず、id 25 の5つの値は計算されずに文字のまま出た | 満たす | ユーザーの確認 |

### SC-05 で入力が消える条件

最終確認のときに、手元のブラウザで一度、「修正」で戻ると入力が残らなかった。その条件を探した。

Playwright の Google Chrome 157 は `--disable-back-forward-cache` で起動しているので、bfcache（戻るときにページをそのまま残す仕組み）は使われない。この Chrome で、キャッシュの有効・無効（無効は DevTools の「Disable cache」と同じ）と、エラー画面を経由するかどうかを組み合わせた。どれも確認ページまで進んで「修正」で戻り、送信はしていない。

| キャッシュ | エラー画面を経由 | 戻ったページ | 結果 |
|---|---|---|---|
| 有効 | しない | キャッシュから（transferSize 0） | すべて残る |
| 有効 | する（メールを `test` にして1回エラー → メールだけ直す） | キャッシュから。赤字のエラーも残る | すべて残る |
| 無効 | しない | サーバーから読み直し（transferSize 12491） | すべて残る |
| 無効 | する | サーバーから読み直し。赤字はない | 姓・名・電話・住所・建物名・内容が空。性別・種類・タグと、エラー画面で打ち直したメールだけ残る |

- 最後の場合に消えるのは、ページをサーバーから読み直すと、エラー画面でサーバーが `old()` で入れた値は戻らず、Chrome が戻すのは打ち直した欄と選択だけだから。
- ユーザーの普段の Chrome（bfcache あり）で、DevTools の「Disable cache」を入れて同じ操作をすると、入力は残った。
- このため、手元で一度残らなかった原因は特定できていない。分かったのは、bfcache もキャッシュも使われないときに、エラー画面を経由すると消えること。設計書のとおり、残るかはブラウザ次第（D4）として扱う。証拠は extra/05-SC-05-scenarios.txt、extra/05-SC-05-cache-disabled-after-error-page.png。

### 追加の確認で作って消したデータ

| データ | 作った確認 | 消した方法 |
|---|---|---|
| お問い合わせ id 25（タグ「要望」） | D26 を画面から | Excel の確認のあとで、詳細ページの「削除」 |

確認後の件数は users 1 / categories 5 / tags 5 / contacts 20（id 1〜20）/ contact_tag 43 で、確認前と同じ。SC-05 の再現は確認ページから戻るだけで、送信していない。

---

## 引き渡しの状態

| 項目 | 状態 |
|---|---|
| ブランチ | `feature/7-readme-final-check`。書いた時点で `b251ef8` まで push 済みで、PR #26（main へ）を出している |
| main | 最終確認の設計書の修正 `478d7cb` を含めて push 済み。`origin/main` と同じ位置 |
| 作業ツリー | この報告書を書く前の時点で変更なし |
| コンテナ | laravel.test・mysql（healthy）・phpmyadmin が起動中。`http://localhost` は 200 |
| Vite | 開発サーバー（ポート 5173）は作業の前から止まっていた。UAT のあいだだけ起動し、止めた。`public/hot` はないので、画面は `public/build` のビルド済み資産を読む（ビルドは 12/5 21:57 で、`resources/` の最後の変更 12/5 17:34 より新しい） |
| DB | シーダー直後と同じ件数: users 1（`test@example.com`）/ categories 5 / tags 5 / contacts 20 / contact_tag 43。personal_access_tokens 0 |
| 証拠 | `uat-shots/acceptance-7/` にスクリーンショット 48 枚と CSV 2 つ、`api/` に API の応答 25 ファイル、`extra/` に追加の確認の 6 ファイル。`.gitignore` 済みで、リポジトリには入らない |

### 確かめていないこと

- API の 500 は、本物のリクエストでは起こしていない。tinker の中で、アプリの例外処理に通して形を見ただけ。
- SC-05 で、手元のブラウザで一度入力が残らなかった原因（「PR のあとで追加で確かめたこと」）。
- `.env`・`.env.example` は読んでいない（D22）。
- Firefox・Safari などでは確かめていない。画面は Playwright で動かす Google Chrome と、ユーザーの Chrome（SC-05 と、Excel で開いた CSV のエクスポート）で確かめた。
