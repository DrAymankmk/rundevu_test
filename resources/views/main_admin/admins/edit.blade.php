<?php $page = 'platform-admins'; ?>
@extends('layout_new.mainlayout')
@section('content')
<div class="page-wrapper">
    <div class="content">
        <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
            <h4 class="fw-bold mb-0">@lang('authz.edit_admin')</h4>
            <a href="{{ route('users') }}" class="btn btn-light">@lang('admin.Close')</a>
        </div>

        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('update-user', $user->id) }}">
                    @csrf
                    @include('main_admin.admins._form', ['user' => $user])
                    <button type="submit" class="btn btn-primary">@lang('admin.Update')</button>
                    <a href="{{ route('users') }}" class="btn btn-secondary">@lang('admin.Close')</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
