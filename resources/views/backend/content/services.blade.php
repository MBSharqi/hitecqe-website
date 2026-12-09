@extends('layouts.backend')

@section('title', 'Services Content')
@section('eyebrow', 'Pages')
@section('heading', 'Services content')

@section('content')
    @php
        $hero = old('sections.hero', $content['hero'] ?? []);
        $core = old('sections.core', $content['core'] ?? []);
        $stack = old('sections.stack', $content['stack'] ?? []);
        $process = old('sections.process', $content['process'] ?? []);
        $why = old('sections.why', $content['why'] ?? []);
        $faq = old('sections.faq', $content['faq'] ?? []);
        $cta = old('sections.cta', $content['cta'] ?? []);
        $cards = \App\Models\PageContent::ensureCount($core['cards'] ?? [], 4, [
            'icon' => 'code',
            'title' => '',
            'body' => '',
            'tags' => ['', '', '', ''],
        ]);
        $groups = \App\Models\PageContent::ensureCount($stack['groups'] ?? [], 4, [
            'label' => '',
            'items' => ['', '', '', '', ''],
        ]);
        $steps = \App\Models\PageContent::ensureCount($process['steps'] ?? [], 5, ['title' => '', 'body' => '']);
        $whyCards = \App\Models\PageContent::ensureCount($why['cards'] ?? [], 4, ['title' => '', 'body' => '']);
        $faqItems = \App\Models\PageContent::ensureCount($faq['items'] ?? [], 5, ['question' => '', 'answer' => '']);
    @endphp

    <div class="admin-actions">
        <p class="admin-help">Edit Services page text. Page background stays under Site images → Services.</p>
    </div>

    <section class="admin-panel">
        <form method="POST" action="{{ route('admin.content.update', 'services') }}" class="admin-form">
            @csrf
            @method('PUT')

            <h2 class="admin-section-title">Hero</h2>
            <div class="admin-form-grid">
                <div class="admin-field admin-field--full"><label>Badge</label><input type="text" name="sections[hero][badge]" value="{{ $hero['badge'] ?? '' }}"></div>
                <div class="admin-field admin-field--full"><label>Title</label><input type="text" name="sections[hero][title]" value="{{ $hero['title'] ?? '' }}"></div>
                <div class="admin-field admin-field--full"><label>Lead</label><textarea name="sections[hero][lead]" rows="3">{{ $hero['lead'] ?? '' }}</textarea></div>
                <div class="admin-field"><label>Primary CTA</label><input type="text" name="sections[hero][primary_cta]" value="{{ $hero['primary_cta'] ?? '' }}"></div>
                <div class="admin-field"><label>Secondary CTA</label><input type="text" name="sections[hero][secondary_cta]" value="{{ $hero['secondary_cta'] ?? '' }}"></div>
            </div>

            <h2 class="admin-section-title">Core Services</h2>
            <div class="admin-form-grid">
                <div class="admin-field"><label>Eyebrow</label><input type="text" name="sections[core][eyebrow]" value="{{ $core['eyebrow'] ?? '' }}"></div>
                <div class="admin-field admin-field--full"><label>Title</label><input type="text" name="sections[core][title]" value="{{ $core['title'] ?? '' }}"></div>
                <div class="admin-field admin-field--full"><label>Lead</label><textarea name="sections[core][lead]" rows="2">{{ $core['lead'] ?? '' }}</textarea></div>
            </div>
            @foreach ($cards as $index => $card)
                @php $tags = \App\Models\PageContent::ensureCount($card['tags'] ?? [], 4, ''); @endphp
                <div class="admin-form-grid admin-form-block">
                    <div class="admin-field"><label>Card {{ $index + 1 }} icon</label><input type="text" name="sections[core][cards][{{ $index }}][icon]" value="{{ $card['icon'] ?? 'code' }}" placeholder="code, globe, design, support"></div>
                    <div class="admin-field"><label>Title</label><input type="text" name="sections[core][cards][{{ $index }}][title]" value="{{ $card['title'] ?? '' }}"></div>
                    <div class="admin-field admin-field--full"><label>Body</label><textarea name="sections[core][cards][{{ $index }}][body]" rows="2">{{ $card['body'] ?? '' }}</textarea></div>
                    @foreach ($tags as $tagIndex => $tag)
                        <div class="admin-field"><label>Tag {{ $tagIndex + 1 }}</label><input type="text" name="sections[core][cards][{{ $index }}][tags][{{ $tagIndex }}]" value="{{ $tag }}"></div>
                    @endforeach
                </div>
            @endforeach

            <h2 class="admin-section-title">Technology Stack</h2>
            <div class="admin-form-grid">
                <div class="admin-field"><label>Eyebrow</label><input type="text" name="sections[stack][eyebrow]" value="{{ $stack['eyebrow'] ?? '' }}"></div>
                <div class="admin-field admin-field--full"><label>Title</label><input type="text" name="sections[stack][title]" value="{{ $stack['title'] ?? '' }}"></div>
                <div class="admin-field admin-field--full"><label>Lead</label><textarea name="sections[stack][lead]" rows="2">{{ $stack['lead'] ?? '' }}</textarea></div>
            </div>
            @foreach ($groups as $index => $group)
                @php $items = \App\Models\PageContent::ensureCount($group['items'] ?? [], 5, ''); @endphp
                <div class="admin-form-grid admin-form-block">
                    <div class="admin-field"><label>Group {{ $index + 1 }} label</label><input type="text" name="sections[stack][groups][{{ $index }}][label]" value="{{ $group['label'] ?? '' }}"></div>
                    @foreach ($items as $itemIndex => $item)
                        <div class="admin-field"><label>Item {{ $itemIndex + 1 }}</label><input type="text" name="sections[stack][groups][{{ $index }}][items][{{ $itemIndex }}]" value="{{ $item }}"></div>
                    @endforeach
                </div>
            @endforeach

            <h2 class="admin-section-title">Process</h2>
            <div class="admin-form-grid">
                <div class="admin-field"><label>Eyebrow</label><input type="text" name="sections[process][eyebrow]" value="{{ $process['eyebrow'] ?? '' }}"></div>
                <div class="admin-field admin-field--full"><label>Title</label><input type="text" name="sections[process][title]" value="{{ $process['title'] ?? '' }}"></div>
                <div class="admin-field admin-field--full"><label>Lead</label><textarea name="sections[process][lead]" rows="2">{{ $process['lead'] ?? '' }}</textarea></div>
            </div>
            @foreach ($steps as $index => $step)
                <div class="admin-form-grid admin-form-block">
                    <div class="admin-field"><label>Step {{ $index + 1 }} title</label><input type="text" name="sections[process][steps][{{ $index }}][title]" value="{{ $step['title'] ?? '' }}"></div>
                    <div class="admin-field admin-field--full"><label>Body</label><textarea name="sections[process][steps][{{ $index }}][body]" rows="2">{{ $step['body'] ?? '' }}</textarea></div>
                </div>
            @endforeach

            <h2 class="admin-section-title">Why Choose Us</h2>
            <div class="admin-form-grid">
                <div class="admin-field"><label>Eyebrow</label><input type="text" name="sections[why][eyebrow]" value="{{ $why['eyebrow'] ?? '' }}"></div>
                <div class="admin-field admin-field--full"><label>Title</label><input type="text" name="sections[why][title]" value="{{ $why['title'] ?? '' }}"></div>
                <div class="admin-field admin-field--full"><label>Lead</label><textarea name="sections[why][lead]" rows="2">{{ $why['lead'] ?? '' }}</textarea></div>
            </div>
            @foreach ($whyCards as $index => $card)
                <div class="admin-form-grid admin-form-block">
                    <div class="admin-field"><label>Card {{ $index + 1 }} title</label><input type="text" name="sections[why][cards][{{ $index }}][title]" value="{{ $card['title'] ?? '' }}"></div>
                    <div class="admin-field admin-field--full"><label>Body</label><textarea name="sections[why][cards][{{ $index }}][body]" rows="2">{{ $card['body'] ?? '' }}</textarea></div>
                </div>
            @endforeach

            <h2 class="admin-section-title">FAQ</h2>
            <div class="admin-form-grid">
                <div class="admin-field"><label>Eyebrow</label><input type="text" name="sections[faq][eyebrow]" value="{{ $faq['eyebrow'] ?? '' }}"></div>
                <div class="admin-field admin-field--full"><label>Title</label><input type="text" name="sections[faq][title]" value="{{ $faq['title'] ?? '' }}"></div>
                <div class="admin-field admin-field--full"><label>Lead</label><textarea name="sections[faq][lead]" rows="2">{{ $faq['lead'] ?? '' }}</textarea></div>
            </div>
            @foreach ($faqItems as $index => $item)
                <div class="admin-form-grid admin-form-block">
                    <div class="admin-field admin-field--full"><label>Question {{ $index + 1 }}</label><input type="text" name="sections[faq][items][{{ $index }}][question]" value="{{ $item['question'] ?? '' }}"></div>
                    <div class="admin-field admin-field--full"><label>Answer</label><textarea name="sections[faq][items][{{ $index }}][answer]" rows="3">{{ $item['answer'] ?? '' }}</textarea></div>
                </div>
            @endforeach

            <h2 class="admin-section-title">CTA</h2>
            <div class="admin-form-grid">
                <div class="admin-field"><label>Eyebrow</label><input type="text" name="sections[cta][eyebrow]" value="{{ $cta['eyebrow'] ?? '' }}"></div>
                <div class="admin-field admin-field--full"><label>Title</label><input type="text" name="sections[cta][title]" value="{{ $cta['title'] ?? '' }}"></div>
                <div class="admin-field admin-field--full"><label>Lead</label><textarea name="sections[cta][lead]" rows="2">{{ $cta['lead'] ?? '' }}</textarea></div>
            </div>

            @include('backend.content.services-legacy', ['content' => $content])

            <div class="form-actions">
                <button type="submit" class="admin-btn">Save services content</button>
            </div>
        </form>
    </section>
@endsection
