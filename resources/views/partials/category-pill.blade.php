@if($category)
    <a href="{{ route('category.show', $category) }}" class="pill relative z-10" style="color: {{ $category->accent }}; background: {{ $category->accent }}1a">
        <span class="h-1.5 w-1.5 rounded-full" style="background: {{ $category->accent }}"></span>{{ $category->name }}
    </a>
@endif
