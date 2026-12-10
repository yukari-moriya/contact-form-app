# 開発環境と規約

[目次に戻る](README.md)

## 開発環境

### 構成

| サービス（`compose.yaml`） | 内容 | URL |
|---|---|---|
| `nginx` | Web サーバー（Nginx 1.30）。`public/` のファイルを返し、それ以外を `laravel.test` に転送する（D2） | `http://localhost/` |
| `laravel.test` | PHP 8.2（Sail の 8.2 ランタイム）。`artisan serve` で Laravel を動かす。ホストには Vite のポートだけを出す。カバレッジは Xdebug で測る（PCOV は止める。D22） | Vite `http://localhost:5173` |
| `mysql` | MySQL 8.0（`mysql/mysql-server:8.0`） | ホストから `localhost:3306` |
| `phpmyadmin` | phpMyAdmin | `http://localhost:8080` |

### 初期構築手順

COACHTECH が示した次の手順に従い、ほかの方法では構築しない。

**1. Laravel プロジェクトの作成（Laravel 10.x）**

`curl -s "https://laravel.build/..."` は最新版の Laravel を入れてしまうので使わない。

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php82-composer:latest \
    composer create-project laravel/laravel:^10.0 contact-form-app
```

**2. Laravel Sail のインストール**

```bash
cd contact-form-app

docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php82-composer:latest \
    composer require laravel/sail --dev

docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php82-composer:latest \
    php artisan sail:install --with=mysql
```

Apple Silicon の Mac で `sail up -d` が `no matching manifest for linux/arm64/v8` で失敗するときは、`compose.yaml` の `mysql` サービスに `platform: 'linux/amd64'` を足す。

**3. `.env` の DB 設定**

```dotenv
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

`DB_HOST` は `localhost` や `127.0.0.1` ではなく、Docker のコンテナ名 `mysql` にする。

**4. フロントエンド（Vite・Tailwind CSS）**

`sail npm` を使う前に、Sail を起動しておく（手順 6 の `sail up -d`）。

```bash
sail npm install
sail npm install -D tailwindcss@^3.4.0 postcss autoprefixer
sail npm install alpinejs
sail npx tailwindcss init -p
```

`tailwind.config.js` を次のようにする。

```js
/** @type {import("tailwindcss").Config} */
export default {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
  ],
  theme: {
    extend: {},
  },
  plugins: [],
}
```

提供リポジトリ（`https://github.com/coachtech-prepared-file/Preparedblade-ConfirmationTest-ContactForm.git`、main ブランチ）を clone し、プロジェクトの `resources/` を、提供リポジトリの `resources/` と丸ごと入れ替える。

Vite の開発サーバーを起動する。実行したままにしておく。

```bash
sail npm run dev
```

**5. phpMyAdmin の追加**

`compose.yaml` の `mysql` サービスのあとに追加する。

```yaml
    phpmyadmin:
        image: 'phpmyadmin:latest'
        ports:
            - '${FORWARD_PHPMYADMIN_PORT:-8080}:80'
        environment:
            PMA_HOST: mysql
            PMA_USER: '${DB_USERNAME}'
            PMA_PASSWORD: '${DB_PASSWORD}'
        networks:
            - sail
        depends_on:
            - mysql
```

**6. Sail の起動とエイリアス**

```bash
./vendor/bin/sail up -d

echo "alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'" >> ~/.zshrc   # bash なら ~/.bashrc
exec $SHELL
```

**7. アプリケーションキーの生成**

```bash
sail artisan key:generate
```

**8. マイグレーションと初期データ**

```bash
sail artisan migrate --seed
# 作り直すとき
sail artisan migrate:fresh --seed
```

### このプロジェクトで追加で行うこと

1. `compose.yaml` を変更する（D1）。
   - `laravel.test`: `build.context` を `./vendor/laravel/sail/runtimes/8.2`、`image` を `sail-8.2/app` にする
   - `mysql`: `image` を `mysql/mysql-server:8.0` にする
   - 注意: MySQL 8.4 で作られたデータは 8.0 では読めない。切り替えるときは `sail down -v` でボリュームを消してから `sail up -d` し、`sail artisan migrate --seed` で作り直す
2. `compose.yaml` に `nginx` サービスを足し、`docker/nginx/default.conf` を作る（D2。下の「Nginx」）。
3. `compose.yaml` の `laravel.test` を、カバレッジを Xdebug で測れるように変え、`docker/php/pcov.ini` を作る（D22。下の「カバレッジ（Xdebug）」）。
4. Fortify を入れる: `sail composer require laravel/fortify` → `sail artisan fortify:install`
5. 使わないファイルを削除する（一覧は [README.md](README.md) の「モジュール構成」）。
6. `sail artisan lang:publish` で英語の言語ファイルを出し、日本語版を作る（[validation.md](validation.md) の「日本語化」）。
7. 下の「設定値」のとおり、`config/app.php`、`vite.config.js`、`.env.example` を変更する。`.env` は、初期構築手順 3 の DB 設定に `XDEBUG_MODE=coverage` を足すだけにする（D22）。

### 設定値

- DB 接続情報など環境によって変わる値と秘密情報は `.env` に書く。キーを足したら `.env.example` にもキー名だけ足す。`.env.example` に値も書くのは、下の表で値を決めているキーだけ。
- `env()` を呼ぶのは `config/*.php` の中だけ。アプリのコードからは `config()` で読む（`config:cache` 後に `env()` が `null` を返すため）。
- 環境によって変わらないアプリ固有の値は `config/app.php` に直接書く（D11）。

| ファイル | キー | 値 |
|---|---|---|
| `.env` | `DB_*` | 初期構築手順 3 のとおり |
| `.env` | `XDEBUG_MODE` | `coverage`（D22。足したら `sail down` → `sail up -d`） |
| `.env.example` | `DB_*` | 初期構築手順 3 と同じ値（clone した人が `cp .env.example .env` だけで動かせるようにするため） |
| `.env.example` | `XDEBUG_MODE` | `coverage`（`cp .env.example .env` だけでカバレッジを測れるようにするため） |
| `config/app.php` | `timezone` | `Asia/Tokyo`（管理画面の日付検索の基準） |
| `config/app.php` | `locale` | `ja` |
| `config/app.php` | `faker_locale` | `ja_JP` |
| `config/app.php` | `providers` | `FortifyServiceProvider::class` を追加（`fortify:install` はこのプロジェクトの `config/app.php` の書き方に合わず追加しないため、手で足す） |
| `vite.config.js` | `input` | `resources/js/contact/init.js` を追加（D12） |

### Nginx

ポート 80 で受けるのは `nginx` サービス。`public/` にあるファイルは Nginx が返し、それ以外は `laravel.test` の `artisan serve` に転送する（D2）。Sail の手順（`sail up -d` など）は変わらない。

`compose.yaml`:

- `laravel.test` の `ports` から `'${APP_PORT:-80}:80'` を消す。Vite の `'${VITE_PORT:-5173}:${VITE_PORT:-5173}'` は残す。
- `laravel.test` のあとに次のサービスを足す。

```yaml
    nginx:
        image: 'nginx:1.30-alpine'
        ports:
            - '${APP_PORT:-80}:80'
        volumes:
            - './docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro'
            - './public:/var/www/html/public:ro'
        networks:
            - sail
        depends_on:
            - laravel.test
```

`docker/nginx/default.conf`:

```nginx
server {
    listen 80;
    root /var/www/html/public;

    proxy_set_header Host $http_host;

    location / {
        try_files $uri @laravel;
    }

    location ~ /\. {
        deny all;
    }

    location ~ \.php$ {
        proxy_pass http://laravel.test;
    }

    location @laravel {
        proxy_pass http://laravel.test;
    }
}
```

- `try_files $uri @laravel`: `public/` にあるファイル（`favicon.ico`、`robots.txt`、`npm run build` で作る `build/`）は Nginx が返し、ないものは Laravel に渡す。
- `.php` で終わるパスも Laravel に渡す。`index.php` のソースを Nginx がそのまま返さないようにするため。
- `.` で始まるファイル（`.htaccess` など）は返さない（403）。
- `Host` には、ブラウザが送ったホストとポート（`$http_host`）を渡す。渡さないと、Laravel が作る URL（ログイン後のリダイレクト先、ページ送り、API の `links`・`meta.path`）が `http://laravel.test/...` になるため。
- `TrustProxies` は変えず、`X-Forwarded-*` も送らない。そのため Laravel から見た送り元の IP は `nginx` コンテナになり、IP ごとの回数制限（API の1分60回、ログインの1分5回）は全員で共有になる。開発環境の利用者は1人なので困らない。

確かめ方（`sail up -d` のあと）:

| 確認 | 期待 |
|---|---|
| `curl -sI http://localhost/` | `200`、`Server: nginx/1.30.x` |
| `curl -sI http://localhost/favicon.ico` | `200` |
| `curl -s http://localhost/index.php` | PHP のソース（`<?php`）が出ない |
| `curl -sI http://localhost/.htaccess` | `403` |
| `curl -s http://localhost/api/v1/contacts` | `links`・`meta.path` が `http://localhost/...` |
| 操作確認表（SC-xx）と API の確認項目（API-xx） | すべて今までどおり（どちらも `http://localhost` に送るので Nginx を通る） |

Docker Desktop で `sail up -d` のとき、Nginx が `error mounting "…" to rootfs at "/etc/nginx/conf.d/default.conf": … no such file or directory` で起動しないことがある。`default.conf` を1ファイルだけマウントしているため、Docker Desktop がそのために用意するマウント元が消えると起きる（2026-12-10 に一度起きた。何で消えたかは分かっていない）。`sail up -d --force-recreate nginx` でコンテナを作り直すと直る。README の環境構築手順にも書く。

### カバレッジ（Xdebug）

カバレッジは教材どおり Xdebug で測る（D22）。教材の手順（`.env` に `XDEBUG_MODE=coverage` を足す → `sail down` → `sail up -d`）が、書いてあるとおりに効くようにする。

`compose.yaml` の `laravel.test` の `environment`:

```diff
-            XDEBUG_MODE: '${SAIL_XDEBUG_MODE:-off}'
+            XDEBUG_MODE: '${XDEBUG_MODE:-off}'
             XDEBUG_CONFIG: '${SAIL_XDEBUG_CONFIG:-client_host=host.docker.internal}'
             IGNITION_LOCAL_SITES_PATH: '${PWD}'
+            PHP_INI_SCAN_DIR: '/etc/php/8.2/cli/conf.d:/var/www/html/docker/php'
```

`docker/php/pcov.ini`:

```ini
pcov.enabled = 0
```

- Sail の `compose.yaml` は `SAIL_XDEBUG_MODE` しか読まないので、そのままでは `.env` の `XDEBUG_MODE` がコンテナに届かない。Laravel も `.env` を読むが、コンテナにすでにある `XDEBUG_MODE=off` は上書きしない。
- Sail のイメージには PCOV も入っていて、最初から有効になっている。PCOV が有効だと、PHPUnit は Xdebug より PCOV を先に使う。`pcov.enabled` は ini ファイルでしか変えられない（`phpunit.xml` では変えられない）ので、`docker/php/pcov.ini` で止める。
- `PHP_INI_SCAN_DIR` は、PHP が ini ファイルを読むフォルダー。Sail の `/etc/php/8.2/cli/conf.d` に `docker/php` を足す。`docker/php` はプロジェクトのフォルダーのマウント（`/var/www/html`）で見えるので、マウントは増やさない（1ファイルだけのマウントは、Nginx で Docker Desktop のエラーが起きたため）。
- PCOV を止めたので、`.env` に `XDEBUG_MODE=coverage` がないと、`sail artisan test --coverage` は「Code coverage driver not available」で止まる。

確かめ方（`.env` に足して `sail down` → `sail up -d` したあと）:

| 確認 | 期待 |
|---|---|
| `sail php -r 'echo getenv("XDEBUG_MODE"), " ", ini_get("pcov.enabled"), PHP_EOL;'` | `coverage 0` |
| `sail php vendor/bin/phpunit --coverage-text --filter CategoryTest` | 先頭に `Runtime: PHP 8.2.x with Xdebug 3.x` |
| `sail artisan test --coverage` | すべて通り、カバレッジ（Total）が出る |

---

## コーディング規約

### 命名規則

Laravel の標準命名規則に従う（書式は PSR-12、クラス・メソッドの命名は PSR-1 と Laravel の慣習）。

| 対象 | 形式 | 例 |
|---|---|---|
| 変数・メソッド | camelCase | `$tagIds`、`createWithTags()` |
| クラス | PascalCase | `ContactController` |
| DB テーブル | snake_case・複数形 | `contacts`、`categories` |
| DB カラム | snake_case・単数形 | `first_name`、`category_id` |
| モデル | アッパーキャメル（単数形） | `Contact`、`Category` |
| コントローラー | アッパーキャメル | `AdminController` |
| フォームリクエスト | アッパーキャメル | `StoreContactRequest` |
| マイグレーションファイル | スネークケース | `create_contacts_table` |
| シーダー | アッパーキャメル | `ContactSeeder` |

- `a`、`x` のような意味のない名前、ローマ字（`okyakusama` など）の名前は使わない。
- 例外: 中間テーブル `contact_tag` は Laravel の慣習（2つのモデル名の単数形をアルファベット順に並べる）に従い単数形にする（D9）。

### コード整形

- Laravel Pint を使う。`pint.json` は置かず、標準の `laravel` プリセットで整形する。
- コミット前に `sail bin pint` を実行し、整形済みのコードをコミットする。
- `sail bin pint --test` で「No fixable issues were found」と表示される状態を保つ。

### コードの清潔さ

- 使わないクラスを `use` しない（Pint の `laravel` プリセットが自動で消す）。
- コメントアウトしたコードを残さない（Pint では消えないのでレビューで確認する）。
- 使わないファイルを残さない。

### Eloquent と N+1 対策

- DB 操作は Eloquent で行う。クエリビルダ（`DB::table()`）と生 SQL（`whereRaw()`、`DB::select()` など）は使わない。
- `DB::transaction()` はトランザクション制御なので使ってよい。`whereDate()` など Eloquent Builder のメソッドも使ってよい。
- 一覧と詳細では `with()` / `load()` で関連を先読みする。
- 開発環境では `AppServiceProvider::boot()` で `Model::preventLazyLoading(! app()->isProduction())` を有効にし、先読みの付け忘れを例外で見つける。

### コントローラーの責務とロジックの置き場所

- コントローラーは「FormRequest で検証済みの値を受け取る → モデルを呼ぶ → ビュー・リダイレクト・ダウンロード・JSON（API のリソース）のどれかを返す」だけにする。
- 検索条件の組み立ては `Contact::scopeSearch()`、お問い合わせとタグの保存は `Contact::createWithTags()`、更新は `Contact::updateWithTags()` に置く。
- サービスクラスは作らない。

### FormRequest

- バリデーションはすべて FormRequest に書く（[validation.md](validation.md)）。Fortify の会員登録とログインも FormRequest で検証する（D3、D5）。
- エラーメッセージは各 FormRequest の `messages()` に日本語で書く。

### 指定された技術を守る

- 認証やバリデーションなどは、機能要件で指定された技術（Fortify、FormRequest など）で実装する。それ以外の方法で実装しない。
- 開発言語は教材で学んだもの（PHP）を使う。
- ルーティングは画面設計の画面定義に従う（[screens.md](screens.md) の「ルーティング」）。API は API 仕様書に従う（[api.md](api.md) の「ルーティング」）。

---

## Git 運用

- `main` ブランチに加え、Issue ごとにブランチを作る。ブランチ名は、実装の Issue は `feature/<Issue番号>-<内容>`（例: `feature/3-contact-form`）、受け入れの Issue は `chore/<Issue番号>-acceptance`（例: `chore/17-acceptance`）。
- `main` へのマージは GitHub の PR で行う。PR の本文の一番下に `Closes #<Issue番号>` を書き、マージで Issue が閉じるようにする（D21）。
- PR がマージされたら、`main` を pull してマージ済みのローカルブランチを消し、Issue の「やること」「完了条件」のチェックボックスにチェックを付ける。
- 設計書（`docs/`）の変更は `main` に直接コミットする。
- コミットメッセージは「何をしたか」が分かるように書く。先頭に種類を付ける。
  - 例: `feat: お問い合わせ一覧画面を実装`、`fix: タグ更新時の重複チェックを修正`、`test: タグ管理の機能テストを追加`、`docs: 設計書を更新`、`chore: Pint を適用`

---

## 提出物

### README に書くこと

誰が読んでも環境構築と機能確認ができるように、次の項目を必ず書く。

| 項目 | 内容 |
|---|---|
| プロジェクト名 | COACHTECH お問い合わせフォーム（FashionablyLate） |
| 概要 | 目的と、実装した機能の概要。管理画面の検索で姓と名を続けて探すときは、空白で区切ること（例: 山田 太郎。D8） |
| ER 図 | [database.md](database.md) の Mermaid をそのまま載せる。1対多・多対多の関係が正しく描けていること |
| 環境構築手順 | リポジトリを clone した人が誰でも構築できるように書く（clone → Docker で `composer install` → `cp .env.example .env` → `sail up -d` → `key:generate` → `migrate --seed` → `npm install` → `npm run dev`）。ログイン用アカウント（`test@example.com` / `password`）も書く |
| テスト | `sail artisan test`。カバレッジは `sail artisan test --coverage`（Xdebug で測る。`.env` に `XDEBUG_MODE=coverage` が要る。`cp .env.example .env` で入る。D22） |
| 使用技術 | PHP 8.2、Laravel 10、MySQL 8.0、Laravel Fortify、Docker / Laravel Sail、phpMyAdmin、Vite、Tailwind CSS、Alpine.js、Nginx |
| 開発環境 URL | お問い合わせフォーム `http://localhost/`、管理画面 `http://localhost/admin`、管理者登録 `http://localhost/register`、公開 API `http://localhost/api/v1/contacts`、phpMyAdmin `http://localhost:8080` |
| API エンドポイント一覧 | メソッド・パス・概要。[api.md](api.md) の「ルーティング」の5本 |
| 作成者 | 本人の名前（本人が記入） |

### 提出前の確認

- `sail bin pint --test` が「No fixable issues were found」になる。
- `sail artisan test --coverage` がすべて通り、カバレッジが出る（Xdebug で測る。D22）。
- `curl -sI http://localhost/` の `Server` が `nginx` になっている（D2）。
- テーブル定義が [database.md](database.md) の「テーブル定義」と一致している。確かめるには、`sail artisan tinker` で `Schema::getColumns('<テーブル名>')`、`Schema::getIndexes('<テーブル名>')`、`Schema::getForeignKeys('<テーブル名>')` を見る（この環境では `sail artisan db:table` が何も出力しなかった）。
- ER 図を README と、スプレッドシートのテーブル仕様書の ER 図欄に貼った。
- 提出は LMS のテスト一覧画面から行う。
