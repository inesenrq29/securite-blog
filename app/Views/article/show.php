<h1 class="text-3xl font-bold mb-4"><?= xss($article['title'] ?? '') ?></h1>
<p class="text-gray-600 text-sm mb-4">
    Par <?= xss($article['username'] ?? '') ?> le <?= date('d/m/Y à H:i', strtotime($article['created_at'])) ?>
</p>
<div class="prose max-w-none">
    <?= nl2br(xss($article['content'] ?? '')) ?>
</div>
