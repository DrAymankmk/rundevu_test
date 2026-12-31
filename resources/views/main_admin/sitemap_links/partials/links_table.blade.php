@if($links->isEmpty())
    <div class="alert alert-info mb-0">{{ $emptyText }}</div>
@else
    <div class="table-responsive">
        <table class="table border-0 custom-table comman-table mb-0">
            <thead>
            <tr>
                <th>{{ __('sitemap_links.name') }}</th>
                <th>{{ __('sitemap_links.path') }}</th>
                <th>{{ __('sitemap_links.url_en') }}</th>
                <th>{{ __('sitemap_links.url_ar') }}</th>
                <th>{{ __('sitemap_links.changefreq') }}</th>
                <th>{{ __('sitemap_links.priority') }}</th>
                <th>{{ __('sitemap_links.lastmod') }}</th>
                <th>{{ __('sitemap_links.include_alternates') }}</th>
                <th>{{ __('sitemap_links.x_default_locale') }}</th>
                <th>{{ __('sitemap_links.sort_order') }}</th>
                <th>{{ __('sitemap_links.status') }}</th>
                <th>{{ __('admin.options') }}</th>
            </tr>
            </thead>
            <tbody>
            @foreach($links as $link)
                @php
                    $path = $link->isPage() ? $link->normalizedPath() : null;
                    $urlEn = $path ? (preg_match('/^https?:\/\//i', $path) ? $path : frontend_url($path, [], 'en')) : null;
                    $urlAr = $path ? (preg_match('/^https?:\/\//i', $path) ? $path : frontend_url($path, [], 'ar')) : null;
                    $xDefault = $link->x_default_locale ?: \App\Models\SitemapLink::X_DEFAULT_AUTO;
                    $xDefaultLabel = \App\Models\SitemapLink::xDefaultOptions()[$xDefault] ?? $xDefault;
                @endphp
                <tr>
                    <td class="fw-semibold">
                        {{ $link->title }}
                        @if($link->isGroup())
                            <span class="badge bg-light text-dark ms-1">{{ __('sitemap_links.type_group') }}</span>
                        @endif
                    </td>
                    <td>
                        @if($link->isGroup())
                            <span class="text-muted">{{ __('sitemap_links.no_path') }} ({{ $link->group_key }})</span>
                        @else
                            <code>{{ $link->path }}</code>
                        @endif
                    </td>
                    <td>
                        @if($urlEn)
                            <a href="{{ $urlEn }}" target="_blank" rel="noopener noreferrer" class="small">
                                {{ \Illuminate\Support\Str::limit($urlEn, 42) }}
                            </a>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>
                        @if($urlAr)
                            <a href="{{ $urlAr }}" target="_blank" rel="noopener noreferrer" class="small">
                                {{ \Illuminate\Support\Str::limit($urlAr, 42) }}
                            </a>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>{{ $link->changefreq }}</td>
                    <td>{{ number_format((float) $link->priority, 1) }}</td>
                    <td>
                        @if($link->lastmod)
                            {{ $link->lastmod->format('Y-m-d H:i') }}
                        @else
                            <span class="text-muted">auto</span>
                        @endif
                    </td>
                    <td>
                        @if($link->include_alternates)
                            <span class="badge bg-success-subtle text-success">ON</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary">OFF</span>
                        @endif
                    </td>
                    <td>{{ $xDefaultLabel }}</td>
                    <td>{{ $link->sort_order }}</td>
                    <td>
                        @can('sitemap_links.update')
                        <form action="{{ route('sitemap-links.toggle-status', $link->id) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm {{ $link->is_active ? 'btn-success' : 'btn-secondary' }}">
                                {{ $link->is_active ? __('sitemap_links.active') : __('sitemap_links.inactive') }}
                            </button>
                        </form>
                        @else
                        <span class="badge {{ $link->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $link->is_active ? __('sitemap_links.active') : __('sitemap_links.inactive') }}</span>
                        @endcan
                    </td>
                    <td>
                        <div class="d-flex gap-2">
                        @can('sitemap_links.update')
                        <a href="{{ route('sitemap-links.edit', $link->id) }}" class="btn btn-sm btn-outline-primary">
                            <i class="fa fa-pen-to-square"></i>
                        </a>
                        @endcan
                        @if(! $link->isGroup() && auth()->user()->can('sitemap_links.delete'))
                        <form action="{{ route('sitemap-links.destroy', $link->id) }}" method="POST" class="d-inline"
                              data-confirm="{{ __('sitemap_links.delete_confirm') }}" onsubmit="return confirm(this.dataset.confirm)">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('sitemap_links.delete') }}">
                                <i class="fa fa-trash-can"></i>
                            </button>
                        </form>
                        @endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
