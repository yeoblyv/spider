# Spider plugin skeleton

A starting point for a Spider plugin, matching the contract specified in
[docs/plugin-architecture.md](../../docs/plugin-architecture.md) and walked
through in [docs/extending/plugin-tutorial.md](../../docs/extending/plugin-tutorial.md).

> **Note.** `Spider\Plugin\PluginInterface` — the interface this skeleton's
> example class is shaped to match — is not implemented in the framework
> yet (see the tutorial page for current status). This skeleton is safe to
> start from regardless: its `register()`/`boot()` methods already match
> the contract's planned shape.

## Using this skeleton

1. Copy this directory out of the framework repository, to its own project.
2. Rename `vendor/plugin-name` in `composer.json` to your real package name.
3. Rename the `Vendor\PluginName` namespace (in both `composer.json` and
   `src/ExamplePlugin.php`) and the `ExamplePlugin` class itself.
4. Run `composer install`.

## Structure

```text
your-plugin/
├── composer.json   # "type": "spider-plugin" is what ComposerDiscovery looks for
├── src/
│   └── ExamplePlugin.php
└── README.md
```
