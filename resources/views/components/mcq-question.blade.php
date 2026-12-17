@props(['question'])

<div {{ $attributes->class(['mcq-rich-text']) }}>{!! Illuminate\Support\Str::markdown($question, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
