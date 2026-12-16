{{-- Photo gallery of a tour type, destination or travel style page. Include with: heading, photos [[image, alt]]. Nothing without photos. --}}
@if(!empty($photos))
<section class="bg-white py-16 sm:py-24" aria-labelledby="place-gallery-title">
    <div class="container-wide">
        <h2 id="place-gallery-title" class="text-heading">@heading($heading)</h2>
        <ul class="mt-10 grid grid-cols-2 gap-2 lg:grid-cols-3">
            @foreach($photos as $photo)
                <li><x-photo :base="$photo['image']" :alt="$photo['alt']" sizes="(min-width: 1024px) 33vw, 50vw" class="aspect-[4/3] w-full object-cover" /></li>
            @endforeach
        </ul>
    </div>
</section>
@endif
