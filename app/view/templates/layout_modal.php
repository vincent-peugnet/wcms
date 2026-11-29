<?php $this->layout('layout_back', ['title' => $title, 'description' => $description, 'stylesheets' => [$css . 'modal.css'], 'theme' => $theme]) ?>

<?php $this->start('page') ?>


<?php $this->insert('backtopbar', ['user' => $user, 'pagelist' => $pagelist, 'tab' => $tab ?? null]) ?>

<main>
    <div class="modal">

        <h2><?= $title ?></h2>
        <?= $this->section('modal') ?>

    </div>
</main>

<?php $this->stop() ?>
