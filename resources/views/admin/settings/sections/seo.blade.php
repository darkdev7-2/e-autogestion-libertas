<div class="settings-panel-body">
    <form action="{{ route('admin.settings.index') }}" method="GET" class="row g-2 align-items-end mb-3">
        <input type="hidden" name="section" value="seo">
        <div class="col-sm">
            <label for="seo-page" class="form-label">{{ __('admin_settings.seo.page') }}</label>
            <select name="seo_page" id="seo-page" class="form-select">
                @foreach ($seoPages as $page => $route)
                    <option value="{{ $page }}" @selected($page === $seoPage)>{{ __('admin_settings.seo.pages.'.$page) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-auto">
            <button class="btn btn-outline-secondary" type="submit">{{ __('admin_settings.seo.open') }}</button>
        </div>
    </form>
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a class="btn btn-sm btn-outline-secondary" href="{{ route($seoPages[$seoPage]) }}">
            {{ __('admin_settings.seo.view') }} <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
        </a>
        <a class="btn btn-sm btn-outline-secondary" href="{{ url('/sitemap.xml') }}">{{ __('admin_settings.seo.sitemap') }}</a>
    </div>

    <form method="POST" action="{{ route('admin.settings.seo.update', ['page' => $seoPage]) }}">
        @csrf
        @method('PATCH')
        <p class="small text-muted" id="seo-default-help">{{ __('admin_settings.seo.default_help') }}</p>
        <div class="row g-4">
            @foreach ($seoDefaults as $locale => $defaults)
                <fieldset class="col-lg-6">
                    <legend class="h6 mb-3">{{ __('admin_settings.seo.languages.'.$locale) }}</legend>
                    @foreach (['title' => 180, 'description' => 500] as $field => $limit)
                        @php($key = "metadata.$locale.$field")
                        @php($id = "seo-$locale-$field")
                        <div class="mb-3">
                            <label for="{{ $id }}" class="form-label">{{ __('admin_settings.seo.'.$field) }}</label>
                            @if ($field === 'title')
                                <input type="text" id="{{ $id }}" name="metadata[{{ $locale }}][{{ $field }}]"
                                       class="form-control @error($key) is-invalid @enderror" maxlength="{{ $limit }}" lang="{{ $locale }}"
                                       value="{{ old($key, $seoOverrides[$locale][$field] ?? '') }}" placeholder="{{ $defaults[$field] }}"
                                       aria-describedby="seo-default-help{{ $errors->has($key) ? ' '.$id.'-error' : '' }}">
                            @else
                                <textarea id="{{ $id }}" name="metadata[{{ $locale }}][{{ $field }}]" rows="4"
                                          class="form-control @error($key) is-invalid @enderror" maxlength="{{ $limit }}" lang="{{ $locale }}"
                                          placeholder="{{ $defaults[$field] }}"
                                          aria-describedby="seo-default-help{{ $errors->has($key) ? ' '.$id.'-error' : '' }}">{{ old($key, $seoOverrides[$locale][$field] ?? '') }}</textarea>
                            @endif
                            @error($key)<div class="invalid-feedback" id="{{ $id }}-error">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </fieldset>
            @endforeach
        </div>
        <button class="btn btn-primary" type="submit">{{ __('admin_settings.seo.save') }}</button>
    </form>
</div>
