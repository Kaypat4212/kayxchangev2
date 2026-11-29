@extends('adminnavlayout')
@section('title', 'Story review')
@section('content')
<style>
.usr-wrap{max-width:1240px;margin:0 auto;padding:clamp(16px,3vw,32px);color:#eaf2ec}.usr-hero{padding:clamp(20px,4vw,34px);border:1px solid rgba(91,219,128,.2);border-radius:22px;background:radial-gradient(ellipse at 95% 0,rgba(59,190,92,.18),transparent 38%),linear-gradient(135deg,#101b17,#101822)}.usr-kicker{color:#71e493;font-size:.68rem;font-weight:850;letter-spacing:.14em;text-transform:uppercase}.usr-title{margin:7px 0;color:#f6fff7;font-size:clamp(1.35rem,3vw,2rem);font-weight:850}.usr-sub{max-width:700px;margin:0;color:#a9bbb0;line-height:1.6;font-size:.86rem}.usr-stats{display:flex;flex-wrap:wrap;gap:9px;margin-top:18px}.usr-stat{padding:9px 12px;border:1px solid rgba(255,255,255,.1);border-radius:11px;background:rgba(255,255,255,.045);font-size:.75rem;color:#c8d6ce}.usr-stat b{color:#fff;font-variant-numeric:tabular-nums}.usr-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:18px 0}.usr-tab{padding:9px 13px;border:1px solid rgba(255,255,255,.12);border-radius:999px;color:#b9c7bf;text-decoration:none;font-size:.76rem;font-weight:750}.usr-tab.active{background:#55df83;border-color:#55df83;color:#08150c}.usr-list{display:grid;gap:14px}.usr-card{display:grid;grid-template-columns:minmax(150px,220px) minmax(0,1fr);gap:18px;padding:14px;border:1px solid rgba(255,255,255,.1);border-radius:19px;background:linear-gradient(145deg,#171f27,#121a20);box-shadow:0 12px 34px rgba(0,0,0,.12)}.usr-image-link{display:block;align-self:start;overflow:hidden;border-radius:13px;background:#09100c}.usr-image{display:block;width:100%;height:260px;object-fit:cover}.usr-content{min-width:0}.usr-row{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap}.usr-owner{font-weight:800;color:#f3faf5}.usr-meta{color:#8fa196;font-size:.73rem}.usr-badge{padding:5px 9px;border-radius:999px;background:rgba(250,204,21,.12);color:#f5d775;font-size:.66rem;font-weight:850;text-transform:uppercase}.usr-badge.approved{background:rgba(74,222,128,.12);color:#7de99a}.usr-badge.rejected{background:rgba(248,113,113,.12);color:#ff9f9f}.usr-caption{margin:13px 0;color:#d9e5dd;white-space:pre-wrap;overflow-wrap:anywhere}.usr-note{padding:10px 12px;border-radius:11px;background:rgba(248,113,113,.075);color:#ffb0b0;font-size:.76rem;line-height:1.5}.usr-review{display:grid;gap:9px;margin-top:16px}.usr-review textarea{width:100%;min-height:72px;padding:10px 12px;border:1px solid rgba(255,255,255,.13);border-radius:10px;background:#0c1318;color:#eff8f1;resize:vertical}.usr-actions{display:flex;flex-wrap:wrap;gap:9px}.usr-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:10px 14px;border:0;border-radius:10px;font-size:.75rem;font-weight:800}.usr-btn.approve{background:#55df83;color:#07150c}.usr-btn.reject{background:rgba(248,113,113,.13);color:#ffaaaa;border:1px solid rgba(248,113,113,.25)}.usr-empty{padding:40px 18px;text-align:center;border:1px dashed rgba(255,255,255,.15);border-radius:17px;color:#9aa9a0}.usr-alert{padding:12px 14px;margin:14px 0;border-radius:11px;font-size:.82rem}.usr-alert.success{background:rgba(34,197,94,.1);color:#8fe5a6}.usr-alert.error{background:rgba(239,68,68,.1);color:#ff9e9e}
@media(max-width:640px){.usr-wrap{padding:14px 11px 40px}.usr-card{grid-template-columns:1fr;gap:12px}.usr-image{height:min(72vh,430px)}.usr-image-link{max-width:360px;width:100%;margin:auto}.usr-actions>*{flex:1}.usr-review textarea{font-size:16px}}
</style>
<main class="usr-wrap">
    <header class="usr-hero">
        <div class="usr-kicker"><i class="bi bi-camera-reels me-1"></i>Community moderation</div>
        <h1 class="usr-title">Story review</h1>
        <p class="usr-sub">Review each user story before it appears on the dashboard. Approved stories are published for 24 hours, and the user is notified of the decision.</p>
        <div class="usr-stats"><span class="usr-stat">Pending <b>{{ number_format($counts['pending']) }}</b></span><span class="usr-stat">Live / approved <b>{{ number_format($counts['approved']) }}</b></span><span class="usr-stat">Declined <b>{{ number_format($counts['rejected']) }}</b></span></div>
    </header>

    @if(session('success'))<div class="usr-alert success" role="status"><i class="bi bi-check-circle me-1"></i>{{ session('success') }}</div>@endif
    @if(session('error'))<div class="usr-alert error" role="alert"><i class="bi bi-exclamation-circle me-1"></i>{{ session('error') }}</div>@endif

    <nav class="usr-tabs" aria-label="Filter stories">
        @foreach(['pending'=>'Needs review','approved'=>'Approved','rejected'=>'Declined'] as $key=>$label)
            <a class="usr-tab {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.user-stories.index', ['status'=>$key]) }}">{{ $label }} · {{ number_format($counts[$key]) }}</a>
        @endforeach
    </nav>

    <section class="usr-list" aria-live="polite">
        @forelse($stories as $story)
            <article class="usr-card">
                <a class="usr-image-link" href="{{ route('stories.image', $story) }}" target="_blank" rel="noopener noreferrer" aria-label="Open story image in a new tab"><img class="usr-image" src="{{ route('stories.image', $story) }}" alt="Story image submitted by {{ $story->user?->name ?? 'user' }}"></a>
                <div class="usr-content">
                    <div class="usr-row">
                        <div><div class="usr-owner">{{ $story->user?->name ?? 'Deleted account' }}</div><div class="usr-meta">{{ $story->user?->email ?? 'Account unavailable' }} · Submitted {{ $story->created_at?->format('M j, Y · H:i') }}</div></div>
                        <span class="usr-badge {{ $story->status }}">{{ $story->status }}</span>
                    </div>
                    <p class="usr-caption">{{ $story->caption ?: 'No caption provided.' }}</p>
                    @if($story->status !== 'pending')
                        <p class="usr-meta mb-2">Reviewed {{ $story->reviewed_at?->format('M j, Y · H:i') }}{{ $story->reviewer ? ' by '.$story->reviewer->name : '' }}{{ $story->expires_at ? ' · Expires '.$story->expires_at->diffForHumans() : '' }}</p>
                        @if($story->review_note)<div class="usr-note">Review note: {{ $story->review_note }}</div>@endif
                    @endif
                    @if($story->status === 'pending')
                        <form class="usr-review" method="POST" action="{{ route('admin.user-stories.reject', $story) }}">
                            @csrf
                            <label class="usr-meta" for="review-note-{{ $story->id }}">Optional note to the user if declining</label>
                            <textarea id="review-note-{{ $story->id }}" name="review_note" maxlength="500" placeholder="Explain what needs to change (optional)"></textarea>
                            <div class="usr-actions">
                                <button class="usr-btn reject" type="submit" onclick="return confirm('Decline this story and notify its owner?')"><i class="bi bi-x-circle"></i>Decline</button>
                                <button class="usr-btn approve" type="submit" form="approve-story-{{ $story->id }}"><i class="bi bi-check-circle"></i>Approve and publish</button>
                            </div>
                        </form>
                        <form id="approve-story-{{ $story->id }}" method="POST" action="{{ route('admin.user-stories.approve', $story) }}">@csrf</form>
                    @endif
                </div>
            </article>
        @empty
            <div class="usr-empty"><i class="bi bi-inbox d-block fs-3 mb-2"></i>No {{ $status }} stories in this queue.</div>
        @endforelse
    </section>
    <div class="mt-4">{{ $stories->links() }}</div>
</main>
@endsection
