<?php

namespace App\Http\Requests;

use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExhibitionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'brand_name' => 'nullable|string|max:255',
            'description' => 'required|string|max:5000',
            'price' => 'required|integer|min:1|max:99999999',
            'condition' => ['required', 'string', Rule::in(array_keys(Item::CONDITION_NAMES))],
            'categories' => 'required|array|list|min:1|max:100',
            'categories.*' => 'bail|required|integer|distinct|exists:categories,id',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => '商品名を入力してください',
            'name.max' => '商品名は255文字以内で入力してください',
            'brand_name.max' => 'ブランド名は255文字以内で入力してください',
            'description.required' => '商品の説明を入力してください',
            'description.max' => '商品の説明は5000文字以内で入力してください',
            'price.required' => '価格を入力してください',
            'price.integer' => '価格は整数で入力してください',
            'price.min' => '価格は1円以上で入力してください',
            'price.max' => '価格は99,999,999円以下で入力してください',
            'condition.required' => '商品の状態を選択してください',
            'condition.in' => '商品の状態を確認してください',
            'categories.required' => 'カテゴリーを選択してください',
            'categories.*.*' => 'カテゴリーを確認してください',
            'image.required' => '商品画像を選択してください',
            'image.image' => '商品画像は画像ファイルを選択してください',
            'image.mimes' => '商品画像はjpeg,png,jpg,gif形式のファイルを選択してください',
            'image.max' => '商品画像は2MB以下のファイルを選択してください',
        ];
    }
}
