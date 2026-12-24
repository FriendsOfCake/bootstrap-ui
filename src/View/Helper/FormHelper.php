<?php
declare(strict_types=1);

namespace BootstrapUI\View\Helper;

use Cake\Core\Configure;
use Cake\Core\Configure\Engine\PhpConfig;
use Cake\Utility\Hash;
use Cake\Utility\Inflector;
use Cake\View\Helper\FormHelper as CoreFormHelper;
use Cake\View\HtmlStringableInterface;
use Cake\View\View;
use InvalidArgumentException;

use function Cake\Core\h;
use function Cake\I18n\__;

class FormHelper extends CoreFormHelper
{
    use OptionsAwareTrait;

    /**
     * The default feedback style.
     *
     * @var string
     */
    public const FEEDBACK_STYLE_DEFAULT = 'default';

    /**
     * The tooltip feedback style.
     *
     * @var string
     */
    public const FEEDBACK_STYLE_TOOLTIP = 'tooltip';

    /**
     * Absolute positioning.
     *
     * @var string
     */
    public const POSITION_ABSOLUTE = 'absolute';

    /**
     * Fixed positioning.
     *
     * @var string
     */
    public const POSITION_FIXED = 'fixed';

    /**
     * Relative positioning.
     *
     * @var string
     */
    public const POSITION_RELATIVE = 'relative';

    /**
     * Static positioning.
     *
     * @var string
     */
    public const POSITION_STATIC = 'static';

    /**
     * Sticky positioning.
     *
     * @var string
     */
    public const POSITION_STICKY = 'sticky';

    /**
     * Form alignment types.
     *
     * @var array<int, string>
     */
    public const ALIGN_TYPES = [self::ALIGN_DEFAULT, self::ALIGN_HORIZONTAL, self::ALIGN_INLINE];

    /**
     * Default alignment.
     *
     * @var string
     */
    public const ALIGN_DEFAULT = 'default';

    /**
     * Horizontal alignment.
     *
     * @var string
     */
    public const ALIGN_HORIZONTAL = 'horizontal';

    /**
     * Inlline alignment.
     *
     * @var string
     */
    public const ALIGN_INLINE = 'inline';

    /**
     * First grid column.
     *
     * @var int
     */
    public const GRID_COLUMN_ONE = 0;

    /**
     * Second grid column.
     *
     * @var int
     */
    public const GRID_COLUMN_TWO = 1;

    /**
     * Set on `Form::create()` to tell if the type of alignment used (i.e. horizontal).
     *
     * @var string|null
     */
    protected ?string $align = null;

    /**
     * Set on `Form::create()` to tell grid type.
     *
     * @var array<array-key, mixed>|null
     */
    protected ?array $grid = null;

    /**
     * Set on `Form::create()` to tell the spacing type.
     *
     * @var string|false|null
     */
    protected string|false|null $spacing = null;

    /**
     * Default Bootstrap string templates.
     *
     * @var array<string, string>
     */
    protected array $templates = [
        'error' =>
            '<div id="{{id}}" class="invalid-feedback">{{content}}</div>',
        'errorTooltip' =>
            '<div id="{{id}}" class="invalid-tooltip">{{content}}</div>',
        'label' =>
            '<label{{attrs}}>{{text}}{{tooltip}}</label>',
        'help' =>
            '<div{{attrs}}>{{content}}</div>',
        'tooltip' =>
            '<span data-bs-toggle="tooltip" title="{{content}}" class="bi bi-info-circle-fill"></span>',
        'formGroupFloatingLabel' =>
            '{{input}}{{label}}',
        'inputContainer' =>
            '<div{{containerAttrs}} ' .
                'class="{{containerClass}}{{type}}{{required}}">{{content}}{{help}}</div>',
        'inputContainerError' =>
            '<div{{containerAttrs}} ' .
                'class="{{containerClass}}{{formGroupPosition}}{{type}}{{required}} is-invalid">' .
                    '{{content}}{{error}}{{help}}</div>',
        'checkboxContainer' =>
            '<div{{containerAttrs}} ' .
                'class="{{containerClass}}form-check{{variant}} ' .
                '{{type}}{{required}}">{{content}}{{help}}</div>',
        'checkboxContainerError' =>
            '<div{{containerAttrs}} ' .
                'class="{{containerClass}}form-check{{variant}} ' .
                '{{formGroupPosition}}{{type}}{{required}} is-invalid">' .
                '{{content}}{{error}}{{help}}</div>',
        'checkboxInlineContainer' =>
            '<div{{containerAttrs}} ' .
                'class="{{containerClass}}form-check{{variant}} form-check-inline align-top {{type}}{{required}}">' .
                    '{{content}}{{help}}</div>',
        'checkboxInlineContainerError' =>
            '<div{{containerAttrs}} ' .
                'class="{{containerClass}}form-check{{variant}} form-check-inline align-top ' .
                    '{{formGroupPosition}}{{type}}{{required}} is-invalid">{{content}}{{error}}{{help}}</div>',
        'checkboxFormGroup' =>
            '{{input}}{{label}}',
        'checkboxWrapper' =>
            '<div class="form-check{{variant}}">{{input}}{{label}}</div>',
        'checkboxInlineWrapper' =>
            '<div class="form-check{{variant}} form-check-inline">{{input}}{{label}}</div>',
        'radioContainer' =>
            '<div{{containerAttrs}} class="{{containerClass}}{{type}}{{required}}" role="group" ' .
                'aria-labelledby="{{groupId}}">{{content}}{{help}}</div>',
        'radioContainerError' =>
            '<div{{containerAttrs}} ' .
                'class="{{containerClass}}{{formGroupPosition}}{{type}}{{required}} is-invalid" ' .
                    'role="group" aria-labelledby="{{groupId}}">{{content}}{{error}}{{help}}</div>',
        'radioLabel' =>
            '<label{{attrs}}>{{text}}{{tooltip}}</label>',
        'radioWrapper' =>
            '<div class="form-check">{{hidden}}{{input}}{{label}}</div>',
        'radioInlineWrapper' =>
            '<div class="form-check form-check-inline">{{input}}{{label}}</div>',
        'staticControl' =>
            '<p class="form-control-plaintext">{{content}}</p>',
        'inputGroupContainer' =>
            '<div{{attrs}}>{{prepend}}{{content}}{{append}}</div>',
        'inputGroupText' =>
            '<span class="input-group-text">{{content}}</span>',
        'multicheckboxContainer' =>
            '<div{{containerAttrs}} class="{{containerClass}}{{type}}{{required}}" role="group" ' .
                'aria-labelledby="{{groupId}}">{{content}}{{help}}</div>',
        'multicheckboxContainerError' =>
            '<div{{containerAttrs}} ' .
                'class="{{containerClass}}{{formGroupPosition}}{{type}}{{required}} is-invalid" ' .
                    'role="group" aria-labelledby="{{groupId}}">{{content}}{{error}}{{help}}</div>',
        'multicheckboxControlLabel' =>
            '<label{{attrs}}>{{text}}{{tooltip}}</label>',
        'multicheckboxWrapper' =>
            '<fieldset class="%s">{{content}}</fieldset>',
        'multicheckboxLabel' =>
            '<legend class="col-form-label pt-0">{{text}}</legend>',
        'nestingLabel' =>
            '{{hidden}}{{input}}<label{{attrs}}>{{text}}{{tooltip}}</label>',
        'nestingLabelNestedInput' =>
            '{{hidden}}<label{{attrs}}>{{input}}{{text}}{{tooltip}}</label>',
        'submitContainer' =>
            '<div{{containerAttrs}} class="{{containerClass}}submit">{{content}}</div>',
        'errorClass' => 'is-invalid',
    ];

    /**
     * Templates set per alignment type
     *
     * @var array<string, array<string, string>>
     */
    protected array $templateSet = [
        'default' => [
        ],
        'inline' => [
            'elementWrapper' =>
                '<div class="col-auto">{{content}}</div>',
            'checkboxInlineContainer' =>
                '<div{{containerAttrs}} class="{{containerClass}}form-check{{variant}} {{type}}{{required}}">' .
                    '{{content}}{{help}}</div>',
            'checkboxInlineContainerError' =>
                '<div{{containerAttrs}} ' .
                    'class="{{containerClass}}form-check{{variant}} ' .
                        '{{formGroupPosition}}{{type}}{{required}} is-invalid">{{content}}{{error}}{{help}}</div>',
            'radioContainer' =>
                '<div{{containerAttrs}} ' .
                    'class="{{containerClass}}{{formGroupPosition}}{{type}}{{required}}" ' .
                    'role="group" aria-labelledby="{{groupId}}">' .
                    '{{content}}{{help}}</div>',
            'radioContainerError' =>
                '<div{{containerAttrs}} ' .
                    'class="{{containerClass}}{{formGroupPosition}}{{type}}{{required}} is-invalid" ' .
                    'role="group" aria-labelledby="{{groupId}}">' .
                    '{{content}}{{error}}{{help}}</div>',
            'radioLabel' =>
                '<span{{attrs}}>{{text}}{{tooltip}}</span>',
            'multicheckboxContainer' =>
                '<div{{containerAttrs}} ' .
                    'class="{{containerClass}}d-flex {{formGroupPosition}}{{type}}{{required}}" ' .
                        'role="group" aria-labelledby="{{groupId}}">{{content}}{{help}}</div>',
            'multicheckboxContainerError' =>
                '<div{{containerAttrs}} ' .
                    'class="{{containerClass}}d-flex {{formGroupPosition}}{{type}}{{required}} is-invalid" ' .
                            'role="group" aria-labelledby="{{groupId}}">{{content}}{{error}}{{help}}</div>',
            'multicheckboxControlLabel' =>
                '<span{{attrs}}>{{text}}{{tooltip}}</span>',
            'multicheckboxWrapper' =>
                '<fieldset>{{content}}</fieldset>',
            'multicheckboxLabel' =>
                '<legend class="col-form-label float-none pt-0">{{text}}</legend>',
        ],
        'horizontal' => [
            'label' =>
                '<label{{attrs}}>{{text}}{{tooltip}}</label>',
            'formGroup' =>
                '{{label}}<div class="%s">{{input}}{{error}}{{help}}</div>',
            'formGroupFloatingLabel' =>
                '<div class="%s form-floating">{{input}}{{label}}{{error}}{{help}}</div>',
            'checkboxFormGroup' =>
                '<div class="%s"><div class="form-check{{variant}}">{{input}}{{label}}{{error}}{{help}}</div></div>',
            'checkboxInlineFormGroup' =>
                '<div class="%s"><div class="form-check{{variant}} form-check-inline">{{input}}{{label}}</div></div>',
            'submitContainer' =>
                '<div{{containerAttrs}} class="{{containerClass}}row"><div class="%s">{{content}}</div></div>',
            'inputContainer' =>
                '<div{{containerAttrs}} class="{{containerClass}}row {{type}}{{required}}">' .
                    '{{content}}</div>',
            'inputContainerError' =>
                '<div{{containerAttrs}} ' .
                    'class="{{containerClass}}row {{formGroupPosition}}{{type}}{{required}} is-invalid">' .
                    '{{content}}</div>',
            'checkboxContainer' =>
                '<div{{containerAttrs}} class="{{containerClass}}row {{type}}{{required}}">{{content}}</div>',
            'checkboxContainerError' =>
                '<div{{containerAttrs}} class="{{containerClass}}row ' .
                    '{{formGroupPosition}}{{type}}{{required}} is-invalid">' .
                    '{{content}}</div>',
            'radioContainer' =>
                '<div{{containerAttrs}} class="{{containerClass}}row {{type}}{{required}}" ' .
                    'role="group" aria-labelledby="{{groupId}}">' .
                    '{{content}}</div>',
            'radioContainerError' =>
                '<div{{containerAttrs}} class="{{containerClass}}row ' .
                    '{{formGroupPosition}}{{type}}{{required}} is-invalid" ' .
                    'role="group" aria-labelledby="{{groupId}}">' .
                    '{{content}}</div>',
            'radioLabel' =>
                '<label{{attrs}}>{{text}}{{tooltip}}</label>',
            'multicheckboxContainer' =>
                '<div{{containerAttrs}} class="{{containerClass}}row {{type}}{{required}}" ' .
                    'role="group" aria-labelledby="{{groupId}}">' .
                    '{{content}}</div>',
            'multicheckboxContainerError' =>
                '<div{{containerAttrs}} class="{{containerClass}}row ' .
                    '{{formGroupPosition}}{{type}}{{required}} is-invalid" ' .
                    'role="group" aria-labelledby="{{groupId}}">' .
                    '{{content}}</div>',
            'multicheckboxControlLabel' =>
                '<label{{attrs}}>{{text}}{{tooltip}}</label>',
        ],
    ];

    /**
     * Default Bootstrap widgets.
     *
     * @var array<string, mixed>
     */
    protected array $widgets = [
        'button' => 'BootstrapUI\View\Widget\ButtonWidget',
        'datetime' => 'BootstrapUI\View\Widget\DateTimeWidget',
        'select' => 'BootstrapUI\View\Widget\SelectBoxWidget',
        'textarea' => 'BootstrapUI\View\Widget\TextareaWidget',
        '_default' => 'BootstrapUI\View\Widget\BasicWidget',
    ];

    /**
     * {@inheritDoc}
     *
     * Additionally to the core form helper options, the following BootstrapUI related options are supported:
     *
     * - `align` - The default alignment to use for all forms.
     * - `grid` - The default grid setup to use for all horizontal forms.
     * - `spacing` - The spacing to use for all forms. Can be either a string to define a class that will be
     *   used for all form alignments, or an array of strings, keyed by the alignment type to define individual
     *   classes to use per alignment. Set to `false` to disable automatic spacing class usage.
     * - `templateSet` - An array of template sets, keyed by the alignment type.
     */
    public function __construct(View $View, array $config = [])
    {
        $this->defaultConfig = [
            'align' => static::ALIGN_DEFAULT,
            'errorClass' => version_compare(Configure::version(), '5.2.0', '<') ? 'is-invalid' : null,
            'grid' => [
                static::GRID_COLUMN_ONE => 2,
                static::GRID_COLUMN_TWO => 10,
            ],
            'spacing' => null,
            'templates' => $this->templates + $this->defaultConfig['templates'],
        ] + $this->defaultConfig;

        if (isset($this->defaultConfig['templateSet'])) {
            $templateSet = Hash::merge($this->templateSet, $this->defaultConfig['templateSet']);
        } else {
            $templateSet = $this->templateSet;
        }
        $this->defaultConfig['templateSet'] = $templateSet;

        $this->defaultWidgets = $this->widgets + $this->defaultWidgets;

        parent::__construct($View, $config);
    }

    /**
     * {@inheritDoc}
     *
     * Additionally to the core form helper create options, the following BootstrapUI related options are supported:
     *
     * - `spacing` - The spacing to use for the form. Can be either a string to define a class, or boolean `false` to
     *   disable automatic spacing class usage.
     */
    public function create(mixed $context = null, array $options = []): string
    {
        $options += [
            'class' => null,
            'align' => null,
            'templates' => [],
            'spacing' => null,
        ];

        // This is only for backwards compatibility with CakePHP < 5.2
        if ($this->getConfig('errorClass')) {
            $this->setConfig('templates.errorClass', $this->getConfig('errorClass'));
        }

        return parent::create($context, $this->processFormOptions($options));
    }

    /**
     * @inheritDoc
     */
    public function label(
        string $fieldName,
        HtmlStringableInterface|string|null $text = null,
        array $options = [],
    ): string {
        unset($options['floating']);

        return parent::label($fieldName, $text, $options);
    }

    /**
     * @inheritDoc
     */
    public function submit(?string $caption = null, array $options = []): string
    {
        $options += [
            'class' => 'primary',
        ];
        $options = $this->applyButtonClasses($options);
        $options = $this->containerOptions(null, $options);

        $result = parent::submit($caption, $options);

        return $this->postProcessElement($result, null, $options);
    }

    /**
     * @inheritDoc
     */
    public function select(string $fieldName, iterable $options = [], array $attributes = []): string
    {
        $attributes['injectFormControl'] = false;
        $attributes = $this->injectClasses('form-select', $attributes);

        return parent::select($fieldName, $options, $attributes);
    }

    /**
     * {@inheritDoc}
     *
     * Additionally to the core form helper options, the following BootstrapUI related options are supported:
     *
     * - `container` - An array of container attributes, with `class` being a special case, prepending the value to
     *   the existing list of classes instead of replacing them.
     * - `append` - Append addon to input.
     * - `prepend` - Prepend addon to input.
     * - `inline` - Boolean for generating inline checkbox/radio.
     * - `switch` - Boolean for generating switch style checkboxes.
     * - `help` - Help text to include in the input container.
     * - `tooltip` - Tooltip text to include in the control's label.
     * - `feedbackStyle` - The feedback style to use, `default`, or `tooltip` (will cause `formGroupPosition` to be set
     *   to `relative` unless explicitly configured otherwise).
     * - `formGroupPosition` - CSS positioning of form groups, `absolute`, `fixed`, `relative`, `static`, or `sticky`.
     * - `spacing` - The spacing to use for the control. Can be either a string to define a class, or boolean `false`
     *   to disable automatic spacing class usage.
     */
    public function control(string $fieldName, array $options = []): string
    {
        $options += [
            'feedbackStyle' => null,
            'formGroupPosition' => null,
            'prepend' => null,
            'append' => null,
            'inline' => null,
            'switch' => null,
            'type' => null,
            'label' => null,
            'error' => null,
            'required' => null,
            'options' => null,
            'help' => null,
            'tooltip' => null,
            'templates' => [],
            'templateVars' => [],
            'labelOptions' => true,
            'container' => null,
            'spacing' => null,
        ];
        $options = $this->parseOptions($fieldName, $options);
        $options['nestedInput'] ??= $this->getConfig('nestedCheckboxAndRadio');

        $newTemplates = $options['templates'];
        if ($newTemplates) {
            $this->templater()->push();
            $templateMethod = is_string($options['templates']) ? 'load' : 'add';
            $this->templater()->{$templateMethod}($options['templates']);
            $options['templates'] = [];
        }

        try {
            switch ($options['type']) {
                case 'checkbox':
                case 'radio':
                case 'select':
                case 'range':
                    $function = $options['type'] . 'Options';
                    $options = $this->{$function}($fieldName, $options);
                    break;

                default:
                    $options = $this->labelOptions($fieldName, $options);
                    break;
            }

            $options = $this->spacingOptions($fieldName, $options);
            $options = $this->containerOptions($fieldName, $options);
            $options = $this->feedbackStyleOptions($fieldName, $options);
            $options = $this->ariaOptions($fieldName, $options);
            $options = $this->placeholderOptions($fieldName, $options);
            $options = $this->helpOptions($fieldName, $options);
            $options = $this->tooltipOptions($fieldName, $options);

            if (
                isset($options['append'])
                || isset($options['prepend'])
            ) {
                $options['injectErrorClass'] = $this->getConfig('templates.errorClass');
            }

            $nestedInput = $options['nestedInput'];
            unset(
                $options['formGroupPosition'],
                $options['feedbackStyle'],
                $options['spacing'],
                $options['inline'],
                $options['nestedInput'],
                $options['switch'],
            );

            // Core `control()` only honors the `nestedInput` option for checkboxes.
            // Radio and multi-checkbox inputs read it from the `nestedCheckboxAndRadio`
            // config, so set it for the duration of the call.
            $nestedCheckboxAndRadio = $this->getConfig('nestedCheckboxAndRadio');
            $this->setConfig('nestedCheckboxAndRadio', $nestedInput);
            try {
                $result = parent::control($fieldName, $options);
            } finally {
                $this->setConfig('nestedCheckboxAndRadio', $nestedCheckboxAndRadio);
            }

            $result = $this->postProcessElement($result, $fieldName, $options);
        } finally {
            if ($newTemplates) {
                $this->templater()->pop();
            }
        }

        return $result;
    }

    /**
     * Modify options and templates based on spacing.
     *
     * @param string $fieldName Field name.
     * @param array<string, mixed> $options Options. See `$options` argument of `control()` method.
     * @return array<string, mixed>
     */
    protected function spacingOptions(string $fieldName, array $options): array
    {
        if (!isset($options['spacing'])) {
            $options['spacing'] = $this->spacing;
        }

        if ($options['spacing'] === false) {
            return $options;
        }

        if ($this->align !== static::ALIGN_INLINE) {
            $options['templates'] += [
                'multicheckboxWrapper' => sprintf(
                    $this->templater()->getConfig('multicheckboxWrapper'),
                    $options['spacing'],
                ),
            ];
        }

        return $options;
    }

    /**
     * Modify the options for container templates.
     *
     * @param string|null $fieldName Field name.
     * @param array<string, mixed> $options Options. See `$options` argument of `control()` method.
     * @return array<string, mixed>
     */
    protected function containerOptions(?string $fieldName, array $options): array
    {
        if (
            $this->align !== static::ALIGN_INLINE
            && isset($options['type'])
            && isset($options['spacing'])
            && $options['spacing'] !== false
        ) {
            $options['container'] = $this->injectClasses($options['spacing'], (array)($options['container'] ?? []));
        }

        if (
            $this->align !== static::ALIGN_HORIZONTAL
            && isset($options['label']['floating'])
            && $options['label']['floating']
        ) {
            $options['container'] = $this->injectClasses('form-floating', (array)($options['container'] ?? []));
        }

        $containerOptions = $options['container'] ?? [];
        unset($options['container']);

        if (isset($containerOptions['class'])) {
            $options['templateVars']['containerClass'] = $containerOptions['class'] . ' ';
            unset($containerOptions['class']);
        }
        if (!empty($containerOptions)) {
            $options['templateVars']['containerAttrs'] = $this->templater()->formatAttributes($containerOptions);
        }

        return $options;
    }

    /**
     * Modify options for checkbox controls.
     *
     * @param string $fieldName Field name.
     * @param array<string, mixed> $options Options. See `$options` argument of `control()` method.
     * @return array<string, mixed>
     */
    protected function checkboxOptions(string $fieldName, array $options): array
    {
        if ($options['label'] !== false) {
            $options['label'] = $this->injectClasses('form-check-label', (array)$options['label']);
        }

        if ($this->align === static::ALIGN_HORIZONTAL) {
            $options['inline'] = false;
        }

        if (
            $options['inline']
            || $this->align === static::ALIGN_INLINE
        ) {
            $checkboxContainer = $this->templater()->get('checkboxInlineContainer');
            $checkboxContainerError = $this->templater()->get('checkboxInlineContainerError');

            $options['templates']['checkboxContainer'] = $checkboxContainer;
            $options['templates']['checkboxContainerError'] = $checkboxContainerError;
        }

        if ($options['nestedInput']) {
            $options['templates']['nestingLabel'] = $this->templater()->get('nestingLabelNestedInput');
        }

        if ($options['switch']) {
            $options['templateVars']['variant'] = ' form-switch';
        }

        return $options;
    }

    /**
     * Modify options for radio controls.
     *
     * @param string $fieldName Field name.
     * @param array<string, mixed> $options Options. See `$options` argument of `control()` method.
     * @return array<string, mixed>
     */
    protected function radioOptions(string $fieldName, array $options): array
    {
        $options = $this->labelOptions($fieldName, $options);

        $options = $this->injectClasses('form-check-input', $options);

        $groupId =
        $options['templateVars']['groupId'] =
            $this->domId($fieldName . '-group-label');

        if ($options['label'] !== false) {
            $options['label']['templateVars']['groupId'] = $groupId;
            $options['label']['id'] = $groupId;
        }

        if ($options['label'] !== false) {
            $labelClasses = [];
            if ($this->align !== static::ALIGN_INLINE) {
                $labelClasses[] = 'd-block';
            }
            if ($this->align === static::ALIGN_HORIZONTAL) {
                $labelClasses[] = 'pt-0';
            }
            if ($labelClasses) {
                $options['label'] = $this->injectClasses($labelClasses, (array)$options['label']);
            }
        }

        $options['templates']['label'] = $this->templater()->get('radioLabel');

        if (
            $options['inline']
            || $this->align === static::ALIGN_INLINE
        ) {
            $options['templates']['radioWrapper'] = $this->templater()->get('radioInlineWrapper');
        }

        if ($options['nestedInput']) {
            $options['templates']['nestingLabel'] = $this->templater()->get('nestingLabelNestedInput');
        }

        return $options;
    }

    /**
     * Modify options for select controls.
     *
     * @param string $fieldName Field name.
     * @param array<string, mixed> $options Options. See `$options` argument of `control()` method.
     * @return array<string, mixed>
     */
    protected function selectOptions(string $fieldName, array $options): array
    {
        $options = $this->labelOptions($fieldName, $options);

        $labelClasses = [];

        if (isset($options['multiple']) && $options['multiple'] === 'checkbox') {
            $options['type'] = 'multicheckbox';

            $groupId =
            $options['templateVars']['groupId'] =
                $this->domId($fieldName . '-group-label');

            if ($options['label'] !== false) {
                $options['label']['templateVars']['groupId'] = $groupId;
                $options['label']['id'] = $groupId;
            }

            if ($options['label'] !== false) {
                if ($this->align !== static::ALIGN_INLINE) {
                    $labelClasses[] = 'd-block';
                }
                if ($this->align === static::ALIGN_HORIZONTAL) {
                    $labelClasses[] = 'pt-0';
                }
            }

            $options['templates']['label'] = $this->templater()->get('multicheckboxControlLabel');

            $options = $this->injectClasses('form-check-input', $options);

            if (
                $options['inline']
                || $this->align === static::ALIGN_INLINE
            ) {
                $wrapper = $this->templater()->get('checkboxInlineWrapper');
                $options['templates']['checkboxWrapper'] = $wrapper;
            }

            if ($options['nestedInput']) {
                $options['templates']['nestingLabel'] = $this->templater()->get('nestingLabelNestedInput');
            }

            if ($options['switch']) {
                $options['templateVars']['variant'] = ' form-switch';
            }
        }

        if (
            $this->align === static::ALIGN_INLINE
            && $options['label'] !== false
            && !$options['label']['floating']
        ) {
            $labelClasses[] = 'visually-hidden';
        }

        if ($labelClasses) {
            $options['label'] = $this->injectClasses($labelClasses, (array)$options['label']);
        }

        return $options;
    }

    /**
     * Modify options for range controls.
     *
     * @param string $fieldName Field name.
     * @param array<string, mixed> $options Options. See `$options` argument of `control()` method.
     * @return array<string, mixed>
     */
    protected function rangeOptions(string $fieldName, array $options): array
    {
        $options = $this->labelOptions($fieldName, $options);
        $options['injectFormControl'] = false;

        if (
            $options['label'] !== false
            && $this->align === static::ALIGN_HORIZONTAL
        ) {
            $options['label'] = $this->injectClasses('pt-0', (array)$options['label']);
        }

        return $this->injectClasses('form-range', $options);
    }

    /**
     * Modify the options for labels.
     *
     * @param string|null $fieldName Field name.
     * @param array<string, mixed> $options Options. See `$options` argument of `control()` method.
     * @return array<string, mixed>
     */
    protected function labelOptions(?string $fieldName, array $options): array
    {
        if ($options['label'] !== false) {
            $options['label'] = (array)$options['label'] + [
                'floating' => false,
            ];

            $labelClasses = [];
            if ($options['label']['floating']) {
                $options['templates']['formGroup'] = $this->templater()->get('formGroupFloatingLabel');
            }

            if (
                $this->align !== static::ALIGN_HORIZONTAL
                && !$options['label']['floating']
            ) {
                $labelClasses[] = 'form-label';
            }

            if ($this->align === static::ALIGN_HORIZONTAL) {
                if (!$options['label']['floating']) {
                    $size = $this->gridClass(static::GRID_COLUMN_ONE);
                    $labelClasses[] = "col-form-label $size";
                } else {
                    $labelClasses[] = 'ps-4';
                }
            }

            if (
                $this->align === static::ALIGN_INLINE
                && !$options['label']['floating']
            ) {
                $labelClasses[] = 'visually-hidden';
            }

            if ($labelClasses) {
                $options['label'] = $this->injectClasses($labelClasses, $options['label']);
            }
        }

        return $options;
    }

    /**
     * Modify templates based on error style.
     *
     * @param string $fieldName Field name.
     * @param array<string, mixed> $options Options. See `$options` argument of `control()` method.
     * @return array<string, mixed>
     */
    protected function feedbackStyleOptions(string $fieldName, array $options): array
    {
        $formGroupPosition = $options['formGroupPosition'] ?: $this->getConfig('formGroupPosition');
        $feedbackStyle = $options['feedbackStyle'] ?: $this->getConfig('feedbackStyle');

        if (
            $this->align === static::ALIGN_INLINE
            && $feedbackStyle === null
        ) {
            $feedbackStyle = static::FEEDBACK_STYLE_TOOLTIP;
        }

        if ($feedbackStyle === static::FEEDBACK_STYLE_TOOLTIP) {
            $options['templates']['error'] = $this->templater()->get('errorTooltip');
        }

        if (
            $formGroupPosition === null
            && $feedbackStyle === static::FEEDBACK_STYLE_TOOLTIP
        ) {
            $formGroupPosition = static::POSITION_RELATIVE;
        }

        if ($formGroupPosition !== null) {
            $options['templateVars']['formGroupPosition'] = 'position-' . $formGroupPosition . ' ';
        }

        return $options;
    }

    /**
     * Modify options for aria attributes.
     *
     * @param string $fieldName Field name.
     * @param array<string, mixed> $options Options. See `$options` argument of `control()` method.
     * @return array<string, mixed>
     */
    protected function ariaOptions(string $fieldName, array $options): array
    {
        if (
            $options['type'] === 'hidden'
            || ($options['type'] === 'select'
            && isset($options['multiple'])
            && $options['multiple'] === 'checkbox')
            || (
                isset($options['aria-describedby'])
                && isset($options['aria-invalid'])
            )
        ) {
            return $options;
        }

        $isError =
            $options['error'] !== false &&
            $this->isFieldError($fieldName);

        $describedByIds = [];

        if ($isError) {
            $describedByIds[] = $this->domId($fieldName . '-error');
        }

        if ($options['help']) {
            if (
                is_array($options['help'])
                && isset($options['help']['id'])
            ) {
                $descriptorId = $options['help']['id'];
            } else {
                $descriptorId = $this->domId($fieldName . '-help');
            }

            $describedByIds[] = $descriptorId;
        }

        if ($describedByIds) {
            $options['aria-describedby'] = $describedByIds;
        }

        return $options;
    }

    /**
     * Modify options for placeholders.
     *
     * @param string $fieldName Field name.
     * @param array<string, mixed> $options Options. See `$options` argument of `control()` method.
     * @return array<string, mixed>
     */
    protected function placeholderOptions(string $fieldName, array $options): array
    {
        if (
            !isset($options['placeholder'])
            && isset($options['label']['floating'])
            && $options['label']['floating']
            && in_array($options['type'], ['text', 'textarea'], true)
        ) {
            if (isset($options['label']['text'])) {
                $options['placeholder'] = $options['label']['text'];
            } else {
                $text = $fieldName;
                if (strpos($text, '.') !== false) {
                    $fieldElements = explode('.', $text);
                    $text = array_pop($fieldElements);
                }
                if (substr($text, -3) === '_id') {
                    $text = substr($text, 0, -3);
                }

                $options['placeholder'] = __(Inflector::humanize(Inflector::underscore($text)));
            }
        }

        return $options;
    }

    /**
     * Modify options for control's help.
     *
     * @param string $fieldName Field name.
     * @param array<string, mixed> $options Options. See `$options` argument of `control()` method.
     * @return array<string, mixed>
     */
    protected function helpOptions(string $fieldName, array $options): array
    {
        if ($options['help'] === null) {
            return $options;
        }

        if (!is_array($options['help'])) {
            $options['help'] = [
                'content' => $options['help'],
            ];
        }

        if (!isset($options['help']['id'])) {
            $options['help']['id'] = $this->domId($fieldName . '-help');
        }

        $helpClasses = ['form-text'];
        if ($this->align === static::ALIGN_INLINE) {
            $helpClasses[] = 'visually-hidden';
        }

        $options['help'] = $this->injectClasses($helpClasses, $options['help']);

        $options['help'] = $this->templater()->format('help', [
            'content' => $options['help']['content'],
            'attrs' => $this->templater()->formatAttributes($options['help'], ['content']),
        ]);

        return $options;
    }

    /**
     * Modify options for control's tooltip.
     *
     * @param string $fieldName Field name.
     * @param array<string, mixed> $options Options. See `$options` argument of `control()` method.
     * @return array<string, mixed>
     */
    protected function tooltipOptions(string $fieldName, array $options): array
    {
        if (
            $options['tooltip']
            && $options['label'] !== false
            && !($options['label']['floating'] ?? false)
        ) {
            $tooltip = $this->templater()->format(
                'tooltip',
                ['content' => $options['tooltip']],
            );
            $options['label']['templateVars']['tooltip'] = ' ' . $tooltip;
        }
        unset($options['tooltip']);

        return $options;
    }

    /**
     * Post processes a generated form element.
     *
     * @param string $html The form element HTML.
     * @param string|null $fieldName The field name.
     * @param array<string, mixed> $options The element generation options (see `$options` argument for `button()`,
     *  `submit()`, and `control()`).
     * @return string
     * @see button()
     * @see submit()
     * @see control()
     */
    protected function postProcessElement(string $html, ?string $fieldName, array $options): string
    {
        if ($this->align === static::ALIGN_INLINE) {
            $html = $this->templater()->format('elementWrapper', [
                'content' => $html,
            ]);
        }

        return $html;
    }

    /**
     * @inheritDoc
     */
    public function checkbox(string $fieldName, array $options = []): array|string
    {
        $options = $this->injectClasses('form-check-input', $options);

        return parent::checkbox($fieldName, $options);
    }

    /**
     * @inheritDoc
     */
    public function radio(string $fieldName, iterable $options = [], array $attributes = []): string
    {
        $attributes = $this->multiInputAttributes($attributes);

        return parent::radio($fieldName, $options, $attributes);
    }

    /**
     * @inheritDoc
     */
    public function multiCheckbox(string $fieldName, iterable $options, array $attributes = []): string
    {
        $attributes = $this->multiInputAttributes($attributes);

        return parent::multiCheckbox($fieldName, $options, $attributes);
    }

    /**
     * Set options for radio and multi checkbox inputs.
     *
     * @param array<string, mixed> $attributes Attributes
     * @return array<string, mixed>
     */
    protected function multiInputAttributes(array $attributes): array
    {
        $classPrefix = 'form-check';

        $attributes += ['label' => true];
        $attributes = $this->injectClasses($classPrefix . '-input', $attributes);

        if ($attributes['label'] === true) {
            $attributes['label'] = [];
        }
        if ($attributes['label'] !== false) {
            $attributes['label'] = $this->injectClasses($classPrefix . '-label', $attributes['label']);
        }

        return $attributes;
    }

    /**
     * Creates a color input.
     *
     * @param string $fieldName The field name.
     * @param array<string, mixed> $options Array of options or HTML attributes.
     * @return string
     */
    public function color(string $fieldName, array $options = []): string
    {
        $options['injectFormControl'] = false;
        $options = $this->injectClasses('form-control form-control-color', $options);

        return $this->text($fieldName, ['type' => 'color'] + $options);
    }

    /**
     * @inheritDoc
     */
    public function end(array $secureAttributes = []): string
    {
        $this->clearFormState();

        return parent::end($secureAttributes);
    }

    /**
     * Used to place plain text next to label within a form.
     *
     * ### Options:
     *
     * - `hiddenField` - boolean to indicate if you want value for field included
     *    in a hidden input. Defaults to true.
     *
     * @param string $fieldName Name of a field, like this "modelname.fieldname"
     * @param array<string, mixed> $options Array of HTML attributes.
     * @return string An HTML text input element.
     */
    public function staticControl(string $fieldName, array $options = []): string
    {
        $options += [
            'escape' => true,
            'required' => false,
            'secure' => true,
            'hiddenField' => true,
        ];

        $secure = $options['secure'];
        $hiddenField = $options['hiddenField'];
        unset($options['secure'], $options['hiddenField']);

        $options = $this->initInputField(
            $fieldName,
            ['secure' => static::SECURE_SKIP] + $options,
        );

        $content = $options['escape'] ? h($options['val']) : $options['val'];
        $static = $this->formatTemplate('staticControl', [
            'content' => $content,
        ]);

        if (!$hiddenField) {
            return $static;
        }

        if ($secure === true && $this->formProtector) {
            /** @psalm-suppress InternalMethod */
            $this->formProtector->addField(
                $options['name'],
                true,
                (string)$options['val'],
            );
        }

        $options['type'] = 'hidden';

        return $static . $this->widget('hidden', $options);
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options The options for the input element.
     * @return array<string, mixed>|string The generated input element, or an array of input markup if `checkbox()`
     *   is called with the `hiddenField` option set to `_split`.
     */
    protected function getInput(string $fieldName, array $options): array|string
    {
        unset($options['help']);

        return parent::getInput($fieldName, $options);
    }

    /**
     * @inheritDoc
     */
    protected function groupTemplate(array $options): string
    {
        $groupTemplate = $options['options']['type'] . 'FormGroup';
        if (!$this->templater()->get($groupTemplate)) {
            $groupTemplate = 'formGroup';
        }

        return $this->templater()->format($groupTemplate, [
            'input' => $options['input'] ?? [],
            'label' => $options['label'],
            'error' => $options['error'],
            'templateVars' => $options['options']['templateVars'] ?? [],
            'help' => $options['options']['help'],
        ]);
    }

    /**
     * @inheritDoc
     */
    protected function inputContainerTemplate(array $options): string
    {
        $inputContainerTemplate = $options['options']['type'] . 'Container' . $options['errorSuffix'];
        if (!$this->templater()->get($inputContainerTemplate)) {
            $inputContainerTemplate = 'inputContainer' . $options['errorSuffix'];
        }

        return $this->templater()->format($inputContainerTemplate, [
            'content' => $options['content'],
            'error' => $options['error'],
            'required' => $options['options']['required'] ? ' required' : '',
            'type' => $options['options']['type'],
            'templateVars' => $options['options']['templateVars'] ?? [],
            'help' => $options['options']['help'],
        ]);
    }

    /**
     * @inheritDoc
     */
    protected function parseOptions(string $fieldName, array $options): array
    {
        $options = parent::parseOptions($fieldName, $options);
        $options += ['id' => $this->domId($fieldName)];
        if (is_string($options['label'])) {
            $options['label'] = ['text' => $options['label']];
        }

        return $options;
    }

    /**
     * Processes form creation options.
     *
     * Handles per-form scoped tasks like form alignment detection/switching.
     *
     * @param array<string, mixed> $options Options.
     * @return array<string, mixed> Modified options.
     */
    protected function processFormOptions(array $options): array
    {
        if (!$options['align']) {
            $options['align'] = $this->detectFormAlignment($options);
        }

        if (is_array($options['align'])) {
            $this->grid = $options['align'];
            $options['align'] = static::ALIGN_HORIZONTAL;
        } elseif ($options['align'] === static::ALIGN_HORIZONTAL) {
            $this->grid = $this->getConfig('grid');
        }

        if (!in_array($options['align'], static::ALIGN_TYPES)) {
            throw new InvalidArgumentException(
                'Invalid valid for `align` option. Valid values are: ' . implode(', ', static::ALIGN_TYPES),
            );
        }

        $this->align = $options['align'];

        unset($options['align']);

        if (!isset($options['spacing'])) {
            $options['spacing'] = $this->getSpacingForAlignment($this->align);
        }
        $this->spacing = $options['spacing'];
        unset($options['spacing']);

        $templates = $this->config['templateSet'][$this->align];
        if (is_string($options['templates'])) {
            $options['templates'] = (new PhpConfig())->read($options['templates']);
        }

        if ($this->align === static::ALIGN_DEFAULT) {
            $options['templates'] += $templates;

            return $options;
        }

        if ($this->align === static::ALIGN_INLINE) {
            $options = $this->injectClasses(
                [
                    'row',
                    $this->spacing,
                    'align-items-center',
                ],
                $options,
            );
            $options['templates'] += $templates;

            return $options;
        }

        $templates['label'] = sprintf(
            $templates['label'],
            $this->gridClass(static::GRID_COLUMN_ONE),
        );
        $templates['radioLabel'] = sprintf(
            $templates['radioLabel'],
            $this->gridClass(static::GRID_COLUMN_ONE),
        );
        $templates['multicheckboxControlLabel'] = sprintf(
            $templates['multicheckboxControlLabel'],
            $this->gridClass(static::GRID_COLUMN_ONE),
        );
        $templates['formGroup'] = sprintf(
            $templates['formGroup'],
            $this->gridClass(static::GRID_COLUMN_TWO),
        );

        $offsetGridClass = implode(' ', [
            $this->gridClass(static::GRID_COLUMN_ONE, true),
            $this->gridClass(static::GRID_COLUMN_TWO),
        ]);
        $containers = [
            'checkboxFormGroup',
            'checkboxInlineFormGroup',
            'formGroupFloatingLabel',
            'submitContainer',
        ];
        foreach ($containers as $value) {
            $templates[$value] = sprintf($templates[$value], $offsetGridClass);
        }

        $options['templates'] += $templates;

        return $options;
    }

    /**
     * Returns a Bootstrap grid class (i.e. `col-md-2`).
     *
     * @param int $columnIndex The zero-based column index.
     * @param bool $offset If true, will append `offset-` to the class.
     * @return string Classes.
     */
    protected function gridClass(int $columnIndex, bool $offset = false): string
    {
        if ($this->grid === null) {
            return '';
        }

        $class = 'col-%s-';
        if ($offset) {
            $class = 'offset-%s-';
        }

        if (isset($this->grid[$columnIndex])) {
            return sprintf($class, 'md') . $this->grid[$columnIndex];
        }

        $classes = [];
        foreach ($this->grid as $screen => $positions) {
            if (isset($positions[$columnIndex])) {
                array_push($classes, sprintf($class, $screen) . $positions[$columnIndex]);
            }
        }

        return implode(' ', $classes);
    }

    /**
     * Detects the form alignment when possible.
     *
     * @param array<string, mixed> $options Options.
     * @return string Form alignment type. One of `default`, `horizontal` or `inline`.
     */
    protected function detectFormAlignment(array $options): string
    {
        foreach ([static::ALIGN_HORIZONTAL, static::ALIGN_INLINE] as $align) {
            if ($this->checkClasses('form-' . $align, (array)$options['class'])) {
                return $align;
            }
        }

        return $this->getConfig('align');
    }

    /**
     * Returns the spacing class for the given alignment.
     *
     * If no spacing classes have been explicitly configured via the helper's `spacing` option, this method will by
     * default return `g-3` for inline alignment, and `mb-3` for horizontal and default alignments.
     *
     * May return `false` to indicate that no spacing should be used.
     *
     * @param string $align The alignment type for which to retrieve the spacing class.
     * @return string|false
     */
    protected function getSpacingForAlignment(string $align): string|false
    {
        $spacing = $this->getConfig('spacing');

        if ($spacing === false) {
            return false;
        }

        if (
            $spacing !== null
            && !is_array($spacing)
        ) {
            $spacing = [
                static::ALIGN_DEFAULT => $spacing,
                static::ALIGN_HORIZONTAL => $spacing,
                static::ALIGN_INLINE => $spacing,
            ];
        }
        $spacing = (array)$spacing + [
            static::ALIGN_DEFAULT => 'mb-3',
            static::ALIGN_HORIZONTAL => 'mb-3',
            static::ALIGN_INLINE => 'g-3',
        ];

        return $spacing[$align];
    }

    /**
     * Clears per-form scoped state.
     *
     * @return void
     */
    protected function clearFormState(): void
    {
        $this->align = null;
        $this->grid = null;
        $this->spacing = null;
    }
}
