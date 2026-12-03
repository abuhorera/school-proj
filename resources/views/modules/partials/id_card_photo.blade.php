{{--
    The holder's photo.

    `students.photo` stores a path relative to public/, e.g. "uploads/students/x.jpg".
    The old card looked for `public_path('uploads/' . $photo)`, which resolves to
    public/uploads/uploads/students/x.jpg and so never existed: no card ever printed a
    photo, however many students had one on file, and every card silently showed the
    initial instead. The URL is now resolved once in the controller, against the file
    that is actually there.
--}}
@if(!empty($card['photo']))
    <div class="card-photo">
        <img src="{{ $card['photo'] }}" alt="{{ $card['name'] ?? 'Card holder' }}">
    </div>
@else
    <div class="card-photo card-photo-missing">
        <span>{{ $card['initial'] }}</span>
        <small>No photo</small>
    </div>
@endif
