# Configuration

- [Enabling individual rules](#enabling-individual-rules)
- [Skipping rules](#skipping-rules)
- [Configuring a rule](#configuring-a-rule)

## Enabling individual rules

Individual rules can be enabled on their own via `->withRules([...])` instead of `->withSets([...])`:

```php
use MSpirkov\Yii2\Rector\Rules\ReplaceClassnameWithClassRector;
use MSpirkov\Yii2\Rector\Rules\ReplaceExistenceCheckWithExistsRector;
use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths(...)
    ->withRules([
        ReplaceClassnameWithClassRector::class,
        ReplaceExistenceCheckWithExistsRector::class,
    ]);
```

## Skipping rules

Any rule — whether pulled in through a set or added individually — can be turned off entirely via
`->withSkip([...])`:

```php
use MSpirkov\Yii2\Rector\Rules\MergeModelRulesRector;
use MSpirkov\Yii2\Rector\Yii2SetList;
use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths(...)
    ->withSets([
        Yii2SetList::DEPRECATION,
        Yii2SetList::CODE_QUALITY,
        Yii2SetList::PHPDOC,
    ])
    ->withSkip([
        MergeModelRulesRector::class,
    ]);
```

Mapping a rule to a list of paths/patterns instead skips it only there, leaving it active everywhere else — handy
for legacy code that isn't ready for a particular rule yet:

```php
    ->withSkip([
        MergeModelRulesRector::class => [
            __DIR__ . '/src/Legacy/*',
        ],
    ]);
```

A plain path/pattern (no rule class key) skips those files from every rule, Yii2-specific or not.

## Configuring a rule

`AddPropertyTagsRector` and `RemoveRedundantPropertyTagsRector` accept a `skippedClasses` option — see the
[rule reference](rules.md) for the exact shape of each — and `AddPropertyTagsRector` additionally
accepts `insertBeforeTags`. Configure them via `->withConfiguredRule()`, with the option names as array keys:

```php
use MSpirkov\Yii2\Rector\Rules\AddPropertyTagsRector;
use MSpirkov\Yii2\Rector\Yii2SetList;
use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths(...)
    ->withSets([
        Yii2SetList::DEPRECATION,
        Yii2SetList::CODE_QUALITY,
        Yii2SetList::PHPDOC,
    ])
    ->withConfiguredRule(AddPropertyTagsRector::class, [
        'skippedClasses' => [
            'App\Models\LegacyModel',
            'App\Models\Product' => ['internalNotes'],
        ],
        'insertBeforeTags' => ['@author', '@since'],
    ]);
```

`App\Models\LegacyModel` above is skipped entirely (a plain array value), while only the `internalNotes` property
is skipped on `App\Models\Product` (a class-name key mapped to a list of property names) — every other property
on it is still processed normally.
