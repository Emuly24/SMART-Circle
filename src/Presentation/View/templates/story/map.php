<?php
/** The chain of the story on one page, clear in black and white. @var list<array{title: string, who: string, cards: string}> $rows */
?>
<article class="booklet booklet--mathematics">
    <section class="bk-page" data-page="map">
        <h2>How SMART Circle fits together</h2>
        <p>Every step hands something on to the next one. The last step leads back to the first: someone shares the tour, and a new student applies.</p>
        <div class="note-table-wrap"><table class="note-table"><tr><th>Step</th><th>Who</th><th>What is handed on</th></tr>
            <?php foreach ($rows as $i => $r): ?><tr><td><?= e(($i + 1) . '. ' . $r['title']) ?></td><td><?= e($r['who']) ?></td><td><?= e($r['cards']) ?></td></tr><?php endforeach; ?></table></div>
    </section>
</article>
