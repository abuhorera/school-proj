{{-- Shows feedback for one form: pass ['form' => 'admission'|'contact'] --}}
@if (session('site_success') && session('site_form') === $form)
    <div class="alert alert-success"><i class="fa-solid fa-circle-check" style="margin-top:3px"></i><div>{{ session('site_success') }}</div></div>
@endif
@if (session('site_error') && old('form') === $form)
    <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation" style="margin-top:3px"></i><div>{{ session('site_error') }}</div></div>
@endif
@if ($errors->any() && old('form') === $form)
    <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation" style="margin-top:3px"></i><div>Please correct the highlighted fields and try again.</div></div>
@endif
