@props(['user'])
<x-field name="postal_code" label="郵便番号" :value="$user->postal_code" inputmode="numeric"
    autocomplete="postal-code" maxlength="7" pattern="[0-9]{7}" hint="ハイフンなしの7桁"/>
<x-field name="address" label="住所" :value="$user->address" maxlength="255" autocomplete="address-line1"/>
<x-field name="building_name" label="建物名・部屋番号" :value="$user->building_name" optional maxlength="255" autocomplete="address-line2"/>
