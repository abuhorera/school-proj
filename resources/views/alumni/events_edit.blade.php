@extends('layouts.app')
@section('flash_handled', '1')

@section('title', 'Edit Event — Alumni')

@section('content')
<style>
    .ae-cover { width: 100%; aspect-ratio: 16/7; border-radius: 10px; object-fit: cover; background: var(--tpl-primary-soft); display: grid; place-items: center; color: var(--tpl-primary); font-size: 34px; margin-bottom: 10px; }
    .ae-pick { display: inline-block; border: 1px solid var(--tpl-border); border-radius: 999px; padding: 2px 10px; font-size: 12px; margin: 0 4px 6px 0; cursor: pointer; background: #fff; color: var(--tpl-text-2); }
    .ae-pick:hover { border-color: var(--tpl-primary-border); color: var(--tpl-primary); }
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

            <form action="{{ route('alumni.events.update', $event->id) }}" autocomplete="off" enctype="multipart/form-data" method="POST">
                @csrf
                @method('PUT')
                <div class="row">
                    <div class="col-lg-8">
                        {{-- Event Details --}}
                        <div class="tpl-card">
                            <div class="tpl-card-head">
                                <h5 class="tpl-card-title"><i class="fas fa-glass-cheers mr-1"></i> Edit event</h5>
                            </div>
                            <div class="tpl-card-body">
                                <div class="form-row">
                                    <div class="form-group col-md-8">
                                        <label>Title <span class="text-danger">*</span></label>
                                        <input class="form-control" maxlength="200" name="title" required="" type="text" value="{{ old('title', $event->title) }}"/>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label>Type</label>
                                        <select class="form-control" name="type">
                                            <option value="meet" {{ old('type', $event->type) == 'meet' ? 'selected' : '' }}>Alumni Meet</option>
                                            <option value="batch_reunion" {{ old('type', $event->type) == 'batch_reunion' ? 'selected' : '' }}>Batch Reunion</option>
                                            <option value="match" {{ old('type', $event->type) == 'match' ? 'selected' : '' }}>Alumni vs Students Match</option>
                                            <option value="lecture" {{ old('type', $event->type) == 'lecture' ? 'selected' : '' }}>Talk / Guest Lecture</option>
                                            <option value="other" {{ old('type', $event->type) == 'other' ? 'selected' : '' }}>Other</option>
                                        </select>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Starts <span class="text-danger">*</span></label>
                                        <input class="form-control" name="starts_at" required="" type="datetime-local" value="{{ old('starts_at', $event->starts_at->format('Y-m-d\TH:i')) }}"/>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Ends</label>
                                        <input class="form-control" name="ends_at" type="datetime-local" value="{{ old('ends_at', optional($event->ends_at)->format('Y-m-d\TH:i')) }}"/>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Venue</label>
                                        <input class="form-control" maxlength="255" name="venue" type="text" value="{{ old('venue', $event->venue) }}"/>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Google Maps link</label>
                                        <input class="form-control" maxlength="500" name="map_url" type="url" value="{{ old('map_url', $event->map_url) }}"/>
                                    </div>
                                    <div class="form-group col-12">
                                        <label>Online link <small class="text-muted">(for an online or hybrid event)</small></label>
                                        <input class="form-control" maxlength="500" name="online_url" type="url" value="{{ old('online_url', $event->online_url) }}"/>
                                    </div>
                                    <div class="form-group col-12 mb-0">
                                        <label>About the event</label>
                                        <textarea class="form-control" maxlength="5000" name="description" rows="5">{{ old('description', $event->description) }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Who & How Many --}}
                        <div class="tpl-card">
                            <div class="tpl-card-head">
                                <h5 class="tpl-card-title"><i class="fas fa-users mr-1"></i> Who and how many</h5>
                            </div>
                            <div class="tpl-card-body">
                                <div class="form-group">
                                    <label>Batches <small class="text-muted">(leave empty for all alumni)</small></label>
                                    <input class="form-control" id="ae-batches" maxlength="300" name="audience_batches" placeholder="e.g. 2026, 2027" type="text" value="{{ old('audience_batches', $event->audience_batches) }}"/>
                                    @if(isset($availableBatches) && count($availableBatches) > 0)
                                        <div class="mt-2">
                                            @foreach($availableBatches as $yb)
                                                <span class="ae-pick" onclick="pickBatch('{{ $yb }}')">+ {{ $yb }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                    <small class="text-muted">Shown on the event page. Anyone with the link can still reply — spouses, teachers, other batches.</small>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-4">
                                        <label>Capacity <small class="text-muted">(people, incl. guests)</small></label>
                                        <input class="form-control" max="100000" min="1" name="capacity" placeholder="No limit" type="number" value="{{ old('capacity', $event->capacity) }}"/>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label>Replies close on</label>
                                        <input class="form-control" name="rsvp_deadline" type="date" value="{{ old('rsvp_deadline', optional($event->rsvp_deadline)->format('Y-m-d')) }}"/>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label>Guests per person</label>
                                        <input class="form-control" max="10" min="0" name="max_guests" type="number" value="{{ old('max_guests', $event->max_guests) }}"/>
                                    </div>
                                </div>

                                <div class="custom-control custom-switch mb-3">
                                    <input class="custom-control-input" id="allow_guests" name="allow_guests" type="checkbox" value="1" {{ old('allow_guests', $event->allow_guests) ? 'checked' : '' }}/>
                                    <label class="custom-control-label" for="allow_guests">Alumni may bring guests (spouse, family)</label>
                                </div>

                                <div class="form-group mb-0">
                                    <label>Contribution note</label>
                                    <input class="form-control" maxlength="255" name="contribution_note" type="text" value="{{ old('contribution_note', $event->contribution_note) }}"/>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Right Column --}}
                    <div class="col-lg-4">
                        {{-- Cover Image --}}
                        <div class="tpl-card">
                            <div class="tpl-card-head">
                                <h5 class="tpl-card-title"><i class="fas fa-image mr-1"></i> Cover image</h5>
                            </div>
                            <div class="tpl-card-body">
                                @if($event->cover_image)
                                    <img src="{{ asset('storage/' . $event->cover_image) }}" class="ae-cover" id="ae-cover-img" alt=""/>
                                    <div class="ae-cover d-none" id="ae-cover-ph"><i class="fas fa-image"></i></div>
                                @else
                                    <div class="ae-cover" id="ae-cover-ph"><i class="fas fa-image"></i></div>
                                    <img alt="" class="ae-cover d-none" id="ae-cover-img"/>
                                @endif
                                <input accept="image/jpeg,image/png,image/webp" class="form-control-file" id="ae-cover-input" name="cover_image" type="file" onchange="previewCover(this)"/>
                                <small class="text-muted d-block mt-1">JPG, PNG or WebP, up to 4 MB. A wide photo works best.</small>
                            </div>
                        </div>

                        {{-- Visibility --}}
                        <div class="tpl-card">
                            <div class="tpl-card-head">
                                <h5 class="tpl-card-title"><i class="fas fa-globe mr-1"></i> Visibility</h5>
                            </div>
                            <div class="tpl-card-body">
                                <div class="custom-control custom-switch">
                                    <input class="custom-control-input" id="show_on_website" name="show_on_website" type="checkbox" value="1" {{ old('show_on_website', $event->show_on_website) ? 'checked' : '' }}/>
                                    <label class="custom-control-label" for="show_on_website">Show on the school website &amp; calendar</label>
                                </div>
                                <small class="text-muted d-block mt-2">Appears once the event is published. Parents do not see it in their calendar.</small>
                            </div>
                        </div>

                        <div class="d-flex" style="gap:8px">
                            <button class="btn tpl-btn-primary flex-fill" type="submit">
                                <i class="fas fa-save mr-1"></i> Save changes
                            </button>
                            <a class="btn tpl-btn-ghost" href="{{ route('alumni.events.show', $event->id) }}">Cancel</a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function pickBatch(year) {
    var inp = document.getElementById('ae-batches');
    var cur = inp.value.split(',').map(function(s){ return s.trim(); }).filter(Boolean);
    if (!cur.includes(year)) {
        cur.push(year);
        inp.value = cur.join(', ');
    }
}
function previewCover(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var ph = document.getElementById('ae-cover-ph');
            if (ph) ph.classList.add('d-none');
            var img = document.getElementById('ae-cover-img');
            img.src = e.target.result;
            img.classList.remove('d-none');
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endsection

