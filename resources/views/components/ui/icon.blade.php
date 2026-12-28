@props(['name', 'class' => 'size-[18px]'])
<span {{ $attributes->class(['inline-block shrink-0', $class]) }}>{!! file_get_contents(resource_path("icons/$name.svg")) !!}</span>
