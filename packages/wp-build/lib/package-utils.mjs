import { readFileSync } from 'fs';

export { getPackageInfo } from '@wordpress/dependency-extraction-rolldown-plugin/package-info';

/**
 * Shared cache for package.json files to avoid redundant reads, keyed by path.
 */
const packagePathCache = new Map();

/**
 * @typedef  {Object} PackageJson
 *
 * @property {string}                 name                    Package name.
 * @property {string}                 version                 Package version.
 * @property {string}                 [description]           Package description.
 * @property {string}                 [author]                Package author.
 * @property {string}                 [license]               Package license.
 * @property {string}                 [main]                  Main entry point.
 * @property {string}                 [module]                ES module entry point.
 * @property {Record<string, string>} [dependencies]          Runtime dependencies.
 * @property {Record<string, string>} [devDependencies]       Development dependencies.
 * @property {Record<string, string>} [peerDependencies]      Peer dependencies.
 * @property {string[]}               [wpScript]              WordPress script handles for dependency extraction.
 * @property {Record<string, string>} [wpScriptModuleExports] WordPress script module exports.
 * @property {Object}                 [sideEffects]           Side effects configuration for tree shaking.
 * @property {string}                 [publishConfig]         NPM publish configuration.
 * @property {Record<string, string>} [scripts]               NPM scripts.
 * @property {string[]}               [files]                 Files to include in package.
 * @property {string}                 [repository]            Repository URL.
 * @property {string[]}               [keywords]              Package keywords.
 */

// Create a new type that extends PackageJson with an optional "route" property
/**
 * @typedef {PackageJson & { route: { path: string; page?: string } }} RoutePackageJson
 */

/**
 * Get package.json info from an explicit file path.
 * Reads the package.json file and caches it by its name field.
 *
 * @param {string} packageJsonPath Absolute path to package.json file.
 * @return {PackageJson|null} Package.json object or null if not found.
 */
export function getPackageInfoFromFile( packageJsonPath ) {
	if ( packagePathCache.has( packageJsonPath ) ) {
		return packagePathCache.get( packageJsonPath );
	}
	const packageJson = JSON.parse( readFileSync( packageJsonPath, 'utf8' ) );
	packagePathCache.set( packageJsonPath, packageJson );
	return packageJson;
}

/**
 * Interprets a configuration value as a boolean, where `"true"` and `"1"`
 * are considered true while all other values are false.
 *
 * @param {string|undefined} value The configuration value to interpret.
 * @return {boolean|undefined} Boolean interpretation of the given configuration value, or undefined if not set.
 */
export const boolConfigVal = ( value ) => {
	if ( value === undefined ) {
		return undefined;
	}
	return [ 'true', '1' ].includes( value.toLowerCase() );
};
