# CLAUDE.md

COACHTECH お問い合わせフォーム（FashionablyLate）。Laravel 10 / PHP 8.2 / MySQL 8.0 / Laravel Sail。
仕様と設計はすべて `docs/design/` にある。実装の前に該当するファイルを読み、設計どおりに作る。

## 設計書

| 作業 | 読むファイル |
|---|---|
| 全体像・決定事項（D1〜D32） | `docs/design/README.md` |
| 環境構築・コーディング規約・Git | `docs/design/development.md` |
| ルート・コントローラー・認証 | `docs/design/screens.md` |
| 公開 API（ルート・応答の形・エラー・確認項目） | `docs/design/api.md` |
| FormRequest・エラーメッセージ | `docs/design/validation.md` |
| マイグレーション・モデル・シーダー | `docs/design/database.md` |
| テスト | `docs/design/testing.md` |

- 設計と違う実装が必要になったら、実装する前にユーザーに相談する。決まったら設計書を先に直す。

## 進め方

- Issue は手順に分けて進める。各手順で、書く前に変更内容（差分）をユーザーに見せ、承認をもらってから書く。
- 手順ごとにコミットする。書いたあとは `sail bin pint --test` などで確かめ、確かめた結果を報告する。

## コマンド

ホストには PHP がない。PHP・Composer・npm はすべて Sail 経由で実行する。

- 起動: `./vendor/bin/sail up -d`
- テスト: `./vendor/bin/sail artisan test`（カバレッジ付き: `--coverage`。Xdebug で測るので `.env` に `XDEBUG_MODE=coverage` が要る。D22）
- 整形: `./vendor/bin/sail bin pint`（確認だけ: `--test`）
- DB の作り直し: `./vendor/bin/sail artisan migrate:fresh --seed`
- Vite: `./vendor/bin/sail npm run dev`（ビルドだけ: `./vendor/bin/sail npm run build`）
- ブラウザ確認（操作確認表の SC-xx）: `uat` スキルで行う。Vite の起動と後片付けも、そのスキルに従う
- API の確認（`api.md` の確認項目 API-xx）: `curl` で `http://localhost/api/v1/...` に送る
- 受け入れ（受け入れの Issue）: `acceptance` スキルで行う。操作確認表の確認は、その中で `uat` スキルを使う

## 守ること

- `resources/`（Blade・JS・CSS）は提供物なので変更しない。
- `.env` は読み書きしない（秘密情報を含むため。D22）。変更が必要なときはユーザーに頼む。キーを足したら `.env.example` にキー名だけ足す（値も書くのは、`development.md` の「設定値」の表で値を決めているキーだけ）。
- バリデーションは必ず FormRequest に書く。メッセージは `messages()` に日本語で書く。
- DB 操作は Eloquent だけ（`DB::table()` や生 SQL は使わない）。一覧と詳細は `with()` / `load()` で先読みする。
- コントローラーは受け取って返すだけにする。ロジックはモデルに置く（サービスクラスは作らない）。
- 設定値は `.env` → `config/*.php` → `config()` の順で読む。`env()` は config ファイルの中だけで使う。
- 使わない `use`・コメントアウトしたコード・使わないファイルを残さない。
- ローマ字や意味のない名前（`a`、`x`）を使わない。
- `first_name` は姓、`last_name` は名（D7）。
- `laravel-lang/*` は入れない。
- `config/app.php` の `fallback_locale` は `en` のままにする。`ja` にすると、作らない `lang/ja/pagination.php` のせいでページ送りに `pagination.previous` がそのまま出る（D16）。

## Git

- 設計書（`docs/`）と `CLAUDE.md` の変更は main に直接コミットする。
- Issue ごとにブランチを作る。ブランチ名は、実装の Issue は `feature/<Issue番号>-<内容>`（例: `feature/3-contact-form`）、受け入れの Issue は `chore/<Issue番号>-acceptance`（例: `chore/17-acceptance`）。
- main へのマージは GitHub の PR で行う。PR の本文の一番下に `Closes #<Issue番号>` を書く。
- PR がマージされたら、main を pull してマージ済みのローカルブランチを消し、Issue の「やること」「完了条件」のチェックボックスにチェックを付ける。
- コミットメッセージは `feat:` / `fix:` / `test:` / `docs:` / `chore:` のあとに、何をしたかを日本語で書く。
- コミット前に `sail bin pint` を実行する。テストがあれば `sail artisan test` も通しておく。
- push・PR の作成・マージは、ユーザーに言われたときだけ行う。PR は、本文を見せて承認をもらってから作る（`open-pr`）。
