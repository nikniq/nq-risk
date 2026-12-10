<div class="eyebrow">Admin</div>
<nav class="tabs" style="margin-top:14px" aria-label="Admin sections">
    <a href="{{ route('admin.dashboard') }}" @class(['on' => request()->routeIs('admin.dashboard')])>Overview</a>
    <a href="{{ route('admin.users') }}" @class(['on' => request()->routeIs('admin.users*')])>Users</a>
    <a href="{{ route('admin.games') }}" @class(['on' => request()->routeIs('admin.games*')])>Campaigns</a>
</nav>
@if (session('status'))<div class="status" style="margin-bottom:14px">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="errors" style="margin-bottom:14px"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
