module.exports = {
  presets: [
    ['@babel/preset-env', { targets: 'defaults' }],
    [
      '@babel/preset-react',
      {
        runtime: 'classic',
        pragma: 'wp.element.createElement',
        pragmaFrag: 'wp.element.Fragment',
      },
    ],
    '@babel/preset-typescript',
  ],
};
