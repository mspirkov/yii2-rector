# Rule reference

All rules are listed in the [README](../README.md#rules-at-a-glance).

<!-- rules-list:start -->

## AddPropertyTagsRector

Add (or correct) `@property`/`@property-read`/`@property-write` tags on a `yii\base\BaseObject` subclass, based on its own `getXxx()`/`setXxx()` method pairs and ActiveRecord relation getters (`hasOne()`/`hasMany()`). A class whose `__get()`/`__set()` is overridden by something other than `yii\base\BaseObject`, `yii\base\Component`, `yii\db\BaseActiveRecord`, or `yii\base\DynamicModel` is skipped entirely, since such magic properties may not correspond to `getXxx()`/`setXxx()` methods. Configurable via `skippedClasses` — a plain array value (e.g. `'App\Foo'`) fully skips a class, while a string key mapped to a list of property names (e.g. `'App\Bar' => ['name']`) skips only those properties — and `insertBeforeTags`, a list of PHPDoc tag names (defaulting to `['@author', '@since', '@mixin']`) before which newly added `@property*` tags are inserted

```diff
+/**
+ * @property string $name The product name.
+ * @property-read int $price
+ * @property-write float $discount
+ */
 class Product extends BaseObject
 {
     private string $_name;

     private int $_price;

     private float $_discount;

     /**
      * @return string The product name.
      */
     public function getName(): string
     {
         return $this->_name;
     }

     /**
      * @param string $name The product name.
      */
     public function setName(string $name): void
     {
         $this->_name = $name;
     }

     public function getPrice(): int
     {
         return $this->_price;
     }

     public function setDiscount(float $discount): void
     {
         $this->_discount = $discount;
     }
 }
```

```diff
+/**
+ * @property-read Customer|null $customer
+ * @property-read OrderItem[] $items
+ */
 class Order extends ActiveRecord
 {
     public function getCustomer(): ActiveQuery
     {
         return $this->hasOne(Customer::class, ['id' => 'customer_id']);
     }

     public function getItems(): ActiveQuery
     {
         return $this->hasMany(OrderItem::class, ['order_id' => 'id']);
     }
 }
```

## MergeModelRulesRector

Merge `yii\base\Model::rules()` entries that configure the same validator with the same options but a different attribute into one entry, combining their attributes into a single array (an attribute already present in another merged entry is not duplicated). Two entries only merge when everything after the attribute(s) — the validator and any options — is identical and no rule between them validates an attribute of the later entry, so every attribute is still validated in the same order; a `rules()` body that isn't a single `return [...]` of literal rule arrays is left untouched

```diff
 class LoginForm extends Model
 {
     public function rules(): array
     {
         return [
-            ['login', 'required'],
-            ['password', 'required'],
+            [['login', 'password'], 'required'],
         ];
     }
 }
```

## RemoveRedundantHtmlEncodeRector

Remove a `yii\helpers\Html::encode()` call whose `$content` argument PHPStan proves is a numeric string — digits only can't contain a character `htmlspecialchars()` would touch, so the call is replaced by its bare `$content` argument (dropping a trailing `$doubleEncode` argument, if present, too). Any other `$content` is left untouched

```diff
 <?php
 /**
  * @var numeric-string $id
  * @var string $name
  */
 ?>
-<?= Html::encode($id) ?>
+<?= $id ?>
 <?= Html::encode($name) ?>
```

## RemoveRedundantPropertyTagsRector

Remove a `@property`/`@property-read`/`@property-write` tag from a `yii\base\BaseObject` subclass when neither a matching public `getXxx()` nor `setXxx()` method exists (own or inherited) — typically left behind after the accessor it documented was renamed or removed. A tag backed by at least one accessor is left untouched even if it names the wrong direction (e.g. `@property-read` with only a setter) — correcting it to match the accessor that does exist is `AddPropertyTagsRector`'s job, not this rule's, so the two never touch the same tag. A class whose `__get()`/`__set()` isn't the one inherited from `yii\base\BaseObject` or `yii\base\Component` — own override or inherited from some other ancestor, including `yii\db\BaseActiveRecord` and `yii\base\DynamicModel` — is skipped entirely, since its magic properties aren't necessarily backed by getter/setter methods. Configurable via `skippedClasses` — a plain array value (e.g. `'App\Foo'`) fully skips a class, while a string key mapped to a list of property names (e.g. `'App\Bar' => ['name']`) skips only those properties

```diff
 /**
  * @property string $name
- * @property-read int $legacyCount
  */
 class Product extends BaseObject
 {
     private string $_name;

     public function getName(): string
     {
         return $this->_name;
     }

     public function setName(string $name): void
     {
         $this->_name = $name;
     }
 }
```

## ReplaceActionReturnLiteralWithExitCodeRector

Replace a literal `return 0;`/`return 1;` in one of a console controller's `action*()` methods with the equivalent `ExitCode::OK`/`ExitCode::UNSPECIFIED_ERROR` constant. A return inside a closure/arrow function nested in the action method is left untouched, since it isn't the action's own exit code

```diff
 class ProcessController extends Controller
 {
     public function actionRun(bool $allowed)
     {
         if (!$allowed) {
-            return 1;
+            return ExitCode::UNSPECIFIED_ERROR;
         }

-        return 0;
+        return ExitCode::OK;
     }
 }
```

## ReplaceAppRequestResponseWithThisRector

Replace `Yii::$app->request`/`Yii::$app->response` with `$this->request`/`$this->response` inside a `yii\base\Controller` subclass — the controller already exposes the same request/response objects through its own properties

```diff
 class SiteController extends Controller
 {
     public function actionIndex()
     {
-        Yii::$app->response->format = Response::FORMAT_JSON;
+        $this->response->format = Response::FORMAT_JSON;

-        $ip = Yii::$app->request->getUserIP();
+        $ip = $this->request->getUserIP();
     }
 }
```

## ReplaceCacheMultiMethodAliasesRector

Replace a deprecated `yii\caching\Cache` multi-key method alias — `mget()`, `mset()`, or `madd()` — with its canonical `multiGet()`, `multiSet()`, or `multiAdd()` equivalent

```diff
-$cache->mget(['key1', 'key2']);
-$cache->mset(['key1' => 'value1', 'key2' => 'value2']);
-$cache->madd(['key3' => 'value3']);
+$cache->multiGet(['key1', 'key2']);
+$cache->multiSet(['key1' => 'value1', 'key2' => 'value2']);
+$cache->multiAdd(['key3' => 'value3']);
```

## ReplaceClassnameWithClassRector

Replace the deprecated `yii\base\BaseObject::className()` call with the native `::class` constant. `self::className()` and `parent::className()` are left untouched, since both are late-static-binding forwarding calls not generally equivalent to `self::class`/`parent::class` once the class is subclassed — only `static::className()` and an explicit class name are rewritten

```diff
-$class = SomeClass::className();
-$class = static::className();
+$class = SomeClass::class;
+$class = static::class;
```

## ReplaceExistenceCheckWithExistsRector

Replace an existence check on a `yii\db\ActiveQueryInterface` result with the cheaper `->exists()` call. Recognises a strict `->one() !== null` / `->one() === null` check, in either operand order. A check that means "no rows" (`one() === null`) is rewritten to the negated `!exists()`

```diff
 public function isEmailTaken(string $email): bool
 {
-    return User::find()->where(['email' => $email])->one() !== null;
+    return User::find()->where(['email' => $email])->exists();
 }

 public function isEmailAvailable(string $email): bool
 {
-    return User::find()->where(['email' => $email])->one() === null;
+    return !User::find()->where(['email' => $email])->exists();
 }
```

## ReplaceExitCodeConstantRector

Replace a console controller's deprecated `Controller::EXIT_CODE_NORMAL`/`EXIT_CODE_ERROR` constant with the `ExitCode::OK`/`ExitCode::UNSPECIFIED_ERROR` equivalent

```diff
 class ProcessController extends Controller
 {
     public function actionRun()
     {
-        return self::EXIT_CODE_NORMAL;
+        return ExitCode::OK;
     }
 }
```

## ReplaceGetHasChangedWithIsChangedRector

Replace the deprecated `yii\caching\Dependency::getHasChanged()` call with `isChanged()`

```diff
-$hasChanged = $dependency->getHasChanged($cache);
+$hasChanged = $dependency->isChanged($cache);
```

## ReplaceGetterWithPropertyRector

Replace a `yii\base\BaseObject` getter call with the equivalent magic-property access, when the property is documented via a class-level `@property` or `@property-read` tag whose type matches the getter's return type. A class whose `__get()`/`__set()` is overridden by something other than `yii\base\BaseObject` or `yii\base\Component`, such as an ActiveRecord model, is skipped entirely, since its magic property may not call the getter

```diff
 /**
  * @property-read string $prop
  */
 class Example extends BaseObject
 {
     private string $_prop;

     public function getProp(): string
     {
         return $this->_prop;
     }
 }

-$value = (new Example())->getProp();
+$value = (new Example())->prop;
```

## ReplaceSetterWithPropertyRector

Replace a `yii\base\BaseObject` setter call with the equivalent magic-property assignment, when the property is documented via a class-level `@property` or `@property-write` tag whose type matches the setter's parameter type. A class whose `__get()`/`__set()` is overridden by something other than `yii\base\BaseObject` or `yii\base\Component`, such as an ActiveRecord model, is skipped entirely, since its magic property may not call the setter

```diff
 /**
  * @property-write string $prop
  */
 class Example extends \yii\base\BaseObject
 {
     private string $_prop;

     public function setProp(string $value): void
     {
         $this->_prop = $value;
     }
 }

-(new Example())->setProp('value');
+(new Example())->prop = 'value';
```

## ReplaceTraceWithDebugRector

Replace the deprecated `Yii::trace()` call with `Yii::debug()`

```diff
-Yii::trace('Some message');
-Yii::trace($data, __METHOD__);
+Yii::debug('Some message');
+Yii::debug($data, __METHOD__);
```

## ReplaceWhereEqualityConditionWithArrayRector

Replace a single-column string `where()`/`andWhere()`/`orWhere()` condition of a `yii\db\Query` that inserts an integer value (by interpolation or concatenation) with the equivalent array condition format

```diff
 public function filterOrders(Query $query, int $customerId, int $status): void
 {
-    $query->where("customer_id = $customerId");
-    $query->andWhere('status = ' . $status);
+    $query->where(['customer_id' => $customerId]);
+    $query->andWhere(['status' => $status]);
 }
```

<!-- rules-list:end -->
