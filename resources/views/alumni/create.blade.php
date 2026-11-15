@extends('layouts.app')
@section('flash_handled', '1')

@section('title', 'Add Alumnus — Alumni')

@section('content')
<style>
    .al-ph-wrap { margin: 4px 0 12px; }
    .al-ph { width: 120px; height: 120px; border-radius: 50%; object-fit: cover; margin: 0 auto; display: block; border: 3px solid var(--tpl-primary-soft); }
    .al-ph-txt { display: grid; place-items: center; background: var(--tpl-primary-soft); color: var(--tpl-primary); font-size: 36px; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif; }
</style>

<div class="content-wrapper">
    @include('alumni._nav')

    <div class="content mt-3">
        <div class="container-fluid">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('alumni.store') }}" autocomplete="off" enctype="multipart/form-data" method="POST">
                @csrf
                <div class="row">
                    <div class="col-lg-8">
                        {{-- Pupil Details --}}
                        <div class="tpl-card">
                            <div class="tpl-card-head">
                                <h5 class="tpl-card-title"><i class="fas fa-id-card mr-1"></i> Add a former pupil</h5>
                            </div>
                            <div class="tpl-card-body">
                                <div class="form-row">
                                    <div class="form-group col-md-8">
                                        <label>Full name <span class="text-danger">*</span></label>
                                        <input class="form-control" maxlength="255" name="full_name" required="" type="text" value="{{ old('full_name') }}"/>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label>Gender</label>
                                        <select class="form-control" name="gender">
                                            <option value="">—</option>
                                            <option value="Male" {{ old('gender') == 'Male' ? 'selected' : '' }}>Male</option>
                                            <option value="Female" {{ old('gender') == 'Female' ? 'selected' : '' }}>Female</option>
                                            <option value="Other" {{ old('gender') == 'Other' ? 'selected' : '' }}>Other</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-4">
                                        <label>Admission no.</label>
                                        <input class="form-control" maxlength="60" name="admission_no" type="text" value="{{ old('admission_no') }}"/>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label>Batch year <small class="text-muted">(year they left)</small></label>
                                        <input class="form-control" max="2035" min="1900" name="batch_year" type="number" value="{{ old('batch_year', date('Y')) }}"/>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label>Session label <small class="text-muted">(e.g. 2026-2027)</small></label>
                                        <input class="form-control" maxlength="60" name="batch_label" type="text" value="{{ old('batch_label') }}"/>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Last Class</label>
                                        <input class="form-control" maxlength="100" name="last_class_name" type="text" value="{{ old('last_class_name') }}" placeholder="e.g. Class X"/>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Last Section</label>
                                        <input class="form-control" maxlength="100" name="last_section_name" type="text" value="{{ old('last_section_name') }}" placeholder="e.g. A"/>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Date of birth</label>
                                        <input class="form-control" name="date_of_birth" type="date" value="{{ old('date_of_birth') }}"/>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Contact Details --}}
                        <div class="tpl-card">
                            <div class="tpl-card-head">
                                <h5 class="tpl-card-title"><i class="fas fa-address-book mr-1"></i> Contact</h5>
                            </div>
                            <div class="tpl-card-body">
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label>Phone</label>
                                        <input class="form-control" inputmode="tel" maxlength="30" name="phone" type="text" value="{{ old('phone') }}"/>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Email</label>
                                        <input class="form-control" maxlength="255" name="email" type="email" value="{{ old('email') }}"/>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label>City</label>
                                        <input class="form-control" maxlength="100" name="city" type="text" value="{{ old('city') }}"/>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label>State</label>
                                        <input class="form-control" maxlength="100" name="state" type="text" value="{{ old('state') }}"/>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label>Country</label>
                                        <input class="form-control" maxlength="100" name="country" type="text" value="{{ old('country', 'India') }}"/>
                                    </div>
                                    <div class="form-group col-12 mb-0">
                                        <label>Address</label>
                                        <textarea class="form-control" maxlength="1000" name="address" rows="2">{{ old('address') }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Life After School --}}
                        <div class="tpl-card">
                            <div class="tpl-card-head">
                                <h5 class="tpl-card-title"><i class="fas fa-briefcase mr-1"></i> Life after school</h5>
                            </div>
                            <div class="tpl-card-body">
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label>Occupation</label>
                                        <input class="form-control" maxlength="150" name="occupation" placeholder="e.g. Software engineer, Doctor, Student" type="text" value="{{ old('occupation') }}"/>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Organisation</label>
                                        <input class="form-control" maxlength="150" name="organisation" type="text" value="{{ old('organisation') }}"/>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Designation</label>
                                        <input class="form-control" maxlength="150" name="designation" type="text" value="{{ old('designation') }}"/>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Industry</label>
                                        <input class="form-control" maxlength="100" name="industry" type="text" value="{{ old('industry') }}"/>
                                    </div>
                                    <div class="form-group col-12">
                                        <label>Higher education</label>
                                        <textarea class="form-control" maxlength="2000" name="higher_education" placeholder="e.g. B.Tech, IIT Delhi (2019–2023)" rows="2">{{ old('higher_education') }}</textarea>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>LinkedIn</label>
                                        <input class="form-control" maxlength="255" name="social_links[linkedin]" placeholder="https://linkedin.com/in/…" type="url" value="{{ old('social_links.linkedin') }}"/>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Facebook</label>
                                        <input class="form-control" maxlength="255" name="social_links[facebook]" placeholder="https://facebook.com/…" type="url" value="{{ old('social_links.facebook') }}"/>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Instagram</label>
                                        <input class="form-control" maxlength="255" name="social_links[instagram]" placeholder="https://instagram.com/…" type="url" value="{{ old('social_links.instagram') }}"/>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>X / Twitter</label>
                                        <input class="form-control" maxlength="255" name="social_links[twitter]" placeholder="https://x.com/…" type="url" value="{{ old('social_links.twitter') }}"/>
                                    </div>
                                    <div class="form-group col-md-12">
                                        <label>Website</label>
                                        <input class="form-control" maxlength="255" name="social_links[website]" placeholder="https://" type="url" value="{{ old('social_links.website') }}"/>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Right Column --}}
                    <div class="col-lg-4">
                        {{-- Photo --}}
                        <div class="tpl-card">
                            <div class="tpl-card-head">
                                <h5 class="tpl-card-title"><i class="fas fa-camera mr-1"></i> Photo</h5>
                            </div>
                            <div class="tpl-card-body text-center">
                                <div class="al-ph-wrap">
                                    <div class="al-ph al-ph-txt" id="al-ph-txt">?</div>
                                    <img alt="" class="al-ph d-none" id="al-ph-img"/>
                                </div>
                                <label class="btn tpl-btn-ghost btn-sm mb-1" for="al-ph-input" style="cursor:pointer">
                                    <i class="fas fa-upload mr-1"></i> Upload photo
                                </label>
                                <input accept="image/jpeg,image/png,image/webp" class="d-none" id="al-ph-input" name="photo" type="file" onchange="previewPhoto(this)"/>
                                <div class="small text-muted" id="al-ph-name"></div>
                                <div class="small text-muted mt-2">JPG, PNG or WebP, up to 2 MB.</div>
                            </div>
                        </div>

                        {{-- Consent --}}
                        <div class="tpl-card">
                            <div class="tpl-card-head">
                                <h5 class="tpl-card-title"><i class="fas fa-shield-alt mr-1"></i> Consent</h5>
                            </div>
                            <div class="tpl-card-body">
                                <p class="small text-muted">Record only what the alumnus has agreed to. Each change is stamped with the date.</p>
                                <div class="custom-control custom-switch mb-2">
                                    <input checked="" class="custom-control-input" id="consent_contact" name="consent_contact" type="checkbox" value="1"/>
                                    <label class="custom-control-label" for="consent_contact">May be contacted by the school</label>
                                </div>
                                <div class="custom-control custom-switch mb-2">
                                    <input class="custom-control-input" id="consent_directory" name="consent_directory" type="checkbox" value="1"/>
                                    <label class="custom-control-label" for="consent_directory">May be listed in the alumni directory</label>
                                </div>
                                <div class="custom-control custom-switch">
                                    <input class="custom-control-input" id="consent_showcase" name="consent_showcase" type="checkbox" value="1"/>
                                    <label class="custom-control-label" for="consent_showcase">May be featured as an achiever</label>
                                </div>
                            </div>
                        </div>

                        {{-- Staff Notes --}}
                        <div class="tpl-card">
                            <div class="tpl-card-head">
                                <h5 class="tpl-card-title"><i class="fas fa-sticky-note mr-1"></i> Notes</h5>
                            </div>
                            <div class="tpl-card-body">
                                <textarea class="form-control" maxlength="2000" name="notes" placeholder="Visible to staff only" rows="4">{{ old('notes') }}</textarea>
                            </div>
                        </div>

                        <div class="d-flex" style="gap:8px">
                            <button class="btn tpl-btn-primary flex-fill" type="submit">
                                <i class="fas fa-save mr-1"></i> Add to register
                            </button>
                            <a class="btn tpl-btn-ghost" href="{{ route('alumni.index') }}">Cancel</a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('al-ph-txt').classList.add('d-none');
            var img = document.getElementById('al-ph-img');
            img.src = e.target.result;
            img.classList.remove('d-none');
            document.getElementById('al-ph-name').textContent = input.files[0].name;
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endsection

