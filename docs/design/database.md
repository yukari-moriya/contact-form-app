# DB 設計

[目次に戻る](README.md)

## ER 図

```mermaid
erDiagram
    users {
        bigint id PK
        varchar(255) name
        varchar(255) email UK
        timestamp email_verified_at
        varchar(255) password
        varchar(100) remember_token
        timestamp created_at
        timestamp updated_at
    }
    categories {
        bigint id PK
        varchar(255) content
        timestamp created_at
        timestamp updated_at
    }
    contacts {
        bigint id PK
        bigint category_id FK
        varchar(255) first_name
        varchar(255) last_name
        tinyint gender
        varchar(255) email
        varchar(11) tel
        varchar(255) address
        varchar(255) building
        varchar(120) detail
        timestamp created_at
        timestamp updated_at
    }
    tags {
        bigint id PK
        varchar(50) name UK
        timestamp created_at
        timestamp updated_at
    }
    contact_tag {
        bigint id PK
        bigint contact_id FK
        bigint tag_id FK
        timestamp created_at
        timestamp updated_at
    }

    categories ||--o{ contacts : "1対多"
    contacts ||--o{ contact_tag : "1対多"
    tags ||--o{ contact_tag : "1対多"
```

- `contacts` と `tags` は `contact_tag` を介した多対多。
- `users` は他のテーブルと関連を持たない（管理者アカウント）。
- ID と外部キーはすべて `bigint unsigned`。

## テーブル定義

提出時に、アプリのテーブルがこの定義と一致しているか確認する。

**users**（Laravel 標準のマイグレーションのまま）

| カラム | 型 | PK | NOT NULL | FK | 補足 |
|---|---|---|---|---|---|
| id | bigint unsigned | ○ | ○ | | `$table->id()` |
| name | varchar(255) | | ○ | | |
| email | varchar(255) | | ○ | | UNIQUE |
| email_verified_at | timestamp | | | | NULL 許可 |
| password | varchar(255) | | ○ | | |
| remember_token | varchar(100) | | | | `$table->rememberToken()` |
| created_at / updated_at | timestamp | | | | `$table->timestamps()` |

**categories**

| カラム | 型 | PK | NOT NULL | FK | 補足 |
|---|---|---|---|---|---|
| id | bigint unsigned | ○ | ○ | | `$table->id()` |
| content | varchar(255) | | ○ | | |
| created_at / updated_at | timestamp | | | | `$table->timestamps()` |

**contacts**

| カラム | 型 | PK | NOT NULL | FK | 補足 |
|---|---|---|---|---|---|
| id | bigint unsigned | ○ | ○ | | `$table->id()` |
| category_id | bigint unsigned | | ○ | categories.id | ON DELETE CASCADE（`foreignId()->constrained()->cascadeOnDelete()`） |
| first_name | varchar(255) | | ○ | | 姓（D7） |
| last_name | varchar(255) | | ○ | | 名 |
| gender | tinyint | | ○ | | 1:男性、2:女性、3:その他（`tinyInteger()`） |
| email | varchar(255) | | ○ | | |
| tel | varchar(11) | | ○ | | 10〜11桁、ハイフンなし（`string('tel', 11)`） |
| address | varchar(255) | | ○ | | |
| building | varchar(255) | | | | NULL 許可 |
| detail | varchar(120) | | ○ | | `string('detail', 120)` |
| created_at / updated_at | timestamp | | | | `$table->timestamps()` |

**tags**

| カラム | 型 | PK | NOT NULL | FK | 補足 |
|---|---|---|---|---|---|
| id | bigint unsigned | ○ | ○ | | `$table->id()` |
| name | varchar(50) | | ○ | | UNIQUE |
| created_at / updated_at | timestamp | | | | `$table->timestamps()` |

**contact_tag**

| カラム | 型 | PK | NOT NULL | FK | 補足 |
|---|---|---|---|---|---|
| id | bigint unsigned | ○ | ○ | | `$table->id()` |
| contact_id | bigint unsigned | | ○ | contacts.id | ON DELETE CASCADE |
| tag_id | bigint unsigned | | ○ | tags.id | ON DELETE CASCADE |
| created_at / updated_at | timestamp | | | | `$table->timestamps()` |
| （複合制約） | | | | | UNIQUE(contact_id, tag_id) |

- Laravel 標準のテーブル（`password_reset_tokens`、`failed_jobs`、`personal_access_tokens`）はそのまま残す。`personal_access_tokens` は Sanctum のトークン用で、このアプリでは使わない（API は認証なし。D27）。
- マイグレーションは `sail artisan make:migration` で作り、`categories` → `contacts` → `tags` → `contact_tag` の順に実行されるようにする（外部キーの参照先を先に作る）。

## CRUD 表

| 機能 | users | categories | contacts | tags | contact_tag |
|---|---|---|---|---|---|
| 入力ページ表示 | | R | | R | |
| 確認ページ表示 | | R | | R | |
| 送信 | | R（存在チェック） | C | R（存在チェック） | C |
| 管理者登録 | C・R（重複チェック） | | | | |
| ログイン | R | | | | |
| ログアウト | R | | | | |
| 管理画面（一覧・検索） | | R | R | R | R |
| お問い合わせ詳細 | | R | R | R | R |
| お問い合わせ削除 | | | D | | D（CASCADE） |
| エクスポート | | R | R | | |
| タグ追加 | | | | C・R（重複チェック） | |
| タグ編集画面 | | | | R | |
| タグ更新 | | | | U・R（重複チェック） | |
| タグ削除 | | | | D | D（CASCADE） |
| API 一覧（AP01） | | R | R | R | R |
| API 詳細（AP02） | | R | R | R | R |
| API 作成（AP03） | | R（存在チェック） | C | R（存在チェック） | C |
| API 更新（AP04） | | R（存在チェック） | U | R（存在チェック） | C・D |
| API 削除（AP05） | | | D | | D（CASCADE） |
| シーディング | C | C | C | C | C |

- categories は画面から追加・変更・削除できない。シーダーで入れる固定データ。
- users には更新（U）の画面がない。contacts の更新は API（AP04）だけで、画面からはできない。
- API 更新の contact_tag の C・D は、`sync()` が新しく選ばれたタグを足し（C）、外れたタグを消す（D）もの。
- 表に書くのは、各機能の目的にあたる操作だけ。次の読み取り（R）は書かない。
  - `auth` ミドルウェアがログイン中のユーザーを users から読む R。管理画面、お問い合わせ詳細・削除、エクスポート、タグの追加・編集画面・更新・削除で、リクエストごとに起きる。
  - ルートモデルバインディングが対象を取り出す R。お問い合わせ詳細・削除と API の詳細・更新・削除の contacts、タグ編集画面・更新・削除の tags。
  - 送信と API の作成・更新で `sync()` が今の紐付けを確かめる contact_tag の R。
- ログアウトは users を読むだけで、書き込まない。ログイン画面に「ログイン状態を保存」がなく、シーダーと管理者登録で作るユーザーは `remember_token` が空のため、トークンの付け替え（U）が起きない。

## モデル

| モデル | `$fillable` | リレーション・メソッド |
|---|---|---|
| `Category` | `content` | `contacts()`: `hasMany(Contact::class)` |
| `Contact` | `category_id`, `first_name`, `last_name`, `gender`, `email`, `tel`, `address`, `building`, `detail` | `category()`: `belongsTo(Category::class)`<br>`tags()`: `belongsToMany(Tag::class)->withTimestamps()`<br>`scopeSearch(Builder $query, array $filters)`: [screens.md](screens.md) の「PG05 管理画面」の検索条件<br>`createWithTags(array $attributes, array $tagIds): Contact`（static）: `DB::transaction()` の中で `Contact` を作り、`tags()->sync($tagIds)` で `contact_tag` に記録する<br>`updateWithTags(array $attributes, array $tagIds): void`: `DB::transaction()` の中で自分を `update()` し、`tags()->sync($tagIds)` で紐付けを置き換える<br>`toCsvRow(): array`: CSV の1行分の値（[screens.md](screens.md) の「エクスポート」の CSV の形）<br>`writeCsv(array $filters, $stream): void`（static）: BOM、見出し、条件に当たる全件（`with('category')`、新しい順、`lazy()` で少しずつ読む）を `$stream` に書く |
| `Tag` | `name` | `contacts()`: `belongsToMany(Contact::class)->withTimestamps()` |
| `User` | Laravel 標準 | — |

- `contact_tag` に日時の列があるので、`belongsToMany` には `withTimestamps()` を付ける。
- `Contact` の `gender` は `integer` にキャストする。
- `Contact` は定数 `GENDER_LABELS`（1:男性、2:女性、3:その他）と `CSV_HEADER`（CSV の見出し）を持つ。
- `Contact` の `$perPage`（`paginate()` に件数を渡さないときの1ページの件数）は 20 にする。API の一覧で `per_page` を省略したときに使う。管理画面は `paginate(7)` と件数を渡すので変わらない。

## シーディング

| シーダー | 内容 |
|---|---|
| `UserSeeder` | 管理者を1件登録。name: `Test User`、email: `test@example.com`、password: `password`（`Hash::make()` でハッシュ化）。このアカウントでログインできること |
| `CategorySeeder` | 固定で5件: 商品のお届けについて / 商品の交換について / 商品トラブル / ショップへのお問い合わせ / その他 |
| `TagSeeder` | 固定で5件: 質問 / 要望 / 不具合報告 / ご意見 / その他 |
| `ContactSeeder` | `ContactFactory` で20件作る。カテゴリは既存の categories からランダムに選ぶ。各件に既存の tags からランダムに1〜3件を `attach()` で紐付ける |
| `DatabaseSeeder` | `UserSeeder` → `CategorySeeder` → `TagSeeder` → `ContactSeeder` の順に `run()` で呼ぶ。`sail artisan db:seed` でまとめて投入できること |

`ContactFactory` の値（Faker は `ja_JP`。実際のフォーム入力に近い値にする）:

| カラム | 生成する値 |
|---|---|
| `first_name` | `fake()->lastName()`（姓） |
| `last_name` | `fake()->firstName()`（名） |
| `gender` | 1〜3 のどれか |
| `email` | `fake()->safeEmail()` |
| `tel` | 0 から始まる10〜11桁の数字（`fake()->phoneNumber()` はハイフンが入るので使わない） |
| `address` | 都道府県＋市区町村＋番地 |
| `building` | 建物名。ときどき `null` にする |
| `detail` | `fake()->realText(120)`（120文字以内） |
| `created_at` / `updated_at` | 過去30日のランダムな日時（2つは同じ値）。日付検索と新しい順の並びを確かめられるようにするため（D20） |

- テストで使うため、`CategoryFactory`、`TagFactory` も作る（`UserFactory` は既存）。`TagFactory` の `name` は重複しないようにする。
