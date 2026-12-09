<?php

namespace App\Http\Requests\Backend;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePageContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $page = (string) $this->route('page');

        $rules = [
            'sections' => ['required', 'array'],
            'sections.*' => ['array'],
        ];

        if ($page === 'services') {
            foreach (array_keys(config('content.services.legacy_sections')) as $section) {
                $prefix = "sections.{$section}";
                $rules[$prefix.'.eyebrow'] = ['nullable', 'string', 'max:80'];
                $rules[$prefix.'.title'] = ['nullable', 'string', 'max:160'];

                if ($section === 'offerings') {
                    $rules[$prefix.'.items'] = ['nullable', 'array'];
                    $rules[$prefix.'.items.*.title'] = ['nullable', 'string', 'max:160'];
                    $rules[$prefix.'.items.*.body'] = ['nullable', 'string', 'max:1000'];
                } else {
                    $rules[$prefix.'.lead'] = ['nullable', 'string', 'max:1000'];
                    $rules[$prefix.'.points'] = ['nullable', 'array'];
                    $rules[$prefix.'.points.*'] = ['nullable', 'string', 'max:240'];
                }
            }
        }

        return match ($page) {
            'home' => array_merge($rules, [
                'sections.hero.slides' => ['nullable', 'array'],
                'sections.hero.slides.*.title' => ['nullable', 'string', 'max:160'],
                'sections.hero.slides.*.accent' => ['nullable', 'string', 'max:160'],
                'sections.hero.slides.*.lead' => ['nullable', 'string', 'max:1000'],
                'sections.hero.trust' => ['nullable', 'array'],
                'sections.hero.trust.*' => ['nullable', 'string', 'max:160'],
                'sections.stats.items' => ['nullable', 'array'],
                'sections.stats.items.*.value' => ['nullable', 'integer', 'min:0', 'max:999999'],
                'sections.stats.items.*.suffix' => ['nullable', 'string', 'max:20'],
                'sections.stats.items.*.label' => ['nullable', 'string', 'max:160'],
                'sections.advantages.eyebrow' => ['nullable', 'string', 'max:80'],
                'sections.advantages.title' => ['nullable', 'string', 'max:160'],
                'sections.advantages.lead' => ['nullable', 'string', 'max:1000'],
                'sections.advantages.cards' => ['nullable', 'array'],
                'sections.advantages.cards.*.title' => ['nullable', 'string', 'max:160'],
                'sections.advantages.cards.*.body' => ['nullable', 'string', 'max:1000'],
            ]),
            'about' => array_merge($rules, [
                'sections.hero.eyebrow' => ['nullable', 'string', 'max:80'],
                'sections.hero.title' => ['nullable', 'string', 'max:160'],
                'sections.hero.lead' => ['nullable', 'string', 'max:1000'],
                'sections.story.eyebrow' => ['nullable', 'string', 'max:80'],
                'sections.story.title' => ['nullable', 'string', 'max:160'],
                'sections.story.paragraphs' => ['nullable', 'array'],
                'sections.story.paragraphs.*' => ['nullable', 'string', 'max:2000'],
                'sections.beliefs.eyebrow' => ['nullable', 'string', 'max:80'],
                'sections.beliefs.title' => ['nullable', 'string', 'max:160'],
                'sections.beliefs.items' => ['nullable', 'array'],
                'sections.beliefs.items.*.title' => ['nullable', 'string', 'max:160'],
                'sections.beliefs.items.*.body' => ['nullable', 'string', 'max:1000'],
                'sections.focus.eyebrow' => ['nullable', 'string', 'max:80'],
                'sections.focus.title' => ['nullable', 'string', 'max:160'],
                'sections.focus.lead' => ['nullable', 'string', 'max:1000'],
                'sections.focus.points' => ['nullable', 'array'],
                'sections.focus.points.*' => ['nullable', 'string', 'max:240'],
                'sections.cta.eyebrow' => ['nullable', 'string', 'max:80'],
                'sections.cta.title' => ['nullable', 'string', 'max:160'],
                'sections.cta.lead' => ['nullable', 'string', 'max:1000'],
            ]),
            'services' => array_merge($rules, [
                'sections.hero.badge' => ['nullable', 'string', 'max:120'],
                'sections.hero.title' => ['nullable', 'string', 'max:200'],
                'sections.hero.lead' => ['nullable', 'string', 'max:1000'],
                'sections.hero.primary_cta' => ['nullable', 'string', 'max:80'],
                'sections.hero.secondary_cta' => ['nullable', 'string', 'max:80'],
                'sections.core.eyebrow' => ['nullable', 'string', 'max:80'],
                'sections.core.title' => ['nullable', 'string', 'max:160'],
                'sections.core.lead' => ['nullable', 'string', 'max:1000'],
                'sections.core.cards' => ['nullable', 'array'],
                'sections.core.cards.*.icon' => ['nullable', 'string', 'max:40'],
                'sections.core.cards.*.title' => ['nullable', 'string', 'max:160'],
                'sections.core.cards.*.body' => ['nullable', 'string', 'max:1000'],
                'sections.core.cards.*.tags' => ['nullable', 'array'],
                'sections.core.cards.*.tags.*' => ['nullable', 'string', 'max:80'],
                'sections.stack.eyebrow' => ['nullable', 'string', 'max:80'],
                'sections.stack.title' => ['nullable', 'string', 'max:160'],
                'sections.stack.lead' => ['nullable', 'string', 'max:1000'],
                'sections.stack.groups' => ['nullable', 'array'],
                'sections.stack.groups.*.label' => ['nullable', 'string', 'max:80'],
                'sections.stack.groups.*.items' => ['nullable', 'array'],
                'sections.stack.groups.*.items.*' => ['nullable', 'string', 'max:80'],
                'sections.process.eyebrow' => ['nullable', 'string', 'max:80'],
                'sections.process.title' => ['nullable', 'string', 'max:160'],
                'sections.process.lead' => ['nullable', 'string', 'max:1000'],
                'sections.process.steps' => ['nullable', 'array'],
                'sections.process.steps.*.title' => ['nullable', 'string', 'max:160'],
                'sections.process.steps.*.body' => ['nullable', 'string', 'max:1000'],
                'sections.why.eyebrow' => ['nullable', 'string', 'max:80'],
                'sections.why.title' => ['nullable', 'string', 'max:160'],
                'sections.why.lead' => ['nullable', 'string', 'max:1000'],
                'sections.why.cards' => ['nullable', 'array'],
                'sections.why.cards.*.title' => ['nullable', 'string', 'max:160'],
                'sections.why.cards.*.body' => ['nullable', 'string', 'max:1000'],
                'sections.faq.eyebrow' => ['nullable', 'string', 'max:80'],
                'sections.faq.title' => ['nullable', 'string', 'max:160'],
                'sections.faq.lead' => ['nullable', 'string', 'max:1000'],
                'sections.faq.items' => ['nullable', 'array'],
                'sections.faq.items.*.question' => ['nullable', 'string', 'max:240'],
                'sections.faq.items.*.answer' => ['nullable', 'string', 'max:2000'],
                'sections.cta.eyebrow' => ['nullable', 'string', 'max:80'],
                'sections.cta.title' => ['nullable', 'string', 'max:160'],
                'sections.cta.lead' => ['nullable', 'string', 'max:1000'],
            ]),
            default => $rules,
        };
    }
}
