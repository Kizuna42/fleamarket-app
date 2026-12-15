<?php

namespace App\Http\Requests;

class ProfileRequest extends AddressRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'name' => 'required|string|max:255',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'name.required' => 'お名前を入力してください',
            'name.max' => 'お名前は255文字以内で入力してください',
            'avatar.image' => 'プロフィール画像は画像ファイルを選択してください',
            'avatar.mimes' => 'プロフィール画像はjpeg,png,jpg,gif形式のファイルを選択してください',
            'avatar.max' => 'プロフィール画像は2MB以下のファイルを選択してください',
        ];
    }
}
