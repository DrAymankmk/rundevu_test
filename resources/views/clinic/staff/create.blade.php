@extends('includes_admin.mainlayout')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <h3 class="page-title">@lang('authz.add_staff')</h3>
        </div>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('clinic.staff.store') }}">
                    @csrf
                    @include('clinic.staff._form', ['staff' => null])
                    <button type="submit" class="btn btn-primary">@lang('admin.Save')</button>
                    <a href="{{ route('clinic.staff.index') }}" class="btn btn-secondary">@lang('admin.Close')</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
