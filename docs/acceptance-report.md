実施日: 2026-12-07

# 受け入れ報告（FashionablyLate お問い合わせフォーム）

## 概要

| 項目 | 結果 |
|---|---|
| 対象 | ブランチ `chore/handover`（`2e67943`。`main`・`origin/main` と同じ位置） |
| 前提 | `sail artisan migrate:fresh --seed` 直後の DB（users 1 / categories 5 / tags 5 / contacts 20 / contact_tag 36） |
| ① 操作確認表 × 動いているアプリ（UAT） | SC-01〜SC-20 の 20 件すべて「満たす」 |
| ② 機能一覧 × 実物のルート | ズレ 4 件（設計書に書いていないルート・パッケージ）。「作らないもの」はすべて作られていない |
| ③ CRUD 表 × コード | ズレ 5 件（表にない行・省いた読み取り）。表に書いた操作と「何も無い」欄はすべて一致 |
| ズレへの対応 | 9 件のうち 5 件は設計書を実物に合わせて直した（`2e67943`）。API まわりの 4 件は保留 |
| テスト | 128 passed（327 assertions）、カバレッジ 96.0% |
| 整形（Pint） | passed。書き換えたファイルなし |

---

## ① 操作確認表（`docs/design/screens.md`）× 動いているアプリ

- 方法: Playwright でブラウザを操作し、判定は画面の文字と DOM の値で行った。リダイレクトとステータスは `fetch` と `curl` でも確かめた。
- URL は `http://localhost`、管理者は `test@example.com` / `password`。
- 画面の CSS・JS は `public/build` のビルド済み資産を読んでいる（`public/hot` がないため）。ビルドは 12/5 21:57 で、`resources/` の最後の変更（12/5 17:34）より新しい。
- 証拠のスクリーンショットは `uat-shots/handover/` に 41 枚ある（git では追跡しない）。日本語は「□」で写っているので、判定は DOM の文字で行った。

| ID | 期待する結果 | 実際に確かめた値 | 判定 | 証拠 |
|---|---|---|---|---|
| SC-01 | 種類とタグの選択肢が5件ずつ | 種類: 1 商品のお届けについて / 2 商品の交換について / 3 商品トラブル / 4 ショップへのお問い合わせ / 5 その他。タグ: 1 質問 / 2 要望 / 3 不具合報告 / 4 ご意見 / 5 その他 | 満たす | SC-01-form-options.png |
| SC-02 | 建物名・タグ以外の項目の下に赤字のエラー | 8件: 姓を入力してください / 名を入力してください / 性別を選択してください / メールアドレスを入力してください / 電話番号を入力してください / 住所を入力してください / お問い合わせの種類を選択してください / お問い合わせ内容を入力してください。文字色 rgb(220, 38, 38)。建物名・タグにはエラーなし | 満たす | SC-02-empty-errors.png |
| SC-03 | それぞれのエラー。入力した値は残る | メールアドレスはメール形式で入力してください / 電話番号はハイフンなしの10〜11桁で入力してください / お問い合わせ内容は120文字以内で入力してください。入力欄に `test`、`09`・`1234`・`567`、121文字の内容、性別・種類・タグの選択が残る | 満たす | SC-03-format-errors-values-kept.png |
| SC-04 | 性別・種類・タグは文字、電話はつないだ数字 | 女性 / 商品トラブル / 質問, 不具合報告 / 09012345678。hidden の `tag_ids[]` は 1 と 3 | 満たす | SC-04-confirm-page.png |
| SC-05 | 入力ページに戻る | `/`（見出し「Contact」）に戻り、入力値とタグ 1・3 が残る。直前の履歴が SC-03 のエラー画面だったため、そのときの赤字3件も見える（`history.back()`。D4） | 満たす | SC-05-back-to-form.png |
| SC-06 | サンクスページ → 空の入力ページ。contacts が1件、contact_tag が2件増える | `/thanks` に「お問い合わせありがとうございました」。HOME で `/` に戻り、入力欄はすべて空、エラー0件。contacts 20 → 21、contact_tag 36 → 38 | 満たす | SC-06a-thanks.png, SC-06b-home-empty-form.png |
| SC-07 | 空・7文字・確認用と不一致のそれぞれのエラー | 空: お名前を入力してください / メールアドレスを入力してください / パスワードを入力してください。7文字: パスワードは8文字以上で入力してください。不一致: パスワードと一致しません（password 欄の下） | 満たす | SC-07a〜c |
| SC-08 | `/admin` → `/login` | 登録後 `/admin`（users 1 → 2）。logout 後 `/login`（見出し「Login」）、続けて `/admin` を開くとリダイレクト | 満たす | SC-08a, SC-08b |
| SC-09 | 「ログイン情報が登録されていません」。6回目は回数制限のメッセージ | 1〜5回目: ログイン情報が登録されていません（メール欄の下）。6回目: ログインの試行回数が多すぎます。29 秒後にもう一度お試しください。（`/login` のまま） | 満たす | SC-09a, SC-09b |
| SC-10 | `/admin` に移る | 回数制限が解けるまで30秒待ってからログイン。`/admin`、見出し「Admin」、logout ボタンあり | 満たす | SC-10-login-admin.png |
| SC-11 | それぞれ `/login`、`/admin` に移る | ログイン中の `/login` → `/admin`（fetch で最終 URL `/admin`、200）。未ログインの `/admin` → `curl` で `302 → http://localhost/login` | 満たす | SC-11a, SC-11b |
| SC-12 | 7件ずつ出て、Next で次のページへ | 「Showing 1 to 7 of 21 results」で7行。Next で `?page=2`、「Showing 8 to 14 of 21 results」で7行。並びは DB の新しい順と一致 | 満たす | SC-12a, SC-12b |
| SC-13 | 絞り込まれる。ページを移っても条件が残り、リセットで最初の一覧に戻る | キーワード「裕樹」→ 3件（吉本 裕樹・青山 裕樹・井高 裕樹）。男性 →「of 8 results」。商品トラブル →「of 8 results」。2026-12-05 → 3件（吉本 裕樹・山田 稔・野村 康弘）。「example」＋女性 →「of 9 results」、Next で `?keyword=example&gender=2&page=2`「Showing 8 to 9 of 9 results」（加藤 篤司・吉本 直樹）、入力欄に条件が残る。リセット → `/admin`「of 21 results」、入力欄は空 | 満たす | SC-13a〜f |
| SC-14 | 条件なしの一覧が出る | `/admin?gender=9` → `/admin` にリダイレクト、「of 21 results」、エラー表示なし（D14） | 満たす | SC-14-invalid-gender-unfiltered.png |
| SC-15 | 性別・種類・タグが文字で出る → 一覧から消える | 自分が送った id 21 で確認。詳細: 女性 / 商品トラブル / 質問, 不具合報告。削除後 `/admin`「of 20 results」。contacts 20、contact_tag 36 | 満たす | SC-15a, SC-15b |
| SC-16 | 404 | HTTP 404、タイトル「Not Found」、本文「404 NOT FOUND」（Laravel 標準。D18） | 満たす | SC-16-not-found.png |
| SC-17 | 追加フォームの下にエラー | 空: タグ名を入力してください。51文字: タグ名は50文字以内で入力してください。「質問」: そのタグ名は既に使用されています。3つとも追加フォームの中に出て、タグは5件のまま | 満たす | SC-17a〜c |
| SC-18 | 一覧と、入力ページのチェックボックスに出る | 「受入確認」（id 6）がタグ一覧と入力ページのチェックボックスの両方に出る | 満たす | SC-18a, SC-18b |
| SC-19 | 通る・重複のエラー・一覧に反映、の順 | 同じ名前 → エラーなしで `/admin`。「質問」→ `/admin/tags/6/edit` のまま「そのタグ名は既に使用されています」。「受入確認済み」→ タグ一覧とお問い合わせ（id 22）の行のタグ表示に反映 | 満たす | SC-19a〜c |
| SC-20 | 一覧からも、お問い合わせのタグ表示からも消える | タグ一覧が5件に戻る。id 22 の一覧の行と詳細のタグが「要望, 受入確認済み」→「要望」 | 満たす | SC-20a〜d |

### UAT で作って消したデータ

| データ | 作った確認 | 消した方法 |
|---|---|---|
| お問い合わせ id 21 | SC-06 | SC-15 の「削除」 |
| お問い合わせ id 22（SC-20 用に「受入確認」タグを付けて送信） | SC-18 のあと | 確認後に詳細ページの「削除」 |
| タグ id 6 | SC-18 | SC-20 の「削除」 |
| ユーザー `uat-admin@example.com`（id 2） | SC-08 | 確認後に Eloquent で削除 |

確認後の件数は users 1 / categories 5 / tags 5 / contacts 20（id 1〜20）/ contact_tag 36 で、確認前と同じ。シーダーが入れたデータは消しても書き換えてもいない。

### UAT で想定と違ったこと

- Playwright のブラウザに前回のログイン状態が残っていて、最初の `/register` が `/admin` に移った。一度ログアウトしてから SC-07 をやり直した。
- SC-09 で回数制限がかかったため、SC-10 の前に30秒待った。

---

## ② 機能一覧（`docs/design/screens.md` の「ルーティング」と決定事項）× 実物のルート

- 方法: `sail artisan route:list` で全ルート（アプリのもの 12 本、パッケージ込みで 24 本）を出し、コードと `curl` の応答で突き合わせた。

### 一致したもの

| 設計書の記述 | 実際に確かめた値 |
|---|---|
| ルーティング表の自前のルート 11 本 | パス・メソッド・ルート名・コントローラー@アクション・FormRequest・`auth` ミドルウェアがすべて表どおり |
| Fortify が登録するルート 5 本、パスワード確認用の 3 本（使わない） | すべて記載どおり登録されている |
| CSV エクスポートは対象外。ボタンは押すと 404（D6） | `GET /contacts/export` → 404。Blade が指すパスでルートがないのはこれだけ |
| 公開 API は対象外（D6） | `GET /api/v1/contacts` → 404 |
| Fortify は登録だけ使う | `features` は `Features::registration()` だけ。`/forgot-password`・`/reset-password/x`・`/email/verify`・`/user/profile-information`・`/user/password`・`/two-factor-challenge`・`/user/two-factor-authentication` はすべて 404 |
| 「修正」のサーバー側の処理は作らない（D4） | 該当するルートなし |
| `lang/ja/pagination.php` と `lang/ja.json` は作らない。`fallback_locale` は `en`（D16） | `lang/ja` には `auth.php`・`validation.php` だけ。`fallback_locale` は `'en'` |
| エラーページは作らない（D18） | `resources/views/errors/` なし。404 は Laravel 標準（SC-16） |
| 使わない Fortify の Action などを削除（D10） | `app/Actions/Fortify` は `CreateNewUser.php` だけ。2段階認証のマイグレーション、ログイン用・2段階認証用の回数制限、`tests/*/ExampleTest.php`、提供リポジトリのクローンはどれもない |
| サービスクラス・`laravel-lang/*` は使わない | `app/Services` なし。`composer.json`・`composer.lock` に `laravel-lang` は 0 件 |

### ズレ

| # | 設計書 | 実際に確かめた値 |
|---|---|---|
| 1 | ルーティングに API の記載なし。公開 API は対象外（D6） | `routes/api.php` に Laravel 初期状態の `GET /api/user`（`auth:sanctum`）がある。未ログインで 302 → `/login`、JSON を求めると 401 `{"message":"Unauthenticated."}` |
| 2 | Fortify の使わないルートは書いてあるが、Sanctum のルートは記載なし | `GET /sanctum/csrf-cookie` → 204 |
| 3 | 公開 API は対象外（D6） | Sanctum のパッケージ（`composer.json` の require）、User の `HasApiTokens`、`personal_access_tokens` テーブルがある |
| 4 | ルーティングに記載なし | 開発用の依存 `spatie/laravel-ignition` が `POST /_ignition/execute-solution`・`GET /_ignition/health-check`・`POST /_ignition/update-config` を登録している |

---

## ③ CRUD 表（`docs/design/database.md`）× コード

- 方法: 各機能のコントローラー・FormRequest・モデル・マイグレーション・シーダーを読み、UAT の件数の変化と tinker の値で裏を取った。

### 一致したもの

| 設計書の記述 | 実際に確かめた値 |
|---|---|
| 表に書いた C・R・U・D | すべてコードの操作と一致（入力・確認・送信、登録・ログイン、一覧・詳細・削除、タグの追加・編集画面・更新・削除、シーディング） |
| お問い合わせ削除・タグ削除で contact_tag は CASCADE | `contact_tag` の `contact_id`・`tag_id` はどちらも `cascadeOnDelete()`。UAT で contact_tag 38 → 36 |
| categories は画面から追加・変更・削除できない | categories を変えるルートはない |
| users と contacts には更新（U）の画面がない | contacts を更新するルートはない。Fortify のプロフィール更新・パスワード更新は 404 |
| 入力・確認・送信の users 欄は空 | お問い合わせ側のビューとレイアウトはログイン状態を読まない（`@auth` などなし） |

### ズレ

| # | 設計書 | 実際に確かめた値 |
|---|---|---|
| 5 | CRUD 表に `/api/user` の行も `personal_access_tokens` の列もない | `/api/user` はトークン付きなら users・personal_access_tokens を読む（コードから読んだ動き。トークンは 0 件で、発行する画面もコードもないため実測はしていない） |
| 6 | 管理系7行（一覧・詳細・お問い合わせ削除・タグの追加・編集画面・更新・削除）の users 欄が空 | `auth` ミドルウェアがリクエストごとに users を1回読む（R） |
| 7 | 「ログアウト」の行がない | `POST /logout` は users を読むだけ。UAT で何度かログアウトしたあとも、test ユーザーの `remember_token` は空、`updated_at` は作成時と同じ 2026-12-07 15:07:38 |
| 8 | お問い合わせ削除・タグ削除は「D」だけ | ルートモデルバインディングが、消す前に対象を1回読む（R）。タグの編集画面・更新も同じ |
| 9 | 送信の contact_tag は「C」だけ | `sync()` が今の紐付けを読んでから INSERT する（R も起きる） |

---

## ズレへの対応（どちらに合わせたか）

| # | ズレ | 合わせた先 | 対応 |
|---|---|---|---|
| 1 | `GET /api/user` が設計書にない | 保留（実物も設計書も変えない） | 公開 API をあとで作るときにまとめて決める（D6） |
| 2 | `/sanctum/csrf-cookie` が設計書にない | 保留 | 同上 |
| 3 | 対象外の API 用に Sanctum のパッケージが入っている | 保留 | 同上 |
| 4 | `_ignition/*` が設計書にない | 設計書を実物に合わせた | `screens.md` に「開発用の依存が登録する・使わない」と追記 |
| 5 | CRUD 表に `/api/user` と `personal_access_tokens` がない | 保留 | 1 と同じ |
| 6 | 管理系の users 欄が空 | 設計書を実物に合わせた | `database.md` の CRUD 表の下に「表に書かない読み取り」の注記を追加 |
| 7 | ログアウトの行がない | 設計書を実物に合わせた | `database.md` の CRUD 表にログアウト（users R）の行と、書き込みが起きない理由の注記を追加 |
| 8 | ルートモデルバインディングの R | 設計書を実物に合わせた | 6 の注記に含めた |
| 9 | `sync()` の R | 設計書を実物に合わせた | 6 の注記に含めた |

- 設計書の修正は `2e67943 docs: CRUD 表にログアウトと省いた読み取りの注記を足し、ignition のルートを追記` で main にコミットし、push 済み。
- アプリのコードは変えていない。UAT で見つかったズレはなかった。

---

## テストと整形

### テスト（`sail artisan test --coverage`）

- 結果: **128 passed（327 assertions）**、16.03 秒。失敗・スキップなし。
- カバレッジ: **Total 96.0%**（testing.md の目標は「70% 超」）。
- テストは DB `testing` を使う（`phpunit.xml`）。テストのあとも開発用 DB の件数は変わっていない。
- 100% でないファイル:

| ファイル | カバレッジ | 通らない所 | 理由 |
|---|---|---|---|
| `Http/Requests/RegisterRequest` | 94.1% | 11行目 `authorize()` | `CreateNewUser` は `rules()` と `messages()` だけを使うため（D3） |
| `Providers/RouteServiceProvider` | 90.0% | 28行目 API 用の回数制限 | API 経由のリクエストがないため |
| `Console/Kernel` | 66.7% | 16行目 `schedule()` | 定期実行を使っていない（Laravel 標準のまま） |
| `Http/Middleware/TrustHosts` | 0% | 全体 | `Http/Kernel.php` で登録がコメントアウトされている（Laravel 標準のまま） |
| `Providers/BroadcastServiceProvider` | 0% | 全体 | `config/app.php` で登録がコメントアウトされている（Laravel 標準のまま） |

- コントローラー3つ、FormRequest のほか5つ、モデル4つ、`CreateNewUser`、`FortifyServiceProvider` は 100%。

### 整形（Pint）

- `sail bin pint --test`（設計書のコミット前）: passed。
- `sail bin pint`: passed、終了コード 0。書き換えたファイルはなく、`git status` は空のまま。

---

## 引き渡しの状態

| 項目 | 状態 |
|---|---|
| ブランチ | `chore/handover`（`2e67943`）。`main`・`origin/main` と同じ位置。`chore/handover` はリモートに push していない |
| 作業ツリー | この報告書を書く前の時点で変更なし |
| コンテナ | laravel.test・mysql（healthy）・phpmyadmin が起動中。`http://localhost` は 200 |
| Vite | 開発サーバー（ポート 5173）は今回の作業の前から動いていて、200 を返す。止めていない。`public/hot` がないので、画面は `public/build` のビルド済み資産を読む |
| DB | シーダー直後と同じ件数: users 1（`test@example.com`）/ categories 5 / tags 5 / contacts 20 / contact_tag 36 |
| スクリーンショット | `uat-shots/handover/` に 41 枚。`.gitignore` 済みで、リポジトリには入らない |

### 確かめていないこと

- `/api/user` にトークンを付けたときの動き（トークンが 0 件で、発行する手段がないため）。
- `.env`・`.env.example` は読んでいない（D22）。セッションとキャッシュ用のテーブルはマイグレーションにないので、CRUD 表の確認には影響しない。
- ブラウザは Playwright の Chromium だけで確かめた。
