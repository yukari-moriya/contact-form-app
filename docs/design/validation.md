# 入力チェックとエラー

[目次に戻る](README.md)

- バリデーションはすべて FormRequest に書き、エラーメッセージは各 FormRequest の `messages()` に日本語で書く。
- メッセージのうち※印は仕様にないため本書で足したもの（D15）。印のないものは仕様の文言。
- `messages()` には、表のルールすべての文言を書く。書かないと `lang/ja/validation.php` の汎用文になり、項目名が英語（`first name` など）のまま出る。

## StoreContactRequest（お問い合わせの確認・送信）

| 項目 | ルール | メッセージ |
|---|---|---|
| `first_name` | `required` / `string` / `max:255` | 姓を入力してください / ※姓は文字列で入力してください / ※姓は255文字以内で入力してください |
| `last_name` | `required` / `string` / `max:255` | 名を入力してください / ※名は文字列で入力してください / ※名は255文字以内で入力してください |
| `gender` | `required` / `integer` / `in:1,2,3` | 性別を選択してください / 性別の値が不正です（`integer`・`in`） |
| `email` | `required` / `string` / `email` / `max:255` | メールアドレスを入力してください / ※メールアドレスは文字列で入力してください / メールアドレスはメール形式で入力してください / ※メールアドレスは255文字以内で入力してください |
| `tel` | `required` / `string` / `regex:/^[0-9]{10,11}$/` | 電話番号を入力してください / ※電話番号は文字列で入力してください / 電話番号はハイフンなしの10〜11桁で入力してください |
| `address` | `required` / `string` / `max:255` | 住所を入力してください / ※住所は文字列で入力してください / ※住所は255文字以内で入力してください |
| `building` | `nullable` / `string` / `max:255` | ※建物名は文字列で入力してください / ※建物名は255文字以内で入力してください |
| `category_id` | `required` / `integer` / `exists:categories,id` | お問い合わせの種類を選択してください / 選択されたカテゴリーが存在しません（`integer`・`exists`） |
| `detail` | `required` / `string` / `max:120` | お問い合わせ内容を入力してください / ※お問い合わせ内容は文字列で入力してください / お問い合わせ内容は120文字以内で入力してください |
| `tag_ids` | `nullable` / `array` | 選択されたタグが存在しません |
| `tag_ids.*` | `integer` / `exists:tags,id` | 選択されたタグが存在しません |

- 電話番号は連結後の `tel` だけを検証する。`tel1`〜`tel3` にはルールを付けない（D19）。

## IndexContactRequest（管理画面の検索）

| 項目 | ルール | メッセージ |
|---|---|---|
| `keyword` | `nullable` / `string` / `max:255` | ※キーワードは文字列で入力してください / ※キーワードは255文字以内で入力してください |
| `gender` | `nullable` / `integer` / `in:0,1,2,3` | 性別の値が不正です |
| `category_id` | `nullable` / `integer` / `exists:categories,id` | 選択されたカテゴリーが存在しません |
| `date` | `nullable` / `date_format:Y-m-d`（D23） | ※日付の形式が正しくありません |

- 検証に失敗したら、条件なしの一覧（`admin.index`）に戻す（`$redirectRoute = 'admin.index'`、D14）。Blade に検索エラーの表示箇所はないので、エラーは画面に出ない。

## ExportContactRequest（CSV エクスポートの検索条件）

`IndexContactRequest` を継承し、中身は書かない（D24）。ルール・メッセージ・検証に失敗したときの戻り先（`admin.index`）は、上の IndexContactRequest と同じ。

- 仕様のルールは検索と同じ4項目で、`date` だけ仕様の `date` から `date_format:Y-m-d` に変えている（D23）。

## Api\V1\IndexContactRequest（API のお問い合わせ一覧）

| 項目 | ルール | メッセージ |
|---|---|---|
| `keyword` | `nullable` / `string` / `max:255` | ※キーワードは文字列で入力してください / ※キーワードは255文字以内で入力してください |
| `gender` | `nullable` / `integer` / `in:1,2,3` | 性別の値が不正です（`integer`・`in`） |
| `category_id` | `nullable` / `integer` / `exists:categories,id` | 選択されたカテゴリーが存在しません（`integer`・`exists`） |
| `date` | `nullable` / `date_format:Y-m-d`（D23） | ※日付の形式が正しくありません |
| `page` | `nullable` / `integer` / `min:1` | ※ページ番号は1以上の整数で指定してください（`integer`・`min`） |
| `per_page` | `nullable` / `integer` / `min:1` / `max:100` | ※1ページあたりの件数は1〜100の整数で指定してください（`integer`・`min`・`max`） |

- 管理画面の IndexContactRequest は継承しない（D32）。性別は `0` を受け付けず、省略すると絞り込まない。`page`・`per_page` は API だけにある。
- 検証に失敗したら 422 の JSON を返す（[api.md](api.md) の「エラーの返し方」）。

## Api\V1\StoreContactRequest / Api\V1\UpdateContactRequest（API のお問い合わせ作成・更新）

`Api\V1\StoreContactRequest` は上の StoreContactRequest を継承し、`Api\V1\UpdateContactRequest` は `Api\V1\StoreContactRequest` を継承する。どちらも中身は書かない（D32）。ルール・メッセージは上の StoreContactRequest と同じ。

- 仕様の API のルールは Web の StoreContactRequest と同じで、API で足されるメッセージ（電話番号・性別・カテゴリ・タグ）も同じ文言。
- 画面の電話番号の3つの枠はないので、`tel` にハイフンなしの数字を直接送る。
- 検証に失敗したら 422 の JSON を返す（[api.md](api.md) の「エラーの返し方」）。

## StoreTagRequest / UpdateTagRequest（タグの追加・更新）

| 項目 | ルール | メッセージ |
|---|---|---|
| `name` | `required` / `string` / `max:50` / 重複チェック（下記） | タグ名を入力してください / ※タグ名は文字列で入力してください / タグ名は50文字以内で入力してください / そのタグ名は既に使用されています |

- 重複チェック: 追加は `unique:tags,name`、更新は `Rule::unique('tags', 'name')->ignore($this->route('tag'))`。
- 更新では、自分自身の今の名前のままなら通り、他のタグが使っている名前は拒否する。

## RegisterRequest（管理者登録）

| 項目 | ルール | メッセージ |
|---|---|---|
| `name` | `required` / `string` / `max:255` | お名前を入力してください / ※お名前は文字列で入力してください / ※お名前は255文字以内で入力してください |
| `email` | `required` / `email` / `max:255` / `unique:users,email` | メールアドレスを入力してください / メールアドレスはメール形式で入力してください / ※メールアドレスは255文字以内で入力してください / ※そのメールアドレスは既に登録されています |
| `password` | `required` / `string` / `min:8` / `confirmed` | パスワードを入力してください / ※パスワードは文字列で入力してください / パスワードは8文字以上で入力してください / パスワードと一致しません |

- `password` は Fortify 標準（8文字以上・確認用と一致）と同じ内容。確認用が一致しないエラーは `password` 欄の下に出る。

## LoginRequest（ログイン）

| 項目 | ルール | メッセージ |
|---|---|---|
| `email` | `required` / `email` | メールアドレスを入力してください / ※メールアドレスはメール形式で入力してください |
| `password` | `required` / `string`（D34） | パスワードを入力してください / ※パスワードは文字列で入力してください |

| 状況 | メッセージ | 置き場所 |
|---|---|---|
| 認証に失敗したとき | ログイン情報が登録されていません | `lang/ja/auth.php` の `failed` |
| 1分に5回を超えたとき | ※ログインの試行回数が多すぎます。:seconds 秒後にもう一度お試しください。 | `lang/ja/auth.php` の `throttle` |

## 日本語化

- `lang/ja/auth.php`（`failed`、`throttle`）と `lang/ja/validation.php`（上の表にないルールの汎用メッセージ）は、`sail artisan lang:publish` で出した英語版をもとに自分で作る。出てきた `lang/en` は英語のフォールバックとして残す。
- `laravel-lang/*` などの外部翻訳パッケージは入れない。2026年5月に同系のパッケージがサプライチェーン攻撃でマルウェア配布に悪用されたため、課題の環境構築手順で禁止されている。
- `lang/ja/pagination.php` と `lang/ja.json` は作らない（D16）。デザインのとおり、ページ送りは「« Previous / Next »」、ヘッダーのボタンは「login / register」の英語表記のままにするため。
- `config/app.php` の `fallback_locale` は `en` のままにする。`ja` にすると、`lang/ja/pagination.php` がないため、ページ送りが英語の「« Previous / Next »」ではなく `pagination.previous` / `pagination.next` という文字そのままで表示される。`lang/ja/validation.php` に訳し忘れたルールがあったときも、英語の文ではなくキー名が出る。

## エラー時の動作

入力チェックで NG、ログイン失敗、未ログインのときの動作は [screens.md](screens.md) の「画面遷移図」。API のエラーは [api.md](api.md) の「エラーの返し方」。それ以外は次のとおり。

| 状況 | 動作 | 画面 |
|---|---|---|
| 検索条件が不正（一覧・エクスポート） | 条件なしの `/admin` へ（D14、D24） | エラーは出さない |
| ログイン済みで `/login`・`/register` に来た | `/admin` へリダイレクト（`RedirectIfAuthenticated` の標準動作） | 管理画面 |
| ログイン試行が1分に5回を超えた | `/login` へ戻る | メール欄に回数制限のメッセージ |
| 存在しない ID（`/admin/contacts/999` など） | 404 | Laravel 標準のエラーページ |
| CSRF トークン切れ（確認ページを長く開いたまま送信など） | 419 | Laravel 標準のエラーページ（Page Expired） |
| サーバー内部のエラー | 500 | Laravel 標準のエラーページ |

- エラーページは作らず、Laravel 標準（英語表記）のままにする（D18）。
