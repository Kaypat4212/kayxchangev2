@if(isset($managedPageCopy) && ($managedPageCopy->headline || $managedPageCopy->intro || $managedPageCopy->body))
<section class="kx-page-copy" aria-label="Page information">
    @if($managedPageCopy->headline)<h2>{{ $managedPageCopy->headline }}</h2>@endif
    @if($managedPageCopy->intro)<p class="kx-page-copy-intro">{{ $managedPageCopy->intro }}</p>@endif
    @if($managedPageCopy->body)<div class="kx-page-copy-body">{!! nl2br(e($managedPageCopy->body)) !!}</div>@endif
</section>
@endif
