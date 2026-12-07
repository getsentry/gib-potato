<?php
/**
 * @var \App\View\AppView $this
 */
?>
<div class="flex-1 flex items-center justify-center p-4">
    <div class="w-full max-w-sm rounded-2xl border border-zinc-200 bg-white p-8 text-center shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
        <?= $this->Html->image('logo.png', ['class' => 'w-24 mb-4 mx-auto rounded-full']); ?>

        <h1 class="text-center text-2xl font-semibold tracking-tight">
            GibPotato
        </h1>

        <div id="token" class="hidden">
            <?= $token ?>
        </div>
    </div>
</div>

