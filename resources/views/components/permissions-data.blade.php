{{-- The signed-in person's abilities in this school, for hiding buttons and menus ONLY. The server checks every action again. --}}
@if (\App\Support\Tenancy\Tenancy::check() && auth()->check())
    <script type="application/json" id="permissions-data">@json(auth()->user()->getAllPermissions()->pluck('name')->values())</script>
@endif
