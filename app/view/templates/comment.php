<?php

$this->layout('layout_back', ['title' => 'Comments management', 'stylesheets' => [$css . 'back.css', $css . 'comment.css'], 'theme' => $theme]) ?>


<?php $this->start('page') ?>

<?php $this->insert('backtopbar', ['user' => $user, 'tab' => 'comment', 'pagelist' => $pagelist]) ?>

<?php $this->insert('commentmenu', [
    'user' => $user,
    'workspace' => $workspace,
    'sortby' => $sortby,
    'order' => $order,
    'limit' => $limit,
    'filters' => $filters
]); ?>

<main data-display="<?= $workspace->commentdisplay() ?>">
<aside id="filter" class="toggle-panel-container">
        <input id="showcommentfilterpanel" name="showcommentfilterpanel" value="1" class="toggle-panel-toggle" type="checkbox" form="workspace-form" <?= $workspace->showcommentfilterpanel() === true ? 'checked' : '' ?>>
        <label for="showcommentfilterpanel" class="toggle-panel-label"><span><i class="fa fa-filter"></i></span></label>
        <div class="toggle-panel" id="filterpanel">
            <h2>Filter</h2>   
            <div class="toggle-panel-content">
                <form action="" method="get" class="flexcol">
                    <fieldset class="flexcol">
                        <legend>Sort</legend>
                        <p class="field">
                            <label for="sortby">Sort by</label>    
                            <select name="sortby" id="sortby">
                                <option value="id" <?= $sortby === 'id' ? 'selected' : '' ?>>id</option>
                                <option value="date" <?= $sortby === 'date' ? 'selected' : '' ?>>date</option>
                                <option value="approved" <?= $sortby === 'approved' ? 'selected' : '' ?>>approved</option>
                                <option value="visiblename" <?= $sortby === 'visiblename' ? 'selected' : '' ?>>author</option>
                            </select>
                        </p>
                        <p class="field">
                            <label for="asc">ascending</label>
                            <input type="radio" name="order" id="asc" value="1" <?= $order === 1 ? 'checked' : '' ?>>
                        </p>
                        <p class="field">
                            <label for="desc">descending</label>
                            <input type="radio" name="order" id="desc" value="-1" <?= $order === -1 ? 'checked' : '' ?>>
                        </p>
                        <p class="field">
                            <label for="limit">limit</label>
                            <input type="number" name="limit" id="limit" value="<?= $limit ?>" min="0">
                        </p>
                    </fieldset>
                    <fieldset class="flexcol">
                        <legend>Filter</legend>
                        <p class="field">
                            <label for="type-all">all</label>
                            <input type="radio" name="type" value="" id="type-all" <?= $type === '' ? 'checked' : '' ?>>
                        </p>
                        <p class="field">
                            <label for="type-user">user</label>
                            <input type="radio" name="type" value="user" id="type-user" <?= $type === 'user' ? 'checked' : '' ?>>
                        </p>
                        <p class="field">
                            <label for="type-visitor">visitor</label>
                            <input type="radio" name="type" value="visitor" id="type-visitor" <?= $type === 'visitor' ? 'checked' : '' ?>>
                        </p>
                        <p class="field">
                            <label for="page">
                                pages
                            </label>

                            <?php foreach ($compages as $page) : ?>
                                <p class="field">
                                    <label class="label-with-counter" for="page_<?= $page->id() ?>">
                                        <span class="label">
                                            <?= $page->id() ?>
                                        </span>
                                        <span class="counter"><?= $page->commentcount() ?></span>
                                    </label>
                                    <input
                                        type="checkbox"
                                        name="pages[]"
                                        id="page_<?= $page->id() ?>"
                                        value="<?= $page->id() ?>"
                                        <?= in_array($page->id(), $pages) ? 'checked' : '' ?>
                                    >
                                </p>
                            <?php endforeach ?>
                        </p>
                    </fieldset>
                    <p class="field submit-field">
                        <input type="submit" value="filter">
                    </p>
                </form>
            </div>
        </div>
    </aside>

    <section>
        <h2>
            Comments
            (<?= count($comments) ?>)
            <?php if($isfiltered) : ?>
                <span class="badge filter">
                    <i class="fa fa-filter" title="There are active filters"></i>
                    <a href="?sortby=<?= $sortby ?>&order=<?= $order ?>&limit=0" class="button" title="remove filters">
                        <i class="fa fa-times-circle"></i>
                    </a>
                </span>
            <?php endif ?>
            
            <span class="display">
                <a href="?display=timeline&sortby=<?= $sortby ?>&order=<?= $order ?>&limit=<?= $limit ?><?= $filters ?>"  <?= $workspace->commentdisplay() === Wcms\Workspace::TIMELINE ? 'class="selected"' : '' ?> title="timeline">
                    <i class="fa fa-email-bulk"></i>
                </a>
                <a href="?display=list&sortby=<?= $sortby ?>&order=<?= $order ?>&limit=<?= $limit ?><?= $filters ?>" <?= $workspace->commentdisplay() === Wcms\Workspace::LIST ? 'class="selected"' : '' ?> title="list">
                    <i class="fa fa-th-list"></i>
                </a>
            </span>
        </h2>

        <div class="scroll">

            <?php if($workspace->commentdisplay() === Wcms\Workspace::LIST) : ?>
                <table>
                    <thead class="sticky">
                        <?php if($user->issupereditor()) : ?>
                            <th id="checkall">
                                x
                            </th>
                        <?php endif ?>
                        <th>
                            <a href="?sortby=id&order=<?= $rorder ?>&limit=<?= $limit ?><?= $filters ?>">
                                id
                            <?php if($sortby === 'id') : ?>
                                <i class="fa fa-sort-<?= $order > 0 ? 'asc' : 'desc' ?>"></i>
                            <?php endif ?>
                            </a>
                        </th>
                        <th>
                            message
                        </th>
                        <th>
                            <a href="?sortby=visiblename&order=<?= $rorder ?>&limit=<?= $limit ?><?= $filters ?>">
                                author
                            <?php if($sortby === 'visiblename') : ?>
                                <i class="fa fa-sort-<?= $order > 0 ? 'asc' : 'desc' ?>"></i>
                            <?php endif ?>
                            </a>
                        </th>
                        <th>
                            website
                        </th>
                        <th>
                            color
                        </th>
                        <th>
                            <a href="?sortby=approved&order=<?= $rorder ?>&limit=<?= $limit ?><?= $filters ?>">
                                <i class="fa fa-gavel"></i>
                            <?php if($sortby === 'approved') : ?>
                                <i class="fa fa-sort-<?= $order > 0 ? 'asc' : 'desc' ?>"></i>
                            <?php endif ?>
                            </a>
                        </th>
                        <th>
                            page
                        </th>
                        <th>
                            <a href="?sortby=date&order=<?= $rorder ?>&limit=<?= $limit ?><?= $filters ?>">
                                date
                            <?php if($sortby === 'date') : ?>
                                <i class="fa fa-sort-<?= $order > 0 ? 'asc' : 'desc' ?>"></i>
                            <?php endif ?>
                            </a>
                        </th>
                    </thead>
                    <tbody>
                        <?php foreach ($comments as $id => $comment) : ?>
                            <?php $pageid = explode('#', $id)[0] ?>
                            <?php $nb = explode('#', $id)[1] ?>
                            <tr class="comment">
                                <?php if($user->issupereditor()) : ?>
                                    <td>
                                        <input type="checkbox" name="id[]" id="comment_<?= $id ?>" value="<?= $id ?>" form="multiedit">
                                    </td>
                                <?php endif ?>
                                <td>
                                    <label for="comment_<?= $id ?>">
                                        <?= $id ?>
                                    </label>                                        
                                </td>
                                <td class="message"><?= $this->e($comment->message()) ?></td>
                                <td>
                                    <?= $comment instanceof Wcms\Commentuser ? '<i class="fa fa-user"></i>' : '' ?>
                                    <?= $this->e($comment->visiblename()) ?>
                                </td>
                                <td>
                                    <?php if ($comment instanceof Wcms\Commentvisitor) : ?>
                                        <a target="_blank" href="<?= $this->e($comment->website()) ?>"><?= ltrim(substr($comment->website(), 6), "\/") ?></a>
                                    <?php endif ?>
                                </td>
                                <td style="<?= $comment->color() === null ? '' : 'background: ' . $comment->color() ?>">

                                </td>
                                <td>
                                    <?php if ($comment->approved()) : ?>
                                        <i class="fa fa-check"></i>
                                    <?php endif ?>
                                </td>
                                <td>
                                    <?php $pageid = explode('#', $id)[0] ?>
                                    <a href="<?= $this->upage('pageedit', $pageid) ?>" class="button">
                                        <?= $pageid ?>
                                    </a>
                                </td>
                                <td>
                                    <?= $comment->date('hrdi') ?> ago
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            <?php elseif ($workspace->commentdisplay() === Wcms\Workspace::TIMELINE) : ?>
                <?php foreach ($comments as $id => $comment) : ?>
                    <?php $pageid = explode('#', $id)[0] ?>
                    <?php $nb = explode('#', $id)[1] ?>
                    <div class="comment">
                        <header>
                            <span>
                                <?= $comment instanceof Wcms\Commentuser ? '<i class="fa fa-user"></i>' : '' ?>
                                <span class="visiblename">
                                    <?= $this->e($comment->visiblename()) ?>
                                </span>
                                <?php if ($comment->color() !== null) : ?>
                                    <span class="color" style="background: <?= $comment->color() ?>"></span>
                                <?php endif ?>
                                <?php if ($comment instanceof Wcms\Commentvisitor) : ?>
                                    <a target="_blank" href="<?= $this->e($comment->website()) ?>" class="website"><?= ltrim(substr($comment->website(), 6), "\/") ?></a>
                                <?php endif ?>
                            </span>
                            <span class="date" title="<?= $this->datemedium($comment->date()) ?>">
                            <?= $comment->date('hrdi') ?> ago
                            </span>
                        </header>
                        <p class="message"><?= $this->e($comment->message()) ?></p>
                        <footer>

                            <div class="moderation">
                                <?php if($this->caneditpage($compages[$pageid])) : ?>
                                    <label for="comment-delete-<?= $id ?>" title="delete comment" class="delete">
                                        <i class="fa fa-trash-o"></i>
                                    </label>
                                    <input
                                        type="radio"
                                        form="moderation"
                                        class="delete"
                                        name="approval[<?= $pageid ?>][<?= $nb ?>]"
                                        value="-1"
                                        id="comment-delete-<?= $id ?>"
                                    >
                                    <input
                                        type="radio"
                                        form="moderation"
                                        class="neutral"
                                        name="approval[<?= $pageid ?>][<?= $nb ?>]"
                                        value="<?=  $comment->approved() ? '0' : '' ?>"
                                        <?=  !$comment->approved() ? 'checked' : '' ?>
                                    >
                                    <input
                                        type="radio"
                                        form="moderation"
                                        class="approve"
                                        id="comment-approve-<?= $id ?>" 
                                        name="approval[<?= $pageid ?>][<?= $nb ?>]"
                                        value="<?=  !$comment->approved() ? '1' : '' ?>"
                                        <?=  $comment->approved() ? 'checked' : '' ?>
                                    >
                                    <label for="comment-approve-<?= $id ?>" title="approve comment" class="approve">
                                        <i class="fa fa-thumbs-o-up"></i>
                                    </label>
                                <?php endif ?>
                            </div>

                            <span>
                                #<?= $nb ?>
                                on
                                <span class="page">
                                    <?= $pageid ?>
                                </span>
                                <?php if($this->caneditpage($compages[$pageid])) : ?>
                                    <a href="<?= $this->upage('pageedit', $pageid) ?>" class="button"><i class="fa fa-pencil"></i></a>
                                <?php endif ?>
                                <a href="<?= $this->upage('pageread', $pageid) ?>" class="button"><i class="fa fa-eye"></i></a>
                            </span>
                        </footer>
                    </div>

                <?php endforeach ?>
                
            <?php endif ?>
        </div>
    </section>

</main>

<?php if(!Wcms\Config::disablejavascript()) : ?>
    <script type="module" src="<?= Wcms\Model::jspath() ?>comment.bundle.js"></script>
<?php endif ?>

<?php $this->stop('page') ?>
