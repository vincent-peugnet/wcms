<?php $this->layout('layout_modal', ['theme' => $theme, 'title' => 'Forbidden', 'description' => 'forbidden', 'css' => $css, 'user' => $user, 'pagelist' => $pagelist, 'tab' => $tab ?? null]) ?>


<?php $this->start('modal') ?>

<?php if($user->isreader()) : ?>
    <p>
        Sorry <?= $this->e(empty($user->name()) ? $user->id() : $user->name()) ?>, you are not allowed to do this.
    </p>
<?php endif ?>

<?php if(isset($message)) : ?>
    <p class="message">
        <?= $this->e($message) ?>
    </p>
<?php endif ?>

<?php if(isset($route)) : ?>
    <?php if(in_array($route, ['pageedit', 'pageread', 'pageadd', 'pagedownload'])) :?>
        <p><a href="<?= $this->upage('pageread', $id) ?>" class="button" autofocus>back to page read view</a></p>
    <?php else : ?>
        <p><a href="<?= $this->url($route) ?>" class="button" autofocus>Go back</a>
    <?php endif ?>
<?php endif ?>


<?php $this->stop() ?>
