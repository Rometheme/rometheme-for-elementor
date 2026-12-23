const path = require('path');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');

const WATCH_OUTPUT = 'C:\\laragon\\www\\rtmshowcase\\wp-content\\plugins\\rometheme-for-elementor\\build';
const PRO_CONNECTOR_DIR = 'C:\\laragon\\www\\rtmshowcase\\wp-content\\plugins\\rtmkit-pro-connector';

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

module.exports = (env, argv) => {
  const isProd = argv.mode === 'production';
  const isWatch = Boolean(argv.watch);

  const sharedModule = {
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
  };

  return [
    {
      name: 'rtmkit-core',
      entry: {
        app: './src/index.tsx',
        editor: './src/editor.tsx',
      },
      output: {
        path: WATCH_OUTPUT,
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
      module: sharedModule,
      plugins: [new MiniCssExtractPlugin({ filename: '[name].css' })],
      devtool: isProd ? false : 'source-map',
      performance: { hints: false },
    },
    {
      name: 'rtmkit-pro-connector',
      entry: {
        'pro-connector': path.join(PRO_CONNECTOR_DIR, 'src', 'index.tsx'),
      },
      output: {
        path: path.join(PRO_CONNECTOR_DIR, 'build'),
        filename: '[name].js',
        clean: !isWatch,
        compareBeforeEmit: !isWatch,
      },
      resolve: {
        extensions: ['.tsx', '.ts', '.jsx', '.js'],
        modules: [path.resolve(__dirname, 'node_modules'), 'node_modules'],
        alias: {
          '@': path.resolve(__dirname, 'src'),
        },
      },
      externals: [wpExternals, wordpressExternal],
      module: sharedModule,
      devtool: isProd ? false : 'source-map',
      performance: { hints: false },
    },
  ];
};