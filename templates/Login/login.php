<?php
/**
 * @var \App\View\AppView $this
 */
?>
<div class="flex-1 flex items-center justify-center p-4">
    <div class="w-full max-w-sm rounded-2xl border border-zinc-200 bg-white p-8 text-center shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
        <?= $this->Flash->render(); ?>

        <?= $this->Html->image('logo.png', ['class' => 'w-24 mb-4 mx-auto rounded-full']); ?>

        <h1 class="text-center text-2xl font-semibold tracking-tight">
            GibPotato
        </h1>
        <p class="mt-1 mb-8 text-sm text-zinc-500">
            Gib potato to your fellow Sentaurs
        </p>

        <?= $this->Html->link('Sign in with Slack', [
                'controller' => 'Login',
                'action' => 'startOpenId',
            ], [
                'class' => 'inline-flex w-full items-center justify-center rounded-lg bg-amber-200 px-6 py-3 text-sm font-semibold text-zinc-900 transition-colors hover:bg-amber-100',
            ]);
        ?>
    </div>
</div>

