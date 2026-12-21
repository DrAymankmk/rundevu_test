@extends('layout_new.mainlayout')
{{--@extends('includes_admin.mainlayout')--}}
@section('content')
<div class="page-wrapper">
	<div class="content">
		<div class="container-fluid">
			<div class="row">
				<div class="col-12">
					<div class="card">
						<div class="card-body">
							<h5 class="card-title mb-4">
								@lang('main.demo-request')
								({{ $demoRequests->count() }})</h5>

							@if(session('success'))
							<div class="alert alert-success">{{ session('success') }}</div>
							@endif

							<div class="table-responsive">
							<table id="demo-requests-table"
								class="table border-0 custom-table comman-table mb-0 w-100">
								<thead>
									<tr>
										<th>#</th>
										<th>@lang('main.name')
										</th>
										<th>@lang('main.clinic_name')
										</th>
										<th>@lang('main.email')
										</th>
										<th>@lang('main.phone')
										</th>
										<th>@lang('main.created_date')
										</th>
										@can('demo_requests.delete')
										<th>@lang('admin.options')
										</th>
										@endcan
									</tr>
								</thead>
								<tbody>
									@forelse($demoRequests as
									$index => $demoRequest)
									<tr>
										<td>{{ $index + 1 }}
										</td>
										<td>{{ $demoRequest->name }}
										</td>
										<td>{{ $demoRequest->clinic_name }}
										</td>
										<td>{{ $demoRequest->email }}
										</td>
										<td>{{ $demoRequest->phone }}
										</td>
										<td>{{ $demoRequest->created_at?->format('d M Y H:i') }}
										</td>
										@can('demo_requests.delete')
										<td>
											<form action="{{ route('demo-requests.destroy', $demoRequest->id) }}"
												method="POST" class="d-inline"
												onsubmit="return confirm(@json(__('admin.Are you sure you want to delete this?')));">
												@csrf
												@method('DELETE')
												<button type="submit" class="btn btn-sm btn-outline-danger">
													<i class="ti ti-trash me-1"></i>@lang('admin.delete')
												</button>
											</form>
										</td>
										@endcan
									</tr>
									@empty
									@endforelse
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
@endsection
@push('scripts')
<script>
$(document).ready(function() {
	var tableEl = $('#demo-requests-table');

	if ($.fn.DataTable.isDataTable(tableEl)) {
		tableEl.DataTable().destroy();
	}

	tableEl.DataTable({
		ordering: true,
		autoWidth: false,
		language: {
			emptyTable: @json(__('main.no_demo_requests_yet'))
		},
		columnDefs: [
			{ orderable: false, targets: -1 }
		]
	});
});
</script>
@endpush
