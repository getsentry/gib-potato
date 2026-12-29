<?php
/**
 * @var \App\View\AppView $this
 * @var bool $connected
 */
?>
<div class="h-full flex items-center justify-center">
    <div class="text-center">
        <?= $this->Html->image('logo.png', ['alt' => '', 'class' => 'w-32 mb-4 mx-auto rounded-full']) ?>

        <h1 class="text-3xl font-bold mb-4">
            <?= $connected ? 'Google Calendar connected' : 'Something went wrong' ?>
        </h1>

        <?php if ($connected) : ?>
            <p class="text-zinc-600 dark:text-zinc-400">
                You can close this tab and head back to Slack.
            </p>
        <?php endif; ?>
    </div>
</div>
