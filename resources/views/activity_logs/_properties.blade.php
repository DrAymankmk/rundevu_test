@php
    use App\Support\ActivityLogPresenter;

    $props = is_array($log->properties) ? $log->properties : [];
    $input = isset($props['input']) && is_array($props['input']) ? $props['input'] : [];
    $metaKeys = ['method', 'route', 'url', 'status', 'email'];
    $hasMeta = false;
    foreach ($metaKeys as $key) {
        if (array_key_exists($key, $props) && $props[$key] !== null && $props[$key] !== '') {
            $hasMeta = true;
            break;
        }
    }
@endphp

@if(! $hasMeta && $input === [])
    <p class="text-muted mb-0">{{ __('activity_logs.no_properties') }}</p>
@else
    @if($hasMeta)
        <div class="table-responsive mb-3">
            <table class="table table-sm table-bordered align-middle mb-0">
                <tbody>
                @foreach($metaKeys as $key)
                    @if(array_key_exists($key, $props) && $props[$key] !== null && $props[$key] !== '')
                        <tr>
                            <th style="width:220px;background:#f8fafc">{{ ActivityLogPresenter::propLabel($key) }}</th>
                            <td>{{ ActivityLogPresenter::formatValue($props[$key]) }}</td>
                        </tr>
                    @endif
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if($input !== [])
        <h6 class="mb-2">{{ __('activity_logs.submitted_data') }}</h6>
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle mb-0">
                <tbody>
                @foreach($input as $key => $value)
                    <tr>
                        <th style="width:220px;background:#f8fafc">{{ ActivityLogPresenter::fieldLabel((string) $key) }}</th>
                        <td>{{ ActivityLogPresenter::formatValue($value) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endif
