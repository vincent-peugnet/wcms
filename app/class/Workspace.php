<?php

namespace Wcms;

use donatj\UserAgent\UserAgentParser;

class Workspace extends Item
{
    protected bool $showeditorleftpanel = true;
    protected bool $showeditorrightpanel = false;
    protected bool $showhomeoptionspanel = false;
    protected bool $showhomebookmarkspanel = true;
    protected bool $showmediaoptionspanel = false;
    protected bool $showmediatreepanel = true;
    protected bool $showurlfilterpanel = false;
    protected bool $showcommentfilterpanel = false;

    /**
     * Instead of adaptative menu expansion, collapse them all at page load.
     * Usefull for mobile browsing.
     * @var bool $collapsemenu
     **/
    protected bool $collapsemenu = false;

    protected int $fontsize = 15;
    protected string $mediadisplay = self::LIST;
    protected string $commentdisplay = self::TIMELINE;
    protected string $highlighttheme = self::THEME_AUTO;

    /** Proportionnal Markdown headings */
    protected bool $markdownheading = true;

    public const FONTSIZE_MIN = 5;
    public const FONTSIZE_MAX = 99;

    public const LIST = 'list';
    public const GALLERY = 'gallery';
    public const TIMELINE = 'timeline';
    public const MEDIA_DISPLAY = [self::LIST, self:: GALLERY];
    public const COMMENT_DISPLAY = [self::LIST, self:: TIMELINE];

    public const THEME_DEFAULT = 'default';
    public const THEME_MONOKAI = 'monokai';
    public const THEME_NONE = 'none';
    public const THEME_AUTO = 'auto';
    public const THEMES = [self::THEME_DEFAULT, self::THEME_MONOKAI, self::THEME_NONE, self::THEME_AUTO];

    /**
     * If no data is provided (or set to null), Workspace will use the default config
     * If the UA parser detect a mobile as client, the default mobile setting are used
     *
     * @param ?mixed[] $data
     */
    public function __construct(?array $data = null)
    {
        if ($data === null) {
            $ua = new UserAgentParser();
            if (is_mobile($ua->parse())) {
                $this->resettomobiledefault();
            }
        } else {
            $this->hydrate($data);
        }
    }

    protected function resettomobiledefault(): void
    {
        $this->showeditorleftpanel = false;
        $this->showeditorrightpanel = false;
        $this->showhomeoptionspanel = false;
        $this->showhomebookmarkspanel = false;
        $this->showmediaoptionspanel = false;
        $this->showmediatreepanel = true;
        $this->showurlfilterpanel = false;
        $this->showcommentfilterpanel = false;
        $this->collapsemenu = true;
        $this->highlighttheme = self::THEME_NONE;
        $this->markdownheading = true;
    }

    public function showeditorleftpanel(): bool
    {
        return $this->showeditorleftpanel;
    }

    public function showeditorrightpanel(): bool
    {
        return $this->showeditorrightpanel;
    }

    public function showhomeoptionspanel(): bool
    {
        return $this->showhomeoptionspanel;
    }

    public function showhomebookmarkspanel(): bool
    {
        return $this->showhomebookmarkspanel;
    }

    public function showmediaoptionspanel(): bool
    {
        return $this->showmediaoptionspanel;
    }

    public function showmediatreepanel(): bool
    {
        return $this->showmediatreepanel;
    }

    public function showurlfilterpanel(): bool
    {
        return $this->showurlfilterpanel;
    }

    public function showcommentfilterpanel(): bool
    {
        return $this->showcommentfilterpanel;
    }

    public function collapsemenu(): bool
    {
        return $this->collapsemenu;
    }

    public function fontsize(): int
    {
        return $this->fontsize;
    }

    public function mediadisplay(): string
    {
        return $this->mediadisplay;
    }

    public function commentdisplay(): string
    {
        return $this->commentdisplay;
    }

    public function highlighttheme(): string
    {
        return $this->highlighttheme;
    }

    public function markdownheading(): bool
    {
        return $this->markdownheading;
    }

    public function setshoweditorleftpanel(bool $show): void
    {
        $this->showeditorleftpanel = $show;
    }

    public function setshoweditorrightpanel(bool $show): void
    {
        $this->showeditorrightpanel = $show;
    }

    public function setshowhomeoptionspanel(bool $show): void
    {
        $this->showhomeoptionspanel = $show;
    }

    public function setshowhomebookmarkspanel(bool $show): void
    {
        $this->showhomebookmarkspanel = $show;
    }

    public function setshowmediaoptionspanel(bool $show): void
    {
        $this->showmediaoptionspanel = $show;
    }

    public function setshowmediatreepanel(bool $show): void
    {
        $this->showmediatreepanel = $show;
    }

    public function setshowurlfilterpanel(bool $show): void
    {
        $this->showurlfilterpanel = $show;
    }

    public function setshowcommentfilterpanel(bool $show): void
    {
        $this->showcommentfilterpanel = $show;
    }

    public function setcollapsemenu(bool $collapse): void
    {
        $this->collapsemenu = $collapse;
    }

    public function setfontsize(int $fontsize): void
    {
        if ($fontsize >= self::FONTSIZE_MIN && $fontsize <= self::FONTSIZE_MAX) {
            $this->fontsize = $fontsize;
        }
    }

    public function setmediadisplay(string $mediadisplay): void
    {
        if (in_array($mediadisplay, self::MEDIA_DISPLAY)) {
            $this->mediadisplay = $mediadisplay;
        }
    }

    public function setcommentdisplay(string $commentdisplay): void
    {
        if (in_array($commentdisplay, self::COMMENT_DISPLAY)) {
            $this->commentdisplay = $commentdisplay;
        }
    }

    public function sethighlighttheme(string $theme): void
    {
        if (in_array($theme, self::THEMES)) {
            $this->highlighttheme = $theme;
        }
    }

    public function setmarkdownheading(bool $markdownheading): void
    {
        $this->markdownheading = $markdownheading;
    }
}
