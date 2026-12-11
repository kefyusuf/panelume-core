# PHP Plugin Lifecycle

Small, deterministic lifecycle for extending Panelume panels with typed PHP contributions. Existing 10-method plugins keep working through a compatibility adapter.

## Concepts

| Term | Meaning |
|------|---------|
| **Plugin** | A named unit of extension registered once globally (`Contracts\Plugin`). |
| **Contribution** | A typed capability a plugin provides (schema, query, action, navigation, config, routes). |
| **Panel scope** | Optional allowlist limiting a contribution to specific panels (`PanelScoped`). |
| **Diagnostics** | Collected hook failures that remain visible without aborting healthy plugins. |

## Lifecycle phases

1. **Discover / register** — filesystem (`app/Panelume/Plugins`), Composer `type: fastpanel-plugin`, or `DefaultPluginRegistrar`.
2. **Fail-fast validation** — duplicate names throw `DuplicatePluginException`; invalid config keys throw `InvalidPluginConfigException`.
3. **Boot** — enabled plugins receive `boot($kernel)` after the app booted.
4. **Request-time hooks** — schema/query/action/navigation contributions run for enabled plugins; failures are isolated into `PluginDiagnostics`.

## Typed contributions (Phase 5)

Optional interfaces under `Panelume\Contracts`:

- `ProvidesSchema` — `modifySchema()` + `schemaPanels()`
- `ProvidesQuery` — `modifyQuery()` + `queryPanels()`
- `ProvidesAction` — `modifyAction()` + `actionPanels()`
- `ProvidesNavigation` — `navigationItems()` + `navigationPanels()`
- `ProvidesConfig` — `configSchema()` + `configRevision()`
- `PanelScoped` — `panels(): ?list<string>` (null = all panels)

### Legacy adapter

Any class implementing the classic 10-method `Contracts\Plugin` is wrapped by `LegacyPluginAdapter` at registration. Overridden `BasePlugin` methods are detected automatically. No rewrite required during migration.

```php
// Classic plugin still works:
class MyPlugin extends BasePlugin
{
    public function name(): string { return 'my-plugin'; }
    public function version(): string { return '1.0.0'; }
    public function description(): string { return 'Demo'; }

    public function modifySchema(array $schema, string $resourceSlug): array
    {
        $schema['myFlag'] = true;
        return $schema;
    }
}
```

### Panel-scoped contribution

```php
class AdminOnlyPlugin extends BasePlugin implements PanelScoped
{
    public function name(): string { return 'admin-only'; }
    public function version(): string { return '1.0.0'; }
    public function description(): string { return 'Admin only'; }

    public function panels(): ?array { return ['admin']; }

    public function modifySchema(array $schema, string $resourceSlug): array
    {
        $schema['adminOnly'] = true;
        return $schema;
    }
}
```

Use `PluginRegistry::applySchemaHooksForPanel($schema, $slug, $panelId)` and `collectNavigationItemsForPanel($panelId)`.

## Enable / disable

- `PluginRegistry::setEnabled($name, $enabled)` updates `fastpanel_plugin_states`.
- Disabled plugins drop out of subsequent schema compiles immediately.
- Schema cache identity includes enabled plugin **name + version + config hash**, so enable/disable, upgrades, and config changes invalidate stale base schemas.
- Boot-time routes/assets registered in `boot()` require `php artisan route:clear` (or panel route cache clear) after disable — they are not unregistered mid-process.

## Failure model

| Failure | Behavior |
|---------|----------|
| Duplicate plugin name | `DuplicatePluginException` at register |
| Unknown/invalid config key | `InvalidPluginConfigException` at `setConfig` |
| Missing required config key | `InvalidPluginConfigException` at `setConfig` |
| Hook throws | Contribution skipped; recorded in `PluginDiagnostics` |

Inspect diagnostics:

```php
app(PluginRegistry::class)->diagnostics()->all();
app(PluginRegistry::class)->diagnostics()->forPlugin('my-plugin');
```

## Security note

Composer package metadata (`type: fastpanel-plugin`) is a **discovery** mechanism, not a security sandbox. Install only trusted packages. Plugin PHP code runs with full application privileges.

## Related

- `docs/portable-contract.md` — portable renderer contract
- `packages/panelume/docs/schema-v1.md` — schema payload reference
- Phase 7 (renderer plugins) is out of scope here
