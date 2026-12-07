# 公開 API

[目次に戻る](README.md)

- お問い合わせを一覧・詳細・作成・更新・削除できる公開 API。仕様の原本は「API仕様書」タブ。
- 認証はなく、だれでも呼べる。Sanctum は使わない（D27）。
- ルートは `routes/api.php` に書く。`RouteServiceProvider` が、パスの前に `/api` を付け、`api` ミドルウェアグループ（回数制限は IP ごとに1分60回。Laravel 標準のまま）を通す。
- 応答はすべて JSON。`api/*` へのリクエストは、`Accept` ヘッダーがなくても JSON で返し（D28）、日本語はエスケープしない（D29）。
- エンドポイントの ID は仕様のもの（AP01〜AP05）。仕様では作成が「API03」と書かれているが、AP03 として扱う。

## ルーティング

`{contact}` はルートモデルバインディングで解決する。存在しない ID は 404（「エラーの返し方」）。

| ID | メソッド | パス | コントローラー@アクション | ルート名 | FormRequest | 成功時 |
|---|---|---|---|---|---|---|
| AP01 | GET | `/api/v1/contacts` | `Api\V1\ContactController@index` | `api.v1.contacts.index` | `Api\V1\IndexContactRequest` | 200 と一覧 |
| AP02 | GET | `/api/v1/contacts/{contact}` | `Api\V1\ContactController@show` | `api.v1.contacts.show` | — | 200 と1件 |
| AP03 | POST | `/api/v1/contacts` | `Api\V1\ContactController@store` | `api.v1.contacts.store` | `Api\V1\StoreContactRequest` | 201 と作成した1件 |
| AP04 | PUT | `/api/v1/contacts/{contact}` | `Api\V1\ContactController@update` | `api.v1.contacts.update` | `Api\V1\UpdateContactRequest` | 200 と更新後の1件 |
| AP05 | DELETE | `/api/v1/contacts/{contact}` | `Api\V1\ContactController@destroy` | `api.v1.contacts.destroy` | — | 204（本文なし） |

- 5本は `Route::prefix('v1')->name('api.v1.')` でまとめ、1本ずつ書く。`Route::apiResource()` は使わない（仕様にない PATCH も登録されるため）。
- Laravel 初期の `GET /api/user`（`auth:sanctum`）は消す（D27）。
- README の「API エンドポイント一覧」には、この表のメソッド・パスと概要を載せる。

## 応答の形

### 1件分（`ContactResource`）

| キー | 値 |
|---|---|
| `id` | お問い合わせの ID |
| `category` | `CategoryResource`（`id`、`content`） |
| `first_name` | 姓（D7） |
| `last_name` | 名 |
| `gender` | 数値。1:男性、2:女性、3:その他 |
| `email` | メールアドレス |
| `tel` | ハイフンなしの数字（文字列） |
| `address` | 住所 |
| `building` | 建物名。なければ `null` |
| `detail` | お問い合わせ内容 |
| `tags` | `TagResource`（`id`、`name`）の配列。なければ空の配列 |
| `created_at` / `updated_at` | ISO 8601 の日本時間（例: `2026-12-07T15:30:00+09:00`。`toIso8601String()`、D30） |

- キーの順は仕様の「API Resource構造」のとおり。
- `category` と `tags` は、コントローラーで `with()` / `load()` してからリソースに渡す。先読みしないと `preventLazyLoading` の例外になる。

### 本文の形

AP02〜AP04 は `{"data": 1件分}`。AP05 は本文なし。

AP01 は、ページネーターを `ContactResource::collection()` に渡した Laravel 標準の形（D30）。

```json
{
    "data": [{"id": 21, "category": {"id": 1, "content": "商品のお届けについて"}, "first_name": "山田", "...": "..."}],
    "links": {"first": "http://localhost/api/v1/contacts?page=1", "last": "...", "prev": null, "next": "..."},
    "meta": {"current_page": 1, "from": 1, "last_page": 2, "links": ["..."], "path": "http://localhost/api/v1/contacts", "per_page": 20, "to": 20, "total": 21}
}
```

- 仕様の `meta` の4項目（`current_page`、`last_page`、`per_page`、`total`）はすべて入る。
- `links` の URL には、検索条件と `per_page` を残す（`withQueryString()`）。

## エンドポイントごとの処理

### AP01 お問い合わせ一覧（`GET /api/v1/contacts`）

`Contact::with(['category', 'tags'])->search($request->validated())->latest()->latest('id')->paginate($request->validated('per_page'))->withQueryString()` を `ContactResource::collection()` で返す。

- 絞り込みは管理画面と同じ `Contact::scopeSearch()`（[screens.md](screens.md) の「PG05 管理画面」の検索条件）。並びも同じく新しい順（D17）。
- 管理画面との違い:

| 項目 | 管理画面 | API |
|---|---|---|
| `gender` | 0〜3。0 は絞り込まない | 1〜3。省略すると絞り込まない |
| `per_page` | なし（7件ずつ） | 1〜100。省略すると20（`Contact` の `$perPage`） |
| 条件が不正なとき | 条件なしの一覧に戻す（D14） | 422 |

- `page` は1以上の整数。省略すると1ページ目。最後のページより大きいと、`data` が空の 200 になる。

### AP02 お問い合わせ詳細（`GET /api/v1/contacts/{contact}`）

`new ContactResource($contact->load(['category', 'tags']))` を返す。

### AP03 お問い合わせ作成（`POST /api/v1/contacts`）

- `Contact::createWithTags($request->safe()->except('tag_ids'), $request->validated('tag_ids') ?? [])` で作り、`load(['category', 'tags'])` した `ContactResource` を 201 で返す（`->response()->setStatusCode(201)`）。
- 本文は JSON でもフォーム形式でもよい。項目は入力ページと同じ（[screens.md](screens.md) の「PG01」）で、`tel` はハイフンなしの数字、`tag_ids` はタグ ID の配列。

### AP04 お問い合わせ更新（`PUT /api/v1/contacts/{contact}`）

- `$contact->updateWithTags($request->safe()->except('tag_ids'), $request->validated('tag_ids') ?? [])` で更新し、`load(['category', 'tags'])` した `ContactResource` を 200 で返す。
- 本文は AP03 と同じで、すべての項目を送る（一部の項目だけは更新できない）。`tag_ids` を省略するか空にすると、タグはすべて外れる（D31）。

### AP05 お問い合わせ削除（`DELETE /api/v1/contacts/{contact}`）

`$contact->delete()` し、`response()->noContent()`（204）を返す。`contact_tag` は外部キーの CASCADE で消える。

## エラーの返し方

| 状況 | ステータス | 本文 |
|---|---|---|
| 入力・検索条件が不正（AP01・AP03・AP04） | 422 | Laravel 標準の形。`{"message": "姓を入力してください (and 7 more errors)", "errors": {"first_name": ["姓を入力してください"], ...}}`。メッセージは [validation.md](validation.md) |
| お問い合わせが見つからない（AP02・AP04・AP05） | 404 | `{"error": "お問い合わせが見つかりませんでした。"}` |
| 存在しないパス、使えないメソッド（PATCH など）、回数制限を超えた | 404・405・429 | Laravel 標準の JSON（`{"message": "..."}`、英語） |
| サーバー内部のエラー | 500 | Laravel 標準の JSON |

- `message` の「(and 7 more errors)」は英語のまま（`lang/ja.json` を作らないため。D16）。仕様の応答例も同じ形。
- `APP_DEBUG=true` の開発環境では、404・405・429・500 の JSON に `exception`・`file`・`line`・`trace` も入る（Laravel 標準）。

作り方:

- JSON で返す: `App\Exceptions\Handler` で `shouldReturnJson()` を上書きし、パスが `api/*` なら `true` を返す（D28）。Laravel 10 には `shouldRenderJsonWhen()` がないため。
- 404 の文言: `Handler::register()` の `renderable()` で返す。`ModelNotFoundException` は `renderable()` に届く前に `NotFoundHttpException` に変わるので、`NotFoundHttpException` を受け取り、パスが `api/*` で、元の例外（`getPrevious()`）が `Contact` の `ModelNotFoundException` のときだけ返す。管理画面の 404 は Laravel 標準のエラーページのまま（D18）。
- 日本語: `api` グループの先頭に置くミドルウェア `UnescapeUnicodeInJson` が、応答が `JsonResponse` なら `JSON_UNESCAPED_UNICODE` を足す（D29）。先頭に置くので、検証エラー（422）、ルートモデルバインディングの 404、回数制限の 429 にも効く。ルートが見つからない 404 には効かないが、その本文に日本語はない。

## 確認項目

HTTP で動作を確かめるときの手順。前提: Sail が起動していて、シーダーのデータ（categories と tags が5件ずつ、contacts が6件以上）がある。`curl -s -i` で `http://localhost` に送り、`Accept` ヘッダーは付けない（D28 も一緒に確かめるため）。JSON の本文は `-H 'Content-Type: application/json' -d '{...}'` で送る。

| ID | リクエスト | 期待する結果 |
|---|---|---|
| **一覧（AP01）** | | |
| API-01 | `GET /api/v1/contacts` | 200。`data` は20件以内で新しい順、各件に `category` と `tags` が入る。`meta` に `current_page`・`last_page`・`per_page`（20）・`total`。日本語がそのまま読める |
| API-02 | `GET /api/v1/contacts?per_page=5&page=2` | 200。`data` が5件以内、`meta.current_page` が2、`meta.per_page` が5。`links` の URL に `per_page=5` が残る |
| API-03 | 一覧にある1件の姓・性別・カテゴリ・作成日を、`keyword`・`gender`・`category_id`・`date` に入れて GET | 200。その1件が入り、どの件も4つの条件に合う |
| API-04 | `GET /api/v1/contacts?gender=0&category_id=999999&date=2026/12/07&per_page=101` | 422。`errors` に性別・カテゴリ・日付・`per_page` の日本語のメッセージ |
| **詳細（AP02）** | | |
| API-05 | 一覧にある ID で `GET /api/v1/contacts/{id}` | 200。`data` に全項目と `category`（`id`・`content`）、`tags`（`id`・`name` の配列）。`created_at` が `+09:00` 付き |
| API-06 | `GET /api/v1/contacts/999999` | 404。`{"error":"お問い合わせが見つかりませんでした。"}` |
| **作成（AP03）** | | |
| API-07 | 本文なしで `POST /api/v1/contacts` | 422。建物名・タグ以外の項目に「姓を入力してください」などのメッセージ |
| API-08 | 電話 `090-1234-5678`、性別 4、存在しないカテゴリ ID とタグ ID で POST（ほかは正しい値） | 422。電話番号・性別・カテゴリ・タグのメッセージ（仕様の g〜j） |
| API-09 | 正しい本文（`tag_ids` に2件）で POST | 201。作成した1件が返り、`tags` が2件。一覧の `meta.total` が1増える |
| **更新（AP04）** | | |
| API-10 | API-09 の ID に、姓を変え `tag_ids` を1件にした本文で PUT | 200。姓が変わり、`tags` が1件 |
| API-11 | API-09 の ID に、`tag_ids` を付けない本文で PUT | 200。`tags` が空 |
| API-12 | API-09 の ID に、メールを `test` にした本文で PUT / `PUT /api/v1/contacts/999999`（正しい本文） | 422 / 404 |
| **削除（AP05）** | | |
| API-13 | API-09 の ID に DELETE | 204、本文なし。同じ ID の GET が 404、一覧の `meta.total` が元に戻る |
| API-14 | `DELETE /api/v1/contacts/999999` | 404 |
| **そのほか** | | |
| API-15 | `GET /api/user` | 404（D27） |

- API-09〜API-13 は1件を作り、更新して、消す。終わると contacts と contact_tag の件数は元に戻る。
