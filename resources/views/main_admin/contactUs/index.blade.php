@extends('layout_new.mainlayout')
@section('content')
    <div class="page-wrapper">
        <div class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="card-title mb-0">
                                        @lang('main.contact_us')
                                        ({{ $messages->count() }})
                                        @if($messages->where('is_read', false)->count() > 0)
                                            <span class="badge bg-danger ms-2">{{ $messages->where('is_read', false)->count() }} @lang('main.unread')</span>
                                        @endif
                                    </h5>
                                </div>

                                @if(session('success'))
                                    <div class="alert alert-success">{{ session('success') }}</div>
                                @endif

                                <div class="table-responsive">
                                    <table id="contact-us-table" class="table border-0 custom-table comman-table mb-0 w-100">
                                        <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>@lang('main.name')</th>
                                            <th>@lang('main.email')</th>
                                            <th>@lang('main.phone_number')</th>
                                            <th>@lang('main.your_message')</th>
                                            <th>@lang('admin.status')</th>
                                            <th>@lang('main.created_date')</th>
                                            <th>@lang('admin.options')</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($messages as $index => $message)
                                            <tr class="{{ $message->is_read ? '' : 'table-warning' }}">
                                                <td>{{ $index + 1 }}</td>
                                                <td>{{ $message->name }}</td>
                                                <td><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></td>
                                                <td>
                                                    @if($message->phone)
                                                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $message->phone) }}">{{ $message->phone }}</a>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td style="max-width: 280px; white-space: normal;">{{ Str::limit($message->message, 120) }}</td>
                                                <td>
                                                    @if($message->is_read)
                                                        <span class="badge bg-success">@lang('main.read')</span>
                                                        @if($message->readByClinic)
                                                            <small class="d-block text-muted mt-1">{{ $message->readByClinic->name }}</small>
                                                        @endif
                                                    @else
                                                        <span class="badge bg-danger">@lang('main.unread')</span>
                                                    @endif
                                                </td>
                                                <td>{{ $message->created_at?->format('d M Y H:i') }}</td>
                                                <td>
                                                    <div class="d-inline-flex align-items-center gap-1 flex-wrap">
                                                        <button type="button"
                                                                class="btn btn-sm btn-info"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#contactUsDetails{{ $message->id }}">
                                                            <i class="ti ti-eye me-1"></i>@lang('admin.view_details')
                                                        </button>
                                                        @can('contact_us.delete')
                                                            <form action="{{ route('contact-us.destroy', $message) }}" method="POST" class="d-inline"
                                                                  data-confirm="@lang('main.contact_us_delete_confirm')" onsubmit="return confirm(this.dataset.confirm)">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="@lang('admin.delete')">
                                                                    <i class="ti ti-trash"></i>
                                                                </button>
                                                            </form>
                                                        @endcan
                                                        @if(! $message->is_read && auth()->user()->can('contact_us.update'))
                                                            <form action="{{ route('contact-us.mark-read', $message) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                @method('PATCH')
                                                                <button type="submit" class="btn btn-sm btn-primary">
                                                                    @lang('main.mark_as_read')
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
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @foreach($messages as $message)
        <div class="modal fade" id="contactUsDetails{{ $message->id }}" tabindex="-1" aria-labelledby="contactUsDetailsLabel{{ $message->id }}" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="contactUsDetailsLabel{{ $message->id }}">
                            @lang('main.contact_us_details')
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('admin.close')"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="text-muted small mb-1">@lang('main.name')</div>
                                <div class="fw-semibold">{{ $message->name }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-muted small mb-1">@lang('main.email')</div>
                                <div>
                                    <a href="mailto:{{ $message->email }}">{{ $message->email }}</a>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-muted small mb-1">@lang('main.phone_number')</div>
                                <div>
                                    @if($message->phone)
                                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $message->phone) }}">{{ $message->phone }}</a>
                                    @else
                                        —
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-muted small mb-1">@lang('admin.status')</div>
                                <div>
                                    @if($message->is_read)
                                        <span class="badge bg-success">@lang('main.read')</span>
                                        @if($message->readByClinic)
                                            <small class="d-block text-muted mt-1">
                                                @lang('main.read_by'): {{ $message->readByClinic->name }}
                                            </small>
                                        @endif
                                    @else
                                        <span class="badge bg-danger">@lang('main.unread')</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-muted small mb-1">@lang('main.created_date')</div>
                                <div>{{ $message->created_at?->format('d M Y H:i') ?? '—' }}</div>
                            </div>
                            <div class="col-12">
                                <div class="text-muted small mb-1">@lang('main.your_message')</div>
                                <div class="border rounded p-3 bg-light" style="white-space: pre-wrap; word-break: break-word;">{{ $message->message }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        @if(! $message->is_read && auth()->user()->can('contact_us.update'))
                            <form action="{{ route('contact-us.mark-read', $message) }}" method="POST" class="me-auto">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-primary">
                                    @lang('main.mark_as_read')
                                </button>
                            </form>
                        @endif
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">@lang('admin.close')</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            var tableEl = $('#contact-us-table');

            if ($.fn.DataTable.isDataTable(tableEl)) {
                tableEl.DataTable().destroy();
            }

            tableEl.DataTable({
                order: [[6, 'desc']],
                language: Object.assign({}, (typeof languages !== 'undefined' && languages[language]) ? languages[language] : {}, {
                    emptyTable: @json(__('main.no_contact_us_yet'))
                })
            });
        });
    </script>
@endpush
