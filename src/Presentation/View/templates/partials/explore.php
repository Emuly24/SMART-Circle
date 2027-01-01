<?php
/** "Explore": where to go next. Real links; without scripts the button opens it through its address. @var array{related: array<string, array{0: string, 1: string}>, links: array<string, array{0: string, 1: string}>} $ex */
$list = static function (array $links): string {
    $out = '';
    foreach ($links as $href => [$title, $about]) {
        $out .= '<li><a href="' . e($href) . '"><strong>' . e($title) . '</strong><span>' . e($about) . '</span></a></li>';
    }

    return $out;
};
?>
<aside class="explore no-print" aria-label="Explore">
    <p class="explore__ask" hidden><span>Want to explore one more thing?</span> <button type="button" class="explore__no" aria-label="Not now">×</button></p>
    <a class="explore__open" href="#explore"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm4.2 5.8-2.6 5.8-5.8 2.6 2.6-5.8 5.8-2.6ZM12 10.9a1.1 1.1 0 1 0 0 2.2 1.1 1.1 0 0 0 0-2.2Z"/></svg> Explore</a>
</aside>
<dialog class="explore-sheet" id="explore" aria-labelledby="explore-title">
    <div class="explore-sheet__head"><h2 class="h3" id="explore-title">Want to explore one?</h2><a class="explore-sheet__close" href="#main" aria-label="Close">×</a></div>
    <section class="explore__here" hidden><h3>On this page</h3><ul class="explore__list"></ul></section>
    <?php if ($ex['related'] !== []): ?><section><h3>Goes well with this page</h3><ul class="explore__list"><?= $list($ex['related']) ?></ul></section><?php endif; ?>
    <section><h3>Around SMART Circle</h3><ul class="explore__list"><?= $list($ex['links']) ?></ul></section>
</dialog>
<script src="<?= e($asset('js/home/explore.js')) ?>" defer></script>
