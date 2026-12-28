# Backward compatibility promise

Starting with 1.0.0, `mspirkov/yii2-rector` follows [Semantic Versioning](https://semver.org): given a version
`MAJOR.MINOR.PATCH`, a backward incompatible change to the public API described below only ships in a new major
version. This document defines that public API, lists what is internal, and describes what each kind of release
may change. Releases before 1.0.0 made no such promise.

## Public API

Only the following is covered by this promise:

- The `MSpirkov\Yii2\Rector\Yii2SetList` class and its constants `DEPRECATION`, `CODE_QUALITY` and `PHPDOC`, used
  with `->withSets([...])`.
- The fully qualified class name of every rule in the `MSpirkov\Yii2\Rector\Rules` namespace, used with
  `->withRules([...])`, `->withSkip([...])` and `->withConfiguredRule()`.
- The set each rule belongs to.
- The configuration options of the configurable rules, described in
  [docs/configuration.md](docs/configuration.md#configuring-a-rule): their names, which are the string keys such as
  `'skippedClasses'`, and the shape of the values they accept.
- The versions of PHP, Yii2, Rector and PHPStan the package supports, as declared in `composer.json` (see
  [Supported versions](#supported-versions)).

## Internal code

Everything not listed above is internal and may change in any release, including a patch release, without notice.
In particular:

- Every class outside `src/Rules/` except `Yii2SetList`, such as the classes in `Analyzers`, `Helpers`, `Resolvers`
  and `ValueObjects`, and every class, method or constant marked `@internal`. This includes the public
  `SKIPPED_CLASSES` and `INSERT_BEFORE_TAGS` constants of the rules: configure a rule with the string keys instead.
- Everything about a rule class except its name: its constructor and dependencies, its methods and its description.
  Rule classes are `final`. Extending them, instantiating them yourself or calling their methods outside Rector is
  not supported.
- The location of the set config files in `config/sets/`. Reference a set by its `Yii2SetList` constant, not by its
  path.
- The exact code a rule produces, see [Rule output](#rule-output).
- Tests, fixtures and development tooling. They aren't part of the installed package.

## What a release may change

| Change | Patch | Minor | Major |
| --- | :---: | :---: | :---: |
| Fix a rule that produces broken or wrong code, or crashes | ✅ | ✅ | ✅ |
| Make a rule skip a case it turned out to rewrite unsafely | ✅ | ✅ | ✅ |
| Change internal code | ✅ | ✅ | ✅ |
| Support a new version of PHP, Yii2, Rector or PHPStan | ✅ | ✅ | ✅ |
| Raise the minimum Rector or PHPStan version within its current major version | ✅ ¹ | ✅ | ✅ |
| Add a rule (to one of the sets) or a new set | ❌ | ✅ | ✅ |
| Make a rule handle cases it skipped before | ❌ | ✅ | ✅ |
| Add a configuration option whose default keeps the current behavior | ❌ | ✅ | ✅ |
| Change the default value of a configuration option | ❌ | ✅ | ✅ |
| Deprecate a rule, a set or a configuration option | ❌ | ✅ | ✅ |
| Raise the minimum PHP or Yii2 version | ❌ | ✅ | ✅ |
| Rename or remove a rule, a set or a configuration option | ❌ | ❌ | ✅ |
| Change the shape of the values a configuration option accepts | ❌ | ❌ | ✅ |
| Move a rule to another set or take it out of its set | ❌ ² | ❌ ² | ✅ |
| Drop support for a major version of Rector or PHPStan | ❌ | ❌ | ✅ |

1. Only when a newer Rector or PHPStan release breaks a rule and the fix needs it. Rules are built on Rector and
   PHPStan internals, which can change in their minor and patch releases.
2. Except for a rule that turns out to break code and can't be fixed quickly: it may be taken out of its set in any
   release, and the release notes say so. The rule class itself stays available for `->withRules([...])` until the
   next major version.

Raising a minimum version doesn't break an existing project: Composer won't install a release whose requirements
the project doesn't meet, and keeps the last release that it does meet.

## Deprecations

Before a rule, a set or a configuration option is renamed or removed in a major version, it's deprecated in a minor
version first: marked `@deprecated` with what to use instead, and mentioned in the release notes. A deprecated rule,
set or option keeps working until the next major version.

## Rule output

A rule exists to change your code, and what it changes isn't frozen. Rules learn new cases in minor versions and
stop touching cases that turned out to be unsafe in any version. So after any update, even a patch one, Rector may
change code it left alone before, or leave alone code it changed before. The formatting of the changed code comes
from Rector itself and may change when Rector is updated.

Treat the first Rector run after an update like any other: run it with `--dry-run`, review the diff and run your
tests.

## Supported versions

Fixes go into the latest release only. They aren't backported to older minor or major versions.

The supported versions of PHP, Yii2, Rector and PHPStan are their stable releases allowed by the `require` section of
`composer.json`. Versions that the constraints allow but that have no stable release yet, such as the `22.x`
development branch of `yiisoft/yii2`, are supported on a best-effort basis and aren't covered by this promise.
