/**
 * VoiceThisText block editor: exclude content from audio narration.
 *
 * Block-level: adds/removes the `audio-skip` class (API-compatible).
 * Inline: wraps selection in <span class="audio-skip">.
 */
(function (wp) {
    'use strict';

    if (!wp || !wp.richText || !wp.blockEditor || !wp.hooks) {
        return;
    }

    var el = wp.element.createElement;
    var Fragment = wp.element.Fragment;
    var __ = wp.i18n.__;
    var registerFormatType = wp.richText.registerFormatType;
    var toggleFormat = wp.richText.toggleFormat;
    var RichTextToolbarButton = wp.blockEditor.RichTextToolbarButton;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var BlockControls = wp.blockEditor.BlockControls;
    var PanelBody = wp.components.PanelBody;
    var ToggleControl = wp.components.ToggleControl;
    var ToolbarGroup = wp.components.ToolbarGroup;
    var ToolbarButton = wp.components.ToolbarButton;
    var createHigherOrderComponent = wp.compose.createHigherOrderComponent;
    var addFilter = wp.hooks.addFilter;
    var getBlockType = wp.blocks.getBlockType;

    var SKIP_CLASS = 'audio-skip';
    var FORMAT_NAME = 'vtt/audio-skip';

    function parseClasses(className) {
        if (!className || typeof className !== 'string') {
            return [];
        }
        return className.split(/\s+/).filter(Boolean);
    }

    function hasSkipClass(className) {
        return parseClasses(className).indexOf(SKIP_CLASS) !== -1;
    }

    function withSkipClass(className, enabled) {
        var classes = parseClasses(className).filter(function (c) {
            return c !== SKIP_CLASS;
        });

        if (enabled) {
            classes.push(SKIP_CLASS);
        }

        return classes.length ? classes.join(' ') : '';
    }

    function blockSupportsClassName(name) {
        var blockType = getBlockType(name);
        if (!blockType) {
            return false;
        }
        // className support defaults to true unless explicitly disabled.
        return blockType.supports && blockType.supports.className === false
            ? false
            : true;
    }

    registerFormatType(FORMAT_NAME, {
        title: __('Exclude from audio', 'voicethistext'),
        tagName: 'span',
        className: SKIP_CLASS,
        edit: function (props) {
            return el(RichTextToolbarButton, {
                icon: 'controls-volumeoff',
                title: __('Exclude from audio', 'voicethistext'),
                onClick: function () {
                    props.onChange(
                        toggleFormat(props.value, {
                            type: FORMAT_NAME,
                        })
                    );
                },
                isActive: props.isActive,
            });
        },
    });

    var withAudioSkipControl = createHigherOrderComponent(function (BlockEdit) {
        return function (props) {
            if (!blockSupportsClassName(props.name)) {
                return el(BlockEdit, props);
            }

            var className = props.attributes.className;
            var isSkipped = hasSkipClass(className);

            function setSkipped(enabled) {
                props.setAttributes({
                    className: withSkipClass(className, enabled),
                });
            }

            return el(
                Fragment,
                null,
                el(BlockEdit, props),
                props.isSelected &&
                    el(
                        BlockControls,
                        { group: 'other' },
                        el(
                            ToolbarGroup,
                            null,
                            el(ToolbarButton, {
                                icon: 'controls-volumeoff',
                                label: __('Exclude from audio', 'voicethistext'),
                                isPressed: isSkipped,
                                onClick: function () {
                                    setSkipped(!isSkipped);
                                },
                            })
                        )
                    ),
                props.isSelected &&
                    el(
                        InspectorControls,
                        null,
                        el(
                            PanelBody,
                            {
                                title: __('VoiceThisText', 'voicethistext'),
                                initialOpen: false,
                            },
                            el(ToggleControl, {
                                label: __('Exclude from audio', 'voicethistext'),
                                help: __(
                                    'Keeps this content visible in the post, but it will not be spoken or billed.',
                                    'voicethistext'
                                ),
                                checked: isSkipped,
                                onChange: setSkipped,
                            })
                        )
                    )
            );
        };
    }, 'withAudioSkipControl');

    addFilter(
        'editor.BlockEdit',
        'vtt/with-audio-skip-control',
        withAudioSkipControl
    );
})(window.wp);
