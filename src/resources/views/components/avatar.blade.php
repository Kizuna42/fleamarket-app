@props(['user'])
<span class="avatar" aria-hidden="true">
    @if($user->avatar)
        <img alt="" loading="lazy" src="{{ asset('storage/avatars/'.basename($user->avatar)) }}">
    @else
        {{ mb_substr($user->name, 0, 1) }}
    @endif
</span>
