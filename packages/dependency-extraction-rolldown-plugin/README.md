# Dependency Extraction Rolldown Plugin

This [Rolldown](https://rolldown.rs/) plugin treats WordPress packages and vendor libraries such as React as externals, and writes an `.asset.php` file next to each bundle. The asset file lists the script handles the bundle depends on and a version hash, so WordPress can enqueue it with the right dependencies. It does for Rolldown and [Vite](https://vite.dev/) builds what [`@wordpress/dependency-extraction-webpack-plugin`](https://github.com/WordPress/gutenberg/tree/HEAD/packages/dependency-extraction-webpack-plugin/README.md) does for webpack, and it is the plugin [`@wordpress/build`](https://github.com/WordPress/gutenberg/tree/HEAD/packages/wp-build/README.md) uses.

## Installation

Install the module:

```bash
npm install @wordpress/dependency-extraction-rolldown-plugin --save-dev
```

**Note**: This package requires Node.js version with long-term support status (check [Active LTS or Maintenance LTS releases](https://nodejs.org/en/about/previous-releases)). It is not compatible with older versions.

## Usage

```js
// rolldown.config.mjs
import dependencyExtractionRolldownPlugin from '@wordpress/dependency-extraction-rolldown-plugin';

export default {
	input: 'src/index.js',
	output: { file: 'build/index.min.js', format: 'iife' },
	plugins: [ dependencyExtractionRolldownPlugin() ],
};
```

With this input:

```js
import { __ } from '@wordpress/i18n';
import { useState } from 'react';
```

the bundle reads `wp.i18n` and `React` from their globals, and `build/index.min.asset.php` contains:

```php
<?php return array('dependencies' => array('react', 'wp-i18n'), 'version' => '…');
```

### How packages are classified

Vendor libraries (React, ReactDOM, jQuery, Lodash and Moment) map to their usual globals and handles. For namespaced packages, the plugin reads each imported package's `package.json` instead of keeping a list of WordPress packages:

-   A package with `wpScript` is a script: it is read from its global (`wp.blockEditor` for `@wordpress/block-editor`) and its handle (`wp-block-editor`) is added to `dependencies`.
-   An import that `wpScriptModuleExports` declares is a script module: it stays an `import`, resolved by the import map, and is added to `module_dependencies`.
-   A package that is both is a script in an `iife` build and a script module in an `esm` build.
-   Any other package, including one outside the externalized namespaces, is bundled.

## Options

The default export takes one options object:

| Option               | Type                | Default        | Description                                                                                                  |
| -------------------- | ------------------- | -------------- | ------------------------------------------------------------------------------------------------------------ |
| `packageNamespace`   | `string`            | `'wordpress'`  | The package namespace to externalize, such as `wordpress` for `@wordpress/*`.                                |
| `scriptGlobal`       | `string \| false`   | `'wp'`         | The global the namespace's scripts are read from, or `false` to disable globals.                             |
| `handlePrefix`       | `string`            | `'wp'`         | The script handle prefix. Defaults to `wp` for `wordpress`, otherwise to the namespace.                      |
| `externalNamespaces` | `Object`            | `{}`           | Other namespaces to externalize, such as `{ woo: { global: 'woo', handlePrefix: 'woocommerce' } }`.          |
| `assetName`          | `string`            | `'index.min'`  | The base name of the output file that the asset file describes.                                              |
| `format`             | `'iife' \| 'esm'`   | `'iife'`       | `iife` for a classic script, `esm` for a script module.                                                     |
| `extraDependencies`  | `string[]`          | `[]`           | Handles to add to the asset file's dependencies.                                                             |
| `generateAssetFile`  | `boolean`           | `true`         | Whether to write the `.asset.php` file.                                                                      |

## Contributing to this package

This is an individual package that's part of the Gutenberg project. The project is organized as a monorepo. It's made up of multiple self-contained software packages, each with a specific purpose. The packages in this monorepo are published to [npm](https://www.npmjs.com/) and used by [WordPress](https://make.wordpress.org/core/) as well as other software projects.

To find out more about contributing to this package or Gutenberg as a whole, please read the project's main [contributor guide](https://github.com/WordPress/gutenberg/tree/HEAD/CONTRIBUTING.md).

<br /><br /><p align="center"><img src="https://s.w.org/style/images/codeispoetry.png?1" alt="Code is Poetry." /></p>
