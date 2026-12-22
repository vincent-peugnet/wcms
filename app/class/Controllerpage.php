<?php

namespace Wcms;

use AltoRouter;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use ResourceBundle;
use RuntimeException;
use Wcms\Exception\Database\Notfoundexception;
use Wcms\Exception\Databaseexception;
use Wcms\Exception\Filesystemexception;

class Controllerpage extends Controller
{
    protected Page $page;
    protected Modelmedia $mediamanager;

    public function __construct(AltoRouter $router)
    {
        parent::__construct($router);

        $this->mediamanager = new Modelmedia();
    }

    /**
     * Check a given page ID. If it's not a valid ID, then redirect to the clean ID version.
     * If it's valid, setup $this->page` with a new empty Page using given ID.
     *
     * @param $id                           The id received by the router
     * @param $route                        The route that was used
     */
    protected function setpage(string $id, string $route): void
    {
        $cleanid = Model::idclean($id);
        if ($cleanid !== $id) {
            if ($route === 'pageadd') {
                $_SESSION['dirtyid'][$cleanid] = rawurldecode($id);
            }
            http_response_code(308);
            $this->routedirect($route, ['page' => $cleanid]);
        } else {
            $this->page = $this->pagemanager->newpage(['id' => $cleanid]);
        }
    }

    /**
     * Try yo import by multiple way the called page
     *
     * @return bool                         If a page is found and stored in `$this->page`
     *
     * @todo maybe throw error instead of logging to let the upper code choose what to do
     */
    protected function importpage(): bool
    {
        try {
            if (isset($_SESSION['pageupdate']['id']) && $_SESSION['pageupdate']['id'] === $this->page->id()) {
                $this->page = $this->pagemanager->parsepage($_SESSION['pageupdate']);
                unset($_SESSION['pageupdate']);
                return true;
            } else {
                $this->page = $this->pagemanager->get($this->page);
                return true;
            }
        } catch (RuntimeException $e) {
            return false;
        }
    }

    /**
     * show credentials for unconnected editors for a specific page
     *
     * @param string $route direction to redirect after the connection form
     * @return void
     */
    protected function pageconnect(string $route): void
    {
        if ($this->user->isvisitor()) {
            $this->showconnect($route, $this->page->id());
        }
    }

    public function render(string $page): never
    {
        $this->setpage($page, 'pageupdate');

        if ($this->importpage() && $this->user->iseditor()) {
            try {
                $urlchecker = Config::urlchecker() ? new Serviceurlchecker(6) : null;
                $this->page = $this->pagemanager->renderpage($this->page, $this->router, $urlchecker);
                $this->pagemanager->update($this->page);
                $this->pagemanager->templaterender($this->page, $this->router);
            } catch (RuntimeException $e) {
                $msg = $e->getMessage();
                Logger::error("Error while trying to render '$page': $msg");
            }
        }
        http_response_code(307);
        $this->routedirect('pageread', ['page' => $this->page->id()]);
    }

    /**
     * Delete render cache of all related pages
     *
     * @param string[]|Page[] $relatedpages        List of page ids
     */
    protected function removecaches(array $relatedpages): void
    {
        foreach ($relatedpages as $page) {
            try {
                $this->pagemanager->removecache($page);
            } catch (RuntimeException $e) {
                Logger::errorex($e, true);
            }
        }
    }

    /**
     * Minimal response to HEAD request.
     * Return either 200, 308 or 404 response codes.
     * Password protected, private and not_published Pages are considered as 200 OK
     */
    public function readhead(string $page): never
    {
        $this->setpage($page, 'pageread');
        if ($this->importpage()) {
            http_response_code(200);
        } else {
            http_response_code(404);
        }
        exit;
    }

    /**
     * When a client want to display a page
     * Match domain.com/PAGE_ID
     * May send HTML, or redirect, or just 304 headers
     *
     * @param string $page page ID
     */
    public function read(string $page): never
    {
        $this->setpage($page, 'pageread');

        if (!$this->importpage()) {
            $this->showtemplate(
                'alertexistnot',
                ['page' => $this->page, 'subtitle' => Config::existnot()],
                404
            );
        }

        // Check page password
        if (!empty($this->page->password())) {
            if (empty($_POST['pagepassword']) || $_POST['pagepassword'] !== $this->page->password()) {
                $this->showtemplate('alertpagepassword', [
                    'pageid' => $this->page->id(),
                    'subtitle' => Config::passwordprotected(),
                ]);
            }
        }

        if (!$this->canread($this->page)) {
            switch ($this->page->secure()) {
                case Page::NOT_PUBLISHED:
                    $this->showtemplate(
                        'alertnotpublished',
                        ['page' => $this->page, 'subtitle' => Config::notpublished()],
                        403
                    );

                case Page::PRIVATE:
                    $this->showtemplate(
                        'alertprivate',
                        ['page' => $this->page, 'subtitle' => Config::private()],
                        403
                    );
            }
        }

        try {
            if ($this->pagemanager->needtoberendered($this->page)) {
                if (Config::deletelinktocache()) {
                    $oldlinkto = $this->page->linkto();
                }
                // only check URLs online if user is an editor
                $timeout = $this->user->isinvite() ? 3 : 0;
                $urlchecker = Config::urlchecker() ? new Serviceurlchecker($timeout) : null;
                $this->page = $this->pagemanager->renderpage($this->page, $this->router, $urlchecker);
                if (isset($oldlinkto)) {
                    $relatedpages = array_unique(array_merge($oldlinkto, $this->page->linkto()));
                    $this->removecaches($relatedpages);
                }
            }

            $this->pagemanager->templaterender($this->page, $this->router);

            $this->page->adddisplaycount();
            if ($this->user->isvisitor()) {
                $this->page->addvisitcount();
            }
            $this->pagemanager->update($this->page);
        } catch (RuntimeException $e) {
            Logger::error("Error while trying to read page '$page':" . $e->getMessage());
        }


        // redirection using Location and 302
        // If redirecting to a dead page or an invalid URL, redirection is canceled
        if (!empty($this->page->redirection()) && $this->page->refresh() === 0 && $this->page->sleep() === 0) {
            try {
                if (Model::idcheck($this->page->redirection())) {
                    $this->routedirect('pageread', ['page' => $this->page->redirection()]);
                } else {
                    $url = getfirsturl($this->page->redirection());
                    $this->redirect($url);
                }
            } catch (RuntimeException $e) {
                Logger::warning("Page '$page' redirect to existing page or a valid URL");
            }
        }

        // check for a potential alert stored in session
        $alert = $this->servicesession->consumealert($this->page->id());

        // read rendered HTML and apply post process render if necessary
        $html = file_get_contents(Model::HTML_RENDER_DIR . $page . '.html');
        $postprocessor = new Servicepostprocess($this->page, $this->user, $alert);
        $html = $postprocessor->process($html);

        // Do some sleep if the page need to
        sleep($this->page->sleep());

        // Check if page can be cached by the Web browser
        if ($this->page->canbecached()) {
            // Remove HTTP headers added by PHP session_start()
            header_remove("Expires");
            header_remove("Cache-Control");
            header_remove("Pragma");

            // Activate cache strategy and send 'Last modified' which corrspond to page render date.
            $daterender = $this->page->daterender();
            assert($daterender instanceof DateTimeImmutable);
            $lastmodified = date_format($daterender->setTimezone(new DateTimeZone('GMT')), DATE_RFC7231);
            header('Cache-Control: max-age=0, must-revalidate');
            header("Last-Modified: $lastmodified");

            // Check if the client already have a version of the page
            if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE'])) {
                $ifmodifiedsince = DateTime::createFromFormat(
                    DATE_RFC7231,
                    $_SERVER['HTTP_IF_MODIFIED_SINCE'],
                    new DateTimeZone('GMT')
                );

                // If the version is still valid (not modified since download), we can send a 304 response and exit.
                if ($ifmodifiedsince >= $this->page->daterender()) {
                    http_response_code(304);
                    exit;
                }
            }
        }

        // If the page cannot be cached, or the client don't have an old version of the page, we send the HTML
        http_response_code(200);
        echo $html;
        exit;
    }

    public function edit(string $page): never
    {
        $this->setpage($page, 'pageedit');
        $this->pageconnect('pageedit');

        if (!$this->importpage()) {
            $this->routedirect('pageread', ['page' => $this->page->id()]);
        }

        if (!$this->canedit($this->page)) {
            $this->showtemplate('forbidden', ['route' => 'pageedit', 'id' => $this->page->id()], 403);
        }

        $pageids = $this->pagemanager->ids();
        $datas['templates']['selection'] = array_intersect($pageids, Config::templates());
        $datas['templates']['others'] = array_diff($pageids, Config::templates());
        $datas['faviconlist'] = $this->mediamanager->listfavicon();
        $datas['thumbnaillist'] = $this->mediamanager->listthumbnail();
        $datas['target'] = hash('crc32', $this->page->id() . rand(0, 2048));
        $datas['editorlist'] = $this->usermanager->list(User::minlevel(User::INVITE), 'level', 1);
        $datas['page'] = $this->page;
        $datas['locales'] = ResourceBundle::getLocales('');

        $backlinkopt = new Opt(['linkto' => $this->page->id()]);
        $datas['homebacklink'] = $backlinkopt->getaddress();

        $datas['urls'] = [];
        if (Config::urlchecker() && count($this->page->externallinks()) > 0) {
            $urlchecker = new Serviceurlchecker();
            foreach ($this->page->externallinks() as $url => $status) {
                try {
                    $datas['urls'][$url] = $urlchecker->info($url);
                } catch (RuntimeException $e) {
                    // No cached infos about this URL
                }
            }
        }



        $this->showtemplate('edit', $datas);
    }

    /**
     * When a client want to add a page.
     * Match domain.com/PAGE_ID/add
     *
     * @throws RuntimeException if page creation failed (this should be managed by wiki admin)
     */
    public function add(string $page): never
    {
        $this->setpage($page, 'pageadd');

        $this->pageconnect('pageadd');

        if (!$this->user->iseditor()) {
            $this->showtemplate('forbidden', ['route' => 'pageedit', 'id' => $this->page->id()], 403);
        }

        if ($this->importpage()) {
            $message = 'page already exist with this ID';
            $this->showtemplate(
                'forbidden',
                ['route' => 'pageedit', 'id' => $this->page->id(), 'message' => $message],
                403
            );
        }

        $this->page->reset();
        if (isset($_SESSION['dirtyid'])) {
            $this->page->settitle($_SESSION['dirtyid'][$page]);
            unset($_SESSION['dirtyid']);
        }
        try {
            $this->page->addauthor($this->user->id());
            $this->pagemanager->add($this->page);
            $user = $this->user->id();
            Logger::info("User '$user' successfully added Page '$page'");
            $this->routedirect('pageedit', ['page' => $this->page->id()]);
        } catch (RuntimeException $e) {
            $msg = "add page '$page': " . $e->getMessage();
            Logger::error($msg);
            throw new RuntimeException($msg);
        }
    }

    /**
     * Same as duplicate, but params are inverted
     *
     * @throws RuntimeException in case of database errors (this should be managed by wiki admin)
     */
    public function addascopy(string $page, string $copy): never
    {
        $this->duplicate($copy, $page);
    }

    /**
     * serve a JSON
     */
    public function download(string $page): never
    {
        $this->setpage($page, 'pagedownload');

        if (!$this->importpage()) {
            $this->routedirect('pageread', ['page' => $page]);
        }

        $this->pageconnect('pagedownload');

        if (!$this->canedit($this->page)) {
            $this->showtemplate('forbidden', ['id' => $this->page->id(), 'route' => 'pagedownload'], 403);
        }

        $this->page->setcommentcount(0);
        $this->page->setdatecomment(null);

        $json = json_encode($this->page->dry(), JSON_PRETTY_PRINT);
        $filename = $this->page->id() . '.json';

        header('Content-Description: File Transfer');
        header('Content-Type: application/json; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        echo $json;

        exit;
    }

    /**
     * Import page and save it into the database
     */
    public function upload(): never
    {
        if ($this->user->isvisitor()) {
            http_response_code(401);
            exit;
        }
        if (!$this->user->issupereditor()) {
            $this->showtemplate('forbidden', [], 403);
        }

        $page = $this->pagemanager->getfromfile();

        if ($page !== false) {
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

            if ($_POST['erase'] || !$this->pagemanager->exist($page)) {
                try {
                    $this->pagemanager->add($page);
                    $this->sendflashmessage('Page successfully uploaded', self::FLASH_SUCCESS);
                } catch (RuntimeException $e) {
                    $this->sendflashmessage($e->getMessage(), self::FLASH_ERROR);
                    Logger::errorex($e);
                }
            } else {
                $this->sendflashmessage(
                    'Page ID already exist, check remplace if you want to erase it',
                    self::FLASH_WARNING
                );
            }
        } else {
            $msg = 'Error while importing page from File';
            Logger::error($msg);
            $this->sendflashmessage($msg, self::FLASH_ERROR);
        }
        $this->routedirect('home');
    }

    public function logout(string $page): never
    {
        if (!$this->user->isvisitor()) {
            $this->disconnect();
            $this->routedirect('pageread', ['page' => $page]);
        } else {
            $this->routedirect('pageread', ['page' => $page]);
        }
    }

    public function login(string $page): never
    {
        if ($this->user->isvisitor()) {
            $this->showconnect('pageread', $page);
        } else {
            $this->routedirect('pageread', ['page' => $page]);
        }
    }

    public function delete(string $page): never
    {
        $this->setpage($page, 'pagedelete');
        if ($this->importpage() && $this->candelete($this->page)) {
            $linksto = new Opt();
            $linksto->setlinkto($this->page->id());
            $pageslinkingto = $this->pagemanager->list($linksto);
            $cancelroute = isset($_GET['route']) ? $_GET['route'] : 'pageread';
            $this->showtemplate('delete', [
                'page' => $this->page,
                'pageexist' => true,
                'pageslinkingtocount' => count($pageslinkingto),
                'cancelroute' => $cancelroute,
            ]);
        } else {
            $this->routedirect('pageread', ['page' => $this->page->id()]);
        }
    }

    /**
     * @todo maybe show an error view if deletion failed
     */
    public function confirmdelete(string $page): never
    {
        if ($this->user->isvisitor()) {
            $this->showtemplate('forbidden', [], 403);
        }

        $this->setpage($page, 'pageconfirmdelete');
        if (!$this->importpage() || !$this->candelete($this->page)) {
            $this->showtemplate('forbidden', ['route' => 'pageread', 'id' => $this->page->id()], 403);
        }

        /** Delete page JSON and render cache */
        try {
            $this->pagemanager->delete($this->page);
            $user = $this->user->id();
            Logger::info("User '$user' uccessfully deleted Page '$page'");
        } catch (Filesystemexception $e) {
            Logger::warning("Error while deleting Page '$page'" . $e->getMessage());
        } catch (Databaseexception $e) {
            Logger::error("Could not delete Page $page: " . $e->getMessage());
        }

        /** Delete the associated comments if there is some */
        try {
            $commentmanager = new Modelcomment();
            $commentmanager->delete($this->page->id());
        } catch (Databaseexception $e) {
            Logger::error("Could not delete Page $page comments: " . $e->getMessage());
        }

        /** Invalidate backlinks cache by deleting rendered files */
        $linksto = new Opt();
        $linksto->setlinkto($this->page->id());
        $backlinks = $this->pagemanager->list($linksto);
        $this->removecaches($backlinks);

        // redirect to the origin of the delete request
        if (isset($_POST['route']) && $_POST['route'] === 'home') {
            $this->routedirect('home');
        } else {
            $this->routedirect('pageread', ['page' => $this->page->id()]);
        }
    }

    /**
     * Copy a page from the editor UI menu
     */
    public function postcopy(string $page): never
    {
        if ($this->user->isvisitor()) {
            http_response_code(401);
            exit;
        }

        try {
            $this->page = $this->pagemanager->get($page);
        } catch (RuntimeException $e) {
            http_response_code(500);
            exit;
        }

        if (!$this->canedit($this->page)) {
            $this->showtemplate('forbidden', [], 403);
        }

        $newid = $_POST['id'] ?? null;
        $resetdatecreation = boolval($_POST['resetdatecreation'] ?? true);
        $resetcounters = boolval($_POST['resetcounters'] ?? true);

        try {
            $this->pagemanager->copy($this->page, $newid, $resetdatecreation, $resetcounters);
            $this->sendflashmessage('page successfully copied', self::FLASH_SUCCESS);
            Logger::info(
                "User '%s' successfully copied page '%s' to new ID '%s'",
                $this->user->id(),
                $this->page->id(),
                $newid
            );
            $this->routedirect('pageedit', ['page' => $newid]);
        } catch (RuntimeException $e) {
            $msg = sprintf("page copy '%s': %s", $this->page->id(), $e->getMessage());
            Logger::error($msg);
            $this->sendflashmessage($msg, self::FLASH_ERROR);
            $this->routedirect('pageedit', ['page' => $this->page->id()]);
        }
    }

    /**
     * @throws RuntimeException in case of database errors (this should be managed by wiki admin)
     */
    public function duplicate(string $page, string $duplicate): never
    {
        $this->setpage($page, 'pageduplicate');

        $this->pageconnect('pageduplicate');

        if (!$this->importpage()) {
            $this->showtemplate(
                'alertexistnot',
                ['page' => $this->page, 'subtitle' => Config::existnot()],
                404
            );
        }

        if (!$this->canedit($this->page)) {
            $msg = sprintf("page copy '%s': user '%s' not allowed", $this->page->id(), $this->user->id());
            Logger::warning($msg);
            $this->showtemplate('forbidden', ['route' => 'pageread', 'id' => $this->page->id()], 403);
        }

        try {
            $this->pagemanager->copy($this->page, $duplicate);
            Logger::info(
                "User '%s' successfully copied page '%s' to new ID '%s'",
                $this->user->id(),
                $this->page->id(),
                $duplicate
            );
            $this->routedirect('pageread', ['page' => $duplicate]);
        } catch (RuntimeException $e) {
            $msg = sprintf("page copy '%s': %s", $this->page->id(), $e->getMessage());
            Logger::error($msg);
            if ($e instanceof Databaseexception) {
                throw new RuntimeException($msg);
            } else {
                $this->showtemplate('forbidden', ['message' => $e->getMessage()], 403);
            }
        }
    }

    public function update(string $page): never
    {
        if ($this->user->isvisitor()) {
            $this->showtemplate('forbidden', [], 403);
        }

        $this->setpage($page, 'pageupdate');

        if (!$this->importpage()) {
            $this->routedirect('pageedit', ['page' => $this->page->id()]);
        }

        if (!$this->canedit($this->page)) {
            // If the editor session finished during the editing, let's try to reconnect to save the editing
            $_SESSION['pageupdate'] = $_POST;
            $_SESSION['pageupdate']['id'] = $this->page->id();
            $this->routedirect('connect');
        }

        $oldpage = clone $this->page;
        $this->page->hydrate($_POST);

        // Check if someone else edited the page during the editing.
        if ($oldpage->datemodif() != $this->page->datemodif()) {
            $this->sendflashmessage(
                'Page has been modified somewhere else, copy your work and redresh the page.',
                self::FLASH_WARNING
            );
            $_SESSION['pageupdate'] = $_POST;
            $_SESSION['pageupdate']['id'] = $this->page->id();
            $this->routedirect('pageedit', ['page' => $this->page->id()]);
        }

        // protect page version change
        if ($oldpage->version() !== $this->page->version()) {
            $this->sendflashmessage("Page version does not match", self::FLASH_ERROR);
            $this->routedirect('pageedit', ['page' => $this->page->id()]);
        }

        // comment count and comment date should not be modified by user update
        $this->page->setcommentcount($oldpage->commentcount());
        $this->page->setdatecomment($oldpage->datecomment());

        try {
            $this->page->updateedited();
            $this->page->addauthor($this->user->id()); // prevent editor from removing itself from authors
            $this->pagemanager->update($this->page);
            $this->sendflashmessage('Page succesfully updated', self::FLASH_SUCCESS);
        } catch (RuntimeException $e) {
            $this->sendflashmessage('Error while trying to update', self::FLASH_ERROR);
            Logger::error("Error while trying to update Page '$page': " . $e->getMessage());
        }
        $this->routedirect('pageedit', ['page' => $this->page->id()]);
    }


    /**
     * Permanent redirection to a page.
     * Send a `301` HTTP code.
     *
     * Used only with Route `pageread/` redirecting to `pageread`
     */
    public function pagepermanentredirect(string $page): never
    {
        $path = $this->generate('pageread', ['page' => Model::idclean($page)]);
        header("Location: $path", true, 301);
        exit;
    }

    /**
     * Send a `404` HTTP code and display 'Command not found'
     */
    public function commandnotfound(string $page, string $command): never
    {
        $this->showtemplate('alertcommandnotfound', ['command' => $command, 'id' => strip_tags($page)], 404);
    }
}
