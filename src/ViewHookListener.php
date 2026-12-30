<?php

declare(strict_types=1);

namespace Plugin\ModernPublicPlayer;

use App\Event\BuildView;

final class ViewHookListener
{
    public const string SCRIPT_SRC = '/play-assets/panel-nav.js';

    public const string SCRIPT_TAG = "\n<script defer src=\"/play-assets/panel-nav.js\"></script>\n";

    public function __invoke(BuildView $event): void
    {
        $view = $event->getView();
        if (!is_object($view) || !method_exists($view, 'getSections')) {
            return;
        }

        $sections = $view->getSections();
        if (!is_object($sections) || !method_exists($sections, 'append')) {
            return;
        }

        if (method_exists($sections, 'get')) {
            $existing = $sections->get('bodyjs');
            if (is_string($existing) && str_contains($existing, self::SCRIPT_SRC)) {
                return;
            }
        }

        $sections->append('bodyjs', self::SCRIPT_TAG);
    }
}
