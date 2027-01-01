<?php
/** draw.js, only where a question takes a drawing. @var list<array<string, mixed>> $questions */
if (array_filter(array_column($questions, 'drawing')) !== []): ?>
<script type="module" src="<?= e($asset('js/draw.js')) ?>"></script>
<?php endif; ?>
