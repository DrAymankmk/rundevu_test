@extends('includes_admin.mainlayout')
@section('content')
<div class="page-body">
    <div class="container-fluid">
        <h3 class="my-4">{{ __('offer_requests.title') }} ({{ $requests->total() }})</h3>
        <div class="card"><div class="card-body">
            <div class="table-responsive"><table class="table table-bordered">
                <thead><tr>
                    <th>#</th><th>{{ __('offer_requests.offer') }}</th>
                    <th>{{ __('offer_requests.patient') }}</th><th>{{ __('offer_requests.phone') }}</th>
                    <th>{{ __('offer_requests.date') }}</th><th>{{ __('offer_requests.whatsapp') }}</th>
                </tr></thead>
                <tbody>
                @forelse($requests as $item)
                    <tr><td>{{ $item->id }}</td><td>{{ $item->offer_title }}</td>
                        <td>{{ $item->patient_name }}</td><td dir="ltr">{{ $item->patient_phone }}</td>
                        <td>{{ $item->created_at->format('Y-m-d H:i') }}</td>
                        <td>{{ __('offer_requests.'.$item->whatsapp_status) }}</td></tr>
                @empty
                    <tr><td colspan="6" class="text-center">{{ __('offer_requests.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
            {{ $requests->links() }}
        </div></div>
    </div>
</div>
@endsection
