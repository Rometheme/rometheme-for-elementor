/**
 * Deploys the compiled plugin (or only `build/` with `--build-only`)
 * to the WordPress plugins directory configured in `.env`.
 */
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');

/**
 * Parses key=value pairs from the root `.env` file.
 *
 * @returns {Record<string, string>}
 */
function loadEnv() {
  const envPath = path.join(ROOT, '.env');
  const vars = { ...process.env };

  if (!fs.existsSync(envPath)) {
    return vars;
  }

  const content = fs.readFileSync(envPath, 'utf8');
  for (const rawLine of content.split(/\r?\n/)) {
    const line = rawLine.trim();
    if (!line || line.startsWith('#')) continue;
    const eqIdx = line.indexOf('=');
    if (eqIdx === -1) continue;
    const key = line.slice(0, eqIdx).trim();
    let val = line.slice(eqIdx + 1).trim();
    if (
      (val.startsWith('"') && val.endsWith('"')) ||
      (val.startsWith("'") && val.endsWith("'"))
    ) {
      val = val.slice(1, -1);
    }
    if (key && !(key in process.env)) {
      vars[key] = val;
    }
  }

  return vars;
}

/**
 * Resolves the target plugin directory from `.env`.
 *
 * @returns {string}
 */
function resolveTargetDir() {
  const env = loadEnv();
  const pluginsDir = (env.WP_PLUGINS_DIR || '').trim();
  const slug = (env.PLUGIN_SLUG || 'rometheme-for-elementor').trim();

  if (!pluginsDir) {
    throw new Error(
      'WP_PLUGINS_DIR is not set. Copy .env.example to .env and set WP_PLUGINS_DIR to your WordPress wp-content/plugins path.'
    );
  }

  return path.resolve(pluginsDir, slug);
}

/**
 * Files and folders excluded when deploying the plugin to WordPress.
 */
const EXCLUDED_ROOT_ENTRIES = new Set([
  '.git',
  '.github',
  '.gitignore',
  '.env',
  '.env.example',
  '.DS_Store',
  'node_modules',
  'src',
  'scripts',
  'dist',
  'tests',
  'tools',
  'test-results',
  'package.json',
  'package-lock.json',
  'webpack.config.js',
  'babel.config.js',
  'tsconfig.json',
  'phpunit.xml.dist',
  'phpcs.xml.dist',
]);

/**
 * Copies a file or directory recursively.
 *
 * @param {string} src
 * @param {string} dest
 */
function copyRecursive(src, dest) {
  const stat = fs.statSync(src);
  if (stat.isDirectory()) {
    fs.mkdirSync(dest, { recursive: true });
    for (const entry of fs.readdirSync(src)) {
      copyRecursive(path.join(src, entry), path.join(dest, entry));
    }
  } else {
    fs.mkdirSync(path.dirname(dest), { recursive: true });
    fs.copyFileSync(src, dest);
  }
}

/**
 * Syncs only the compiled `build/` directory to the target WP plugin folder.
 *
 * @param {{ quiet?: boolean }} [opts]
 */
function syncBuildToTarget(opts = {}) {
  const targetDir = resolveTargetDir();
  const srcBuild = path.join(ROOT, 'build');
  const destBuild = path.join(targetDir, 'build');

  if (!fs.existsSync(srcBuild)) {
    throw new Error('build/ directory does not exist. Run "npm run build" first.');
  }

  fs.mkdirSync(destBuild, { recursive: true });
  copyRecursive(srcBuild, destBuild);

  if (!opts.quiet) {
    console.log(`[rtmkit] Synced build/ -> ${destBuild}`);
  }
}

/**
 * Deploys all distributable plugin files to the target WP plugin folder.
 */
function deployPlugin() {
  const targetDir = resolveTargetDir();
  fs.mkdirSync(targetDir, { recursive: true });

  const entries = fs.readdirSync(ROOT);
  let copied = 0;

  for (const entry of entries) {
    if (EXCLUDED_ROOT_ENTRIES.has(entry)) continue;
    const srcPath = path.join(ROOT, entry);
    const destPath = path.join(targetDir, entry);
    copyRecursive(srcPath, destPath);
    copied += 1;
  }

  console.log(`[rtmkit] Deployed ${copied} plugin entries -> ${targetDir}`);
}

if (require.main === module) {
  const buildOnly = process.argv.includes('--build-only');
  try {
    if (buildOnly) {
      syncBuildToTarget();
    } else {
      deployPlugin();
    }
  } catch (err) {
    console.error(`[rtmkit] Deploy error: ${err.message}`);
    process.exit(1);
  }
}

module.exports = { loadEnv, resolveTargetDir, syncBuildToTarget, deployPlugin };
