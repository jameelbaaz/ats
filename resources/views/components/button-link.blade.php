@props(['url'=>'/','active'=>false, 'icon'=>null, 'bgClass'=>'bg-blue-500' ,'hoverbgClass'=>'hover:bg-blue-600', 'textClass'=>'text-black','block'=>false])
<a
href="{{ $url}}"
    class="{{ $bgClass }} {{ $hoverbgClass }} {{ $textClass }} px-4 py-2 rounded hover:shadow-md transition duration-300 flex items-center justify-center space-x-2 {{ $block ? 'block' :'' }}"
    >
    @if($icon)
        <i class="fa fa-{{$icon }} mr-1"></i>
    @endif
    {{ $slot }}
</a>