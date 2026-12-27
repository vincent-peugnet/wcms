<?php

namespace Wcms;

use AltoRouter;
use LogicException;
use RuntimeException;
use Wcms\Exception\Databaseexception;
use Wcms\Exception\Filesystemexception;
use Wcms\Exception\Filesystemexception\Notfoundexception;

class Controllerhome extends Controller
{
    /** @var Modelhome */
    protected $modelhome;
    /** @var Opt */
    protected $opt;
    /** @var Optlist */
    protected $optlist;
    /** @var Modelbookmark */
    protected $bookmarkmanager;
    /** @var Modelmedia */
    protected $mediamanager;

    public function __construct(AltoRouter $router)
    {
        parent::__construct($router);
        $this->modelhome = new Modelhome();
        $this->bookmarkmanager = new Modelbookmark();
        $this->mediamanager = new Modelmedia();
    }




    public function desktop(): never
    {
        if ($this->user->isvisitor()) {
            if (Config::homepage() === Config::HOMEPAGE_REDIRECT && !empty(Config::homeredirect())) {
                $this->routedirect('pageread', ['page' => Config::homeredirect()]);
            } else {
                $this->showconnect('home');
            }
        }
        $display = $_GET['display'] ?? 'list';

        if (Config::disablejavascript() && ($display === 'graph' || $display === 'map')) {
            $msg = 'only list mode is available as javscript is disabled';
            $this->showtemplate('forbidden', ['message' => $msg], 403);
        }

        $pagelist = $this->pagemanager->list();


        $this->opt = new Opt();
        $this->opt->settaglist($pagelist);
        $this->opt->setauthorlist($pagelist);
        $this->opt->setpageidlist($pagelist);
        $this->opt->submit();

        try {
            $servicetags = new Servicetags();
            $vars['colors'] = $servicetags->synctags($this->opt->taglist());
        } catch (RuntimeException $e) {
            $this->sendflashmessage("Error while generating display colors", self::FLASH_ERROR);
            Logger::errorex($e);
        }

        $publicbookmarks = $this->bookmarkmanager->listpublic();
        $personalbookmarks = $this->bookmarkmanager->listbyuser($this->user);
        $queryaddress = $this->opt->getaddress();
        $bookmarks = array_merge($publicbookmarks, $personalbookmarks);

        $vars['editablebookmarks'] = $personalbookmarks;
        $vars['matchedbookmarks'] = $this->modelhome->matchedbookmarks($personalbookmarks, $queryaddress);
        if ($this->user->isadmin()) {
            $vars['editablebookmarks'] += $publicbookmarks;
            $vars['matchedbookmarks'] += $this->modelhome->matchedbookmarks($publicbookmarks, $queryaddress);
        }
        $vars['publicbookmarks'] = $publicbookmarks;
        $vars['personalbookmarks'] = $personalbookmarks;
        $vars['queryaddress'] = $queryaddress;

        $search = new Search($_GET);

        $pagelistopt = $this->pagemanager->filtersort($pagelist, $this->opt);
        $pagelistopt = $this->pagemanager->search($pagelistopt, $search);

        $users = $this->usermanager->list();
        $vars['editorlist'] = $this->usermanager->filtersort($users, User::minlevel(User::INVITE));
        $vars['userurls'] = $this->usermanager->urls($users);

        $vars['columns'] = $this->user->checkedcolumns();
        $vars['faviconlist'] = $this->mediamanager->listfavicon();
        $vars['thumbnaillist'] = $this->mediamanager->listthumbnail();
        $vars['opt'] = $this->opt;
        $vars['search'] = $search;
        $vars['display'] = $display;
        $vars['urlchecker'] = Config::urlchecker();
        $vars['hiddencolumncount'] = count(User::HOME_COLUMNS) - count($this->user->columns());

        // UI buttons to increase, decrease or cancel limit
        if ($this->opt->limit() !== 0 && $display === 'list') {
            $vars['optl5'] = clone $this->opt;
            $vars['optl5']->setlimit($this->opt->limit() + 5);
            $vars['optlm5'] = clone $this->opt;
            $vars['optlm5']->setlimit($this->opt->limit() - 5);
            $vars['optl1'] = clone $this->opt;
            $vars['optl1']->setlimit($this->opt->limit() + 1);
            $vars['optlm1'] = clone $this->opt;
            $vars['optlm1']->setlimit($this->opt->limit() - 1);
            $vars['optlc'] = clone $this->opt;
            $vars['optlc']->setlimit(0);
        }

        if ($display === 'graph') {
            $graph = $this->servicesession->getgraph();
            $graph->hydrate($_GET);
            $this->servicesession->setgraph($graph);
            $datas = $this->modelhome->cytodata($pagelistopt, $graph);
            $vars['json'] = json_encode($datas);
            $vars['graph'] = $graph;
        }

        if ($display === 'map') {
            if (!$this->opt->geo()) {
                $geopt = new Opt(['geo' => true]);
                $geopages = $this->pagemanager->filtersort($pagelistopt, $geopt);
            } else {
                $geopages = $pagelistopt;
            }
            $vars['mapcounter'] = count($geopages);
            $geopages = array_map(function (Page $page) {
                $data = $page->drylist(['id', 'title', 'latitude', 'longitude']);
                $data['read'] = $this->generate('pageread', ['page' => $page->id()]);
                $data['edit'] = $this->generate('pageedit', ['page' => $page->id()]);
                return $data;
            }, $geopages);
            $geopages = array_values($geopages);
            $vars['json'] = json_encode($geopages);
        }

        $vars['pagelistopt'] = $pagelistopt;
        $vars['footer'] = [
            'version' => getversion(),
            'total' => count($pagelist),
            'database' => Config::pagetable(),
            'pageversion' => Config::pageversion()
        ];

        $this->listquery();

        $optrandom = new Optrandom();
        $optrandom->submit();
        $vars['optrandom'] = $optrandom;

        $optmap = new Optmap();
        $optmap->submit();
        $vars['optmap'] = $optmap;

        $vars['optlist'] = $this->optlist;

        $this->showtemplate('home', $vars);
    }

    protected function listquery(): void
    {
        if (isset($_POST['listquery']) && $this->user->iseditor()) {
            $datas = array_merge($_POST, $this->servicesession->getopt());
            $this->optlist = new Optlist($datas);
            if (!empty($this->optlist->bookmark())) {
                $this->optlist->resetall();
            }
        }
    }

    public function columns(): never
    {
        $this->novisitor();

        if (isset($_POST['columns']) && $this->user->iseditor()) {
            try {
                $user = $this->usermanager->get($this->user->id());
                $user->setcolumns($_POST['columns']);
                $this->usermanager->add($user);
                $this->sendflashmessage('Display settings successfully saved', self::FLASH_SUCCESS);
            } catch (Databaseexception $e) {
                $this->sendflashmessage('Error while trying to save display settings', self::FLASH_ERROR);
            }
        }
        $this->routedirect('home');
    }

    public function colors(): never
    {
        $this->novisitor();

        if ($this->user->issupereditor()) {
            try {
                $servicetags = new Servicetags();
                $servicetags->updatecolors($_POST);
            } catch (RuntimeException $e) {
                $this->sendflashmessage("Error while saving display colors", self::FLASH_ERROR);
                Logger::errorex($e);
            }
        }
        $this->routedirect('home');
    }

    public function search(): never
    {
        $this->novisitor();

        if (isset($_POST['id']) && !empty($_POST['id'])) {
            if (isset($_POST['action'])) {
                switch ($_POST['action']) {
                    case 'read':
                        $this->routedirect('pageread', ['page' => $_POST['id']]);

                    case 'edit':
                        $this->routedirect('pageedit', ['page' => $_POST['id']]);

                    default:
                        $action = $_POST['action'];
                        throw new LogicException("Invalid value of action send through POST: $action");
                }
            }
        }
        $this->routedirect('home');
    }

    /**
     * Import page and save it into the database
     */
    public function upload(): never
    {
        $this->novisitor();

        if (!$this->user->issupereditor()) {
            $this->showtemplate('forbidden', [], 403);
        }

        // read the JSON file from POST request
        try {
            $page = $this->pagemanager->getfromfile();
        } catch (RuntimeException $e) {
            Logger::error('page upload: %s', $e->getMessage());
            $this->sendflashmessage('upload failed: ' . $e->getMessage(), self::FLASH_ERROR);
            $this->routedirect('home');
        }

        if (!empty($_POST['id'])) {
            $page->setid(Model::idclean($_POST['id']));
        }

        if ($_POST['datecreation']) {
            $page->setdatecreation($this->now);
        }

        if ($_POST['author']) {
            $page->setauthors([$this->user->id()]);
        }

        $page->setdaterender($page->datecreation('date'));

        // database
        try {
            // if erasing is enabled and page exists, delete it
            if (boolval($_POST['erase']) && $this->pagemanager->exist($page)) {
                try {
                    $this->pagemanager->delete($page);
                } catch (Filesystemexception $e) {
                    // don't stop in case of cache deletion problem, but log a warning
                    Logger::warning("page upload: erasing page '%s': %s", $page->id(), $e->getMessage());
                }
            }

            // save the page into the database
            $this->pagemanager->add($page);
            $this->sendflashmessage('Page successfully uploaded', self::FLASH_SUCCESS);
            Logger::info("page '%s' uploaded by user '%s'", $page->id(), $this->user->id());
        } catch (RuntimeException $e) {
            $this->sendflashmessage('Upload failed: ' . $e->getMessage(), self::FLASH_ERROR);
            Logger::error('page upload: %s', $e->getMessage());
        }

        $this->routedirect('home');
    }

    public function flushrendercache(): never
    {
        $this->novisitor();

        if (!$this->user->issupereditor()) {
            $this->showtemplate('forbidden', [], 403);
        }
        try {
            $this->pagemanager->flushrendercache();
            $this->sendflashmessage('Render cache successfully deleted', self::FLASH_SUCCESS);
            $user = $this->user->id();
            Logger::info("Render cache successfully deleted by user '$user'");
        } catch (RuntimeException $e) {
            $msg = 'Error while trying to delete render cache: ' . $e->getMessage();
            $this->sendflashmessage($msg, self::FLASH_ERROR);
            Logger::error($msg);
        }
        $this->routedirect('home');
    }

    public function flushurlcache(): never
    {
        $this->novisitor();

        if (!$this->user->issupereditor()) {
            $this->showtemplate('forbidden', [], 403);
        }
        try {
            Fs::deletefile(Model::URLS_FILE);
            $this->sendflashmessage('URL cache successfully deleted', self::FLASH_SUCCESS);
            $user = $this->user->id();
            Logger::info("URL cache successfully deleted by user '$user'");
        } catch (Notfoundexception $e) {
            $this->sendflashmessage('URL cache is already deleted ' . $e->getMessage(), self::FLASH_WARNING);
        } catch (RuntimeException $e) {
            $msg = 'Error while trying to flush page render cache:' . $e->getMessage();
            $this->sendflashmessage($msg, self::FLASH_ERROR);
            Logger::error($msg);
        }
        $this->routedirect('home');
    }

    /**
     * Remove unused URLs from cache
     */
    public function cleanurlcache(): never
    {
        $this->novisitor();

        if (!$this->user->issupereditor()) {
            $this->showtemplate('forbidden', [], 403);
        }
        try {
            $urlchecker = new Serviceurlchecker(0);
            $removed = $urlchecker->cleancache($this->pagemanager);
            $urlchecker->savecache();
            $this->sendflashmessage("$removed unused url(s) where removed from cache.", self::FLASH_SUCCESS);
        } catch (RuntimeException $e) {
            $this->sendflashmessage($e, self::FLASH_ERROR);
            Logger::errorex($e);
        }
        $this->routedirect('home');
    }

    public function multi(): never
    {
        $this->novisitor();

        if (!$this->user->issupereditor()) {
            $this->showtemplate('forbidden', [], 403);
        }

        if (empty($_POST['pagesid'])) {
            $action = $_POST['action'] ?? 'edit';
            $this->sendflashmessage('Please select some pages to ' . $action, self::FLASH_WARNING);
            $this->routedirect('home');
        }

        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'edit':
                    $this->multiedit();
                    break;

                case 'delete':
                    $this->multidelete();
                    break;

                default:
                    $action = $_POST['action'];
                    throw new LogicException(
                        "Invalid action value provided through POST data: $action, should be edit|render|delete"
                    );
            }
        }
        $this->routedirect('home');
    }

    protected function multiedit(): void
    {
        $pagelist = $_POST['pagesid'] ?? [];
        $datas = $_POST['datas'] ?? [];
        $datas = array_filter($datas, function ($var) {
            return $var !== '';
        });
        $datas = array_map(function ($value) {
            if ($value === '!') {
                return '';
            } else {
                return $value;
            }
        }, $datas);
        $reset = $_POST['reset'] ?? [];
        $addtag = $_POST['addtag'] ?? '';
        $addauthor = $_POST['addauthor'] ?? '';
        $count = 0;
        $total = 0;
        foreach ($pagelist as $id) {
            $total++;
            try {
                $this->pagemanager->pageedit($id, $datas, $reset, $addtag, $addauthor);
                $count++;
            } catch (RuntimeException $e) {
                Logger::error($e);
            }
        }
        $this->sendstatflashmessage($count, $total, 'pages have been edited');
    }

    protected function multidelete(): void
    {
        if (isset($_POST['confirmdelete']) && $_POST['confirmdelete']) {
            $pagelist = $_POST['pagesid'] ?? [];
            $total = count($pagelist);
            $count = 0;
            $unlinkerror = false;
            foreach ($pagelist as $id) {
                try {
                    $this->pagemanager->delete(new Pagev2(['id' => $id]));
                    $user = $this->user->id();
                    Logger::info("User '$user' successfully deleted Page '$id'");
                    $count++;
                } catch (Filesystemexception $e) {
                    Logger::warning("Error while deleting Page '$id'" . $e->getMessage());
                    $unlinkerror = true;
                    $count++;
                } catch (Databaseexception $e) {
                    Logger::error("Could not delete Page $id: " . $e->getMessage());
                }
            }
            $this->sendstatflashmessage($count, $total, 'pages have been deleted');
            if ($unlinkerror) {
                $this->sendflashmessage('Could not delete some render files', self::FLASH_WARNING);
            }
        } else {
            $this->sendflashmessage('Confirm delete has not been cheked', self::FLASH_WARNING);
        }
    }
}
