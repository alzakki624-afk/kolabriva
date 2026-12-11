@if(request()->is('/'))
    @include('public.landing')
@elseif(request()->is('privacy', 'terms', 'guidelines', 'help'))
    @include('public.information')
@elseif(request()->is('account/closure', 'account/closure/received'))
    @include('public.closure')
@else
    @include('public.auth')
@endif
