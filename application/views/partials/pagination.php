<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* $page, $pages, $total, $query (array) */
if ($pages > 1): ?>
<nav class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2" aria-label="Pagination">
	<small class="text-muted"><?= (int) $total ?> records · page <?= (int) $page ?> of <?= (int) $pages ?></small>
	<ul class="pagination pagination-sm mb-0">
		<?php $q = $query; for ($p = 1; $p <= $pages; $p++): $q['page'] = $p; ?>
			<?php if ($pages > 9 && $p > 2 && $p < $pages - 1 && abs($p - $page) > 2) { if ($p == 3 || $p == $pages - 2) echo '<li class="page-item disabled"><span class="page-link">…</span></li>'; continue; } ?>
			<li class="page-item<?= $p == $page ? ' active' : '' ?>"><a class="page-link" href="?<?= e(http_build_query($q)) ?>"><?= $p ?></a></li>
		<?php endfor; ?>
	</ul>
</nav>
<?php endif; ?>
