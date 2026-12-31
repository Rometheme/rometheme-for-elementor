const path = require('path');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');
const TerserPlugin = require('terser-webpack-plugin');
const { syncBuildToTarget } = require('./scripts/deploy');

const BUILD_OUTPUT = path.resolve(__dirname, 'build');

const wpExternals = {
  react: 'React',
  'react-dom': 'ReactDOM',
  'react-dom/client': 'ReactDOM',
  jquery: 'jQuery',
  lodash: 'lodash',
};

const camelCase = (str) =>
  str.replace(/-([a-z])/g, (_, c) => c.toUpperCase());

const wordpressExternal = ({ request }, callback) => {
  if (request && request.startsWith('@wordpress/')) {
    const name = camelCase(request.replace('@wordpress/', ''));
    return callback(null, `root wp.${name}`);
  }
  callback();
};

/**
 * Webpack plugin that syncs the compiled `build/` folder to the target
 * WordPress plugins directory configured in `.env` after each emit in watch mode.
 */
class SyncBuildPlugin {
  constructor(enabled) {
    this.enabled = enabled;
  }

  apply(compiler) {
    if (!this.enabled) return;
    compiler.hooks.afterEmit.tap('SyncBuildPlugin', () => {
      try {
        syncBuildToTarget({ quiet: true });
      } catch (err) {
        console.warn('[rtmkit] Build sync skipped:', err.message);
      }
    });
  }
}

module.exports = (env, argv) => {
  const isProd = argv.mode === 'production';
  const isWatch = Boolean(argv.watch);

  return {
    name: 'rometheme-for-elementor',
    entry: {
      app: './src/index.tsx',
      editor: './src/editor.tsx',
      'ai-panel': './src/ai-panel.tsx',
    },
    output: {
      path: BUILD_OUTPUT,
      filename: '[name].js',
      clean: !isWatch,
      compareBeforeEmit: !isWatch,
    },
    resolve: {
      extensions: ['.tsx', '.ts', '.jsx', '.js'],
      alias: {
        '@': path.resolve(__dirname, 'src'),
      },
    },
    externals: [wpExternals, wordpressExternal],
    module: {
      rules: [
        {
          test: /\.(js|jsx|ts|tsx)$/,
          exclude: /node_modules/,
          use: {
            loader: 'babel-loader',
            options: {
              configFile: path.resolve(__dirname, 'babel.config.js'),
            },
          },
        },
        {
          test: /\.s?css$/,
          use: [MiniCssExtractPlugin.loader, 'css-loader', 'sass-loader'],
        },
      ],
    },
    optimization: isProd
      ? {
          minimizer: [
            new TerserPlugin({
              extractComments: false,
              terserOptions: {
                format: {
                  comments: false,
                },
              },
            }),
          ],
        }
      : undefined,
    plugins: [
      new MiniCssExtractPlugin({ filename: '[name].css' }),
      new SyncBuildPlugin(isWatch),
    ],
    devtool: isProd ? false : 'source-map',
    performance: { hints: false },
  };
};
