@extends('includes_admin.mainlayout')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="page-header">
            <h3 class="page-title">@lang('authz.edit_staff')</h3>
        </div>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('clinic.staff.update', $staff->id) }}">
                    @csrf
                    @method('PUT')
                    @include('clinic.staff._form', ['staff' => $staff])
                    <button type="submit" class="btn btn-primary">@lang('admin.Update')</button>
                    <a href="{{ route('clinic.staff.index') }}" class="btn btn-secondary">@lang('admin.Close')</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
