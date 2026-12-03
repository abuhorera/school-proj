{{--
    Enquiry / contact form. Submissions are saved to the ERP as Admission Enquiries
    (source "Website" or "Website Contact"). Params: form = admission|contact, anchor = section id.
--}}
@php
    $form = $form ?? 'admission';
    $isAdm = $form === 'admission';
    $mine = old('form') === $form;
    $v = fn ($k) => $mine ? old($k) : '';
    $bad = fn ($k) => $mine && $errors->has($k) ? 'invalid' : '';
    $uid = $form . '-' . ($anchor ?? 'f');
@endphp
<form method="POST" action="{{ route('site.enquire') }}" data-validate novalidate>
    @csrf
    <input type="hidden" name="form" value="{{ $form }}">
    <input type="hidden" name="anchor" value="{{ $anchor ?? ($isAdm ? 'apply' : 'contact-form') }}">
    <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
    @include('site.partials.alerts', ['form' => $form])
    <div class="form-grid">
        @if ($isAdm)
            <div class="field {{ $bad('student_name') }}">
                <label for="{{ $uid }}-student">Student's Name <em>*</em></label>
                <input id="{{ $uid }}-student" name="student_name" required maxlength="120" value="{{ $v('student_name') }}" placeholder="Child's full name">
                <i class="fa-solid fa-child f-icon"></i>
                @if ($mine) @error('student_name')<span class="err">{{ $message }}</span>@enderror @endif
            </div>
        @endif
        <div class="field {{ $bad('parent_name') }} {{ $isAdm ? '' : '' }}">
            <label for="{{ $uid }}-parent">{{ $isAdm ? 'Parent / Guardian Name' : 'Your Name' }} <em>*</em></label>
            <input id="{{ $uid }}-parent" name="parent_name" required maxlength="120" value="{{ $v('parent_name') }}" placeholder="Full name">
            <i class="fa-solid fa-user f-icon"></i>
            @if ($mine) @error('parent_name')<span class="err">{{ $message }}</span>@enderror @endif
        </div>
        <div class="field {{ $bad('phone') }}">
            <label for="{{ $uid }}-phone">Mobile Number <em>*</em></label>
            <input id="{{ $uid }}-phone" type="tel" name="phone" required maxlength="20" value="{{ $v('phone') }}" placeholder="10-digit mobile number">
            <i class="fa-solid fa-phone f-icon"></i>
            @if ($mine) @error('phone')<span class="err">{{ $message }}</span>@enderror @endif
        </div>
        <div class="field {{ $bad('email') }}">
            <label for="{{ $uid }}-email">Email Address</label>
            <input id="{{ $uid }}-email" type="email" name="email" maxlength="150" value="{{ $v('email') }}" placeholder="name@example.com">
            <i class="fa-solid fa-envelope f-icon"></i>
            @if ($mine) @error('email')<span class="err">{{ $message }}</span>@enderror @endif
        </div>
        @if ($isAdm)
            <div class="field {{ $bad('class') }}">
                <label for="{{ $uid }}-class">Class Applying For <em>*</em></label>
                <select id="{{ $uid }}-class" name="class" required>
                    <option value="">Select class</option>
                    @foreach ($site('classes_list') as $c)
                        <option value="{{ $c }}" @selected($v('class') === $c)>{{ $c }}</option>
                    @endforeach
                </select>
                <i class="fa-solid fa-graduation-cap f-icon"></i>
            </div>
        @else
            <div class="field {{ $bad('subject') }} full">
                <label for="{{ $uid }}-subject">Subject</label>
                <input id="{{ $uid }}-subject" name="subject" maxlength="150" value="{{ $v('subject') }}" placeholder="What is this about?">
                <i class="fa-solid fa-tag f-icon"></i>
            </div>
        @endif
        <div class="field full {{ $bad('message') }}">
            <label for="{{ $uid }}-msg">{{ $isAdm ? 'Message / Questions' : 'Your Message' }} @unless($isAdm)<em>*</em>@endunless</label>
            <textarea id="{{ $uid }}-msg" name="message" maxlength="2000" @unless($isAdm) required @endunless placeholder="{{ $isAdm ? 'Previous school, transport need, preferred visit time…' : 'Write your message here…' }}">{{ $v('message') }}</textarea>
        </div>
        <div class="full">
            <button type="submit" class="btn btn-navy" style="width:100%;justify-content:center">{{ $isAdm ? 'Submit Enquiry' : 'Send Message' }} <i class="fa-solid fa-paper-plane"></i></button>
            <p style="font-size:13px;margin:12px 0 0;text-align:center"><i class="fa-solid fa-lock" style="color:var(--green)"></i> Your details are used only to respond to you.</p>
        </div>
    </div>
</form>
