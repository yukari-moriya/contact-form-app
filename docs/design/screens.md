# 画面とルーティング

[目次に戻る](README.md)

- 画面の見た目は提供 Blade のとおり（フロントエンドの実装はしない）。ヘッダーのロゴは「FashionablyLate」。
- 画面 ID は仕様の画面設計のもの。仕様では PG05 が「管理画面」と「ログイン画面」に重複し、PG04 が欠番になっているが、番号はそのまま使う。

## ルーティング

`{contact}`、`{tag}` はルートモデルバインディングで解決し、存在しない ID は 404 にする。Blade はパスを直接書いている（`route()` を使うのは `login` と `register` だけ）ので、ルート名はコントローラーのリダイレクトとテストで使う。

公開 API（`/api/v1/contacts`）のルートは [api.md](api.md) の「ルーティング」に書く。

### お問い合わせフォーム（認証なし）

| メソッド | パス | コントローラー@アクション | ルート名 | FormRequest | 結果 |
|---|---|---|---|---|---|
| GET | `/` | `ContactController@index` | `contact.index` | — | ビュー `contact.index`（PG01） |
| POST | `/contacts/confirm` | `ContactController@confirm` | `contact.confirm` | `StoreContactRequest` | ビュー `contact.confirm`（PG02） |
| POST | `/contacts` | `ContactController@store` | `contact.store` | `StoreContactRequest` | `/thanks` へリダイレクト |
| GET | `/thanks` | `ContactController@thanks` | `contact.thanks` | — | ビュー `contact.thanks`（PG03）。送信完了メッセージと HOME ボタンを表示するだけ |

### 管理画面（`auth` ミドルウェア）

| メソッド | パス | コントローラー@アクション | ルート名 | FormRequest | 結果 |
|---|---|---|---|---|---|
| GET | `/admin` | `AdminController@index` | `admin.index` | `IndexContactRequest` | ビュー `admin.index`（PG05） |
| GET | `/admin/contacts/{contact}` | `AdminController@show` | `admin.contacts.show` | — | ビュー `admin.show`（PG05-2） |
| DELETE | `/admin/contacts/{contact}` | `AdminController@destroy` | `admin.contacts.destroy` | — | `/admin` へリダイレクト |
| GET | `/contacts/export` | `ContactController@export` | `contact.export` | `ExportContactRequest` | CSV ファイルをダウンロード |
| POST | `/admin/tags` | `TagController@store` | `admin.tags.store` | `StoreTagRequest` | `/admin` へリダイレクト |
| GET | `/admin/tags/{tag}/edit` | `TagController@edit` | `admin.tags.edit` | — | ビュー `admin.tags.edit`（PG05-3） |
| PUT | `/admin/tags/{tag}` | `TagController@update` | `admin.tags.update` | `UpdateTagRequest` | `/admin` へリダイレクト |
| DELETE | `/admin/tags/{tag}` | `TagController@destroy` | `admin.tags.destroy` | — | `/admin` へリダイレクト |

### 認証（Fortify が登録するルート）

| メソッド | パス | ルート名 | 内容 |
|---|---|---|---|
| GET | `/login` | `login` | ビュー `auth.login`（PG05 ログイン画面） |
| POST | `/login` | `login.store` | ログイン（成功時 `/admin`） |
| GET | `/register` | `register` | ビュー `auth.register`（PG06 管理者登録画面） |
| POST | `/register` | `register.store` | 登録（成功時 `/admin`） |
| POST | `/logout` | `logout` | ログアウト（`/login` へ、D13） |

- 上の表のほかに、`GET /user/confirm-password`（`password.confirm`）、`POST /user/confirm-password`（`password.confirm.store`）、`GET /user/confirmed-password-status`（`password.confirmation`）も登録される。`features` の設定に関係なく Fortify が必ず登録するパスワード確認用のルートで、このアプリでは使わない。そのままにしておく。
- 開発用の依存 `spatie/laravel-ignition`（`require-dev`）も、エラー画面から使うルート `POST /_ignition/execute-solution`、`GET /_ignition/health-check`、`POST /_ignition/update-config` を登録する。このアプリでは使わない。そのままにしておく。
- Sanctum のパッケージも `GET /sanctum/csrf-cookie`（`sanctum.csrf-cookie`）を登録する。このアプリでは使わない。そのままにしておく（D27）。

---

## 画面遷移図

```mermaid
flowchart LR
    subgraph public["一般ユーザー"]
        PG01["PG01 入力<br>GET /"]
        PG02["PG02 確認<br>POST /contacts/confirm"]
        PG03["PG03 サンクス<br>GET /thanks"]
    end
    subgraph admin["管理者"]
        LOGIN["PG05 ログイン<br>GET /login"]
        REG["PG06 管理者登録<br>GET /register"]
        ADMIN["PG05 管理画面<br>GET /admin"]
        SHOW["PG05-2 詳細<br>GET /admin/contacts/{contact}"]
        EDIT["PG05-3 タグ編集<br>GET /admin/tags/{tag}/edit"]
    end

    PG01 -->|"確認画面（検証OK）"| PG02
    PG01 -->|"検証NG"| PG01
    PG02 -->|"送信 POST /contacts"| PG03
    PG02 -->|"修正 history.back()"| PG01
    PG02 -->|"送信時の検証NG"| PG01
    PG03 -->|"HOME"| PG01

    LOGIN -->|"register"| REG
    REG -->|"login"| LOGIN
    LOGIN -->|"ログイン成功"| ADMIN
    LOGIN -->|"失敗"| LOGIN
    REG -->|"登録成功"| ADMIN
    REG -->|"検証NG"| REG
    ADMIN -->|"詳細"| SHOW
    SHOW -->|"一覧に戻る / 削除"| ADMIN
    ADMIN -->|"編集"| EDIT
    EDIT -->|"戻る / 更新成功"| ADMIN
    EDIT -->|"更新NG"| EDIT
    ADMIN -->|"検索・リセット・ページ送り<br>タグ追加・削除<br>エクスポート（CSV をダウンロード）"| ADMIN
    ADMIN -->|"logout（どの管理画面からも）"| LOGIN
    GUEST["未ログインで管理系 URL"] -.->|"リダイレクト"| LOGIN
```

- 検証NG のときは、元の画面に戻って各項目の下に赤字でエラーが出る。入力値は `old()` で復元される。
  - 例外: 管理画面のタグ追加フォームは、提供 Blade に `old()` がないので入力値が残らない。タグ編集ページは残る。
- 「送信時の検証NG」で入力ページに戻るのは、検証エラー時に Laravel が「直前に GET で表示したページ」に戻すため。確認ページは POST で表示しているので、戻り先は入力ページになる。
- ログイン失敗時は、メール欄の下に「ログイン情報が登録されていません」と出る。
- 遷移図にないエラー時の動作は [validation.md](validation.md) の「エラー時の動作」。

---

## 操作確認表

ブラウザで動作を確かめるときの手順。前提: `sail artisan migrate:fresh --seed` を実行済み。管理者は `test@example.com` / `password`。

| ID | 操作 | 期待する結果 |
|---|---|---|
| **お問い合わせフォーム** | | |
| SC-01 | `/` を開く | 種類とタグの選択肢が5件ずつ出る |
| SC-02 | 何も入れずに「確認画面」 | 建物名・タグ以外の項目の下に赤字のエラー |
| SC-03 | メール `test`、内容121文字、電話 09 / 1234 / 567 で「確認画面」 | それぞれのエラー。入力した値は残る |
| SC-04 | 正しく入力し、タグを2つ選んで「確認画面」 | 性別・種類・タグは文字、電話はつないだ数字で出る |
| SC-05 | 確認ページで「修正」 | 入力した値が残った状態で入力ページに戻る（`history.back()` で戻すので、残るかはブラウザ次第。D4） |
| SC-06 | 確認ページで「送信」→「HOME」 | サンクスページ → 空の入力ページ。contacts が1件、contact_tag が2件増える |
| **認証** | | |
| SC-07 | `/register` で、空・パスワード7文字・確認用と不一致を試す | それぞれのエラー |
| SC-08 | 正しく登録 →「logout」 | `/admin` → `/login` |
| SC-09 | 間違ったパスワードで6回ログイン | 「ログイン情報が登録されていません」。6回目は回数制限のメッセージ |
| SC-10 | `test@example.com` / `password` でログイン | `/admin` に移る |
| SC-11 | 未ログインで `/admin`、ログイン中に `/login` を開く | それぞれ `/login`、`/admin` に移る |
| **管理画面** | | |
| SC-12 | `/admin` を開く | 7件ずつ出て、Next で次のページへ移れる |
| SC-13 | キーワード・性別・種類・日付で検索 → 次のページ →「リセット」 | 絞り込まれる。ページを移っても条件が残り、リセットで最初の一覧に戻る |
| SC-14 | `/admin?gender=9` を開く | 条件なしの一覧が出る |
| SC-15 | 「詳細」→「削除」 | 性別・種類・タグが文字で出る → 一覧から消える |
| SC-16 | `/admin/contacts/9999` を開く | 404 |
| **タグ管理** | | |
| SC-17 | 空・51文字・既存の名前で「追加」 | 追加フォームの下にエラー |
| SC-18 | 新しい名前で「追加」 | 一覧と、入力ページのチェックボックスに出る |
| SC-19 | 「編集」で、今の名前のまま・他のタグの名前・新しい名前で「更新」 | 通る・重複のエラー・一覧に反映、の順 |
| SC-20 | 「削除」 | 一覧からも、お問い合わせのタグ表示からも消える |
| **エクスポート** | | |
| SC-21 | 条件なしで「エクスポート」 | `contacts_YYYYMMDD_His.csv` がダウンロードされる。BOM 付きで、1行目は見出し（ID / 氏名 / 性別 / メール / 電話 / 住所 / 建物 / カテゴリ / 内容 / 作成日時）。2行目から全件が一覧と同じ新しい順に並び、性別・カテゴリは文字 |
| SC-22 | 2ページ以上になる条件で検索 → 次のページ →「エクスポート」 | 条件に当たる全件（一覧の「of N results」の N 件）が出る |
| **管理画面（氏名の検索）** | | |
| SC-23 | 一覧に出ている氏名を「姓 名」のままキーワードに入れて検索 | その人のお問い合わせが出る |

---

## 画面ごとの処理

### PG01 お問い合わせフォーム入力ページ（`GET /`）

`ContactController@index` は `Category::all()` と `Tag::all()` を `$categories`、`$tags` としてビューに渡す。

| 入力欄（name 属性） | 項目 | 必須 | 備考 |
|---|---|---|---|
| `first_name` | お名前（姓） | ○ | 例: 山田（D7） |
| `last_name` | お名前（名） | ○ | 例: 太郎 |
| `gender` | 性別（ラジオ） | ○ | 1:男性、2:女性、3:その他 |
| `email` | メールアドレス | ○ | |
| `tel1` / `tel2` / `tel3` → `tel` | 電話番号 | ○ | 3つの枠は見た目だけ。`phone-field-handler.js` が送信直前にハイフンなしで連結し、hidden の `tel` に入れる。検証は `tel` だけに行う（D19）。エラー時は Blade が `old('tel1')`〜`old('tel3')` で枠に値を戻す |
| `address` | 住所 | ○ | |
| `building` | 建物名 | | |
| `category_id` | お問い合わせの種類（セレクト） | ○ | 選択肢は `categories.content` |
| `tag_ids[]` | タグ（チェックボックス） | | 複数選択可。選択肢は `tags.name` |
| `detail` | お問い合わせ内容 | ○ | 120文字以内 |

### PG02 お問い合わせフォーム確認ページ（`POST /contacts/confirm`）

- `ContactController@confirm` は `StoreContactRequest` で検証し、次をビュー `contact.confirm` に渡す。
  - `$validated`: 検証済みの入力値
  - `$category`: `Category::find($validated['category_id'])`
  - `$tags`: `Tag::find($validated['tag_ids'] ?? [])`（コレクション）
- 性別・カテゴリ・タグは文字列で表示する（Blade が変換済み）。電話番号は連結した数字（例: 09012345678）で表示される。
- 「送信」は hidden の値を `POST /contacts` に送る。「修正」は `history.back()`（ブラウザの「戻る」）で、サーバー側の処理は作らない（D4）。入力が残るかはブラウザ次第。
- POST の結果をそのまま表示するので、再読み込みするとブラウザが再送信の確認を出す。

### 送信（`POST /contacts`）

- hidden の値は書き換えられるので、`StoreContactRequest` でもう一度検証する。
- `Contact::createWithTags($attributes, $tagIds)` に渡すのは、`tag_ids` 以外の検証済みの値と、`tag_ids`（未選択なら空配列）。

```mermaid
sequenceDiagram
    actor U as 一般ユーザー
    participant B as ブラウザ
    participant R as StoreContactRequest
    participant C as ContactController
    participant M as Contact モデル
    participant DB

    U->>B: 入力して「確認画面」
    B->>R: POST /contacts/confirm
    alt 検証NG
        R-->>B: / へリダイレクト（エラーと入力値をセッションに）
    else 検証OK
        R->>C: confirm()
        C->>DB: Category::find / Tag::find
        C-->>B: contact.confirm（入力値を hidden に入れて表示）
    end
    U->>B: 「送信」
    B->>R: POST /contacts（もう一度検証）
    alt 検証NG
        R-->>B: / へリダイレクト（エラーと入力値をセッションに）
    else 検証OK
        R->>C: store()
        C->>M: createWithTags(attributes, tagIds)
        M->>DB: トランザクション開始 → contacts に INSERT → contact_tag に sync → コミット
        C-->>B: /thanks へリダイレクト
    end
```

### PG05 管理画面（`GET /admin`）

`AdminController@index` は `IndexContactRequest` で検索条件を検証し、次をビュー `admin.index` に渡す。

- `$contacts`: `Contact::with(['category', 'tags'])->search($request->validated())->latest()->latest('id')->paginate(7)`
- `$categories`: `Category::all()`（検索のセレクト用）
- `$tags`: `Tag::all()`（タグ管理用）

並び順は新しい順（`created_at` の降順、同時刻なら `id` の降順、D17）。1ページ7件。ページを移動しても検索条件は残る（Blade が `appends(request()->query())` 済み）。

検索条件（`Contact::scopeSearch()`。指定された条件はすべて AND で組み合わせる）:

| パラメーター | 条件 |
|---|---|
| `keyword` | 空白（半角・全角）で区切った語ごとに、`first_name`、`last_name`、`email` のどれかに部分一致（語どうしは AND。D8）。`%`、`_`、`\` はエスケープしない（`%`・`_` はワイルドカードとして働く。D8） |
| `gender` | 1〜3 なら一致するもの。0 または未指定なら絞り込まない |
| `category_id` | 一致するもの |
| `date` | `created_at` の日付が一致するもの（`whereDate()`）。指定できる形式は `YYYY-MM-DD` だけで、ほかの形式は条件なしの一覧に戻る（D14） |

「山田 太郎」のように空白で区切れば、姓と名にまたがって探せる。空白なしの「山田太郎」は対象外（`CONCAT` などの生 SQL が必要になるため）。

#### エクスポート（`GET /contacts/export`）

「エクスポート」ボタンは、今の検索条件（`request()->query()`）を付けて `/contacts/export` を開く。

- `ContactController@export` は `ExportContactRequest` で検索条件を検証し（D24）、`response()->streamDownload()` の中で `Contact::writeCsv($request->validated(), 出力先)` を呼ぶ。
- ファイル名は `contacts_YYYYMMDD_His.csv`（ダウンロードした日時）、`Content-Type` は `text/csv; charset=UTF-8`。
- 条件の扱いと並び順は一覧と同じ（`scopeSearch()`、新しい順）。ページ分けはせず、条件に当たるものをすべて出す（ボタンが一緒に送る `page` は使わない）。条件がなければ全件。
- 検索条件が不正なときは、条件なしの `/admin` に戻す（D14、D24）。

CSV の形（D25、D26）:

| 項目 | 内容 |
|---|---|
| 文字コード | UTF-8（BOM 付き） |
| 改行 | CRLF |
| 1行目 | 見出し: ID / 氏名 / 性別 / メール / 電話 / 住所 / 建物 / カテゴリ / 内容 / 作成日時 |
| 2行目から | 1件1行。氏名は「姓 名」、性別は「男性・女性・その他」、カテゴリは `categories.content`、建物がなければ空欄、作成日時は `Y-m-d H:i:s` |
| 数式対策 | `=` `+` `-` `@` で始まる値は、先頭に `'` を付ける |

- タグは列に入れない（仕様の列順にないため）。

### PG05-2 お問い合わせ詳細ページ（`GET /admin/contacts/{contact}`）

- `AdminController@show` は `$contact->load(['category', 'tags'])` をビュー `admin.show` に渡す。
- 「削除」: `AdminController@destroy` が `$contact->delete()` し、`/admin` へリダイレクトする。`contact_tag` の関連レコードは外部キーの CASCADE で消える。

### タグ管理（PG05 管理画面のタグ管理欄）と PG05-3 タグ編集ページ

| 操作 | 処理 | 成功時 | 失敗時 |
|---|---|---|---|
| 追加（`POST /admin/tags`） | `TagController@store`: `Tag::create($request->validated())` | `/admin` へ | 管理画面の追加フォームの下に赤字でエラー |
| 編集画面（`GET /admin/tags/{tag}/edit`） | `TagController@edit`: `$tag` をビュー `admin.tags.edit` に渡す（今のタグ名が入った状態で表示） | — | — |
| 更新（`PUT /admin/tags/{tag}`） | `TagController@update`: `$tag->update($request->validated())` | `/admin` へ | 編集ページの入力欄の下に赤字でエラー |
| 削除（`DELETE /admin/tags/{tag}`） | `TagController@destroy`: `$tag->delete()`。`contact_tag` は CASCADE で消える | `/admin` へ | — |

---

## 認証（Fortify）

### 設定

| 項目 | 設定 |
|---|---|
| 有効な機能 | `config/fortify.php` の `features` は `Features::registration()` だけ。パスワード再設定、メール確認、プロフィール更新、パスワード更新、2段階認証は使わない |
| ビュー | `FortifyServiceProvider::boot()` で `Fortify::loginView()` に `auth.login`、`Fortify::registerView()` に `auth.register` を指定 |
| ログイン後・登録後の遷移先 | `config/fortify.php` の `home` を `/admin` にする |
| ログイン中に `/login`・`/register` を開いたときの遷移先 | `RouteServiceProvider::HOME` を `/admin` にする（`RedirectIfAuthenticated` が参照） |
| ログアウト後の遷移先 | `config/fortify.php` に `'redirects' => ['logout' => '/login']` を追加（D13） |
| ログイン回数制限 | 1分に5回。Fortify 自身の回数制限（`LoginRateLimiter`。同じメールと IP の組み合わせで、失敗が5回に達したら6回目から拒否）を使う。`fortify:install` が生成する `RateLimiter::for('login', ...)` は作らず、`config/fortify.php` の `limiters` の `login` を `null` にする。残すと、ルートに付く `throttle:login` が先に働き、6回目がメール欄のメッセージではなく Laravel 標準の英語の 429 ページになる |

### 管理者登録

機能要件どおり Fortify の `CreateNewUser` を使う。検証ルールとメッセージは `RegisterRequest`（FormRequest）に書き、`CreateNewUser::create()` はそれを使って検証する（D3）。

```php
$request = new RegisterRequest();
Validator::make($input, $request->rules(), $request->messages())->validate();
```

```mermaid
sequenceDiagram
    actor A as 管理者
    participant B as ブラウザ
    participant F as Fortify RegisteredUserController
    participant N as CreateNewUser
    participant R as RegisterRequest
    participant DB

    A->>B: 入力して「登録」
    B->>F: POST /register
    F->>N: create(入力値)
    N->>R: rules() と messages() を取得
    N->>N: Validator で検証
    alt 検証NG
        N-->>B: /register へ戻る（各欄の下にエラー）
    else 検証OK
        N->>DB: users に INSERT（パスワードは Hash::make）
        N-->>F: 作成した User
        F->>F: ログイン状態にする
        F-->>B: /admin へリダイレクト
    end
```

### ログイン

Fortify の `Laravel\Fortify\Http\Requests\LoginRequest` を継承した `App\Http\Requests\LoginRequest` を作り、`FortifyServiceProvider::register()` で差し替える（D5）。

```php
$this->app->bind(FortifyLoginRequest::class, LoginRequest::class);
```

- 差し替える理由: Fortify 標準の検証にはメール形式のチェックがなく、仕様の「email 必須 / email」を満たせないため。差し替えても Fortify の仕組みの中で動く。
- 流れ: Fortify の `AuthenticatedSessionController` が差し替えた `LoginRequest` で検証 → 回数制限の確認 → 認証 → `/admin` へリダイレクト。
- 認証失敗と回数制限のメッセージは `lang/ja/auth.php` に書く（[validation.md](validation.md) の「LoginRequest」）。
