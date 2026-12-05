<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default error messages used by
    | the validator class. Some of these rules have multiple versions such
    | as the size rules. Feel free to tweak each of these messages here.
    |
    */

    'accepted' => ':attributeを承認してください',
    'accepted_if' => ':otherが:valueのときは、:attributeを承認してください',
    'active_url' => ':attributeは有効なURLで入力してください',
    'after' => ':attributeは:dateより後の日付で入力してください',
    'after_or_equal' => ':attributeは:date以降の日付で入力してください',
    'alpha' => ':attributeは文字のみで入力してください',
    'alpha_dash' => ':attributeは文字・数字・ハイフン・アンダースコアのみで入力してください',
    'alpha_num' => ':attributeは文字と数字のみで入力してください',
    'array' => ':attributeは配列で指定してください',
    'ascii' => ':attributeは半角英数字と記号のみで入力してください',
    'before' => ':attributeは:dateより前の日付で入力してください',
    'before_or_equal' => ':attributeは:date以前の日付で入力してください',
    'between' => [
        'array' => ':attributeは:min〜:max個で指定してください',
        'file' => ':attributeは:min〜:maxKBのファイルを指定してください',
        'numeric' => ':attributeは:min〜:maxの間で入力してください',
        'string' => ':attributeは:min〜:max文字で入力してください',
    ],
    'boolean' => ':attributeはtrueかfalseで指定してください',
    'can' => ':attributeに許可されていない値が含まれています',
    'confirmed' => ':attributeと一致しません',
    'current_password' => 'パスワードが正しくありません',
    'date' => ':attributeは正しい日付で入力してください',
    'date_equals' => ':attributeは:dateと同じ日付で入力してください',
    'date_format' => ':attributeは:formatの形式で入力してください',
    'decimal' => ':attributeは小数点以下:decimal桁で入力してください',
    'declined' => ':attributeを拒否してください',
    'declined_if' => ':otherが:valueのときは、:attributeを拒否してください',
    'different' => ':attributeと:otherには異なる値を入力してください',
    'digits' => ':attributeは:digits桁で入力してください',
    'digits_between' => ':attributeは:min〜:max桁で入力してください',
    'dimensions' => ':attributeの画像サイズが正しくありません',
    'distinct' => ':attributeに重複した値があります',
    'doesnt_end_with' => ':attributeの末尾に次の値は使えません: :values',
    'doesnt_start_with' => ':attributeの先頭に次の値は使えません: :values',
    'email' => ':attributeはメール形式で入力してください',
    'ends_with' => ':attributeの末尾は次のいずれかにしてください: :values',
    'enum' => ':attributeの値が不正です',
    'exists' => '選択された:attributeが存在しません',
    'extensions' => ':attributeは次のいずれかの拡張子のファイルを指定してください: :values',
    'file' => ':attributeはファイルを指定してください',
    'filled' => ':attributeを入力してください',
    'gt' => [
        'array' => ':attributeは:value個より多く指定してください',
        'file' => ':attributeは:valueKBより大きいファイルを指定してください',
        'numeric' => ':attributeは:valueより大きい値を入力してください',
        'string' => ':attributeは:value文字より多く入力してください',
    ],
    'gte' => [
        'array' => ':attributeは:value個以上指定してください',
        'file' => ':attributeは:valueKB以上のファイルを指定してください',
        'numeric' => ':attributeは:value以上の値を入力してください',
        'string' => ':attributeは:value文字以上で入力してください',
    ],
    'hex_color' => ':attributeは正しい16進数の色コードで入力してください',
    'image' => ':attributeは画像を指定してください',
    'in' => ':attributeの値が不正です',
    'in_array' => ':attributeは:otherに含まれる値で入力してください',
    'integer' => ':attributeは整数で入力してください',
    'ip' => ':attributeは正しいIPアドレスで入力してください',
    'ipv4' => ':attributeは正しいIPv4アドレスで入力してください',
    'ipv6' => ':attributeは正しいIPv6アドレスで入力してください',
    'json' => ':attributeは正しいJSON文字列で入力してください',
    'lowercase' => ':attributeは小文字で入力してください',
    'lt' => [
        'array' => ':attributeは:value個より少なく指定してください',
        'file' => ':attributeは:valueKBより小さいファイルを指定してください',
        'numeric' => ':attributeは:valueより小さい値を入力してください',
        'string' => ':attributeは:value文字より少なく入力してください',
    ],
    'lte' => [
        'array' => ':attributeは:value個以下で指定してください',
        'file' => ':attributeは:valueKB以下のファイルを指定してください',
        'numeric' => ':attributeは:value以下の値を入力してください',
        'string' => ':attributeは:value文字以下で入力してください',
    ],
    'mac_address' => ':attributeは正しいMACアドレスで入力してください',
    'max' => [
        'array' => ':attributeは:max個以下で指定してください',
        'file' => ':attributeは:maxKB以下のファイルを指定してください',
        'numeric' => ':attributeは:max以下の値を入力してください',
        'string' => ':attributeは:max文字以内で入力してください',
    ],
    'max_digits' => ':attributeは:max桁以下で入力してください',
    'mimes' => ':attributeは次の形式のファイルを指定してください: :values',
    'mimetypes' => ':attributeは次の形式のファイルを指定してください: :values',
    'min' => [
        'array' => ':attributeは:min個以上指定してください',
        'file' => ':attributeは:minKB以上のファイルを指定してください',
        'numeric' => ':attributeは:min以上の値を入力してください',
        'string' => ':attributeは:min文字以上で入力してください',
    ],
    'min_digits' => ':attributeは:min桁以上で入力してください',
    'missing' => ':attributeの項目は含めないでください',
    'missing_if' => ':otherが:valueのときは、:attributeの項目は含めないでください',
    'missing_unless' => ':otherが:valueでないときは、:attributeの項目は含めないでください',
    'missing_with' => ':valuesがあるときは、:attributeの項目は含めないでください',
    'missing_with_all' => ':valuesがすべてあるときは、:attributeの項目は含めないでください',
    'multiple_of' => ':attributeは:valueの倍数で入力してください',
    'not_in' => ':attributeの値が不正です',
    'not_regex' => ':attributeの形式が正しくありません',
    'numeric' => ':attributeは数値で入力してください',
    'password' => [
        'letters' => ':attributeには文字を1つ以上含めてください',
        'mixed' => ':attributeには大文字と小文字をそれぞれ1つ以上含めてください',
        'numbers' => ':attributeには数字を1つ以上含めてください',
        'symbols' => ':attributeには記号を1つ以上含めてください',
        'uncompromised' => 'この:attributeは過去に漏えいしたデータに含まれています。別の:attributeを入力してください',
    ],
    'present' => ':attributeの項目を含めてください',
    'present_if' => ':otherが:valueのときは、:attributeの項目を含めてください',
    'present_unless' => ':otherが:valueでないときは、:attributeの項目を含めてください',
    'present_with' => ':valuesがあるときは、:attributeの項目を含めてください',
    'present_with_all' => ':valuesがすべてあるときは、:attributeの項目を含めてください',
    'prohibited' => ':attributeは入力できません',
    'prohibited_if' => ':otherが:valueのときは、:attributeは入力できません',
    'prohibited_unless' => ':otherが:valuesのいずれかでないときは、:attributeは入力できません',
    'prohibits' => ':attributeを入力するときは、:otherは入力できません',
    'regex' => ':attributeの形式が正しくありません',
    'required' => ':attributeを入力してください',
    'required_array_keys' => ':attributeには次の項目を含めてください: :values',
    'required_if' => ':otherが:valueのときは、:attributeを入力してください',
    'required_if_accepted' => ':otherを承認したときは、:attributeを入力してください',
    'required_unless' => ':otherが:valuesのいずれかでないときは、:attributeを入力してください',
    'required_with' => ':valuesを入力したときは、:attributeも入力してください',
    'required_with_all' => ':valuesをすべて入力したときは、:attributeも入力してください',
    'required_without' => ':valuesを入力しないときは、:attributeを入力してください',
    'required_without_all' => ':valuesをどれも入力しないときは、:attributeを入力してください',
    'same' => ':attributeと:otherが一致しません',
    'size' => [
        'array' => ':attributeは:size個で指定してください',
        'file' => ':attributeは:sizeKBのファイルを指定してください',
        'numeric' => ':attributeは:sizeを入力してください',
        'string' => ':attributeは:size文字で入力してください',
    ],
    'starts_with' => ':attributeの先頭は次のいずれかにしてください: :values',
    'string' => ':attributeは文字列で入力してください',
    'timezone' => ':attributeは正しいタイムゾーンで入力してください',
    'unique' => 'その:attributeは既に使用されています',
    'uploaded' => ':attributeのアップロードに失敗しました',
    'uppercase' => ':attributeは大文字で入力してください',
    'url' => ':attributeは正しいURLで入力してください',
    'ulid' => ':attributeは正しいULIDで入力してください',
    'uuid' => ':attributeは正しいUUIDで入力してください',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */

    'custom' => [],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap our attribute placeholder
    | with something more reader friendly such as "E-Mail Address" instead
    | of "email". This simply helps us make our message more expressive.
    |
    */

    'attributes' => [],

];
