# COACHTECH お問い合わせフォーム（FashionablyLate）

## 概要

coachtech 基礎学習ターム確認テストの課題です。教材で学んだバックエンドの技術（Laravel、DB 設計、テスト）を使い、一般ユーザーが送るお問い合わせフォームと、管理者が内容を確認・管理する管理画面を作りました。画面は提供された Blade テンプレートを使っています。

### 実装した機能

- お問い合わせフォーム: 入力 → 確認 → 送信 → サンクスページ。お問い合わせの種類とタグ（複数）を選べる。確認ページの「修正」で入力ページに戻れる
- 管理者の登録・ログイン・ログアウト（Laravel Fortify）
- 管理画面: お問い合わせの一覧（7件ずつ）、検索、詳細、削除
- タグ管理: タグの追加・編集・削除
- CSV エクスポート: 管理画面の検索条件に当たるお問い合わせを、BOM 付きの CSV でダウンロード
- 公開 API: お問い合わせの一覧・詳細・作成・更新・削除（認証なし。下の「API エンドポイント一覧」）

### 管理画面の検索

- キーワードは、姓・名・メールアドレスの部分一致で探します。
- **姓と名を続けて探すときは、空白で区切ってください**（例: `山田 太郎`。全角の空白でも可）。空白なしの `山田太郎` では見つかりません。
- 性別・お問い合わせの種類・日付（作成日）でも絞り込めます。条件はすべて同時に使えます。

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

## 環境構築手順

Docker（Docker Compose）が動く環境で、次の順に実行します。

1. リポジトリを clone する

   ```bash
   git clone https://github.com/yukari-moriya/contact-form-app.git
   cd contact-form-app
   ```

2. Composer のパッケージを入れる（Laravel Sail がまだないので、Docker で実行する）

   ```bash
   docker run --rm \
       -u "$(id -u):$(id -g)" \
       -v "$(pwd):/var/www/html" \
       -w /var/www/html \
       -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
       laravelsail/php82-composer:latest \
       composer install --ignore-platform-reqs
   ```

3. `.env` を作る（DB の設定と、カバレッジ用の `XDEBUG_MODE=coverage` は `.env.example` に入っています）

   ```bash
   cp .env.example .env
   ```

4. Sail を起動する

   ```bash
   ./vendor/bin/sail up -d
   ```

   Apple Silicon の Mac で `no matching manifest for linux/arm64/v8` と出たら、`compose.yaml` の `mysql` サービスに `platform: 'linux/amd64'` を足してから、もう一度実行してください。

   Docker Desktop で、Nginx が `error mounting … to rootfs at "/etc/nginx/conf.d/default.conf": … no such file or directory` で起動しないときは、次のコマンドで Nginx のコンテナを作り直してください。

   ```bash
   ./vendor/bin/sail up -d --force-recreate nginx
   ```

5. アプリケーションキーを作る

   ```bash
   ./vendor/bin/sail artisan key:generate
   ```

6. テーブルを作り、初期データを入れる

   ```bash
   ./vendor/bin/sail artisan migrate --seed
   ```

7. フロントエンドのパッケージを入れ、Vite を起動する（実行したままにする）

   ```bash
   ./vendor/bin/sail npm install
   ./vendor/bin/sail npm run dev
   ```

`./vendor/bin/sail` は、エイリアス（`alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'`）を設定すると `sail` だけで実行できます。

### ログイン用のアカウント

初期データに、管理者が1人入っています。

| メールアドレス | パスワード |
|---|---|
| test@example.com | password |

### テスト

```bash
./vendor/bin/sail artisan test
```

カバレッジは Xdebug で測ります。`.env` に `XDEBUG_MODE=coverage` が要ります（手順 3 の `cp .env.example .env` で入ります）。`.env` にあとから足したときは、`./vendor/bin/sail down` → `./vendor/bin/sail up -d` で反映してください。

```bash
./vendor/bin/sail artisan test --coverage
```

## 使用技術

- PHP 8.2
- Laravel 10
- MySQL 8.0
- Laravel Fortify（認証）
- Docker / Laravel Sail
- phpMyAdmin
- Vite、Tailwind CSS、Alpine.js
- Nginx

## 開発環境 URL

| 画面 | URL |
|---|---|
| お問い合わせフォーム | http://localhost/ |
| 管理画面 | http://localhost/admin |
| 管理者登録 | http://localhost/register |
| 公開 API | http://localhost/api/v1/contacts |
| phpMyAdmin | http://localhost:8080 |

## API エンドポイント一覧

認証は不要です。応答は JSON です。

| メソッド | パス | 概要 |
|---|---|---|
| GET | `/api/v1/contacts` | お問い合わせの一覧。`keyword`・`gender`・`category_id`・`date` で絞り込み、`page`・`per_page`（1〜100、省略時 20）でページを分ける |
| GET | `/api/v1/contacts/{contact}` | お問い合わせの詳細（カテゴリとタグを含む） |
| POST | `/api/v1/contacts` | お問い合わせの作成 |
| PUT | `/api/v1/contacts/{contact}` | お問い合わせの更新（タグも置き換える） |
| DELETE | `/api/v1/contacts/{contact}` | お問い合わせの削除 |

## 作成者

守屋　夕佳里
