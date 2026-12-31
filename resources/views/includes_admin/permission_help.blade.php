{{--
    Info icon with a hover/focus card saying what a permission controls.
    Usage: @include('includes_admin.permission_help', ['name' => $child->name])
    Text comes from config/permissions_help.php.
--}}
@php($permHelp = \App\Support\PermissionCatalog::help($name))
@once
<style>
    /* Let the help card overflow the permission group card. */
    .perm-page .perm-group { overflow: visible; }
    .perm-page .perm-group-header { border-top-left-radius: inherit; border-top-right-radius: inherit; }
    .perm-page .perm-item { position: relative; }

    .perm-help { position: relative; flex-shrink: 0; align-self: flex-start; }
    .perm-help-btn {
        width: 24px; height: 24px; padding: 0; border: 0; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        background: transparent; color: #94a3b8; font-size: 14px; cursor: help;
        transition: color .15s, background .15s;
    }
    .perm-help-btn:hover, .perm-help-btn:focus-visible { color: #3557a8; background: #eef3ff; outline: none; }
    .perm-help-card {
        position: absolute; top: calc(100% + 6px); inset-inline-end: -6px; z-index: 30;
        width: min(300px, 80vw); padding: 12px 14px; border-radius: 10px;
        background: #1f2a44; color: #e5e7eb; font-size: 12.5px; line-height: 1.5; text-align: start;
        box-shadow: 0 10px 30px rgba(15, 23, 42, .25);
        opacity: 0; visibility: hidden; transform: translateY(-4px);
        transition: opacity .15s, transform .15s, visibility .15s;
        pointer-events: none;
    }
    .perm-help-card::before {
        content: ''; position: absolute; top: -5px; inset-inline-end: 13px;
        width: 10px; height: 10px; background: #1f2a44; transform: rotate(45deg);
    }
    .perm-help:hover .perm-help-card,
    .perm-help:focus-within .perm-help-card { opacity: 1; visibility: visible; transform: none; }
    .perm-help-card strong.perm-help-title { display: block; color: #fff; font-size: 13px; margin-bottom: 8px; }
    .perm-help-card dl { margin: 0; }
    .perm-help-card dt { color: #93c5fd; font-weight: 600; font-size: 11.5px; text-transform: uppercase; letter-spacing: .02em; }
    .perm-help-card dd { margin: 0 0 8px; color: #e5e7eb; }
    .perm-help-card dd:last-child { margin-bottom: 0; }
    .perm-help-card dt.is-note { color: #fcd34d; }
    @media (prefers-reduced-motion: reduce) { .perm-help-card { transition: none; } }
</style>
@endonce
@if($permHelp !== [])
@php($permHelpId = 'perm-help-'.\Illuminate\Support\Str::slug($name, '-'))
<span class="perm-help">
    <button type="button" class="perm-help-btn" aria-label="@lang('authz.help_title')" aria-describedby="{{ $permHelpId }}">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
    </button>
    <span class="perm-help-card" role="tooltip" id="{{ $permHelpId }}">
        <strong class="perm-help-title">@lang('authz.help_title')</strong>
        <dl>
            @foreach($permHelp as $section => $text)
                <dt class="{{ $section === 'note' ? 'is-note' : '' }}">@lang('authz.help_'.$section)</dt>
                <dd>{{ $text }}</dd>
            @endforeach
        </dl>
    </span>
</span>
@endif
