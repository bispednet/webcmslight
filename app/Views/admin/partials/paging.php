<?php
$esc=static fn($s)=>htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$url=static fn(int $page)=>'/admin/'.$index.'?'.$esc(http_build_query(array_filter(['q'=>$q,'filter'=>$filter,'page'=>$page],static fn($v)=>$v!=='')));
?>
<?php if (empty($bottom)): ?>
<form action="/admin/<?= $index ?>" method="get" class="cms-filter" role="search">
    <?php if (in_array($index,['products','posts'],true)): ?>
    <input type="search" aria-label="Cerca" placeholder="<?= $index==='posts'?'Titolo o slug':'Prodotto, SKU o slug' ?>" name="q" value="<?= $esc($q) ?>" maxlength="100">
    <?php endif ?>
    <select aria-label="Filtra per stato" name="filter">
        <?php foreach ($choices as $k=>$label): ?><option value="<?= $esc($k) ?>" <?= $k===$filter?'selected':'' ?>><?= $esc($label) ?></option><?php endforeach ?>
    </select>
    <button class="btn-primary"><?= in_array($index,['products','posts'],true)?'Cerca':'Filtra' ?></button>
    <?php if ($q!=='' || $filter!==''): ?><a href="/admin/<?= $index ?>">Azzera filtri</a><?php endif ?>
</form>
<?php endif ?>
<?php if (empty($bottom) || $last>1): ?>
<nav class="cms-pages" aria-label="Pagine <?= empty($bottom)?'inizio':'fine' ?> elenco">
    <span><?= $total?($offset+1).'–'.$end.' di '.number_format($total,0,',','.').' risultati':'Nessun risultato' ?></span>
    <?php if ($last>1): ?>
        <div>
            <?php if ($page>1): ?><a href="<?= $url($page-1) ?>" aria-label="Pagina precedente">←</a><?php endif ?>
            <?php $prev=0; foreach(array_unique([1,max(1,$page-1),$page,min($last,$page+1),$last]) as $n): ?>
                <?php if ($prev && $prev<$n-1): ?><span>…</span><?php endif; $prev=$n; ?>
                <a href="<?= $url($n) ?>" <?= $n===$page?'aria-current="page"':'' ?>><?= $n ?></a>
            <?php endforeach ?>
            <?php if ($page<$last): ?><a href="<?= $url($page+1) ?>" aria-label="Pagina successiva">→</a><?php endif ?>
        </div>
    <?php endif ?>
</nav>
<?php endif ?>
