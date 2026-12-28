<img alt="Rector extension for Yii2" src="https://github.com/user-attachments/assets/f1e7febc-8649-4dfb-8712-269eff08f00b" />

# Rector extension for Yii2

[![PHP](https://img.shields.io/badge/%3E%3D7.4-7A86B8.svg?style=for-the-badge&logo=php&logoColor=white&label=PHP)](https://www.php.net/releases/7_4_0.php)
[![Yii2](https://img.shields.io/badge/%3E%3D2.0.53-247BA0.svg?style=for-the-badge&logo=yii&logoColor=white&label=Yii)](https://github.com/yiisoft/yii2/releases/tag/2.0.53)
[![Rector](https://img.shields.io/badge/%3E%3D2.9.3-247BA0.svg?style=for-the-badge&label=Rector)](https://github.com/rectorphp/rector/releases/tag/2.9.3)
[![Total Downloads](https://img.shields.io/packagist/dt/mspirkov/yii2-rector.svg?style=for-the-badge&logo=composer&logoColor=white&label=Downloads)](https://packagist.org/packages/mspirkov/yii2-rector)
[![Tests](https://img.shields.io/github/actions/workflow/status/mspirkov/yii2-rector/tests.yml?branch=main&style=for-the-badge&logo=github&label=Tests)](https://github.com/mspirkov/yii2-rector/actions/workflows/tests.yml)
[![Coverage](https://img.shields.io/codecov/c/github/mspirkov/yii2-rector.svg?branch=main&style=for-the-badge&logo=codecov&logoColor=white&label=Coverage)](https://codecov.io/github/mspirkov/yii2-rector)
[![PHPStan Level Max](https://img.shields.io/badge/Max-7A86B8.svg?style=for-the-badge&label=PHPStan%20Level)](https://github.com/mspirkov/yii2-rector/blob/main/phpstan.dist.neon)

[Rector](https://getrector.com) extension for [Yii2](https://github.com/yiisoft/yii2) with rules for automated
refactoring. It replaces deprecated Yii2 APIs, simplifies `ActiveRecord` and `Query` calls and model `rules()`, turns
getters and setters into magic properties, and keeps PHPDoc `@property` tags in sync with the code.

## Support

If you like this project, give it a ⭐ on [GitHub](https://github.com/mspirkov/yii2-rector) — it helps others
discover it.

## Supported extensions

The `ActiveRecord`/`Query` rules aren't limited to the SQL-based `yii\db\ActiveRecord` — they also work with
`ActiveRecord`/`ActiveQuery` classes from popular Yii2 storage extensions such as
[yiisoft/yii2-mongodb](https://github.com/yiisoft/yii2-mongodb) and
[yiisoft/yii2-redis](https://github.com/yiisoft/yii2-redis).

## Installation

> [!IMPORTANT]
>
> It works better with the latest versions of [PHP](https://www.php.net), [Yii2](https://www.yiiframework.com),
> and [Rector](https://getrector.com). The more up‑to‑date the versions, the better the refactoring.

```bash
composer require --dev mspirkov/yii2-rector
```

## Usage

```php
use MSpirkov\Yii2\Rector\Yii2SetList;
use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths(...)
    ->withSets([
        Yii2SetList::DEPRECATION,
        Yii2SetList::CODE_QUALITY,
        Yii2SetList::PHPDOC,
    ]);
```

### Sets

Every rule belongs to exactly one set, so you can enable only the kinds of changes you want:

| Set | Description |
| --- | --- |
| `Yii2SetList::DEPRECATION` | Replaces deprecated Yii2 APIs with their current equivalents |
| `Yii2SetList::CODE_QUALITY` | Removes redundant code and simplifies or optimizes framework-specific patterns |
| `Yii2SetList::PHPDOC` | Generates and cleans up PHPDoc annotations, such as `@property` tags |

### Configuration

- [Enabling individual rules](docs/configuration.md#enabling-individual-rules): with `->withRules([...])` instead of a set
- [Skipping rules](docs/configuration.md#skipping-rules): everywhere or only in some paths
- [Configuring a rule](docs/configuration.md#configuring-a-rule): skipped classes and other options of single rules

## Rules at a glance

<!-- rules-table:start -->

| Rule | Description |
| --- | --- |
| [AddPropertyTagsRector](docs/rules.md#addpropertytagsrector) | Add (or correct) `@property`/`@property-read`/`@property-write` tags on a `yii\base\BaseObject` subclass, based on its own `getXxx()`/`setXxx()` method pairs and ActiveRecord relation getters (`hasOne()`/`hasMany()`). |
| [MergeModelRulesRector](docs/rules.md#mergemodelrulesrector) | Merge `yii\base\Model::rules()` entries that configure the same validator with the same options but a different attribute into one entry, combining their attributes into a single array (an attribute already present in another merged entry is not duplicated). |
| [RemoveRedundantHtmlEncodeRector](docs/rules.md#removeredundanthtmlencoderector) | Remove a `yii\helpers\Html::encode()` call whose `$content` argument PHPStan proves is a numeric string — digits only can't contain a character `htmlspecialchars()` would touch, so the call is replaced by its bare `$content` argument (dropping a trailing `$doubleEncode` argument, if present, too). |
| [RemoveRedundantPropertyTagsRector](docs/rules.md#removeredundantpropertytagsrector) | Remove a `@property`/`@property-read`/`@property-write` tag from a `yii\base\BaseObject` subclass when neither a matching public `getXxx()` nor `setXxx()` method exists (own or inherited) — typically left behind after the accessor it documented was renamed or removed. |
| [ReplaceActionReturnLiteralWithExitCodeRector](docs/rules.md#replaceactionreturnliteralwithexitcoderector) | Replace a literal `return 0;`/`return 1;` in one of a console controller's `action*()` methods with the equivalent `ExitCode::OK`/`ExitCode::UNSPECIFIED_ERROR` constant. |
| [ReplaceAppRequestResponseWithThisRector](docs/rules.md#replaceapprequestresponsewiththisrector) | Replace `Yii::$app->request`/`Yii::$app->response` with `$this->request`/`$this->response` inside a `yii\base\Controller` subclass — the controller already exposes the same request/response objects through its own properties |
| [ReplaceCacheMultiMethodAliasesRector](docs/rules.md#replacecachemultimethodaliasesrector) | Replace a deprecated `yii\caching\Cache` multi-key method alias — `mget()`, `mset()`, or `madd()` — with its canonical `multiGet()`, `multiSet()`, or `multiAdd()` equivalent |
| [ReplaceClassnameWithClassRector](docs/rules.md#replaceclassnamewithclassrector) | Replace the deprecated `yii\base\BaseObject::className()` call with the native `::class` constant. |
| [ReplaceExistenceCheckWithExistsRector](docs/rules.md#replaceexistencecheckwithexistsrector) | Replace an existence check on a `yii\db\ActiveQueryInterface` result with the cheaper `->exists()` call. |
| [ReplaceExitCodeConstantRector](docs/rules.md#replaceexitcodeconstantrector) | Replace a console controller's deprecated `Controller::EXIT_CODE_NORMAL`/`EXIT_CODE_ERROR` constant with the `ExitCode::OK`/`ExitCode::UNSPECIFIED_ERROR` equivalent |
| [ReplaceGetHasChangedWithIsChangedRector](docs/rules.md#replacegethaschangedwithischangedrector) | Replace the deprecated `yii\caching\Dependency::getHasChanged()` call with `isChanged()` |
| [ReplaceGetterWithPropertyRector](docs/rules.md#replacegetterwithpropertyrector) | Replace a `yii\base\BaseObject` getter call with the equivalent magic-property access, when the property is documented via a class-level `@property` or `@property-read` tag whose type matches the getter's return type. |
| [ReplaceSetterWithPropertyRector](docs/rules.md#replacesetterwithpropertyrector) | Replace a `yii\base\BaseObject` setter call with the equivalent magic-property assignment, when the property is documented via a class-level `@property` or `@property-write` tag whose type matches the setter's parameter type. |
| [ReplaceTraceWithDebugRector](docs/rules.md#replacetracewithdebugrector) | Replace the deprecated `Yii::trace()` call with `Yii::debug()` |
| [ReplaceWhereEqualityConditionWithArrayRector](docs/rules.md#replacewhereequalityconditionwitharrayrector) | Replace a single-column string `where()`/`andWhere()`/`orWhere()` condition of a `yii\db\Query` that inserts an integer value (by interpolation or concatenation) with the equivalent array condition format |

<!-- rules-table:end -->

## Backward compatibility

The package follows [Semantic Versioning](https://semver.org). What its public API is, and what patch, minor and
major releases may change, is described in [BC_PROMISE.md](BC_PROMISE.md). The code a rule changes isn't part of
that API: after an update, Rector may change code it left alone before, so review the diff as after any Rector run.
