<?php
/**
 * Our philosophy: why we teach the way we do.
 * @var string|null $quote the exact quotation, as the tutor entered it in Settings
 */
use SmartCircle\Support\Identity;
use SmartCircle\Support\Verses;

$verses = Verses::of((string) $quote);
?>
<section class="hero philosophy-hero">
    <div class="container narrow-wide">
        <p class="eyebrow">Our philosophy</p>
        <h1>Understanding first. Then everything else.</h1>
        <p class="lead">Marks matter, and we help students earn them. But a mark is a photograph of one morning. What a young person understands stays with them for life.</p>
    </div>
</section>

<?php if ($verses !== []): ?>
<section class="passage js-passage" aria-label="A passage by Najwa Zebian">
    <div class="passage__sky" aria-hidden="true"><i></i><i></i><i></i></div>
    <figure class="container passage__figure">
        <blockquote class="passage__verses">
            <?php foreach ($verses as $v): ?>
                <p class="verse<?= $v['refrain'] === '' ? ' verse--pause' : '' ?>"><?php if ($v['refrain'] !== ''): ?><span class="verse__refrain"><?= e($v['refrain']) ?></span><?php endif; ?><?php foreach ($v['parts'] as $part): ?><?= $part['strong'] ? '<strong>' . e($part['text']) . '</strong>' : e($part['text']) ?><?php endforeach; ?></p>
            <?php endforeach; ?>
        </blockquote>
        <figcaption class="passage__by"><svg viewBox="0 0 48 48" aria-hidden="true"><ellipse cx="24" cy="24" rx="21" ry="8"/><ellipse cx="24" cy="24" rx="21" ry="8" transform="rotate(60 24 24)"/><ellipse cx="24" cy="24" rx="21" ry="8" transform="rotate(120 24 24)"/><circle cx="24" cy="24" r="3.5"/></svg>
            <span><strong>Najwa Zebian</strong><cite>Mind Platter</cite></span></figcaption>
    </figure>
</section>
<?php endif; ?>

<section class="section">
    <div class="container narrow-wide philosophy-beliefs">
        <article class="card philosophy-belief">
            <h2>We ask “why” before “how”</h2>
            <p>A formula you understand can be rebuilt when you forget it. A formula you memorised is gone. So every lesson says why the topic matters and where it is used in everyday life, before the working begins.</p>
        </article>
        <article class="card philosophy-belief">
            <h2>Nobody is a red cross</h2>
            <p>Work is marked “Got it”, “Partly there” or “Not yet”, with what went well and the next step. “Not yet” is a place on a road, not a verdict on a person.</p>
        </article>
        <article class="card philosophy-belief">
            <h2>We walk beside the school, never ahead of it</h2>
            <p>A topic opens only when a student’s own school has taught it. That is honest with teachers, and fair to every student.</p>
        </article>
        <article class="card philosophy-belief">
            <h2>Learning is for the whole of life</h2>
            <p>School is not only a road to a job. It is where young people learn to think clearly, to be honest, to help others, and to choose their own lives.</p>
        </article>
        <article class="card philosophy-belief">
            <h2>Free means free</h2>
            <p>SMART Circle costs no money, and nobody owes anyone a favour. Students pay with discipline; volunteers give because they believe in it.</p>
        </article>
    </div>
</section>

<section class="section section--vision">
    <div class="container narrow-wide">
        <p class="eyebrow">What we hope for</p>
        <p class="vision-quote"><?= e(Identity::VISION) ?></p>
        <div class="story__join">
            <a class="btn btn--small" href="/about">Read our story</a>
            <?php if ($ctx->isGuest()): ?><a class="btn btn--small btn--ghost" href="/apply">Apply as a student</a><?php endif; ?>
            <a class="btn btn--small btn--ghost" href="/library">Open the free library</a>
        </div>
    </div>
</section>
<?php if ($verses !== []): ?><script src="<?= e($asset('js/passage.js')) ?>" defer></script><?php endif; ?>
