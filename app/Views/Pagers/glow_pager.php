<?php
use CodeIgniter\Pager\PagerRenderer;

/** @var PagerRenderer $pager */
$pager->setSurroundCount(2);
?>
<?php if ($pager->getPageCount() > 1): ?>
<nav aria-label="Navigasi Halaman">
    <ul class="pagination justify-content-center gap-1 mt-4">
        <?php if ($pager->hasPrevious()): ?>
            <li class="page-item">
                <a class="page-link rounded-pill border-0 shadow-sm px-3 text-rose" href="<?= $pager->getPrevious() ?>" aria-label="Sebelumnya">
                    <i class="bi bi-chevron-left"></i>
                </a>
            </li>
        <?php endif; ?>

        <?php foreach ($pager->links() as $link): ?>
            <li class="page-item <?= $link['active'] ? 'active' : '' ?>">
                <a class="page-link rounded-pill border-0 shadow-sm px-3 <?= $link['active'] ? 'bg-rose text-white' : 'text-dark' ?>"
                   style="<?= $link['active'] ? 'background: var(--glow-dark-rose, #A94F73); color:#fff;' : '' ?>"
                   href="<?= $link['uri'] ?>">
                    <?= $link['title'] ?>
                </a>
            </li>
        <?php endforeach; ?>

        <?php if ($pager->hasNext()): ?>
            <li class="page-item">
                <a class="page-link rounded-pill border-0 shadow-sm px-3 text-rose" href="<?= $pager->getNext() ?>" aria-label="Berikutnya">
                    <i class="bi bi-chevron-right"></i>
                </a>
            </li>
        <?php endif; ?>
    </ul>
</nav>
<?php endif; ?>
