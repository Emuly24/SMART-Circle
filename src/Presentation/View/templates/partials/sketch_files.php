<?php
/** Addresses the drawing page needs, for "Save for offline" on a page with drawings. */
$modules = ['board-core', 'board-desk', 'board-geom', 'board-input', 'board-notes', 'board-paper', 'board-print', 'board-stamps', 'board-svg', 'chemistry', 'formula', 'ink-gl', 'kit', 'lesson-file', 'objects', 'objects-chemistry',
    'objects-geometry', 'objects-maths', 'objects-physics', 'practicals', 'recogniser', 'shapes', 'studio-add', 'studio-objects', 'studio-ui', 'suggest', 'symbols'];
echo '/sketch ', e($asset('js/board/sketch.js')), ' ', e($asset('css/board.css')), ' /assets/js/slide-points.js';
foreach ($modules as $m) {
    echo ' /assets/js/board/', $m, '.js';
}
