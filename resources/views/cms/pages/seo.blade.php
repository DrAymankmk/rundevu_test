@extends('layout_new.mainlayout')

@section('content')
<div class="page-wrapper" style="padding:20px">
	<div class="row">
		<div class="col-12">
			<div class="page-title-box"
				style="display: flex; justify-content: space-between; align-items: center;">
				<div>
					<h4 class="page-title mb-1">{{ __('seo.edit_seo') }}</h4>
					<p class="text-muted mb-0">{{ $page->name }} ({{ $page->slug }})</p>
				</div>
				<a href="{{ route('cms.pages.index') }}" class="btn btn-outline-secondary">
					{{ __('cms.back') }}
				</a>
			</div>
		</div>
	</div>

	@if($errors->any())
	<div class="alert alert-danger">
		<ul class="mb-0">
			@foreach($errors->all() as $error)
			<li>{{ $error }}</li>
			@endforeach
		</ul>
	</div>
	@endif

	@include('components.seo-form', [
		'languages' => $languages,
		'seo' => $page->seoMeta,
		'formAction' => route('cms.pages.seo.update', $page->id),
		'submitLabel' => __('seo.save_seo'),
		'instanceId' => 'cms_page_seo_' . $page->id,
	])
</div>
@endsection
