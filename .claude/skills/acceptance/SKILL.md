---
name: acceptance
description: 受け入れの Issue を進める。操作確認表の全行を uat スキルで確かめ、機能一覧と CRUD 表を実物と突き合わせ、ズレをどちらに合わせるかユーザーに決めてもらい、テスト・カバレッジ・Pint の結果とあわせて docs/acceptance-report.md を書き直す。「#17 の受け入れ」「受け入れをやり直して」「受け入れ報告を更新して」など、アプリ全体の受け入れの話が出たときに使う。機能を1つだけブラウザで確かめるときは uat スキルを使う。
---

# 受け入れ（アプリ全体の確認と報告）

受け入れの Issue は、次のとおりです。

$ARGUMENTS

Issue 番号が分からなければ聞く。

## 何をするか

機能を足したあとで、アプリ全体を確かめ直し、結果を `docs/acceptance-report.md` に残す。確かめるのは、次の3本の突き合わせと、テスト・整形。

| 突き合わせ | 設計書 | 実物 |
|---|---|---|
| ① 操作確認表 | `screens.md` の「操作確認表」の全行 | 動いているアプリ（ブラウザ） |
| ② 機能一覧 | `screens.md` の「ルーティング」と決定事項（「作らないもの」を含む） | `route:list` と、各パスの応答 |
| ③ CRUD 表 | `database.md` の「CRUD 表」（空欄と注記を含む） | コードと DB の件数 |

前回の結果は `docs/acceptance-report.md` にある。最初に読んで、前回保留にしたものを控える。

## 手順

### 1. 着手する

- `start-issue` スキルの手順1〜4（Issue を読む・設計書を読む・質問・ブランチ）に従う。ブランチ名は `chore/<Issue番号>-acceptance`。
- 計画（`start-issue` の手順5）は、このスキルの手順2〜8 を並べたものにする。コミットするのは、設計書の直し（main に直接）と報告書（ブランチ）だけ。
- 受け入れの前提は `migrate:fresh --seed` 直後の DB。計画の「決めてほしいこと」に今の件数を書き、作り直してよいかを必ず聞く。

### 2. 準備する

- 承認をもらったら `sail artisan migrate:fresh --seed` を実行し、件数を tinker（Eloquent、読み取りだけ）で控える: users / categories / tags / contacts / contact_tag。
- 前回の報告書の「ズレへの対応」で保留にしたものを控える。API まわり（`/api/user`、Sanctum など）は、API の受け入れの Issue までは「保留」のまま載せ続け、直さない・決め直さない。

### 3. ① 操作確認表を確かめる

- `uat` スキルで、操作確認表の**全行**を上から順に確かめる。
- スクリーンショットは `uat-shots/acceptance-<Issue番号>/` に置く。
- 判定と、画面で見た値（エラーの文言、件数、「Showing … results」、ステータス）を、報告書にそのまま載せられる形で控える。

### 4. ② 機能一覧を突き合わせる

- `sail artisan route:list --except-vendor` と `sail artisan route:list`（パッケージ込み）を出す。
- `screens.md` の「ルーティング」と1本ずつ照らす: パス、メソッド、ルート名、コントローラー@アクション、FormRequest、ミドルウェア。
- 設計書に書いていないルートがあれば、パッケージが登録するものも含めてズレに挙げる。
- Blade が指すパスにルートがあるかを見る: `grep -rn -o -E '(href|action)="[^"]*"' resources/views`。
- 「作らないもの」は、設計書が今「作らない」としているものだけを、ファイルの有無と `curl` のステータスで確かめる。前回見たもの:
  - 対象外の機能のパス（実装前のエクスポート `/contacts/export`、API `/api/v1/contacts`）が 404
  - Fortify の使わない機能: `/forgot-password`、`/reset-password/x`、`/email/verify`、`/user/profile-information`、`/user/password`、`/two-factor-challenge`、`/user/two-factor-authentication` が 404。`config/fortify.php` の `features` が `Features::registration()` だけ
  - `lang/ja/pagination.php` と `lang/ja.json` がない。`fallback_locale` が `en`（D16）
  - `resources/views/errors/` がない（D18）
  - `app/Actions/Fortify` が `CreateNewUser.php` だけ。2段階認証のマイグレーションと `ExampleTest` がない（D10）
  - `app/Services` がない。`composer.json`・`composer.lock` に `laravel-lang` がない

### 5. ③ CRUD 表を突き合わせる

- 表の1行ごとに、コントローラー、FormRequest（`exists`・`unique` は R）、モデル、シーダーと照らす。
- 空欄（その機能はそのテーブルに何もしない）と、表の下の注記も確かめる。
- CASCADE は、マイグレーションの `cascadeOnDelete()` と、① で控えた削除前後の件数で裏を取る。
- 表に書かない読み取り（`auth` の users、ルートモデルバインディング、`sync()`）は、注記のとおりならズレにしない。

### 6. ズレを決める

- ②・③ で見つけたズレを、次の表で見せる。

  | # | 設計書 | 実物 | 重さ |
  |---|---|---|---|

- どちらに合わせるか（設計書を直す / 実物を直す / 保留）は、ユーザーが決める。推奨は付けてよい。
- 設計書を直すときは、差分を見せて承認をもらい、main に直接コミットする（CLAUDE.md）。push は言われたときだけ。
- 実物（コード）を直すときは、受け入れのブランチでは直さない。直す Issue を別に立てることを提案する。

### 7. テストと整形

- `sail artisan test --coverage` を実行する。出力はファイルに書き、終了コードは `tail` などに通さずに取る。
- 結果（件数、assertions、時間、Total）と、100% でないファイルごとに、通らない行と理由（行を読んで確かめる）を控える。
- `sail bin pint --test` を実行し、終了コードを取る。
- テストは DB `testing` を使う。テストのあとで、開発用 DB の件数が手順2と同じかを確かめる。

### 8. 報告書を書き直す

- `docs/acceptance-report.md` を今回の結果で**書き直す**（前回分は git の履歴に残る）。
- 書く前に下書きを見せて承認をもらう。
- 「引き渡しの状態」は、書く直前に測り直す（ブランチとコミット、push の状態、コンテナ、Vite、DB の件数、スクリーンショットの置き場）。
- 書いたらブランチにコミットする（例: `docs: 受け入れ報告を更新（CSV エクスポート追加後）`）。push と PR は言われたときだけ、`open-pr` で出す（`Closes #<Issue番号>`）。

## 報告書の形

1行目は `実施日: YYYY-MM-DD`。見出しは次の順にする。

1. `# 受け入れ報告（FashionablyLate お問い合わせフォーム）`
2. `## 概要`: 対象のブランチとコミット、前提の DB の件数、3本の突き合わせの結論、ズレへの対応、テスト、整形を1つの表に
3. `## ① 操作確認表 × 動いているアプリ`: 方法、1行1条件の表（ID / 期待する結果 / 実際に確かめた値 / 判定 / 証拠）、作って消したデータ、想定と違ったこと
4. `## ② 機能一覧 × 実物のルート`: 一致したもの、ズレ
5. `## ③ CRUD 表 × コード`: 一致したもの、ズレ
6. `## ズレへの対応（どちらに合わせたか）`: # / ズレ / 合わせた先 / 対応。設計書を直したコミットも書く
7. `## テストと整形`: テストの結果、カバレッジ、100% でないファイルの表、Pint
8. `## 引き渡しの状態`: 表と「確かめていないこと」

書き方の決まり:

- 判定は、実際に確かめた値をそのまま載せる（文言、件数の変化、ステータス、「Showing 1 to 7 of 21 results」など）。「問題なく動いた」とだけは書かない。
- README には触れない（README は最後の Issue で仕上げるため）。根拠は、設計書のファイル名と決定事項の番号（D6 など）で書く。
- 確かめていないことは「確かめていないこと」に書く。推測で一致にしない。

## やらないこと

- 承認の前に、設計書・報告書を書かない。`migrate:fresh` を実行しない。
- 受け入れのブランチで、アプリのコードを直さない。
- `.env` を読まない・書かない（D22）。`resources/` を変えない。
- API まわりのズレを、API の受け入れの Issue より前に直さない・決め直さない。
- マージしない。マージ後の片付けは CLAUDE.md の「Git」に従う。
