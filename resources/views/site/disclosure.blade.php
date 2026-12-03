@extends('site.layout')
@section('title', $site('pages.disclosure.hero.title'))
@php
    $d = $site('disclosure');
    $P = $site('pages.disclosure');
    $T = $P['titles'];
    $docs = collect($d['documents']);
    $icons = ['recognition' => 'fa-building-columns', 'certificates' => 'fa-certificate', 'udise' => 'fa-id-card', 'infrastructure' => 'fa-school', 'teachers' => 'fa-chalkboard-user', 'other' => 'fa-folder-open'];
    $tables = ['recognition' => 'general', 'udise' => 'udise', 'infrastructure' => 'infrastructure', 'teachers' => 'teachers'];
    $blocks = array_filter(array_keys($icons), fn ($k) => $site->on('disclosure.' . $k));
@endphp

@section('content')
@include('site.partials.page-hero', ['page' => 'disclosure'])

<section class="section">
    <div class="container disc-layout">
        <aside class="disc-nav" data-reveal="left">
            @foreach ($blocks as $id)
                <a href="#{{ $id }}"><i class="fa-solid {{ $icons[$id] }}"></i>{{ $T[$id] }}</a>
            @endforeach
        </aside>
        <div>
            @foreach ($blocks as $id)
                <div class="disc-block" id="{{ $id }}" data-reveal="up">
                    <h2><i class="fa-solid {{ $icons[$id] }}"></i> {{ $T[$id] }}</h2>
                    @if (isset($tables[$id]))
                        <div class="table-wrap"><table class="data-table"><tbody>
                            @foreach ($d[$tables[$id]] as $row)<tr><td>{{ $row['label'] }}</td><td>{{ $row['value'] }}</td></tr>@endforeach
                        </tbody></table></div>
                    @else
                        <div class="doc-grid" style="grid-template-columns:repeat(2,1fr)">
                            @foreach ($id === 'certificates' ? $docs->whereIn('group', ['Recognition', 'Certificates']) : $docs->whereNotIn('group', ['Recognition', 'Certificates']) as $doc)
                                @include('site.partials.doc-card', ['doc' => $doc])
                            @endforeach
                        </div>
                        @if ($id === 'other' && $P['note'])
                            <div class="note"><i class="fa-solid fa-circle-info"></i><div>{{ $P['note'] }}</div></div>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
