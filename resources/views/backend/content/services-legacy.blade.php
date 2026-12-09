@foreach (config('content.services.legacy_sections') as $section => $label)
    @continue(! array_key_exists($section, $content))
    @php $detail = old('sections.'.$section, $content[$section]); @endphp

    <details class="admin-form-block">
        <summary>{{ $label }} (existing content)</summary>
        <div class="admin-form-grid">
            <label class="admin-field">
                Eyebrow
                <input name="sections[{{ $section }}][eyebrow]" value="{{ $detail['eyebrow'] ?? '' }}" maxlength="80">
            </label>
            <label class="admin-field">
                Title
                <input name="sections[{{ $section }}][title]" value="{{ $detail['title'] ?? '' }}" maxlength="160">
            </label>

            @if ($section === 'offerings')
                @foreach ($detail['items'] ?? [] as $index => $item)
                    <label class="admin-field">
                        Service {{ $loop->iteration }} title
                        <input name="sections[{{ $section }}][items][{{ $index }}][title]" value="{{ $item['title'] ?? '' }}" maxlength="160">
                    </label>
                    <label class="admin-field admin-field--full">
                        Service {{ $loop->iteration }} description
                        <textarea name="sections[{{ $section }}][items][{{ $index }}][body]" rows="2" maxlength="1000">{{ $item['body'] ?? '' }}</textarea>
                    </label>
                @endforeach
            @else
                <label class="admin-field admin-field--full">
                    Lead
                    <textarea name="sections[{{ $section }}][lead]" rows="2" maxlength="1000">{{ $detail['lead'] ?? '' }}</textarea>
                </label>
                @foreach ($detail['points'] ?? [] as $index => $point)
                    <label class="admin-field">
                        Detail {{ $loop->iteration }}
                        <input name="sections[{{ $section }}][points][{{ $index }}]" value="{{ $point }}" maxlength="240">
                    </label>
                @endforeach
            @endif
        </div>
    </details>
@endforeach
