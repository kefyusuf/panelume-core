<?php

declare(strict_types=1);

namespace Panelume\Pages;

abstract class Page
{
    protected string $slug;

    protected string $navigationLabel = '';

    protected ?string $navigationGroup = null;

    protected ?string $icon = null;

    protected ?string $view = null;

    protected ?Header $header = null;

    protected ?Footer $footer = null;

    final public function __construct(string $slug)
    {
        $this->slug = $slug;
    }

    public static function make(string $slug): static
    {
        return new static($slug);
    }

    public static function register(string $slug): static
    {
        $page = new static($slug);
        app(PageRegistry::class)->register($page);

        return $page;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getNavigationLabel(): string
    {
        return $this->navigationLabel !== '' ? $this->navigationLabel : $this->slug;
    }

    public function getNavigationGroup(): ?string
    {
        return $this->navigationGroup;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function getView(): ?string
    {
        return $this->view;
    }

    public function getHeader(): ?Header
    {
        return $this->header;
    }

    public function getFooter(): ?Footer
    {
        return $this->footer;
    }

    public function getRoute(): string
    {
        $prefix = 'admin';
        if (function_exists('app') && app()->bound('config')) {
            $prefix = (string) config('fastpanel.prefix', 'admin');
        }

        $path = '/'.trim($prefix, '/').'/page/'.$this->slug;

        if (function_exists('app') && app()->bound('url')) {
            return url(ltrim($path, '/'));
        }

        return $path;
    }

    public function navigationLabel(string $label): static
    {
        $this->navigationLabel = $label;

        return $this;
    }

    public function navigationGroup(?string $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function icon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function view(string $view): static
    {
        $this->view = $view;

        return $this;
    }

    public function header(Header $header): static
    {
        $this->header = $header;

        return $this;
    }

    public function footer(Footer $footer): static
    {
        $this->footer = $footer;

        return $this;
    }
}
