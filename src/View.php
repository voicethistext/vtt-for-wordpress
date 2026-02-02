<?php

namespace VoiceThisText\VttForWordPress;

use Jeffreyvr\WPViews\WPViews;

class View
{
    public static function render(...$args)
    {
        return (new WPViews(viewPath: VTTFORWORDPRESS_PLUGIN_DIR.'/resources/views', useDotNotation: true))
            ->render(...$args);
    }
}
